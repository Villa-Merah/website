<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\KhususSuperadmin;
use App\Models\Kunjungan;
use App\Support\PeriodeDashboard;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget;

class HalamanTeratas extends TableWidget
{
    use InteractsWithPageFilters;
    use KhususSuperadmin;

    protected static ?int $sort = 8;

    protected int|string|array $columnSpan = ['md' => 2, 'xl' => 2];

    protected static ?string $heading = 'Halaman paling banyak dibuka';

    public function table(Table $table): Table
    {
        $periode = PeriodeDashboard::dari($this->pageFilters);

        return $table
            // Dibungkus subquery: Filament menambah ORDER BY id, yang ditolak MySQL ONLY_FULL_GROUP_BY
            // bila langsung diterapkan ke query GROUP BY.
            ->query(
                Kunjungan::query()->fromSub(
                    Kunjungan::query()
                        ->whereBetween('tanggal', $periode->rentangTanggal())
                        ->selectRaw('MIN(id) as id, path, COUNT(*) as tayangan, COUNT(DISTINCT pengunjung) as unik')
                        ->groupBy('path'),
                    'kunjungan'
                )
            )
            ->defaultSort('tayangan', 'desc')
            ->paginated([5, 10, 25])
            ->defaultPaginationPageOption(5)
            ->columns([
                TextColumn::make('path')->label('Halaman')->limit(45)
                    ->url(fn (Kunjungan $record): string => url($record->path))->openUrlInNewTab(),
                TextColumn::make('tayangan')->label('Tayangan')->numeric()->sortable(),
                TextColumn::make('unik')->label('Pengunjung')->numeric()->sortable(),
            ])
            ->emptyStateHeading('Belum ada kunjungan di periode ini');
    }
}
