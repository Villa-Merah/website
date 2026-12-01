<?php

namespace Tests\Feature;

use App\Filament\Pages\PengaturanSitus;
use App\Models\Pengaturan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class VideoLatarTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_beranda_memakai_video_bawaan_bila_belum_ada_unggahan(): void
    {
        $this->get('/')
            ->assertSee('videos/hero-2-1080.mp4', false)
            ->assertSee('videos/hero-2-720.mp4', false)
            ->assertSee('videos/hero-2-poster.webp', false);
    }

    public function test_admin_mengganti_video_latar_dan_kembali_ke_bawaan(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());

        Livewire::test(PengaturanSitus::class)
            ->set('data.hero.video', UploadedFile::fake()->create('latar.mp4', 3000, 'video/mp4'))
            ->set('data.hero.poster', UploadedFile::fake()->image('poster.jpg', 1600, 900))
            ->call('simpan')
            ->assertHasNoFormErrors();

        $hero = Pengaturan::ambil('hero');
        $this->assertStringStartsWith('situs/video/', $hero['video']);
        $this->assertNull($hero['video_hp']);
        Storage::disk('public')->assertExists([$hero['video'], $hero['poster']]);

        // Tanpa video HP, semua layar memakai video unggahan; video bawaan tidak dimuat lagi.
        $this->get('/')
            ->assertSee('storage/'.$hero['video'], false)
            ->assertSee('storage/'.$hero['poster'], false)
            ->assertDontSee('videos/hero-2-1080.mp4', false)
            ->assertDontSee('media="(max-width: 767px)"', false);

        // Mengganti video menghapus file lama.
        Livewire::test(PengaturanSitus::class)
            // Seperti di admin: hapus file lama dari kolom, lalu unggah file baru.
            ->set('data.hero.video', [])
            ->set('data.hero.video', UploadedFile::fake()->create('latar-baru.mp4', 2000, 'video/mp4'))
            ->call('simpan')
            ->assertHasNoFormErrors();

        Storage::disk('public')->assertMissing($hero['video']);
        $videoBaru = Pengaturan::ambil('hero.video');
        Storage::disk('public')->assertExists($videoBaru);

        // Kembali ke bawaan menghapus semua file unggahan.
        Livewire::test(PengaturanSitus::class)
            ->set('data.hero.video_bawaan', true)
            ->call('simpan')
            ->assertHasNoFormErrors();

        Storage::disk('public')->assertMissing([$videoBaru, $hero['poster']]);
        $this->assertNull(Pengaturan::ambil('hero.video'));
        $this->assertArrayNotHasKey('video_bawaan', Pengaturan::ambil('hero'));
        $this->get('/')->assertSee('videos/hero-2-1080.mp4', false);
    }

    public function test_file_selain_video_ditolak(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create());

        Livewire::test(PengaturanSitus::class)
            ->set('data.hero.video', UploadedFile::fake()->create('bukan-video.pdf', 100, 'application/pdf'))
            ->call('simpan')
            ->assertHasFormErrors(['hero.video']);
    }
}
