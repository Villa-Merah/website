<?php

namespace Tests\Feature;

use App\Filament\Resources\Pendaftarans\Pages\ManagePendaftarans;
use App\Mail\AksesLms;
use App\Models\Pendaftaran;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class AksesLmsTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function pendaftar(string $status): Pendaftaran
    {
        return Pendaftaran::query()->create([
            'nama' => 'Rani', 'whatsapp' => '081234567890', 'peran' => 'Siswa', 'kelas' => 'XII',
            'minat' => 'Arsitektur', 'cabang' => 'bandung', 'status' => $status,
        ]);
    }

    public function test_admin_mengirim_akses_lms_ke_siswa_terverifikasi(): void
    {
        Mail::fake();
        config(['services.lms.url' => 'https://lms.contoh.test']);
        $this->actingAs(User::factory()->create());
        $siswa = $this->pendaftar('daftar');

        Livewire::test(ManagePendaftarans::class)
            ->callAction(TestAction::make('kirimAksesLms')->table($siswa), data: ['email' => 'rani@contoh.test', 'pesan' => 'Username: rani01'])
            ->assertHasNoActionErrors()
            ->assertNotified('Akses LMS terkirim ke rani@contoh.test');

        Mail::assertSent(AksesLms::class, fn (AksesLms $mail): bool => $mail->hasTo('rani@contoh.test') && $mail->pesan === 'Username: rani01');

        $siswa->refresh();
        $this->assertSame('rani@contoh.test', $siswa->email);
        $this->assertNotNull($siswa->akses_lms_dikirim_pada);

        $html = (new AksesLms($siswa, 'Username: rani01'))->render();
        $this->assertStringContainsString('https://lms.contoh.test', $html);
        $this->assertStringContainsString('Username: rani01', $html);
    }

    public function test_tombol_akses_lms_hanya_untuk_status_mendaftar_dan_email_wajib(): void
    {
        Mail::fake();
        $this->actingAs(User::factory()->create());

        Livewire::test(ManagePendaftarans::class)
            ->assertActionHidden(TestAction::make('kirimAksesLms')->table($this->pendaftar('trial')))
            ->callAction(TestAction::make('kirimAksesLms')->table($this->pendaftar('daftar')), data: ['email' => 'bukan-email', 'pesan' => 'x'])
            ->assertHasActionErrors(['email']);

        Mail::assertNothingSent();
    }

    public function test_form_pendaftaran_menerima_email_opsional(): void
    {
        $data = ['nama' => 'Bima', 'whatsapp' => '081234567890', 'peran' => 'Siswa', 'kelas' => 'XII', 'minat' => 'Arsitektur', 'cabang' => 'bandung'];

        $this->post('/daftar', [...$data, 'email' => 'bima@contoh.test'])->assertSessionHasNoErrors();
        $this->assertSame('bima@contoh.test', Pendaftaran::query()->where('nama', 'Bima')->value('email'));

        $this->post('/daftar', [...$data, 'nama' => 'Tanpa Email'])->assertSessionHasNoErrors();
        $this->post('/daftar', [...$data, 'email' => 'salah'])->assertSessionHasErrors('email');
    }
}
