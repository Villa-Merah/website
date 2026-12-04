<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\KhususSuperadmin;
use App\Filament\Resources\Promos\PromoResource;
use App\Models\Promo;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class PerformaPromo extends TableWidget
{
    use KhususSuperadmin;

    protected static ?int $sort = 9;

    protected int|string|array $columnSpan = ['md' => 2, 'xl' => 2];

    protected static ?string $heading = 'Performa pop-up promo';

    public function table(Table $table): Table
    {
        return $table
            ->query(Promo::query()->orderByDesc('jumlah_tampil'))
            ->paginated([5, 10])
            ->defaultPaginationPageOption(5)
            ->recordUrl(fn (Promo $record): string => PromoResource::getUrl('edit', ['record' => $record]))
            ->columns([
                TextColumn::make('nama_internal')->label('Promo')->weight('bold')->limit(30),
                TextColumn::make('status')->badge()->state(fn (Promo $record): string => $record->status())
                    ->color(fn (string $state): string => $state === 'Tayang' ? 'success' : ($state === 'Terjadwal' ? 'warning' : 'gray')),
                TextColumn::make('jumlah_tampil')->label('Tampil')->numeric(),
                TextColumn::make('jumlah_klik')->label('Klik')->numeric(),
                TextColumn::make('ctr')->label('CTR')
                    ->state(fn (Promo $record): string => $record->ctr() === null ? '–' : number_format($record->ctr(), 1, ',', '.').'%'),
            ])
            ->emptyStateHeading('Belum ada promo')
            ->emptyStateDescription('Buat pop-up promo di menu Promo & Pop-up.');
    }
}
