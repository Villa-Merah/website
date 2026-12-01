<?php

namespace Tests\Feature;

use App\Filament\Widgets\KlikWhatsappTeratas;
use App\Filament\Widgets\RingkasanPengunjung;
use App\Jobs\KirimKontakKeMeta;
use App\Models\KlikWhatsapp;
use App\Models\Pengaturan;
use App\Models\User;
use App\Support\Integrasi;
use App\Support\Persetujuan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Livewire\Livewire;
use Tests\TestCase;

class KlikWhatsappTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    /**
     * @return array<string, string>
     */
    private function data(array $tambahan = []): array
    {
        return [...['nomor' => '6285720070066', 'halaman' => '/program', 'sumber' => 'instagram.com', 'event_id' => 'wa-abc12345'], ...$tambahan];
    }

    private function cookieSetuju(bool $pemasaran): string
    {
        return json_encode(['v' => Persetujuan::versi(), 'analitik' => true, 'pemasaran' => $pemasaran, 't' => time()]);
    }

    public function test_klik_whatsapp_dicatat_dengan_cabang_dan_sumber(): void
    {
        $this->post('/whatsapp/klik', $this->data())->assertNoContent();

        $klik = KlikWhatsapp::query()->sole();
        $this->assertSame('Bandung (Pusat)', $klik->cabang);
        $this->assertSame('/program', $klik->halaman);
        $this->assertSame('instagram.com', $klik->sumber);
        $this->assertSame(64, strlen($klik->pengunjung));

        $this->post('/whatsapp/klik', $this->data(['nomor' => '6281234567890', 'sumber' => '']))->assertNoContent();
        $this->assertSame('Nomor lain', KlikWhatsapp::query()->latest('id')->value('cabang'));
    }

    public function test_admin_bot_dan_data_tidak_valid_tidak_dicatat(): void
    {
        $this->actingAs(User::factory()->create())->post('/whatsapp/klik', $this->data())->assertNoContent();
        auth()->logout();
        $this->withHeader('User-Agent', 'Googlebot/2.1')->post('/whatsapp/klik', $this->data())->assertNoContent();
        $this->post('/whatsapp/klik', $this->data(['nomor' => 'bukan-nomor']))->assertSessionHasErrors('nomor');

        $this->assertSame(0, KlikWhatsapp::query()->count());
    }

    public function test_event_contact_ke_capi_hanya_bila_setuju_cookie_pemasaran(): void
    {
        Bus::fake();
        Pengaturan::simpan('integrasi', ['meta_pixel_id' => '123456789012345', 'meta_capi_token' => Integrasi::enkripsi('EAA'.str_repeat('x', 60))]);

        $this->withUnencryptedCookie(Persetujuan::COOKIE, $this->cookieSetuju(false))->post('/whatsapp/klik', $this->data());
        Bus::assertNotDispatched(KirimKontakKeMeta::class);

        $this->withUnencryptedCookie(Persetujuan::COOKIE, $this->cookieSetuju(true))->post('/whatsapp/klik', $this->data());
        Bus::assertDispatched(KirimKontakKeMeta::class, fn (KirimKontakKeMeta $job): bool => $job->eventId === 'wa-abc12345'
            && $job->payload()['event_name'] === 'Contact'
            && $job->payload()['custom_data']['content_category'] === 'Bandung (Pusat)'
            && ! isset($job->payload()['user_data']['ph']));

        $this->assertSame(2, KlikWhatsapp::query()->count());
    }

    public function test_dashboard_menampilkan_klik_dan_konversi_whatsapp(): void
    {
        $this->post('/whatsapp/klik', $this->data());
        $this->actingAs(User::factory()->create());

        Livewire::test(RingkasanPengunjung::class, ['pageFilters' => ['periode' => '7']])
            ->assertSee('Klik WhatsApp')
            ->assertSee('Konversi WA')
            ->assertSee('Konversi form');

        Livewire::test(KlikWhatsappTeratas::class, ['pageFilters' => ['periode' => '7']])
            ->assertOk()
            ->assertSee('Bandung (Pusat)')
            ->assertSee('instagram.com');
    }

    public function test_halaman_publik_memuat_alamat_pencatat_klik(): void
    {
        $this->get('/')->assertSee('name="url-klik-wa" content="'.route('whatsapp.klik').'"', false);
    }
}
