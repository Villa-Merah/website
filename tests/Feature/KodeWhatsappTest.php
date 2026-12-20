<?php

namespace Tests\Feature;

use App\Filament\Resources\Pendaftarans\Pages\ManagePendaftarans;
use App\Models\KlikWhatsapp;
use App\Models\Pendaftaran;
use App\Models\User;
use App\Support\WaktuLokal;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Livewire\Livewire;
use Tests\TestCase;

class KodeWhatsappTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    /**
     * @return array<string, mixed>
     */
    private function lead(array $tambahan = []): array
    {
        return [
            'sumber' => 'whatsapp', 'izin_pemasaran' => false, 'nama' => 'Sekar', 'whatsapp' => '081298765432',
            'peran' => 'Siswa', 'kelas' => 'XII', 'minat' => 'Seni Rupa & Desain', 'cabang' => 'bandung', 'status' => 'dihubungi',
            ...$tambahan,
        ];
    }

    public function test_kode_unik_disimpan_bersama_klik(): void
    {
        $this->post('/whatsapp/klik', ['nomor' => '6285720070066', 'halaman' => '/program', 'sumber' => 'instagram / iklan-trial', 'kode' => 'VM-7K3QP'])
            ->assertNoContent();

        $this->assertSame('VM-7K3QP', KlikWhatsapp::query()->sole()->kode);
    }

    public function test_kode_dengan_format_salah_ditolak(): void
    {
        $this->post('/whatsapp/klik', ['nomor' => '6285720070066', 'kode' => 'VM-0O1I0'])->assertSessionHasErrors('kode');

        $this->assertSame(0, KlikWhatsapp::query()->count());
    }

    public function test_kode_dirapikan(): void
    {
        $this->assertSame('VM-7K3QP', KlikWhatsapp::rapikanKode(' vm 7k3qp '));
        $this->assertSame('VM-7K3QP', KlikWhatsapp::rapikanKode('7K3QP'));
        $this->assertNull(KlikWhatsapp::rapikanKode(''));
    }

    public function test_admin_mencocokkan_lead_dengan_asal_klik_lewat_kode(): void
    {
        Bus::fake();
        KlikWhatsapp::query()->create([
            'kode' => 'VM-7K3QP', 'tanggal' => WaktuLokal::hariIni(), 'cabang' => 'Bandung (Pusat)', 'halaman' => '/program/gold',
            'sumber' => 'instagram / iklan-trial', 'pengunjung' => str_repeat('a', 64), 'created_at' => now(),
        ]);
        $this->actingAs(User::factory()->create());

        Livewire::test(ManagePendaftarans::class)
            ->callAction(TestAction::make('create'), data: $this->lead(['kode_wa' => 'vm 7k3qp']))
            ->assertHasNoActionErrors();

        $lead = Pendaftaran::query()->where('nama', 'Sekar')->sole();
        $this->assertSame('VM-7K3QP', $lead->kode_wa);
        $this->assertSame('/program/gold', $lead->klikWhatsapp->halaman);
        $this->assertStringContainsString('sumber: instagram / iklan-trial', $lead->klikWhatsapp->ringkasan());
    }

    public function test_kode_lead_dengan_format_salah_ditolak(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(ManagePendaftarans::class)
            ->callAction(TestAction::make('create'), data: $this->lead(['kode_wa' => 'VM-12']))
            ->assertHasActionErrors(['kode_wa']);
    }
}
