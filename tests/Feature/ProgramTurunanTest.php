<?php

namespace Tests\Feature;

use App\Console\Commands\PaketKeTurunan;
use App\Filament\Resources\Programs\Pages\ManagePrograms;
use App\Models\Program;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProgramTurunanTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function utama(): Program
    {
        return Program::query()->utama()->where('aktif', true)->firstOrFail();
    }

    public function test_turunan_mengikuti_kategori_utama_dan_hanya_satu_tingkat(): void
    {
        $utama = $this->utama();
        $gold = Program::query()->create(['parent_id' => $utama->id, 'kode' => 'uji-gold', 'judul' => 'Gold', 'kategori' => 'Salah', 'aktif' => true]);

        $this->assertSame($utama->kategori, $gold->kategori);

        // Turunan dari turunan tidak diizinkan: menjadi program utama.
        $cucu = Program::query()->create(['parent_id' => $gold->id, 'kode' => 'uji-cucu', 'judul' => 'Cucu', 'kategori' => 'Lainnya', 'ringkas' => 'x', 'aktif' => true]);
        $this->assertNull($cucu->parent_id);

        $utama->update(['kategori' => 'Kategori Baru']);
        $this->assertSame('Kategori Baru', $gold->fresh()->kategori);
    }

    public function test_halaman_program_dan_detail_menampilkan_turunan(): void
    {
        $utama = $this->utama();
        $gold = Program::query()->create(['parent_id' => $utama->id, 'kode' => 'uji-gold', 'judul' => 'Kelas Gold', 'label' => 'Unggulan', 'biaya' => 'Rp 12.000.000', 'aktif' => true]);
        Program::query()->create(['parent_id' => $utama->id, 'kode' => 'uji-nonaktif', 'judul' => 'Kelas Tersembunyi', 'aktif' => false]);

        $this->get('/program')->assertSee('Kelas Gold')->assertSee(route('program.detail', $gold), false)->assertDontSee('Kelas Tersembunyi');

        $this->get(route('program.detail', $utama))
            ->assertSee('Pilih kelas')
            ->assertSee('Kelas Gold')
            ->assertSee('Rp 12.000.000');

        $this->get(route('program.detail', $gold))
            ->assertOk()
            ->assertSee('Bagian dari program')
            ->assertSee($utama->judul)
            ->assertSee('<title>Kelas Gold · '.e($utama->judul), false);

        $this->get('/sitemap.xml')->assertSee(route('program.detail', $gold), false);

        // Program utama dinonaktifkan: turunannya ikut tersembunyi.
        $utama->update(['aktif' => false]);
        $this->get(route('program.detail', $gold))->assertNotFound();
        $this->get('/sitemap.xml')->assertDontSee(route('program.detail', $gold), false);
    }

    public function test_admin_menambah_turunan_dari_baris_program_utama(): void
    {
        $this->actingAs(User::factory()->create());
        $utama = $this->utama();

        Livewire::test(ManagePrograms::class)
            ->callAction(TestAction::make('tambahTurunan')->table($utama), data: ['judul' => 'Platinum', 'kode' => 'uji-platinum', 'biaya' => 'Rp 15.000.000'])
            ->assertHasNoActionErrors();

        $platinum = Program::query()->where('kode', 'uji-platinum')->sole();
        $this->assertSame($utama->id, $platinum->parent_id);
        $this->assertSame($utama->kategori, $platinum->kategori);
    }

    public function test_perintah_paket_ke_turunan_membuat_turunan_tanpa_duplikat(): void
    {
        $utama = Program::query()->where('kode', 'srd-intensif')->firstOrFail();
        $utama->update(['paket' => ['Gold', 'Beasiswa*']]);

        $this->artisan('program:paket-ke-turunan', ['kode' => 'srd-intensif'])->expectsOutputToContain('2 program turunan dibuat')->assertSuccessful();
        $this->artisan('program:paket-ke-turunan', ['kode' => 'srd-intensif'])->expectsOutputToContain('0 program turunan dibuat')->assertSuccessful();

        $this->assertSame(['srd-intensif-gold', 'srd-intensif-beasiswa'], $utama->turunan()->pluck('kode')->all());
        $this->assertSame('snbt', PaketKeTurunan::akhiran('srd-intensif', 'Intensif SNBT'));
        $this->assertSame('intensif-usm-i-ii-iii-unpar', PaketKeTurunan::akhiran('arsitektur', 'Intensif USM I/II/III UNPAR'));
    }
}
