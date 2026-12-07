<?php

namespace App\Filament\Resources\Halamans\Tables;

use App\Models\Halaman;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class HalamansTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('urutan')
            ->reorderable('urutan')
            ->columns([
                TextColumn::make('judul')->searchable()->weight('bold')->wrap()
                    ->description(fn (Halaman $record): string => '/'.$record->slug),
                ToggleColumn::make('aktif')->label('Terbit'),
                IconColumn::make('tampil_menu')->label('Menu')->boolean(),
                IconColumn::make('tampil_footer')->label('Footer')->boolean(),
                TextColumn::make('updated_at')->label('Diubah')->since()->sortable(),
            ])
            ->recordActions([
                Action::make('lihat')
                    ->icon(Heroicon::OutlinedEye)
                    ->url(fn (Halaman $record): string => route('halaman.show', $record))
                    ->openUrlInNewTab(),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
