<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\KhususSuperadmin;
use App\Support\PeriodeDashboard;
use App\Support\StatistikPengunjung;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class GrafikPengunjung extends ChartWidget
{
    use InteractsWithPageFilters;
    use KhususSuperadmin;

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = ['md' => 2, 'xl' => 3];

    protected ?string $heading = 'Tren pengunjung';

    protected ?string $maxHeight = '300px';

    protected ?string $pollingInterval = null;

    protected function getData(): array
    {
        $periode = PeriodeDashboard::dari($this->pageFilters);
        $data = StatistikPengunjung::kelompokkan(StatistikPengunjung::rentang($periode->mulai, $periode->selesai), $periode->perBulan());

        return [
            'datasets' => [
                [
                    'label' => 'Pengunjung unik',
                    'data' => $data->pluck('unik')->values()->all(),
                    'borderColor' => '#FCCB2A',
                    'backgroundColor' => 'rgba(252, 203, 42, 0.2)',
                    'fill' => true,
                    'tension' => 0.35,
                    'pointRadius' => 2,
                ],
                [
                    'label' => 'Tayangan halaman',
                    'data' => $data->pluck('tayangan')->values()->all(),
                    'borderColor' => '#6C8BE0',
                    'backgroundColor' => 'rgba(108, 139, 224, 0.12)',
                    'fill' => true,
                    'tension' => 0.35,
                    'pointRadius' => 2,
                ],
            ],
            'labels' => $data->keys()->all(),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }

    protected function getOptions(): array
    {
        return [
            'interaction' => ['intersect' => false, 'mode' => 'index'],
            'scales' => ['y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]],
        ];
    }
}
