<?php

namespace App\Filament\Resources\Artikels\Tables;

use App\Models\Artikel;
use App\Support\SkorEeat;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ArtikelsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                ImageColumn::make('pratinjau')
                    ->state(fn (Artikel $record): ?string => $record->sampul ? asset("{$record->sampul}-800.webp") : null)
                    ->imageHeight(48),
                TextColumn::make('judul')->searchable()->weight('bold')->wrap(),
                TextColumn::make('kategori')->badge(),
                TextColumn::make('status')
                    ->badge()
                    ->state(fn (Artikel $record): string => match (true) {
                        $record->terbit_pada === null => 'Draf',
                        $record->terbit_pada->isFuture() => 'Terjadwal',
                        default => 'Terbit',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'Terbit' => 'success',
                        'Terjadwal' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('skor_eeat')->label('Skor E-E-A-T')->badge()->sortable()
                    ->color(fn (int $state): string => SkorEeat::warna($state))
                    ->tooltip(fn (int $state): string => SkorEeat::predikat($state)),
                TextColumn::make('jumlah_view')->label('View')->numeric()->sortable()->icon(Heroicon::OutlinedEye),
                TextColumn::make('jumlah_share')->label('Share')->numeric()->sortable()->icon(Heroicon::OutlinedShare)
                    ->tooltip(fn (Artikel $record): ?string => collect($record->share_platform ?? [])
                        ->map(fn (int $jumlah, string $platform) => (Artikel::PLATFORM_SHARE[$platform] ?? $platform).": {$jumlah}")
                        ->implode(' · ') ?: null),
                TextColumn::make('terbit_pada')->label('Tanggal terbit')->dateTime('d M Y, H:i')->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(['terbit' => 'Terbit', 'terjadwal' => 'Terjadwal', 'draf' => 'Draf'])
                    ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                        'terbit' => $query->whereNotNull('terbit_pada')->where('terbit_pada', '<=', now()),
                        'terjadwal' => $query->where('terbit_pada', '>', now()),
                        'draf' => $query->whereNull('terbit_pada'),
                        default => $query,
                    }),
            ])
            ->recordActions([
                Action::make('lihat')
                    ->icon(Heroicon::OutlinedEye)
                    ->url(fn (Artikel $record): string => route('artikel.show', $record))
                    ->openUrlInNewTab()
                    ->visible(fn (Artikel $record): bool => $record->sudahTerbit()),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
