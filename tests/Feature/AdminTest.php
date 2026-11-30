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
        return collect(['', '/pendaftar', '/artikel', '/artikel/create', '/pengaturan-situs', '/cabang', '/program', '/jalur-masuk', '/faq', '/galeri', '/testimoni', '/video', '/alumni'])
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

    public function test_foto_pembuka_bisa_diganti_dari_pengaturan(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());

        $komponen = Livewire::test(PengaturanSitus::class);
        $kunciFoto = array_key_first($komponen->get('data.hero.foto'));

        $komponen
            ->set("data.hero.foto.{$kunciFoto}.berkas", UploadedFile::fake()->image('baru.jpg', 1200, 1600))
            ->set('data.alasan.judul_sorot', 'pengajar berpengalaman')
            ->call('simpan')
            ->assertHasNoFormErrors();

        $fotoPertama = Pengaturan::ambil('hero.foto')[0];

        $this->assertStringStartsWith('storage/situs/', $fotoPertama['gambar']);
        $this->assertArrayNotHasKey('berkas', $fotoPertama);
        Storage::disk('public')->assertExists(str($fotoPertama['gambar'])->after('storage/').'-800.webp');
        $this->assertSame('images/gedung-villa-merah', Pengaturan::ambil('sejarah.gambar'));

        $this->get('/')->assertSee($fotoPertama['gambar'].'-800.webp', false)->assertSee('pengajar berpengalaman');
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
