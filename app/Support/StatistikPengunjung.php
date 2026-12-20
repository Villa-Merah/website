<?php

namespace App\Support;

use App\Models\Kunjungan;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Angka pengunjung dari tabel kunjungan.
 * "Pengunjung" = pengunjung unik per hari (hash harian), dijumlahkan untuk rentang hari.
 */
class StatistikPengunjung
{
    /**
     * @return Collection<string, array{unik: int, tayangan: int}> key = Y-m-d, lengkap tiap hari.
     */
    public static function harian(int $hari): Collection
    {
        return self::rentang(WaktuLokal::hariIni()->subDays($hari - 1), WaktuLokal::hariIni());
    }

    /**
     * @return Collection<string, array{unik: int, tayangan: int}> key = Y-m-d, lengkap tiap hari.
     */
    public static function rentang(Carbon $mulai, Carbon $selesai): Collection
    {
        $data = Kunjungan::query()
            ->whereBetween('tanggal', [$mulai->copy()->startOfDay(), $selesai->copy()->endOfDay()])
            ->selectRaw('tanggal, COUNT(DISTINCT pengunjung) as unik, COUNT(*) as tayangan')
            ->groupBy('tanggal')
            ->get()
            ->keyBy(fn ($baris) => Carbon::parse($baris->tanggal)->toDateString());

        $hari = (int) $mulai->diffInDays($selesai) + 1;

        return collect(range(0, $hari - 1))->mapWithKeys(function (int $i) use ($mulai, $data) {
            $tanggal = $mulai->copy()->addDays($i)->toDateString();

            return [$tanggal => [
                'unik' => (int) ($data[$tanggal]->unik ?? 0),
                'tayangan' => (int) ($data[$tanggal]->tayangan ?? 0),
            ]];
        });
    }

    public static function totalUnik(): int
    {
        return DB::query()
            ->fromSub(Kunjungan::query()->select('tanggal', 'pengunjung')->distinct(), 'unik')
            ->count();
    }

    /**
     * Jumlah pengunjung unik per sumber (domain asal) dalam rentang.
     *
     * @return Collection<string, int>
     */
    public static function sumber(int|Carbon $mulaiAtauHari, ?Carbon $selesai = null, int $batas = 6): Collection
    {
        $mulai = $mulaiAtauHari instanceof Carbon ? $mulaiAtauHari : WaktuLokal::hariIni()->subDays($mulaiAtauHari - 1);
        $selesai ??= WaktuLokal::hariIni();

        $unik = Kunjungan::query()
            ->whereBetween('tanggal', [$mulai->copy()->startOfDay(), $selesai->copy()->endOfDay()])
            ->select('sumber', 'tanggal', 'pengunjung')
            ->distinct();

        return DB::query()
            ->fromSub($unik, 'unik')
            ->selectRaw("COALESCE(sumber, 'Langsung / lainnya') as asal, COUNT(*) as jumlah")
            ->groupBy('asal')
            ->orderByDesc('jumlah')
            ->limit($batas)
            ->pluck('jumlah', 'asal')
            ->map(fn ($jumlah) => (int) $jumlah);
    }

    /**
     * Kelompokkan data harian per bulan (untuk rentang panjang).
     *
     * @param  Collection<string, array<string, int>>  $harian
     * @return Collection<string, array<string, int>> key = label tampilan
     */
    public static function kelompokkan(Collection $harian, bool $perBulan): Collection
    {
        if (! $perBulan) {
            return $harian->mapWithKeys(fn (array $nilai, string $tanggal) => [Carbon::parse($tanggal)->translatedFormat('d M') => $nilai]);
        }

        return $harian
            ->groupBy(fn (array $nilai, string $tanggal) => Carbon::parse($tanggal)->translatedFormat('M Y'), preserveKeys: true)
            ->map(fn (Collection $bulan) => collect($bulan->first())->keys()->mapWithKeys(fn (string $kunci) => [$kunci => $bulan->sum($kunci)])->all());
    }
}
