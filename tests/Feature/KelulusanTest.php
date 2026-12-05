<?php

namespace Tests\Feature;

use App\Models\Alumni;
use App\Support\InfografisKelulusan;
use Database\Seeders\AlumniKelulusan2026Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KelulusanTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(AlumniKelulusan2026Seeder::class);
    }

    public function test_seeder_memuat_262_penerimaan_dan_aman_dijalankan_ulang(): void
    {
        $jumlah = Alumni::query()->where('tahun', '2026')->count();
        $this->seed(AlumniKelulusan2026Seeder::class);

        $this->assertSame(262, $jumlah);
        $this->assertSame(262, Alumni::query()->where('tahun', '2026')->count());
        $this->assertSame(192, Alumni::query()->where('kelompok', 'PTN Seni Rupa & Desain')->count());
        $this->assertSame(10, Alumni::query()->where('tampil_beranda', true)->count());
    }

    public function test_halaman_kelulusan_bisa_difilter_dan_dicari(): void
    {
        $this->get('/kelulusan')->assertOk()->assertSee('Abieza Kiana W')->assertSee('Elliot Neuville Toha');

        $this->get('/kelulusan?kelompok='.urlencode('Swasta Arsitektur'))
            ->assertOk()->assertSee('Angeliem Kezha Luceta')->assertDontSee('Abieza Kiana W');

        $this->get('/kelulusan?cari=tongji')->assertOk()->assertSee('Elliot Neuville Toha')->assertDontSee('Angeliem Kezha Luceta');

        $this->get('/kelulusan?cari=zzzz-tidak-ada')->assertOk()->assertSee('Tidak ada data yang cocok');
    }

    public function test_infografis_kelulusan_dihitung_dari_data_alumni(): void
    {
        $infografis = InfografisKelulusan::dari(Alumni::query()->aktif()->where('tahun', '2026')->get());

        $this->assertSame(262, $infografis['total']);
        $this->assertSame(['label' => 'ITB Bandung', 'nilai' => 129], $infografis['kampus'][0]);
        $this->assertSame(262, array_sum(array_column($infografis['kampus'], 'nilai')));
        $this->assertSame(262, array_sum(array_column($infografis['jalur'], 'nilai')));
        $this->assertSame(['label' => 'Arsitektur', 'nilai' => 42], $infografis['rumpun'][1]);

        $this->get('/')->assertSee('Kampus tujuan terbanyak')->assertSee('Jalur penerimaan')->assertSee('Rumpun jurusan');
    }

    public function test_beranda_hanya_menampilkan_alumni_pilihan_dan_tautan_daftar_lengkap(): void
    {
        $jumlah = Alumni::query()->aktif()->count();

        $this->get('/')
            ->assertSee('Abieza Kiana W')
            ->assertDontSee('Excel Maria')
            ->assertSee("Lihat semua {$jumlah} penerimaan", false)
            ->assertSee(route('kelulusan'), false);
    }

    public function test_beranda_menampilkan_lima_alumni_pilihan_saja(): void
    {
        $pilihan = Alumni::query()->aktif()->where('tampil_beranda', true)->terurut()->pluck('nama');
        $this->assertGreaterThan(5, $pilihan->count());

        $respons = $this->get('/');

        $pilihan->take(5)->each(fn (string $nama) => $respons->assertSee($nama));
        $respons->assertDontSee($pilihan->get(5));
    }
}
