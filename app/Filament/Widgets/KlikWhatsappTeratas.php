<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\KhususSuperadmin;
use App\Models\KlikWhatsapp;
use App\Support\PeriodeDashboard;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget;

class KlikWhatsappTeratas extends TableWidget
{
    use InteractsWithPageFilters;
    use KhususSuperadmin;

    protected static ?int $sort = 9;

    protected int|string|array $columnSpan = ['md' => 2, 'xl' => 2];

    protected static ?string $heading = 'Klik WhatsApp per cabang & sumber';

    public function table(Table $table): Table
    {
        $periode = PeriodeDashboard::dari($this->pageFilters);

        return $table
            // Dibungkus subquery: Filament menambah ORDER BY id, yang ditolak MySQL ONLY_FULL_GROUP_BY
            // bila langsung diterapkan ke query GROUP BY.
            ->query(
                KlikWhatsapp::query()->fromSub(
                    KlikWhatsapp::query()
                        ->whereBetween('tanggal', $periode->rentangTanggal())
                        ->selectRaw("MIN(id) as id, cabang, COALESCE(sumber, 'Langsung / lainnya') as asal, COUNT(*) as klik, COUNT(DISTINCT pengunjung) as orang")
                        ->groupBy('cabang', 'asal'),
                    'klik_whatsapp'
                )
            )
            ->defaultSort('klik', 'desc')
            ->paginated([5, 10, 25])
            ->defaultPaginationPageOption(5)
            ->columns([
                TextColumn::make('cabang')->label('Cabang (nomor WA)'),
                TextColumn::make('asal')->label('Sumber pengunjung'),
                TextColumn::make('klik')->label('Klik')->numeric()->sortable(),
                TextColumn::make('orang')->label('Pengunjung')->numeric()->sortable(),
            ])
            ->emptyStateHeading('Belum ada klik WhatsApp di periode ini');
    }
}
