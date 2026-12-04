<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\KhususSuperadmin;
use App\Support\PeriodeDashboard;
use App\Support\StatistikPengunjung;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;

class SumberPengunjung extends ChartWidget
{
    use InteractsWithPageFilters;
    use KhususSuperadmin;

    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = ['md' => 2, 'xl' => 1];

    protected ?string $heading = 'Sumber pengunjung';

    protected ?string $maxHeight = '300px';

    protected ?string $pollingInterval = null;

    protected function getData(): array
    {
        $periode = PeriodeDashboard::dari($this->pageFilters);
        $sumber = StatistikPengunjung::sumber($periode->mulai, $periode->selesai);

        return [
            'datasets' => [[
                'data' => $sumber->values()->all(),
                'backgroundColor' => ['#FCCB2A', '#1B398F', '#6C8BE0', '#C3CBE3', '#2E3F72', '#F5A524'],
                'borderWidth' => 0,
            ]],
            'labels' => $sumber->keys()->all(),
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getOptions(): array
    {
        return [
            'cutout' => '62%',
            'plugins' => ['legend' => ['position' => 'bottom']],
            'scales' => ['x' => ['display' => false], 'y' => ['display' => false]],
        ];
    }
}
