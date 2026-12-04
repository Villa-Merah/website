<?php

namespace Tests\Feature;

use App\Models\Program;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BrosurProgramTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function gambarJpg(string $path): void
    {
        Storage::disk('public')->put($path, UploadedFile::fake()->image('b.jpg', 600, 850)->getContent());
    }

    public function test_brosur_unggahan_dikonversi_dan_tampil_di_detail(): void
    {
        Storage::fake('public');
        $this->gambarJpg('program/asli/brosur-uji.jpg');
        $program = Program::query()->utama()->where('aktif', true)->firstOrFail();

        $program->update(['brosur' => [['berkas' => 'program/asli/brosur-uji.jpg', 'label' => 'Tatap muka', 'alt' => 'Brosur uji']]]);

        $brosur = $program->fresh()->brosur;
        $this->assertSame('storage/program/brosur-uji', $brosur[0]['gambar']);
        $this->assertArrayNotHasKey('berkas', $brosur[0]);
        Storage::disk('public')->assertExists(['program/brosur-uji-800.webp', 'program/brosur-uji-1600.webp']);

        $this->get(route('program.detail', $program))
            ->assertSee('Info lengkap')
            ->assertSee('Tatap muka')
            ->assertSee('storage/program/brosur-uji-1600.webp', false);
    }

    public function test_impor_brosur_membuat_turunan_dan_tidak_menggandakan(): void
    {
        Storage::fake('public');
        $this->gambarJpg('program/asli/okt26-gold.jpg');
        $utama = Program::query()->utama()->where('kode', 'srd-xii')->firstOrFail();

        $mapping = tempnam(sys_get_temp_dir(), 'map');
        file_put_contents($mapping, json_encode([
            ['file' => 'okt26-gold.jpg', 'kode' => 'srd-xii-uji', 'label' => 'Tatap muka', 'induk' => 'srd-xii', 'judul' => 'Kelas Uji'],
            ['file' => 'okt26-gold.jpg', 'kode' => $utama->kode, 'label' => 'Ringkas'],
            ['file' => 'tidak-ada.jpg', 'kode' => $utama->kode, 'label' => 'x'],
        ]));

        $this->artisan('program:impor-brosur', ['mapping' => $mapping])
            ->expectsOutputToContain('2 brosur dipasang, 1 turunan baru dibuat')
            ->assertSuccessful();
        $this->artisan('program:impor-brosur', ['mapping' => $mapping])
            ->expectsOutputToContain('0 brosur dipasang, 0 turunan baru dibuat')
            ->assertSuccessful();

        $turunan = Program::query()->where('kode', 'srd-xii-uji')->sole();
        $this->assertSame($utama->id, $turunan->parent_id);
        $this->assertCount(1, $turunan->brosur);

        // Kartu turunan di halaman program utama menampilkan thumbnail brosur.
        $this->get(route('program.detail', $utama))->assertSee('storage/program/okt26-gold-800.webp', false);

        @unlink($mapping);
    }
}
