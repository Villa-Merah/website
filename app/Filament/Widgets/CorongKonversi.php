<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\KhususSuperadmin;
use App\Models\Pendaftaran;
use App\Support\PeriodeDashboard;
use App\Support\StatistikPengunjung;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

/**
 * Corong: pengunjung → pendaftar → dihubungi → ikut trial → mendaftar program.
 * Tahap dihitung kumulatif dari status pendaftar yang diisi admin.
 */
class CorongKonversi extends ChartWidget
{
    use InteractsWithPageFilters;
    use KhususSuperadmin;

    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = ['md' => 2, 'xl' => 2];

    protected ?string $heading = 'Corong konversi';

    protected ?string $description = 'Dari kunjungan sampai mendaftar program. Perbarui status pendaftar agar corong akurat.';

    protected ?string $maxHeight = '280px';

    protected ?string $pollingInterval = null;

    /**
     * @return array<string, int>
     */
    public function tahap(): array
    {
        $periode = PeriodeDashboard::dari($this->pageFilters);
        $pendaftar = Pendaftaran::query()->whereBetween('created_at', $periode->rentangWaktu());
        $jumlah = fn (array $status) => (clone $pendaftar)->whereIn('status', $status)->count();

        return [
            'Pengunjung' => StatistikPengunjung::rentang($periode->mulai, $periode->selesai)->sum('unik'),
            'Isi form' => (clone $pendaftar)->count(),
            'Dihubungi' => $jumlah(['dihubungi', 'trial', 'daftar']),
            'Ikut trial' => $jumlah(['trial', 'daftar']),
            'Mendaftar' => $jumlah(['daftar']),
        ];
    }

    protected function getData(): array
    {
        $tahap = $this->tahap();
        $awal = max(1, $tahap['Pengunjung']);

        return [
            'datasets' => [[
                'label' => 'Jumlah',
                'data' => array_values($tahap),
                'backgroundColor' => ['#2E3F72', '#1B398F', '#6C8BE0', '#F5A524', '#FCCB2A'],
                'borderRadius' => 6,
            ]],
            'labels' => collect($tahap)->map(fn (int $nilai, string $nama) => $nama === 'Pengunjung'
                ? $nama
                : $nama.' ('.number_format($nilai / $awal * 100, 1, ',', '.').'%)')->values()->all(),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): array
    {
        return [
            'indexAxis' => 'y',
            'plugins' => ['legend' => ['display' => false]],
            'scales' => ['x' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]],
        ];
    }
}
