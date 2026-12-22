<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Filament\Pages\LaporanPeriodik;
use App\Models\KlikWhatsapp;
use App\Models\Kunjungan;
use App\Models\Pendaftaran;
use App\Models\User;
use App\Support\LaporanPeriode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class LaporanPeriodeTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-19 10:00:00');
    }

    private function lead(string $sumber, string $status, string $tanggal, array $lain = []): void
    {
        $lead = Pendaftaran::query()->create([
            'nama' => 'Calon '.fake()->firstName(),
            'whatsapp' => '081234567890',
            'peran' => 'Siswa',
            'kelas' => 'XII',
            'minat' => 'Seni Rupa & Desain',
            'cabang' => 'bandung',
            'sumber' => $sumber,
            'status' => $status,
            ...$lain,
        ]);
        $lead->forceFill(['created_at' => Carbon::parse($tanggal)])->saveQuietly();
    }

    public function test_hanya_superadmin_yang_membuka_halaman_laporan(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get('/admin/laporan-periode')->assertOk()->assertSee('Unduh PDF');

        $this->actingAs(User::factory()->peran(Peran::Cs)->create());
        $this->get('/admin/laporan-periode')->assertForbidden();
    }

    public function test_pilihan_periode_menjadi_rentang_tanggal(): void
    {
        $bulanLalu = LaporanPeriode::periode(['periode' => 'bulan_lalu']);
        $this->assertSame(['2026-11-01', '2026-11-30'], [$bulanLalu->mulai->toDateString(), $bulanLalu->selesai->toDateString()]);
        $this->assertSame(['2026-10-02', '2026-10-31'], [$bulanLalu->sebelumnya()->mulai->toDateString(), $bulanLalu->sebelumnya()->selesai->toDateString()]);

        $kuartal = LaporanPeriode::periode(['periode' => 'kuartal_lalu']);
        $this->assertSame(['2026-07-01', '2026-09-30'], [$kuartal->mulai->toDateString(), $kuartal->selesai->toDateString()]);

        $kustom = LaporanPeriode::periode(['periode' => 'kustom', 'mulai' => '2026-12-01', 'selesai' => '2026-12-10']);
        $this->assertSame(10, $kustom->jumlahHari());
    }

    public function test_laporan_menghitung_hasil_insight_dan_rekomendasi(): void
    {
        // Periode November: 4 lead Instagram (2 daftar), 3 lead form (semua baru, sudah > 24 jam).
        $this->lead('instagram', 'daftar', '2026-11-03 03:00:00');
        $this->lead('instagram', 'daftar', '2026-11-10 03:00:00');
        $this->lead('instagram', 'trial', '2026-11-11 03:00:00', ['kelas' => 'XI']);
        $this->lead('instagram', 'dihubungi', '2026-11-12 03:00:00', ['minat' => 'Belum yakin']);
        $this->lead('form', 'baru', '2026-11-20 12:00:00', ['cabang' => 'jakarta-selatan', 'peran' => 'Orang tua']);
        $this->lead('form', 'baru', '2026-11-21 12:00:00', ['cabang' => 'jakarta-selatan']);
        $this->lead('form', 'baru', '2026-11-22 12:00:00', ['cabang' => 'jakarta-selatan']);
        // Periode pembanding (Oktober): 1 lead.
        $this->lead('form', 'batal', '2026-10-15 03:00:00');

        foreach (['a', 'b', 'c', 'd'] as $kode) {
            Kunjungan::query()->create(['tanggal' => '2026-11-05', 'path' => '/program', 'pengunjung' => str_repeat($kode, 64), 'sumber' => 'instagram.com', 'created_at' => now()]);
        }

        $laporan = LaporanPeriode::susun(LaporanPeriode::periode(['periode' => 'bulan_lalu']), 'Art Camp 2026');

        $this->assertSame(7, $laporan['kpi']['lead']['nilai']);
        $this->assertSame(1, $laporan['kpi']['lead']['lalu']);
        $this->assertSame(600.0, $laporan['kpi']['lead']['perubahan']);
        $this->assertSame(2, $laporan['kpi']['daftar']['nilai']);
        $this->assertSame(28.6, $laporan['kpi']['closing']['nilai']);
        $this->assertSame(75.0, $laporan['kpi']['konversiForm']['nilai']);

        $this->assertSame([4, 7, 4, 3, 2], array_column($laporan['corong'], 'jumlah'));

        $instagram = collect($laporan['perSumber'])->firstWhere('kode', 'instagram');
        $this->assertSame(['nama' => 'DM Instagram', 'jumlah' => 4, 'daftar' => 2, 'konversi' => 50.0], array_intersect_key($instagram, array_flip(['nama', 'jumlah', 'daftar', 'konversi'])));
        $this->assertSame('baru', $laporan['status'][0]['kode']);
        $this->assertSame(3, $laporan['tertunda']['jumlah']);
        // 03.00 UTC = 10.00 WIB.
        $this->assertSame(4, $laporan['perJam']['09.00–12.00']);

        $judulInsight = array_column($laporan['insight'], 'judul');
        $this->assertContains('Sumber paling efektif: DM Instagram', $judulInsight);
        $this->assertContains('3 lead belum dihubungi lebih dari 24 jam', $judulInsight);

        $this->assertSame('Layanan lead', $laporan['perbaikan'][0]['area']);
        $this->assertContains('Cabang', array_column($laporan['perbaikan'], 'area'));
        $this->assertContains('Kanal promosi', array_column($laporan['pengembangan'], 'area'));
        $this->assertSame('Art Camp 2026', $laporan['catatan']);
    }

    private function kunjungan(string $sumber, string $kode, int $halaman = 1): void
    {
        foreach (range(1, $halaman) as $i) {
            Kunjungan::query()->create(['tanggal' => '2026-11-05', 'path' => $i === 1 ? '/' : '/program', 'pengunjung' => hash('sha256', $kode), 'sumber' => $sumber, 'created_at' => now()]);
        }
    }

    public function test_trafik_banyak_tanpa_tindakan_jadi_perhatian_dan_lead_sedikit_tidak_disimpulkan(): void
    {
        // November: 600 pengunjung iklan (hanya 1 halaman) + 10 dari Google (3 halaman), 1 klik WA, 1 lead form.
        foreach (range(1, 600) as $i) {
            $this->kunjungan('fb', "fb{$i}");
        }
        foreach (range(1, 10) as $i) {
            $this->kunjungan('google.com', "g{$i}", 3);
        }
        KlikWhatsapp::query()->create(['tanggal' => '2026-11-05', 'cabang' => 'Bandung (Pusat)', 'halaman' => '/', 'sumber' => 'google.com', 'pengunjung' => str_repeat('g', 64)]);
        $this->lead('form', 'baru', '2026-11-05 03:00:00', ['kelas' => 'XII']);
        // Oktober: 2 pengunjung saja.
        foreach (['x', 'y'] as $kode) {
            Kunjungan::query()->create(['tanggal' => '2026-10-20', 'path' => '/', 'pengunjung' => str_pad($kode, 64, '0'), 'created_at' => now()]);
        }

        $laporan = LaporanPeriode::susun(LaporanPeriode::periode(['periode' => 'bulan_lalu']));

        $fb = $laporan['kualitasTrafik'][0];
        $this->assertSame(['nama' => 'fb', 'pengunjung' => 600, 'satuHalaman' => 100.0, 'klikWa' => 0], array_intersect_key($fb, array_flip(['nama', 'pengunjung', 'satuHalaman', 'klikWa'])));
        $google = collect($laporan['kualitasTrafik'])->firstWhere('nama', 'google.com');
        $this->assertSame([0.0, 1, 100.0], [$google['satuHalaman'], $google['klikWa'], $google['klikPerSeribu']]);

        $this->assertTrue($laporan['kpi']['pengunjung']['pembandingKecil']);
        $insight = collect($laporan['insight'])->keyBy('judul');
        $this->assertSame('info', $insight['Pengunjung website naik dari 2 menjadi 610']['jenis']);
        $this->assertSame('perhatian', $insight['Pengunjung banyak, hampir tidak ada yang bertindak']['jenis']);
        $this->assertStringContainsString('(3,3 per 1.000 pengunjung)', $insight['Pengunjung banyak, hampir tidak ada yang bertindak']['isi']);
        $this->assertStringContainsString('Sumber terbesar fb', $insight['Pengunjung banyak, hampir tidak ada yang bertindak']['isi']);

        // Kesimpulan dari 1 lead tidak ditampilkan.
        $this->assertNotContains('Profil kelas calon siswa', $insight->keys());
        $this->assertNotContains('Waktu lead paling ramai', $insight->keys());
        $this->assertNotContains('Program', array_column($laporan['pengembangan'], 'area'));

        $this->assertContains('Kualitas trafik', array_column($laporan['perbaikan'], 'area'));
    }

    public function test_pdf_bisa_diunduh_walau_tanpa_data(): void
    {
        $this->actingAs(User::factory()->create());

        $this->assertStringStartsWith('%PDF', LaporanPeriodik::buatPdf(LaporanPeriode::periode(['periode' => 'bulan_ini'])));

        Livewire::test(LaporanPeriodik::class)
            ->fillForm(['periode' => 'kustom', 'mulai' => '2026-12-01', 'selesai' => '2026-12-10', 'catatan' => 'Uji'])
            ->call('unduh')
            ->assertHasNoFormErrors()
            ->assertFileDownloaded('laporan-villa-merah-20261201-20261210.pdf');
    }

    public function test_tanggal_kustom_wajib_diisi(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(LaporanPeriodik::class)
            ->fillForm(['periode' => 'kustom', 'mulai' => null, 'selesai' => null])
            ->call('unduh')
            ->assertHasFormErrors(['mulai' => 'required', 'selesai' => 'required']);
    }
}
