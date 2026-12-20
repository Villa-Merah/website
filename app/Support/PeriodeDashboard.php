<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * Rentang tanggal dari filter dashboard admin (7/30/90/365 hari atau kustom),
 * beserta periode sebelumnya dengan panjang sama untuk perbandingan.
 */
final class PeriodeDashboard
{
    public const PILIHAN = [
        '7' => '7 hari terakhir',
        '30' => '30 hari terakhir',
        '90' => '90 hari terakhir',
        '365' => '12 bulan terakhir',
        'kustom' => 'Pilih tanggal',
    ];

    private function __construct(
        public readonly Carbon $mulai,
        public readonly Carbon $selesai,
    ) {}

    /**
     * @param  array<string, mixed>|null  $filter
     */
    public static function dari(?array $filter): self
    {
        $periode = $filter['periode'] ?? '30';

        if ($periode === 'kustom' && filled($filter['mulai'] ?? null)) {
            $mulai = Carbon::parse($filter['mulai'])->startOfDay();
            $selesai = filled($filter['selesai'] ?? null) ? Carbon::parse($filter['selesai'])->startOfDay() : WaktuLokal::hariIni();

            return $selesai->lt($mulai) ? new self($selesai, $mulai) : new self($mulai, $selesai);
        }

        $hari = max(1, (int) $periode ?: 30);

        return new self(WaktuLokal::hariIni()->subDays($hari - 1), WaktuLokal::hariIni());
    }

    public function jumlahHari(): int
    {
        return (int) $this->mulai->diffInDays($this->selesai) + 1;
    }

    /**
     * Periode sebelumnya dengan jumlah hari yang sama.
     */
    public function sebelumnya(): self
    {
        $hari = $this->jumlahHari();

        return new self($this->mulai->copy()->subDays($hari), $this->mulai->copy()->subDay());
    }

    /**
     * Rentang panjang (> 3 bulan) ditampilkan per bulan agar grafik tetap terbaca.
     */
    public function perBulan(): bool
    {
        return $this->jumlahHari() > 92;
    }

    public function label(): string
    {
        return $this->mulai->translatedFormat('d M Y').' – '.$this->selesai->translatedFormat('d M Y');
    }

    /**
     * Rentang waktu untuk kolom timestamp (created_at): hari WIB dalam UTC.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public function rentangWaktu(): array
    {
        return [
            $this->mulai->copy()->shiftTimezone(WaktuLokal::ZONA)->startOfDay()->utc(),
            $this->selesai->copy()->shiftTimezone(WaktuLokal::ZONA)->endOfDay()->utc(),
        ];
    }

    /**
     * Rentang untuk kolom tanggal kalender ("tanggal" di kunjungan dan klik WhatsApp).
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public function rentangTanggal(): array
    {
        return [$this->mulai->copy()->startOfDay(), $this->selesai->copy()->endOfDay()];
    }

    /**
     * Persentase perubahan dibanding periode sebelumnya.
     */
    public static function perubahan(int|float $sekarang, int|float $sebelumnya): ?float
    {
        if ($sebelumnya == 0) {
            return $sekarang > 0 ? null : 0.0;
        }

        return round(($sekarang - $sebelumnya) / $sebelumnya * 100, 1);
    }
}
