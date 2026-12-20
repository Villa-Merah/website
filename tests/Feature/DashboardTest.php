<?php

namespace Tests\Feature;

use App\Filament\Widgets\ArtikelTeratas;
use App\Filament\Widgets\CorongKonversi;
use App\Filament\Widgets\GrafikPendaftar;
use App\Filament\Widgets\GrafikPengunjung;
use App\Filament\Widgets\HalamanTeratas;
use App\Filament\Widgets\KesehatanKonten;
use App\Filament\Widgets\KlikWhatsappTeratas;
use App\Filament\Widgets\PendaftarPerCabang;
use App\Filament\Widgets\PendaftarTerbaru;
use App\Filament\Widgets\PerformaPromo;
use App\Filament\Widgets\RingkasanPengunjung;
use App\Filament\Widgets\SumberPengunjung;
use App\Models\Kunjungan;
use App\Models\Pendaftaran;
use App\Models\Promo;
use App\Models\User;
use App\Support\PeriodeDashboard;
use App\Support\StatistikPengunjung;
use App\Support\WaktuLokal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());

        // 3 pengunjung hari ini, 1 pengunjung 10 hari lalu.
        foreach (['a', 'b', 'c'] as $kode) {
            Kunjungan::query()->create(['tanggal' => WaktuLokal::hariIni(), 'path' => '/', 'pengunjung' => str_repeat($kode, 64), 'sumber' => 'google.com', 'created_at' => now()]);
        }
        Kunjungan::query()->create(['tanggal' => WaktuLokal::hariIni(), 'path' => '/program', 'pengunjung' => str_repeat('a', 64), 'created_at' => now()]);
        Kunjungan::query()->create(['tanggal' => WaktuLokal::hariIni()->subDays(10), 'path' => '/', 'pengunjung' => str_repeat('d', 64), 'created_at' => now()->subDays(10)]);

        $dasar = ['whatsapp' => '081234567890', 'peran' => 'Siswa', 'kelas' => 'XII', 'cabang' => 'bandung'];
        Pendaftaran::query()->create([...$dasar, 'nama' => 'A', 'minat' => 'Arsitektur', 'status' => 'daftar']);
        Pendaftaran::query()->create([...$dasar, 'nama' => 'B', 'minat' => 'Seni Rupa & Desain', 'status' => 'trial']);
        Pendaftaran::query()->create([...$dasar, 'nama' => 'C', 'minat' => 'Seni Rupa & Desain', 'status' => 'baru', 'cabang' => 'jakarta-selatan']);

        Promo::query()->create(['nama_internal' => 'Promo Uji', 'judul' => 'Promo']);
    }

    public function test_halaman_dashboard_terbuka_dengan_filter_periode(): void
    {
        $this->get('/admin')->assertOk()->assertSee('Periode');
    }

    /**
     * @return array<string, array{class-string}>
     */
    public static function widgetProvider(): array
    {
        return collect([
            RingkasanPengunjung::class, GrafikPengunjung::class, SumberPengunjung::class, GrafikPendaftar::class,
            CorongKonversi::class, PendaftarTerbaru::class, PendaftarPerCabang::class, HalamanTeratas::class,
            PerformaPromo::class, ArtikelTeratas::class, KesehatanKonten::class, KlikWhatsappTeratas::class,
        ])->mapWithKeys(fn (string $widget) => [class_basename($widget) => [$widget]])->all();
    }

    #[DataProvider('widgetProvider')]
    public function test_setiap_widget_tampil_untuk_semua_periode(string $widget): void
    {
        foreach ([['periode' => '7'], ['periode' => '365'], ['periode' => 'kustom', 'mulai' => WaktuLokal::hariIni()->subDays(15)->toDateString(), 'selesai' => WaktuLokal::hariIni()->toDateString()]] as $filter) {
            Livewire::test($widget, ['pageFilters' => $filter])->assertOk();
        }
    }

    public function test_corong_konversi_menghitung_tahap_kumulatif(): void
    {
        $tahap = Livewire::test(CorongKonversi::class, ['pageFilters' => ['periode' => '7']])->instance()->tahap();

        $this->assertSame(['Pengunjung' => 3, 'Isi form' => 3, 'Dihubungi' => 2, 'Ikut trial' => 2, 'Mendaftar' => 1], $tahap);
    }

    public function test_ringkasan_dan_tabel_menampilkan_angka(): void
    {
        Livewire::test(RingkasanPengunjung::class, ['pageFilters' => ['periode' => '7']])
            ->assertSee('Pengunjung')
            ->assertSee('Belum dihubungi');

        Livewire::test(HalamanTeratas::class, ['pageFilters' => ['periode' => '30']])
            ->assertSee('/program');

        Livewire::test(PendaftarTerbaru::class)->assertSee('Seni Rupa &amp; Desain', false);
    }

    public function test_periode_dan_pengelompokan_per_bulan(): void
    {
        $tujuh = PeriodeDashboard::dari(['periode' => '7']);
        $this->assertSame(7, $tujuh->jumlahHari());
        $this->assertTrue($tujuh->sebelumnya()->selesai->equalTo(WaktuLokal::hariIni()->subDays(7)));
        $this->assertFalse($tujuh->perBulan());

        $setahun = PeriodeDashboard::dari(['periode' => '365']);
        $this->assertTrue($setahun->perBulan());

        $perBulan = StatistikPengunjung::kelompokkan(StatistikPengunjung::rentang($setahun->mulai, $setahun->selesai), true);
        $this->assertLessThanOrEqual(13, $perBulan->count());
        $this->assertSame(4, $perBulan->sum('unik'));

        $terbalik = PeriodeDashboard::dari(['periode' => 'kustom', 'mulai' => '2026-11-20', 'selesai' => '2026-11-10']);
        $this->assertSame('2026-11-10', $terbalik->mulai->toDateString());

        $this->assertSame(50.0, PeriodeDashboard::perubahan(150, 100));
        $this->assertNull(PeriodeDashboard::perubahan(5, 0));
    }
}
