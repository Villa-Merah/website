<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Filament\Resources\Halamans\Pages\CreateHalaman;
use App\Filament\Resources\Halamans\Pages\EditHalaman;
use App\Filament\Resources\Halamans\Pages\ListHalamans;
use App\Models\Artikel;
use App\Models\Halaman;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class HalamanTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_superadmin_bisa_membuat_halaman_yang_tampil_di_situs(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(CreateHalaman::class)
            ->fillForm([
                'judul' => 'Tentang Kami',
                'slug' => 'tentang-kami',
                'isi' => '<p>Villa Merah berdiri di gedung tahun 1922.</p>',
                'aktif' => true,
                'tampil_menu' => true,
                'tampil_footer' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('halaman', ['slug' => 'tentang-kami', 'aktif' => true]);

        $this->get('/tentang-kami')->assertOk()->assertSee('Tentang Kami')->assertSee('gedung tahun 1922');
        $this->get('/')->assertSee('href="'.route('halaman.show', 'tentang-kami').'"', false);
        $this->get(route('sitemap'))->assertSee(route('halaman.show', 'tentang-kami'));
    }

    public function test_slug_yang_bentrok_dengan_rute_situs_ditolak(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(CreateHalaman::class)
            ->fillForm(['judul' => 'Galeri Baru', 'slug' => 'galeri', 'isi' => '<p>Isi</p>'])
            ->call('create')
            ->assertHasFormErrors(['slug' => 'not_in']);

        Livewire::test(CreateHalaman::class)
            ->fillForm(['judul' => 'Admin', 'slug' => 'admin', 'isi' => '<p>Isi</p>'])
            ->call('create')
            ->assertHasFormErrors(['slug' => 'not_in']);
    }

    public function test_halaman_bisa_diedit_dan_dihapus(): void
    {
        $this->actingAs(User::factory()->create());
        $halaman = Halaman::factory()->create(['slug' => 'syarat']);

        Livewire::test(EditHalaman::class, ['record' => $halaman->getRouteKey()])
            ->fillForm(['judul' => 'Syarat & Ketentuan Baru'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->get('/syarat')->assertSee('Syarat &amp; Ketentuan Baru', false);

        Livewire::test(EditHalaman::class, ['record' => $halaman->getRouteKey()])
            ->callAction(DeleteAction::class);

        $this->assertModelMissing($halaman);
        $this->get('/syarat')->assertNotFound();
    }

    public function test_draf_hanya_bisa_dilihat_admin(): void
    {
        Halaman::factory()->draf()->create(['slug' => 'segera-hadir', 'tampil_menu' => true]);

        $this->get('/segera-hadir')->assertNotFound();
        $this->get('/')->assertDontSee(route('halaman.show', 'segera-hadir'));

        $this->actingAs(User::factory()->create())->get('/segera-hadir')->assertOk()->assertSee('Pratinjau draf');
    }

    public function test_hanya_superadmin_yang_mengelola_halaman(): void
    {
        $pengajar = User::factory()->peran(Peran::Pengajar, 'bandung')->create();

        $this->actingAs($pengajar)->get('/admin/halaman')->assertForbidden();
        $this->actingAs(User::factory()->create());
        Livewire::test(ListHalamans::class)->assertOk();
    }

    public function test_alamat_artikel_lama_tetap_dialihkan_dan_slug_lain_404(): void
    {
        $artikel = Artikel::query()->create(['judul' => 'Tips Lama', 'isi' => '<p>Isi</p>', 'terbit_pada' => now()->subDay()]);

        $this->get('/'.$artikel->slug)->assertRedirect(route('artikel.show', $artikel));
        $this->get('/tidak-ada-halaman-ini')->assertNotFound();
        $this->get('/admin')->assertRedirect('/admin/login');
    }
}
