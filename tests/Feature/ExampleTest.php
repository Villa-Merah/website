<?php

namespace Tests\Feature;

use App\Models\Artikel;
use App\Models\Galeri;
use App\Models\Pengaturan;
use App\Models\Program;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    /**
     * @return array<string, array{string}>
     */
    public static function halamanProvider(): array
    {
        return [
            'beranda' => ['/'],
            'program' => ['/program'],
            'jalur masuk' => ['/jalur-masuk'],
            'galeri' => ['/galeri'],
            'testimoni' => ['/testimoni'],
            'kontak' => ['/kontak'],
            'artikel' => ['/artikel'],
        ];
    }

    #[DataProvider('halamanProvider')]
    public function test_halaman_publik_bisa_dibuka(string $url): void
    {
        $this->get($url)
            ->assertOk()
            ->assertSee('Daftar Trial Class');
    }

    public function test_beranda_menampilkan_data_kelulusan_dan_video_pilihan(): void
    {
        $response = $this->get('/')->assertOk()->assertSee('Data kelulusan');

        foreach (Video::all() as $video) {
            $video->tampil_beranda
                ? $response->assertSee('data-youtube="'.$video->youtube_id.'"', false)
                : $response->assertDontSee('data-youtube="'.$video->youtube_id.'"', false);
        }
    }

    public function test_halaman_testimoni_menampilkan_semua_video_aktif(): void
    {
        Video::query()->first()->update(['aktif' => false]);

        $response = $this->get('/testimoni')->assertOk();

        foreach (Video::all() as $video) {
            $video->aktif
                ? $response->assertSee('data-youtube="'.$video->youtube_id.'"', false)
                : $response->assertDontSee('data-youtube="'.$video->youtube_id.'"', false);
        }
    }

    public function test_hero_beranda_memuat_video_tombol_jeda_dan_whatsapp(): void
    {
        $this->get('/')
            ->assertSee('data-hero-video', false)
            ->assertSee('data-hero-jeda', false)
            ->assertSee('href="https://wa.me/', false)
            ->assertSee('header-transparan', false);

        $this->get('/program')->assertDontSee('header-transparan', false);
    }

    public function test_foto_kegiatan_beranda_tampil_sebagai_slider(): void
    {
        Galeri::query()->where('kategori', 'kegiatan')->update(['tampil_beranda' => true, 'aktif' => true]);
        $jumlah = Galeri::query()->where('kategori', 'kegiatan')->count();

        $html = $this->get('/')->assertOk()->assertSee('data-slider', false)->getContent();

        $this->assertGreaterThan(1, $jumlah);
        $this->assertSame(min($jumlah, 8), substr_count($html, 'data-slide '));
        $this->assertSame(min($jumlah, 8), substr_count($html, 'data-slider-titik'));
    }

    public function test_ukuran_slider_foto_kegiatan_diatur_dari_pengaturan(): void
    {
        Galeri::query()->where('kategori', 'kegiatan')->update(['tampil_beranda' => true, 'aktif' => true]);

        Pengaturan::simpan('alasan', [...Pengaturan::ambil('alasan'), 'slider_rasio' => '4/3', 'slider_rasio_hp' => '1/1', 'slider_fokus' => 'center top']);
        $this->get('/')->assertSee('--rasio-slider: 4/3; --rasio-slider-hp: 1/1; --fokus-slider: center top', false);

        // Nilai di luar daftar pilihan diabaikan (kembali ke bawaan).
        Pengaturan::simpan('alasan', [...Pengaturan::ambil('alasan'), 'slider_rasio' => '1/1;color:red', 'slider_rasio_hp' => null, 'slider_fokus' => 'x']);
        $this->get('/')->assertSee('--rasio-slider: 21/9; --rasio-slider-hp: 16/9; --fokus-slider: center', false)->assertDontSee('color:red', false);
    }

    public function test_halaman_program_menampilkan_tabel_perbandingan_dan_panduan(): void
    {
        Program::query()->where('kode', 'srd-intensif')->update(['label' => 'Populer', 'untuk' => 'Kelas XII', 'biaya' => 'Rp 9.000.000']);

        $this->get('/program')
            ->assertOk()
            ->assertSee('Jalur seleksi')
            ->assertSee('Rp 9.000.000')
            ->assertSee('Hubungi kami')
            ->assertSee('Populer')
            ->assertSee('Mana yang')
            ->assertSee('id="panduan"', false);
    }

    public function test_teks_hero_bisa_diubah_lewat_pengaturan(): void
    {
        Pengaturan::simpan('hero', [...Pengaturan::ambil('hero'), 'judul_sorot' => 'Kampus Seni Impian']);

        $this->get('/')->assertSee('Kampus Seni Impian');
    }

    public function test_section_panduan_beranda_tetap_tampil_saat_belum_ada_artikel(): void
    {
        $this->get('/')
            ->assertSee('Panduan gratis')
            ->assertSee('Baca peta jalur masuk')
            ->assertDontSee('Baca semua panduan');
    }

    public function test_artikel_terbit_tampil_draf_dan_terjadwal_tidak(): void
    {
        $terbit = Artikel::query()->create(['judul' => 'Mengenal SSU ITB', 'isi' => '<p>Isi artikel terbit.</p>', 'terbit_pada' => now()->subDay()]);
        $draf = Artikel::query()->create(['judul' => 'Draf Rahasia', 'isi' => '<p>Belum siap.</p>']);
        $terjadwal = Artikel::query()->create(['judul' => 'Artikel Minggu Depan', 'isi' => '<p>Nanti.</p>', 'terbit_pada' => now()->addWeek()]);

        $this->assertSame('mengenal-ssu-itb', $terbit->slug);

        $this->get('/artikel')->assertOk()->assertSee('Mengenal SSU ITB')->assertDontSee('Draf Rahasia')->assertDontSee('Artikel Minggu Depan');
        $this->get('/')->assertSee('Mengenal SSU ITB');
        $this->get(route('artikel.show', $terbit))->assertOk()->assertSee('Isi artikel terbit.', false);
        $this->get(route('artikel.show', $draf))->assertNotFound();
        $this->get(route('artikel.show', $terjadwal))->assertNotFound();
    }

    public function test_isi_artikel_dibersihkan_dari_script(): void
    {
        $artikel = Artikel::query()->create(['judul' => 'Uji Keamanan', 'isi' => '<p>Aman</p><script>alert(1)</script>', 'terbit_pada' => now()]);

        $this->get(route('artikel.show', $artikel))->assertOk()->assertSee('Aman')->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_sitemap_berisi_halaman_dan_artikel_terbit(): void
    {
        $artikel = Artikel::query()->create(['judul' => 'Tips Portofolio', 'isi' => '<p>Isi</p>', 'terbit_pada' => now()->subHour()]);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml')
            ->assertSee(route('jalur-masuk'), false)
            ->assertSee(route('artikel.show', $artikel), false);
    }
}
