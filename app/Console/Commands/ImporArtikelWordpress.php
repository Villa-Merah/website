<?php

namespace App\Console\Commands;

use App\Models\Artikel;
use App\Support\HtmlWordpress;
use App\Support\WaktuLokal;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use SimpleXMLElement;
use Throwable;

#[Signature('artikel:impor-wordpress
    {berkas : Path file ekspor WordPress (.xml)}
    {--perbarui : Timpa artikel yang slug-nya sudah ada}
    {--tanpa-gambar : Jangan unduh gambar (untuk uji cepat)}
    {--batas=0 : Maksimal jumlah artikel yang diproses (0 = semua)}')]
#[Description('Impor artikel dari file ekspor WordPress (WXR): isi, kategori, sampul, gambar, dan meta SEO.')]
class ImporArtikelWordpress extends Command
{
    private const NS_WP = 'http://wordpress.org/export/1.2/';

    /**
     * URL gambar lama → URL baru, supaya gambar yang sama tidak diunduh dua kali.
     *
     * @var array<string, ?string>
     */
    private array $gambarTerunduh = [];

    /**
     * @var list<string>
     */
    private array $gagal = [];

    public function handle(): int
    {
        $berkas = (string) $this->argument('berkas');

        if (! is_file($berkas)) {
            $this->error("File tidak ditemukan: {$berkas}");

            return self::FAILURE;
        }

        $xml = simplexml_load_file($berkas, SimpleXMLElement::class, LIBXML_NOCDATA | LIBXML_NONET);
        if ($xml === false) {
            $this->error('File bukan XML ekspor WordPress yang valid.');

            return self::FAILURE;
        }

        $kanal = $xml->channel;
        $situsLama = rtrim((string) $kanal->link, '/');
        $penulis = $this->petaPenulis($kanal);
        $lampiran = $this->petaLampiran($kanal);
        $tulisan = $this->daftarTulisan($kanal);
        $slugLama = array_map(fn (SimpleXMLElement $item): string => (string) $item->children(self::NS_WP)->post_name, $tulisan);
        $hostLama = (string) parse_url($situsLama, PHP_URL_HOST);

        $batas = (int) $this->option('batas');
        if ($batas > 0) {
            $tulisan = array_slice($tulisan, 0, $batas);
        }

        $hitung = ['baru' => 0, 'diperbarui' => 0, 'dilewati' => 0];
        $bar = $this->output->createProgressBar(count($tulisan));

        foreach ($tulisan as $item) {
            $wp = $item->children(self::NS_WP);
            $slug = Str::slug((string) $wp->post_name) ?: Str::slug((string) $item->title);
            $ada = Artikel::query()->where('slug', $slug)->first();

            if ($ada && ! $this->option('perbarui')) {
                $hitung['dilewati']++;
                $bar->advance();

                continue;
            }

            try {
                $meta = $this->meta($wp);
                $isi = HtmlWordpress::bersihkan(
                    (string) $item->children('http://purl.org/rss/1.0/modules/content/')->encoded,
                    fn (string $src): ?string => $this->unduhGambarIsi($src, $hostLama),
                    fn (string $href): ?string => $this->tautanBaru($href, $hostLama, $slugLama),
                );

                $artikel = $ada ?? new Artikel;
                $artikel->fill([
                    'judul' => Str::limit($this->teks((string) $item->title), 250, ''),
                    'slug' => $slug,
                    'kategori' => $this->kategori($item),
                    'ringkasan' => Str::limit($this->teks((string) $item->children('http://wordpress.org/export/1.2/excerpt/')->encoded), 297) ?: null,
                    'isi' => $isi !== '' ? $isi : '<p></p>',
                    'terbit_pada' => (string) $wp->status === 'publish' ? Carbon::parse((string) $wp->post_date, WaktuLokal::ZONA)->utc() : null,
                    'meta_deskripsi' => Str::limit($this->teks($meta['_yoast_wpseo_metadesc'] ?? ''), 170, '') ?: null,
                    'kata_kunci' => Str::limit($this->teks($meta['_yoast_wpseo_focuskw'] ?? ''), 100, '') ?: null,
                    'penulis_nama' => $penulis[(string) $item->children('http://purl.org/dc/elements/1.1/')->creator] ?? null,
                ]);

                $idSampul = $meta['_thumbnail_id'] ?? null;
                if ($idSampul && isset($lampiran[$idSampul]) && ! $this->option('tanpa-gambar')) {
                    $sampul = $this->unduh($lampiran[$idSampul], 'artikel/asli', 'wp-'.$idSampul);
                    if ($sampul !== null) {
                        $artikel->berkas_sampul = $sampul;
                    }
                }

                $artikel->save();
                $ada ? $hitung['diperbarui']++ : $hitung['baru']++;
            } catch (Throwable $e) {
                $this->gagal[] = "{$slug}: {$e->getMessage()}";
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);
        $this->info("Selesai. Baru: {$hitung['baru']}, diperbarui: {$hitung['diperbarui']}, dilewati (sudah ada): {$hitung['dilewati']}.");

        if ($this->gagal !== []) {
            $this->warn('Perlu dicek manual ('.count($this->gagal).'):');
            foreach ($this->gagal as $baris) {
                $this->line(" - {$baris}");
            }
        }

        return self::SUCCESS;
    }

    /**
     * @return array<string, string> login → nama tampilan
     */
    private function petaPenulis(SimpleXMLElement $kanal): array
    {
        $peta = [];
        foreach ($kanal->children(self::NS_WP)->author as $penulis) {
            $peta[(string) $penulis->author_login] = $this->teks((string) $penulis->author_display_name) ?: (string) $penulis->author_login;
        }

        return $peta;
    }

    /**
     * @return array<string, string> ID lampiran → URL file
     */
    private function petaLampiran(SimpleXMLElement $kanal): array
    {
        $peta = [];
        foreach ($kanal->item as $item) {
            $wp = $item->children(self::NS_WP);
            if ((string) $wp->post_type === 'attachment') {
                $peta[(string) $wp->post_id] = (string) $wp->attachment_url;
            }
        }

        return $peta;
    }

    /**
     * Tulisan (post) yang terbit atau draf, urut dari yang terlama.
     *
     * @return list<SimpleXMLElement>
     */
    private function daftarTulisan(SimpleXMLElement $kanal): array
    {
        $daftar = [];
        foreach ($kanal->item as $item) {
            $wp = $item->children(self::NS_WP);
            if ((string) $wp->post_type === 'post' && in_array((string) $wp->status, ['publish', 'draft'], true)) {
                $daftar[] = $item;
            }
        }

        usort($daftar, fn (SimpleXMLElement $a, SimpleXMLElement $b): int => strcmp((string) $a->children(self::NS_WP)->post_date, (string) $b->children(self::NS_WP)->post_date));

        return $daftar;
    }

    /**
     * @return array<string, string>
     */
    private function meta(SimpleXMLElement $wp): array
    {
        $meta = [];
        foreach ($wp->postmeta as $baris) {
            $meta[(string) $baris->meta_key] = (string) $baris->meta_value;
        }

        return $meta;
    }

    private function kategori(SimpleXMLElement $item): ?string
    {
        foreach ($item->category as $kategori) {
            $nama = $this->teks((string) $kategori);
            if ((string) $kategori['domain'] === 'category' && $nama !== '' && $nama !== 'Uncategorized') {
                return Str::limit($nama, 60, '');
            }
        }

        return null;
    }

    private function teks(string $nilai): string
    {
        return trim(html_entity_decode(strip_tags($nilai), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    /**
     * Tautan ke artikel lain di situs lama diarahkan ke /artikel/{slug}.
     *
     * @param  list<string>  $slugLama
     */
    private function tautanBaru(string $href, string $hostLama, array $slugLama): ?string
    {
        $bagian = parse_url($href);
        $host = Str::after($bagian['host'] ?? '', 'www.');

        if ($host !== Str::after($hostLama, 'www.')) {
            return null;
        }

        $slug = trim($bagian['path'] ?? '', '/');

        return in_array($slug, $slugLama, true) ? '/artikel/'.$slug.(isset($bagian['fragment']) ? '#'.$bagian['fragment'] : '') : null;
    }

    private function unduhGambarIsi(string $src, string $hostLama): ?string
    {
        if ($this->option('tanpa-gambar') || ! str_contains($src, $hostLama)) {
            return $src;
        }

        if (! array_key_exists($src, $this->gambarTerunduh)) {
            $path = $this->unduh($src, 'artikel/lampiran', 'wp-'.substr(md5($src), 0, 12));
            // Path relatif, supaya tetap benar bila domain situs berganti.
            $this->gambarTerunduh[$src] = $path ? '/storage/'.$path : $src;
        }

        return $this->gambarTerunduh[$src];
    }

    /**
     * Unduh file ke disk public. Mengembalikan path di disk, atau null bila gagal.
     */
    private function unduh(string $url, string $folder, string $nama): ?string
    {
        $ekstensi = strtolower(pathinfo((string) parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION)) ?: 'jpg';
        if (! in_array($ekstensi, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            $this->gagal[] = "gambar dilewati (bukan gambar): {$url}";

            return null;
        }

        $path = "{$folder}/{$nama}.{$ekstensi}";
        if (Storage::disk('public')->exists($path)) {
            return $path;
        }

        try {
            $respons = Http::timeout(30)->retry(2, 500, throw: false)->get($url);
        } catch (Throwable $e) {
            $this->gagal[] = "gambar gagal diunduh: {$url} ({$e->getMessage()})";

            return null;
        }

        if (! $respons->successful() || ! str_starts_with((string) $respons->header('Content-Type'), 'image/')) {
            $this->gagal[] = "gambar gagal diunduh ({$respons->status()}): {$url}";

            return null;
        }

        Storage::disk('public')->put($path, $respons->body());

        if (@getimagesize(Storage::disk('public')->path($path)) === false) {
            Storage::disk('public')->delete($path);
            $this->gagal[] = "file rusak/bukan gambar: {$url}";

            return null;
        }

        return $path;
    }
}
