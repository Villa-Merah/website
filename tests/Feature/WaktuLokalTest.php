<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Filament\Resources\Artikels\Pages\EditArtikel;
use App\Filament\Resources\Pendaftarans\Pages\ManagePendaftarans;
use App\Models\Artikel;
use App\Models\Pendaftaran;
use App\Models\Promo;
use App\Models\User;
use App\Support\PeriodeDashboard;
use App\Support\WaktuLokal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class WaktuLokalTest extends TestCase
{
    use RefreshDatabase;

    private function pendaftar(string $waktuUtc): Pendaftaran
    {
        $pendaftar = Pendaftaran::query()->create([
            'nama' => 'Calon Siswa', 'whatsapp' => '081234567890', 'peran' => 'Siswa', 'kelas' => 'XII',
            'minat' => 'Arsitektur', 'cabang' => 'bandung', 'sumber' => 'form', 'status' => 'baru',
        ]);
        $pendaftar->forceFill(['created_at' => $waktuUtc])->save();

        return $pendaftar;
    }

    private function masukSuperadmin(): void
    {
        $this->actingAs(User::factory()->create(['peran' => Peran::Superadmin]));
    }

    public function test_tabel_pendaftar_menampilkan_jam_wib(): void
    {
        $this->masukSuperadmin();
        $pendaftar = $this->pendaftar('2026-12-20 12:10:00');

        Livewire::test(ManagePendaftarans::class)
            ->assertTableColumnFormattedStateSet('created_at', '20 Des 2026, 19:10', $pendaftar);
    }

    public function test_jam_terbit_artikel_diketik_wib_dan_disimpan_utc(): void
    {
        $this->masukSuperadmin();
        $artikel = Artikel::query()->create(['judul' => 'Jadwal', 'isi' => '<p>Isi</p>', 'terbit_pada' => '2026-12-20 02:00:00']);

        $halaman = Livewire::test(EditArtikel::class, ['record' => $artikel->getRouteKey()]);
        $this->assertStringStartsWith('2026-12-20 09:00', (string) $halaman->get('data.terbit_pada'));

        $halaman->fillForm(['terbit_pada' => '2026-12-25 08:00'])->call('save')->assertHasNoFormErrors();

        $this->assertSame('2026-12-25 01:00:00', $artikel->fresh()->terbit_pada->toDateTimeString());
    }

    public function test_hari_dihitung_menurut_wib(): void
    {
        // 20 Des 18:30 UTC = 21 Des 01:30 WIB.
        Carbon::setTestNow('2026-12-20 18:30:00');
        $this->assertSame('2026-12-21', WaktuLokal::hariIni()->toDateString());

        $this->pendaftar('2026-12-20 16:59:59');
        $this->pendaftar('2026-12-20 17:00:00');

        $hariIni = PeriodeDashboard::dari(['periode' => '1']);
        $this->assertSame('2026-12-21', $hariIni->selesai->toDateString());
        $this->assertSame(1, Pendaftaran::query()->whereBetween('created_at', $hariIni->rentangWaktu())->count());
        $this->assertSame(1, Pendaftaran::query()->whereBetween('created_at', $hariIni->sebelumnya()->rentangWaktu())->count());
    }

    public function test_migrasi_menggeser_jadwal_lama_tanpa_mengubah_tanggal_publik(): void
    {
        $artikel = Artikel::query()->create(['judul' => 'Artikel Lama', 'isi' => '<p>Isi</p>', 'terbit_pada' => '2025-03-03 04:31:13']);
        $draf = Artikel::query()->create(['judul' => 'Draf', 'isi' => '<p>Isi</p>']);
        $promo = Promo::query()->create(['nama_internal' => 'Promo', 'judul' => 'Promo', 'selesai_pada' => '2026-12-24 18:32:00']);
        $diubah = $artikel->fresh()->updated_at->toDateTimeString();

        $migrasi = require database_path('migrations/2026_12_20_200000_ubah_jadwal_artikel_dan_promo_dari_wib_ke_utc.php');
        $migrasi->up();

        $this->assertSame('2025-03-02 21:31:13', $artikel->fresh()->terbit_pada->toDateTimeString());
        $this->assertSame($diubah, $artikel->fresh()->updated_at->toDateTimeString());
        $this->assertNull($draf->fresh()->terbit_pada);
        $this->assertNull($promo->fresh()->mulai_pada);
        $this->assertSame('2026-12-24 11:32:00', $promo->fresh()->selesai_pada->toDateTimeString());

        $this->get('/artikel/'.$artikel->slug)->assertOk()->assertSee('2025-03-03T04:31:13+07:00', false)->assertSee('03 Maret 2025');

        $migrasi->down();
        $this->assertSame('2025-03-03 04:31:13', $artikel->fresh()->terbit_pada->toDateTimeString());
    }
}
