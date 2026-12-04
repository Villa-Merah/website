<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\KhususSuperadmin;
use App\Filament\Resources\Pendaftarans\PendaftaranResource;
use App\Models\Pendaftaran;
use App\Support\PeriodeDashboard;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class PendaftarPerCabang extends ChartWidget
{
    use InteractsWithPageFilters;
    use KhususSuperadmin;

    protected static ?int $sort = 7;

    protected int|string|array $columnSpan = ['md' => 1, 'xl' => 1];

    protected ?string $heading = 'Pendaftar per cabang';

    protected ?string $maxHeight = '260px';

    protected ?string $pollingInterval = null;

    protected function getData(): array
    {
        $periode = PeriodeDashboard::dari($this->pageFilters);
        $nama = PendaftaranResource::opsiCabang();

        $jumlah = Pendaftaran::query()
            ->whereBetween('created_at', $periode->rentangWaktu())
            ->selectRaw('cabang, COUNT(*) as jumlah')
            ->groupBy('cabang')
            ->pluck('jumlah', 'cabang');

        return [
            'datasets' => [[
                'data' => $jumlah->values()->map(fn ($n) => (int) $n)->all(),
                'backgroundColor' => ['#FCCB2A', '#1B398F', '#6C8BE0', '#C3CBE3', '#2E3F72'],
                'borderWidth' => 0,
            ]],
            'labels' => $jumlah->keys()->map(fn (string $kode) => $nama[$kode] ?? $kode)->all(),
        ];
    }

    protected function getType(): string
    {
        return 'pie';
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => ['legend' => ['position' => 'bottom']],
            'scales' => ['x' => ['display' => false], 'y' => ['display' => false]],
        ];
    }
}
