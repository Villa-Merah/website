<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\KhususSuperadmin;
use App\Filament\Resources\Artikels\ArtikelResource;
use App\Models\Artikel;
use App\Support\SkorEeat;
use App\Support\WaktuLokal;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class ArtikelTeratas extends TableWidget
{
    use KhususSuperadmin;

    protected static ?int $sort = 10;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Artikel paling banyak dibaca';

    public function table(Table $table): Table
    {
        return $table
            ->query(Artikel::query()->terbit()->orderByDesc('jumlah_view'))
            ->paginated([5, 10])
            ->defaultPaginationPageOption(5)
            ->recordUrl(fn (Artikel $record): string => ArtikelResource::getUrl('edit', ['record' => $record]))
            ->columns([
                TextColumn::make('judul')->wrap()->weight('bold'),
                TextColumn::make('jumlah_view')->label('View')->numeric(),
                TextColumn::make('jumlah_share')->label('Share')->numeric(),
                TextColumn::make('skor_eeat')->label('Skor E-E-A-T')->badge()->color(fn (int $state): string => SkorEeat::warna($state)),
                TextColumn::make('terbit_pada')->label('Terbit')->date('d M Y', WaktuLokal::ZONA),
            ]);
    }
}
