<?php

namespace Tests\Feature;

use App\Filament\Resources\Pendaftarans\Pages\ManagePendaftarans;
use App\Jobs\KirimPendaftaranKeMeta;
use App\Models\Pendaftaran;
use App\Models\Pengaturan;
use App\Models\User;
use App\Support\Integrasi;
use App\Support\Persetujuan;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class LeadManualCapiTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();

        Pengaturan::simpan('integrasi', ['meta_pixel_id' => '123456789012345', 'meta_capi_token' => Integrasi::enkripsi('EAA'.str_repeat('x', 60))]);
    }

    /**
     * @param  array<string, mixed>  $tambahan
     */
    private function lead(array $tambahan = []): Pendaftaran
    {
        return Pendaftaran::query()->create([
            'nama' => 'Rani Putri', 'whatsapp' => '081234567890', 'peran' => 'Siswa', 'kelas' => 'XII',
            'minat' => 'Arsitektur', 'cabang' => 'bandung', 'sumber' => 'whatsapp', 'izin_pemasaran' => true,
            ...$tambahan,
        ]);
    }

    public function test_admin_bisa_menambah_lead_dari_whatsapp(): void
    {
        Bus::fake();
        $this->actingAs(User::factory()->create());

        Livewire::test(ManagePendaftarans::class)
            ->callAction(TestAction::make('create'), data: [
                'sumber' => 'whatsapp', 'izin_pemasaran' => false, 'nama' => 'Bima', 'whatsapp' => '081298765432',
                'peran' => 'Orang tua', 'kelas' => 'XI', 'minat' => 'Seni Rupa & Desain', 'cabang' => 'bandung', 'status' => 'dihubungi',
            ])
            ->assertHasNoActionErrors();

        $lead = Pendaftaran::query()->where('nama', 'Bima')->sole();
        $this->assertSame('whatsapp', $lead->sumber);
        $this->assertFalse($lead->izin_pemasaran);
    }

    public function test_status_mendaftar_mengirim_capi_sekali_bila_ada_izin(): void
    {
        Bus::fake();
        $lead = $this->lead(['status' => 'trial']);
        Bus::assertNotDispatched(KirimPendaftaranKeMeta::class);

        $lead->update(['status' => 'daftar']);
        Bus::assertDispatched(KirimPendaftaranKeMeta::class, function (KirimPendaftaranKeMeta $job): bool {
            $payload = $job->payload();

            return $payload['event_name'] === 'CompleteRegistration'
                && $payload['action_source'] === 'chat'
                && $payload['event_id'] === 'daftar-'.$job->pendaftaran->id
                && $payload['user_data']['ph'] === [hash('sha256', '6281234567890')];
        });

        // Menyimpan ulang tanpa perubahan status tidak mengirim lagi.
        Bus::fake();
        $lead->update(['catatan_admin' => 'Sudah bayar']);
        Bus::assertNotDispatched(KirimPendaftaranKeMeta::class);
    }

    public function test_tanpa_izin_tidak_dikirim_dan_job_mencatat_waktu_terkirim(): void
    {
        Bus::fake();
        $this->lead(['izin_pemasaran' => false])->update(['status' => 'daftar']);
        Bus::assertNotDispatched(KirimPendaftaranKeMeta::class);

        Http::fake(['graph.facebook.com/*' => Http::response(['events_received' => 1])]);
        $lead = $this->lead(['nama' => 'Sari']);
        (new KirimPendaftaranKeMeta($lead))->handle();

        $this->assertNotNull($lead->fresh()->capi_daftar_dikirim_pada);
        Http::assertSentCount(1);

        // Job kedua untuk lead yang sama tidak mengirim ulang.
        (new KirimPendaftaranKeMeta($lead->fresh()))->handle();
        Http::assertSentCount(1);
    }

    public function test_form_website_menyimpan_sumber_dan_izin_dari_cookie(): void
    {
        $data = ['nama' => 'Dewi', 'whatsapp' => '081234567890', 'peran' => 'Siswa', 'kelas' => 'XII', 'minat' => 'Arsitektur', 'cabang' => 'bandung'];
        $setuju = json_encode(['v' => Persetujuan::versi(), 'analitik' => true, 'pemasaran' => true, 't' => time()]);

        $this->post('/daftar', $data);
        $this->withUnencryptedCookie(Persetujuan::COOKIE, $setuju)->post('/daftar', [...$data, 'nama' => 'Eka']);

        $this->assertFalse(Pendaftaran::query()->where('nama', 'Dewi')->value('izin_pemasaran'));
        $this->assertTrue(Pendaftaran::query()->where('nama', 'Eka')->value('izin_pemasaran'));
        $this->assertSame(['form'], Pendaftaran::query()->whereIn('nama', ['Dewi', 'Eka'])->distinct()->pluck('sumber')->all());
    }
}
