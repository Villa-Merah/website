<?php

namespace App\Console\Commands;

use App\Models\Artikel;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

#[Signature('artikel:kompres-gambar
    {--lebar=1200 : Lebar maksimal gambar isi (px)}
    {--kualitas=80 : Kualitas WebP (0-100)}
    {--hapus-asli-sampul : Hapus file asli sampul hasil impor yang sudah punya versi WebP}')]
#[Description('Ubah gambar JPG/PNG di isi artikel menjadi WebP yang lebih kecil, lalu perbarui isi artikel.')]
class KompresGambarArtikel extends Command
{
    public function handle(): int
    {
        if (ini_get('memory_limit') !== '-1') {
            ini_set('memory_limit', '512M');
        }

        $disk = Storage::disk('public');
        $lebar = max(320, (int) $this->option('lebar'));
        $kualitas = min(100, max(10, (int) $this->option('kualitas')));

        /** @var array<string, ?string> $peta path lama → path WebP (null = gagal) */
        $peta = [];
        $hemat = 0;
        $artikelDiubah = 0;

        $artikelBergambar = Artikel::query()->where('isi', 'like', '%/storage/artikel/lampiran/%')->get();
        $bar = $this->output->createProgressBar($artikelBergambar->count());

        foreach ($artikelBergambar as $artikel) {
            $isi = preg_replace_callback(
                '#/storage/(artikel/lampiran/[^"\'\s>]+\.(?:png|jpe?g))#i',
                function (array $cocok) use (&$peta, &$hemat, $lebar, $kualitas): string {
                    $lama = $cocok[1];

                    if (! array_key_exists($lama, $peta)) {
                        $peta[$lama] = $this->keWebp($lama, $lebar, $kualitas, $hemat);
                    }

                    return $peta[$lama] ? '/storage/'.$peta[$lama] : $cocok[0];
                },
                $artikel->isi,
            );

            if ($isi !== $artikel->isi) {
                // Tanpa event model: isi saja yang berubah, skor dan sampul tidak perlu dihitung ulang.
                Artikel::query()->whereKey($artikel->getKey())->update(['isi' => $isi]);
                $artikelDiubah++;
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);

        // File lama dihapus setelah semua artikel diperbarui, supaya tidak ada gambar yang putus.
        foreach (array_filter($peta) as $lama => $baru) {
            $disk->delete($lama);
        }

        $gagal = array_keys(array_filter($peta, fn (?string $baru): bool => $baru === null));
        $this->info(sprintf('%d gambar diubah ke WebP di %d artikel, hemat %s.', count(array_filter($peta)), $artikelDiubah, $this->ukuran($hemat)));

        if ($this->option('hapus-asli-sampul')) {
            $this->hapusAsliSampul();
        }

        foreach ($gagal as $path) {
            $this->warn("Gagal diubah (dibiarkan): {$path}");
        }

        return self::SUCCESS;
    }

    private function keWebp(string $path, int $lebar, int $kualitas, int &$hemat): ?string
    {
        $disk = Storage::disk('public');

        if (! $disk->exists($path)) {
            return null;
        }

        $tujuan = Str::beforeLast($path, '.').'.webp';

        try {
            $gambar = imagecreatefromstring((string) $disk->get($path));
            if ($gambar === false) {
                return null;
            }

            imagepalettetotruecolor($gambar);
            imagealphablending($gambar, false);
            imagesavealpha($gambar, true);

            $asliLebar = imagesx($gambar);
            if ($asliLebar > $lebar) {
                $hasil = imagescale($gambar, $lebar, -1, IMG_BICUBIC);
                imagealphablending($hasil, false);
                imagesavealpha($hasil, true);
                $gambar = $hasil;
            }

            imagewebp($gambar, $disk->path($tujuan), $kualitas);
            unset($gambar);
        } catch (Throwable) {
            return null;
        }

        $hemat += $disk->size($path) - $disk->size($tujuan);

        return $tujuan;
    }

    /**
     * File asli sampul hasil impor (artikel/asli/wp-*) tidak dipakai lagi setelah versi WebP 800/1600 dibuat.
     */
    private function hapusAsliSampul(): void
    {
        $disk = Storage::disk('public');
        $total = 0;
        $jumlah = 0;

        Artikel::query()->where('berkas_sampul', 'like', 'artikel/asli/wp-%')->whereNotNull('sampul')->each(function (Artikel $artikel) use ($disk, &$total, &$jumlah): void {
            $varian = Str::after($artikel->sampul, 'storage/').'-800.webp';

            if (! $disk->exists($varian)) {
                return;
            }

            if ($disk->exists($artikel->berkas_sampul)) {
                $total += $disk->size($artikel->berkas_sampul);
                $disk->delete($artikel->berkas_sampul);
            }

            Artikel::query()->whereKey($artikel->getKey())->update(['berkas_sampul' => null]);
            $jumlah++;
        });

        $this->info(sprintf('%d file asli sampul dihapus, hemat %s.', $jumlah, $this->ukuran($total)));
    }

    private function ukuran(int $byte): string
    {
        return number_format($byte / 1048576, 1, ',', '.').' MB';
    }
}
