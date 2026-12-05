<?php

namespace Tests\Feature;

use App\Filament\Pages\PengaturanSitus;
use App\Jobs\KirimLeadKeMeta;
use App\Models\KlikWhatsapp;
use App\Models\Kunjungan;
use App\Models\Pendaftaran;
use App\Models\Pengaturan;
use App\Models\Promo;
use App\Models\User;
use App\Support\Integrasi;
use App\Support\PenjagaForm;
use App\Support\Persetujuan;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class KeamananTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    /**
     * @return array<string, string>
     */
    private function dataDaftar(array $override = []): array
    {
        return ['nama' => 'Rani', 'whatsapp' => '081234567890', 'peran' => 'Siswa', 'kelas' => 'XII', 'minat' => 'Arsitektur', 'cabang' => 'bandung', ...$override];
    }

    public function test_form_daftar_memuat_token_dan_honeypot(): void
    {
        $this->get('/kontak')
            ->assertSee('name="'.PenjagaForm::TOKEN.'"', false)
            ->assertSee('name="'.PenjagaForm::HONEYPOT.'"', false);
    }

    public function test_bot_yang_mengisi_honeypot_ditolak(): void
    {
        $this->kirimDaftar($this->dataDaftar([PenjagaForm::HONEYPOT => 'https://spam.test']))
            ->assertSessionHasErrors(PenjagaForm::HONEYPOT);

        $this->assertDatabaseCount('pendaftaran', 0);
    }

    public function test_form_tanpa_token_terlalu_cepat_atau_token_palsu_ditolak(): void
    {
        $this->post('/daftar', $this->dataDaftar())->assertSessionHasErrors(PenjagaForm::TOKEN);
        $this->post('/daftar', [...$this->dataDaftar(), PenjagaForm::TOKEN => PenjagaForm::token()])->assertSessionHasErrors(PenjagaForm::TOKEN);
        $this->post('/daftar', [...$this->dataDaftar(), PenjagaForm::TOKEN => 'palsu'])->assertSessionHasErrors(PenjagaForm::TOKEN);
        $this->post('/daftar', [...$this->dataDaftar(), PenjagaForm::TOKEN => Crypt::encryptString((string) now()->subDays(2)->timestamp)])
            ->assertSessionHasErrors(PenjagaForm::TOKEN);

        $this->assertDatabaseCount('pendaftaran', 0);
    }

    public function test_lead_capi_hanya_sekali_per_nomor_per_24_jam(): void
    {
        Bus::fake();
        Pengaturan::simpan('integrasi', ['meta_pixel_id' => '123456789012345', 'meta_capi_token' => Integrasi::enkripsi('TOKEN')]);
        $setuju = json_encode(['v' => Persetujuan::versi(), 'analitik' => true, 'pemasaran' => true, 't' => time()]);

        $this->withUnencryptedCookie(Persetujuan::COOKIE, $setuju)->kirimDaftar($this->dataDaftar());
        $this->withUnencryptedCookie(Persetujuan::COOKIE, $setuju)->kirimDaftar($this->dataDaftar(['whatsapp' => '+6281234567890']));
        Bus::assertDispatchedAfterResponseTimes(KirimLeadKeMeta::class, 1);

        // Lewat 24 jam, nomor yang sama boleh dilaporkan lagi.
        Pendaftaran::query()->update(['created_at' => now()->subDays(2)]);
        $this->withUnencryptedCookie(Persetujuan::COOKIE, $setuju)->kirimDaftar($this->dataDaftar());
        Bus::assertDispatchedAfterResponseTimes(KirimLeadKeMeta::class, 2);

        $this->assertDatabaseCount('pendaftaran', 3);
    }

    public function test_header_keamanan_terpasang_di_situs_dan_admin(): void
    {
        foreach (['/', '/admin/login'] as $alamat) {
            $this->get($alamat)
                ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
                ->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
                ->assertHeaderMissing('X-Powered-By');
        }

        $this->get('https://localhost/')->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    public function test_halaman_publik_dibatasi_jumlah_request(): void
    {
        foreach (['beranda', 'program.detail', 'artikel.show', 'kontak'] as $nama) {
            $this->assertContains('throttle:publik', Route::getRoutes()->getByName($nama)->gatherMiddleware(), $nama);
        }
    }

    public function test_admin_tanpa_2fa_diarahkan_ke_aktivasi_2fa(): void
    {
        $this->actingAs(User::factory()->tanpa2fa()->create())
            ->get('/admin')
            ->assertRedirectContains('multi-factor-authentication');

        $this->actingAs(User::factory()->create())->get('/admin')->assertOk();
    }

    public function test_kewajiban_2fa_mengikuti_pengaturan_env(): void
    {
        $this->assertTrue(Filament::getPanel('admin')->isMultiFactorAuthenticationRequired());

        config(['auth.admin_wajib_2fa' => false]);

        $this->assertFalse(Filament::getPanel('admin')->isMultiFactorAuthenticationRequired());
    }

    public function test_rahasia_2fa_tersimpan_terenkripsi(): void
    {
        $user = User::factory()->create();
        $mentah = DB::table('users')->where('id', $user->id)->value('app_authentication_secret');

        $this->assertNotSame('JBSWY3DPEHPK3PXP', $mentah);
        $this->assertSame('JBSWY3DPEHPK3PXP', $user->fresh()->getAppAuthenticationSecret());
    }

    public function test_unggahan_svg_ditolak(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());

        Livewire::test(PengaturanSitus::class)
            ->set('data.sejarah.berkas', UploadedFile::fake()->create('jahat.svg', 2, 'image/svg+xml'))
            ->call('simpan')
            ->assertHasFormErrors(['sejarah.berkas']);
    }

    public function test_statistik_promo_nonaktif_tidak_bertambah(): void
    {
        $promo = Promo::query()->create(['nama_internal' => 'Lama', 'judul' => 'Promo lama', 'aktif' => false]);

        $this->post(route('promo.catat', $promo), ['aksi' => 'klik'])->assertNoContent();

        $this->assertSame(0, $promo->fresh()->jumlah_klik);
    }

    public function test_data_statistik_lebih_dari_25_bulan_dihapus_otomatis(): void
    {
        $lama = ['tanggal' => now()->subMonths(26), 'pengunjung' => 'a', 'created_at' => now()->subMonths(26)];
        $baru = ['tanggal' => now()->subMonth(), 'pengunjung' => 'b', 'created_at' => now()->subMonth()];
        Kunjungan::query()->create([...$lama, 'path' => '/']);
        Kunjungan::query()->create([...$baru, 'path' => '/']);
        KlikWhatsapp::query()->create([...$lama, 'cabang' => 'Bandung', 'halaman' => '/']);

        $this->artisan('model:prune')->assertSuccessful();

        $this->assertSame(['b'], Kunjungan::query()->pluck('pengunjung')->all());
        $this->assertDatabaseCount('klik_whatsapp', 0);
    }
}
