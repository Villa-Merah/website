<?php

namespace Tests\Feature;

use App\Filament\Pages\IntegrasiSeo;
use App\Models\Pengaturan;
use App\Models\PersetujuanCookie;
use App\Models\User;
use App\Support\Integrasi;
use App\Support\Persetujuan;
use App\Support\WaktuLokal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class CookieTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function persetujuan(bool $analitik, bool $pemasaran, string $versi = '1'): string
    {
        return json_encode(['v' => $versi, 'analitik' => $analitik, 'pemasaran' => $pemasaran]);
    }

    private function dataDaftar(): array
    {
        return ['nama' => 'Rani', 'whatsapp' => '081234567890', 'peran' => 'Siswa', 'kelas' => 'XII', 'minat' => 'Arsitektur', 'cabang' => 'bandung'];
    }

    public function test_banner_tampil_untuk_pengunjung_baru_dan_tracking_default_ditolak(): void
    {
        Pengaturan::simpan('integrasi', ['meta_pixel_id' => '123456789012345', 'tiktok_pixel_id' => 'C1A2B3C4D5E6F7G8', 'ga4_id' => 'G-AB12CD34EF']);

        $this->get('/')
            ->assertOk()
            ->assertSee('data-cookie-banner', false)
            ->assertDontSee('class="fixed inset-x-0 bottom-0 z-50 p-3 sm:p-4 hidden"', false)
            ->assertSee("analytics_storage: 'denied'", false)
            ->assertSee("ad_storage: 'denied'", false)
            ->assertSee("fbq('consent', 'revoke')", false)
            ->assertSee('ttq.holdConsent();', false)
            ->assertDontSee('ttq.grantConsent();', false)
            ->assertSee('Kebijakan Privasi');
    }

    public function test_pilihan_tersimpan_menyembunyikan_banner_dan_memberi_izin(): void
    {
        Pengaturan::simpan('integrasi', ['meta_pixel_id' => '123456789012345', 'tiktok_pixel_id' => 'C1A2B3C4D5E6F7G8']);

        $this->withUnencryptedCookie('vm_consent', $this->persetujuan(true, true))
            ->get('/')
            ->assertSee('class="fixed inset-x-0 bottom-0 z-50 p-3 sm:p-4 hidden"', false)
            ->assertSee("analytics_storage: 'granted'", false)
            ->assertSee("fbq('consent', 'grant')", false)
            ->assertSee('ttq.grantConsent();', false);
    }

    public function test_versi_kebijakan_baru_meminta_pilih_ulang(): void
    {
        Pengaturan::simpan('cookie', [...Pengaturan::ambil('cookie'), 'versi' => '2']);

        $this->withUnencryptedCookie('vm_consent', $this->persetujuan(true, true, '1'))
            ->get('/')
            ->assertDontSee('class="fixed inset-x-0 bottom-0 z-50 p-3 sm:p-4 hidden"', false)
            ->assertSee("ad_storage: 'denied'", false);
    }

    public function test_capi_tidak_dikirim_tanpa_persetujuan_pemasaran(): void
    {
        Http::fake();
        Pengaturan::simpan('integrasi', ['meta_pixel_id' => '123456789012345', 'meta_capi_token' => Integrasi::enkripsi('TOKEN')]);

        $this->kirimDaftar($this->dataDaftar());
        $this->withUnencryptedCookie('vm_consent', $this->persetujuan(true, false))->kirimDaftar($this->dataDaftar());

        Http::assertNothingSent();
    }

    public function test_banner_dimatikan_berarti_tracking_langsung_aktif(): void
    {
        Http::fake();
        Pengaturan::simpan('cookie', [...Pengaturan::ambil('cookie'), 'aktif' => false]);
        Pengaturan::simpan('integrasi', ['meta_pixel_id' => '123456789012345', 'meta_capi_token' => Integrasi::enkripsi('TOKEN')]);

        $this->get('/')->assertDontSee('data-cookie-banner', false)->assertSee("fbq('consent', 'grant')", false);
        $this->kirimDaftar($this->dataDaftar());

        Http::assertSent(fn ($request): bool => $request['data'][0]['event_name'] === 'Lead');
        Http::assertSent(fn ($request): bool => $request['data'][0]['event_name'] === 'PageView');
    }

    public function test_pilihan_pengunjung_dicatat_sebagai_bukti(): void
    {
        $this->postJson('/persetujuan-cookie', ['analitik' => true, 'pemasaran' => false])->assertNoContent();
        $this->postJson('/persetujuan-cookie', ['analitik' => 'ya'])->assertUnprocessable();

        $catatan = PersetujuanCookie::sole();
        $this->assertTrue($catatan->analitik);
        $this->assertFalse($catatan->pemasaran);
        $this->assertSame(Persetujuan::versi(), $catatan->versi);
        $this->assertSame(64, strlen($catatan->pengunjung));
    }

    public function test_halaman_kebijakan_privasi_dan_admin_bisa_mengubahnya(): void
    {
        $this->get('/kebijakan-privasi')->assertOk()->assertSee('UU PDP')->assertSee('data-buka-cookie', false);

        $this->actingAs(User::factory()->create());

        Livewire::test(IntegrasiSeo::class)
            ->fillForm([
                'cookie.judul' => 'Izinkan cookie?',
                'cookie.minta_ulang' => true,
                'privasi.isi' => '<p>Kebijakan versi baru.</p>',
            ])
            ->call('simpan')
            ->assertHasNoFormErrors();

        $this->assertSame('2', Persetujuan::versi());
        $this->assertSame(WaktuLokal::hariIni()->toDateString(), Pengaturan::ambil('privasi.diperbarui'));
        $this->get('/kebijakan-privasi')->assertSee('Kebijakan versi baru.');
        $this->get('/')->assertSee('Izinkan cookie?');
    }
}
