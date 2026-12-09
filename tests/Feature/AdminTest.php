<?php

namespace Tests\Feature;

use App\Filament\Pages\PengaturanSitus;
use App\Filament\Resources\Artikels\Pages\CreateArtikel;
use App\Models\Artikel;
use App\Models\Galeri;
use App\Models\Pendaftaran;
use App\Models\Pengaturan;
use App\Models\User;
use Filament\Forms\Components\RichEditor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    /**
     * @return array<string, array{string}>
     */
    public static function halamanAdminProvider(): array
    {
        return collect(['', '/pendaftar', '/artikel', '/artikel/create', '/halaman', '/halaman/create', '/pengaturan-situs', '/cabang', '/program', '/jalur-masuk', '/faq', '/galeri', '/kategori-galeri', '/testimoni', '/video', '/alumni'])
            ->mapWithKeys(fn (string $path) => ['admin'.$path => ['/admin'.$path]])
            ->all();
    }

    public function test_tamu_diarahkan_ke_halaman_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk();
    }

    #[DataProvider('halamanAdminProvider')]
    public function test_admin_bisa_membuka_semua_menu(string $url): void
    {
        $this->actingAs(User::factory()->create())->get($url)->assertOk();
    }

    public function test_pengaturan_situs_tersimpan_dan_tampil_di_beranda(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(PengaturanSitus::class)
            ->fillForm(['hero.judul_sorot' => 'FSRD & Arsitektur', 'jam_layanan' => 'Setiap hari, 09.00 – 18.00'])
            ->call('simpan')
            ->assertHasNoFormErrors();

        $this->assertSame('FSRD & Arsitektur', Pengaturan::ambil('hero.judul_sorot'));
        $this->get('/')->assertSee('FSRD &amp; Arsitektur', false)->assertSee('Setiap hari, 09.00 – 18.00');
    }

    public function test_teks_karya_siswa_dan_panduan_gratis_bisa_diedit(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(PengaturanSitus::class)
            ->assertSet('data.karya_beranda.judul_sorot', 'portofolio')
            ->fillForm([
                'karya_beranda.judul_awal' => 'Karya terbaik',
                'karya_beranda.judul_sorot' => 'siswa kami',
                'karya_beranda.keterangan_tebal' => 'Gambar Komposisi',
                'karya_beranda.tombol' => '',
                'panduan_beranda.label' => 'Artikel pilihan',
                'panduan_beranda.deskripsi' => 'Bacaan wajib sebelum seleksi.',
            ])
            ->call('simpan')
            ->assertHasNoFormErrors();

        $this->get('/')
            ->assertSee('Karya terbaik <span class="sorot">siswa kami</span>.', false)
            ->assertSee('Gambar Komposisi')
            ->assertDontSee('Lihat galeri')
            ->assertSee('Artikel pilihan')
            ->assertSee('Bacaan wajib sebelum seleksi.');
    }

    public function test_teks_karya_siswa_dan_panduan_memakai_bawaan_bila_belum_diatur(): void
    {
        Pengaturan::query()->whereIn('kunci', ['karya_beranda', 'panduan_beranda'])->delete();

        $this->get('/')
            ->assertSee('Dari coretan pertama sampai <span class="sorot">portofolio</span>.', false)
            ->assertSee('Biar nggak salah langkah menuju <span class="sorot">FSRD &amp; Arsitektur</span>.', false)
            ->assertSee('Lihat galeri');
    }

    public function test_teks_testimoni_beranda_bisa_diubah_dan_tombol_disembunyikan(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(PengaturanSitus::class)
            ->assertSet('data.testimoni_beranda.judul_sorot', 'kampus impian')
            ->fillForm([
                'testimoni_beranda.label' => 'Cerita alumni',
                'testimoni_beranda.judul_awal' => 'Mereka berhasil masuk',
                'testimoni_beranda.judul_sorot' => 'FSRD ITB',
                'testimoni_beranda.judul_akhir' => '!',
                'testimoni_beranda.tombol' => '',
            ])
            ->call('simpan')
            ->assertHasNoFormErrors();

        $this->get('/')
            ->assertSee('Cerita alumni')
            ->assertSee('Mereka berhasil masuk <span class="sorot">FSRD ITB</span>!', false)
            ->assertDontSee('Semua testimoni');
    }

    public function test_teks_dan_foto_trial_class_bisa_diubah_lalu_dihapus(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());

        Livewire::test(PengaturanSitus::class)
            ->assertSet('data.cta_trial.tombol', 'Daftar Trial Class')
            ->fillForm([
                'cta_trial.judul' => 'Gratis coba kelas minggu ini.',
                'cta_trial.tombol' => 'Ambil kursi trial',
                'cta_trial.alt' => 'Siswa menggambar di kelas trial',
            ])
            ->set('data.cta_trial.berkas', UploadedFile::fake()->image('trial.jpg', 1600, 1200))
            ->call('simpan')
            ->assertHasNoFormErrors();

        $trial = Pengaturan::ambil('cta_trial');
        $this->assertStringStartsWith('storage/situs/', $trial['gambar']);
        $this->assertArrayNotHasKey('hapus_gambar', $trial);

        $this->get('/faq')
            ->assertSee('Gratis coba kelas minggu ini.')
            ->assertSee('Ambil kursi trial')
            ->assertSee($trial['gambar'].'-800.webp', false)
            ->assertSee('Siswa menggambar di kelas trial');

        Livewire::test(PengaturanSitus::class)
            ->fillForm(['cta_trial.hapus_gambar' => true])
            ->call('simpan')
            ->assertHasNoFormErrors();

        $this->assertNull(Pengaturan::ambil('cta_trial.gambar'));
        $this->get('/faq')->assertDontSee($trial['gambar'].'-800.webp', false)->assertSee('Ambil kursi trial');
    }

    public function test_pita_trial_class_memakai_teks_bawaan_bila_belum_diatur(): void
    {
        Pengaturan::query()->where('kunci', 'cta_trial')->delete();

        $this->get('/faq')
            ->assertSee('Coba dulu di trial class akhir pekan ini.')
            ->assertSee('Daftar Trial Class');
    }

    public function test_foto_gedung_bisa_diganti_dari_pengaturan(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());

        Livewire::test(PengaturanSitus::class)
            ->set('data.sejarah.berkas', UploadedFile::fake()->image('baru.jpg', 1600, 1200))
            ->set('data.alasan.judul_sorot', 'pengajar berpengalaman')
            ->call('simpan')
            ->assertHasNoFormErrors();

        $sejarah = Pengaturan::ambil('sejarah');

        $this->assertStringStartsWith('storage/situs/', $sejarah['gambar']);
        $this->assertArrayNotHasKey('berkas', $sejarah);
        Storage::disk('public')->assertExists(str($sejarah['gambar'])->after('storage/').'-800.webp');

        $this->get('/')->assertSee($sejarah['gambar'].'-800.webp', false)->assertSee('pengajar berpengalaman');
    }

    public function test_karya_siswa_berketerangan_gambar_narasi(): void
    {
        $karya = Galeri::query()->where('kategori', 'karya')->firstOrFail();

        $this->get(route('galeri'))
            ->assertOk()
            ->assertSee('Gambar Narasi (Suasana)')
            ->assertSee('Gambar Narasi (Gambar Suasana):')
            ->assertDontSee('<figcaption class="mt-2 text-sm font-semibold text-putih">'.e($karya->judul).'</figcaption>', false)
            ->assertDontSee('bercerita');

        $this->get('/')->assertSee('Gambar Narasi (Gambar Suasana)')->assertDontSee('gambar bercerita');
    }

    public function test_kartu_alasan_memakai_foto_bawaan_atau_foto_unggahan(): void
    {
        Storage::fake('public');
        $this->get('/')->assertSee('images/kelas-papan-figur-800.webp', false);

        $this->actingAs(User::factory()->create());
        $komponen = Livewire::test(PengaturanSitus::class);
        $kunciPertama = array_key_first($komponen->get('data.alasan.item'));

        $komponen
            ->set("data.alasan.item.{$kunciPertama}.berkas", UploadedFile::fake()->image('kartu.jpg', 1200, 900))
            ->set("data.alasan.item.{$kunciPertama}.alt", 'Siswa belajar silabus')
            ->call('simpan')
            ->assertHasNoFormErrors();

        $kartu = Pengaturan::ambil('alasan.item')[0];
        $this->assertStringStartsWith('storage/situs/', $kartu['gambar']);
        $this->assertArrayNotHasKey('berkas', $kartu);

        $this->get('/')
            ->assertSee($kartu['gambar'].'-800.webp', false)
            ->assertSee('alt="Siswa belajar silabus"', false)
            ->assertDontSee('images/kelas-papan-figur-800.webp', false);
    }

    public function test_editor_artikel_bisa_menyisipkan_gambar(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(CreateArtikel::class)
            ->assertFormFieldExists('isi', fn (RichEditor $editor): bool => $editor->hasFileAttachments()
                && $editor->hasResizableImages()
                && $editor->getFileAttachmentsDiskName() === 'public');
    }

    public function test_gambar_sisipan_tampil_di_halaman_artikel(): void
    {
        Storage::fake('public');
        UploadedFile::fake()->image('ilustrasi.jpg', 1200, 800)->storeAs('artikel/lampiran', 'ilustrasi.jpg', 'public');

        $artikel = Artikel::query()->create([
            'judul' => 'Artikel Bergambar',
            'isi' => '<p>Pembuka.</p><p><img src="'.Storage::disk('public')->url('artikel/lampiran/ilustrasi.jpg').'" data-id="artikel/lampiran/ilustrasi.jpg" alt="Contoh sketsa perspektif"></p>',
            'terbit_pada' => now()->subHour(),
        ]);

        $this->get(route('artikel.show', $artikel))
            ->assertOk()
            ->assertSee('artikel/lampiran/ilustrasi.jpg', false)
            ->assertSee('alt="Contoh sketsa perspektif"', false);
    }

    public function test_unggahan_galeri_dibuat_versi_webp(): void
    {
        Storage::fake('public');
        $berkas = UploadedFile::fake()->image('karya.jpg', 2400, 1600)->storeAs('galeri/asli', 'karya-uji.jpg', 'public');

        $galeri = Galeri::query()->create(['kategori' => 'karya', 'judul' => 'Karya Uji', 'alt' => 'Karya uji', 'berkas' => $berkas]);

        $this->assertSame('storage/galeri/karya-uji', $galeri->gambar);
        Storage::disk('public')->assertExists(['galeri/karya-uji-800.webp', 'galeri/karya-uji-1600.webp']);
        $this->assertSame(800, getimagesize(Storage::disk('public')->path('galeri/karya-uji-800.webp'))[0]);
    }

    public function test_status_pendaftar_bisa_diperbarui(): void
    {
        $pendaftaran = Pendaftaran::query()->create([
            'nama' => 'Rani', 'whatsapp' => '081234567890', 'peran' => 'Siswa', 'kelas' => 'XII',
            'minat' => 'Arsitektur', 'cabang' => 'bandung',
        ]);

        $this->assertSame('baru', $pendaftaran->refresh()->status);
        $this->assertSame('https://wa.me/6281234567890', $pendaftaran->whatsappPendaftarUrl());
    }
}
