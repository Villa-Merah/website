<?php

namespace Tests\Feature;

use App\Models\Pendaftaran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PendaftaranTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    /**
     * @return array<string, string>
     */
    private function dataValid(array $override = []): array
    {
        return [
            'nama' => 'Rani Putri',
            'whatsapp' => '0812-3456 7890',
            'peran' => 'Orang tua',
            'kelas' => 'XII',
            'minat' => 'Arsitektur',
            'cabang' => 'jakarta-selatan',
            'catatan' => 'Target UNPAR',
            ...$override,
        ];
    }

    public function test_pendaftaran_tersimpan_dan_diarahkan_ke_whatsapp_cabang(): void
    {
        $this->post('/daftar', $this->dataValid())
            ->assertRedirect(route('kontak').'#daftar')
            ->assertSessionHas('pendaftaran_nama', 'Rani Putri')
            ->assertSessionHas('pendaftaran_wa_url', fn (string $url) => str_starts_with($url, 'https://wa.me/6287881723674?text=')
                && str_contains(rawurldecode($url), 'Minat: Arsitektur'));

        $this->assertDatabaseHas('pendaftaran', [
            'nama' => 'Rani Putri',
            'whatsapp' => '081234567890',
            'cabang' => 'jakarta-selatan',
        ]);
    }

    public function test_pendaftar_online_diarahkan_ke_admin_bandung(): void
    {
        $this->post('/daftar', $this->dataValid(['cabang' => 'online']));

        $pendaftaran = Pendaftaran::sole();

        $this->assertStringStartsWith('https://wa.me/6285720070066', $pendaftaran->whatsappUrl());
    }

    public function test_data_tidak_valid_ditolak(): void
    {
        $this->post('/daftar', $this->dataValid(['nama' => '', 'whatsapp' => '12345', 'cabang' => 'surabaya']))
            ->assertSessionHasErrors(['nama', 'whatsapp', 'cabang']);

        $this->assertDatabaseCount('pendaftaran', 0);
    }

    public function test_halaman_kontak_menampilkan_tombol_whatsapp_setelah_daftar(): void
    {
        $this->followingRedirects()
            ->post('/daftar', $this->dataValid())
            ->assertOk()
            ->assertSee('Terima kasih, Rani Putri!')
            ->assertSee('data-wa-redirect', false);
    }
}
