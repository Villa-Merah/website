<?php

namespace Tests\Feature;

use App\Models\Program;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProgramDetailTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_halaman_detail_menampilkan_bagian_yang_terisi(): void
    {
        $program = Program::query()->where('aktif', true)->firstOrFail();
        $program->update([
            'biaya' => 'Rp 9.000.000',
            'detail' => [
                'jadwal' => '3× / minggu, 2 jam',
                'cocok' => "Siswa kelas XII\nBelum bisa menggambar",
                'kurikulum' => [['judul' => 'Gambar naratif', 'isi' => 'Cerita visual.']],
                'fasilitas' => "Review karya personal\nTry out UTBK",
                'paket_harga' => [['nama' => 'Paket Hemat', 'label' => 'Hemat', 'isi' => '', 'harga' => '']],
                'faq' => [['tanya' => 'Ada TPS?', 'jawab' => 'Ada.']],
            ],
        ]);

        $this->get(route('program.detail', $program))
            ->assertOk()
            ->assertSee($program->judul)
            ->assertSee('Rp 9.000.000')
            ->assertSee('3× / minggu, 2 jam')
            ->assertSee('Belum bisa menggambar')
            ->assertSee('Gambar naratif')
            ->assertSee('Try out UTBK')
            ->assertSee('Paket Hemat')
            ->assertSee('Tanya harga')
            ->assertSee('Ada TPS?')
            ->assertSee('"@type":"Course"', false);
    }

    public function test_bagian_kosong_disembunyikan_dan_program_nonaktif_404(): void
    {
        $program = Program::query()->where('aktif', true)->firstOrFail();
        $program->update(['detail' => null, 'biaya' => null]);

        $this->get(route('program.detail', $program))
            ->assertOk()
            ->assertSee('Hubungi kami')
            ->assertDontSee('Apa yang')
            ->assertDontSee('Yang kamu');

        $program->update(['aktif' => false]);
        $this->get(route('program.detail', $program))->assertNotFound();
        $this->get('/program/tidak-ada')->assertNotFound();
    }

    public function test_halaman_program_dan_sitemap_menautkan_detail(): void
    {
        $program = Program::query()->where('aktif', true)->firstOrFail();

        $this->get('/program')->assertSee(route('program.detail', $program), false);
        $this->get('/sitemap.xml')->assertSee(route('program.detail', $program), false);
    }
}
