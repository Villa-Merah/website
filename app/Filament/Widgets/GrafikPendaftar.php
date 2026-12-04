<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\KhususSuperadmin;
use App\Models\Pendaftaran;
use App\Support\PeriodeDashboard;
use Filament\Widgets\ChartWidget;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Support\Carbon;

class GrafikPendaftar extends ChartWidget
{
    use InteractsWithPageFilters;
    use KhususSuperadmin;

    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = ['md' => 2, 'xl' => 2];

    protected ?string $heading = 'Pendaftar per minat jurusan';

    protected ?string $maxHeight = '280px';

    protected ?string $pollingInterval = null;

    private const WARNA = [
        'Seni Rupa & Desain' => '#FCCB2A',
        'Arsitektur' => '#1B398F',
        'Belum yakin' => '#C3CBE3',
    ];

    protected function getData(): array
    {
        $periode = PeriodeDashboard::dari($this->pageFilters);
        $format = $periode->perBulan() ? 'M Y' : 'd M';

        $label = collect(range(0, $periode->jumlahHari() - 1))
            ->map(fn (int $i) => $periode->mulai->copy()->addDays($i)->translatedFormat($format))
            ->unique()->values();

        $pendaftar = Pendaftaran::query()
            ->whereBetween('created_at', $periode->rentangWaktu())
            ->get(['minat', 'created_at'])
            ->groupBy('minat')
            ->map(fn ($kelompok) => $kelompok->countBy(fn (Pendaftaran $p) => Carbon::parse($p->created_at)->translatedFormat($format)));

        return [
            'datasets' => collect(Pendaftaran::MINAT)->map(fn (string $minat) => [
                'label' => $minat,
                'data' => $label->map(fn (string $l) => $pendaftar[$minat][$l] ?? 0)->all(),
                'backgroundColor' => self::WARNA[$minat] ?? '#2E3F72',
                'borderRadius' => 4,
            ])->all(),
            'labels' => $label->all(),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): array
    {
        return [
            'scales' => [
                'x' => ['stacked' => true],
                'y' => ['stacked' => true, 'beginAtZero' => true, 'ticks' => ['precision' => 0]],
            ],
            'plugins' => ['legend' => ['position' => 'bottom']],
        ];
    }
}
