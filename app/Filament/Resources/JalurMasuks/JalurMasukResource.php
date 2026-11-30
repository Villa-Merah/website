<?php

namespace App\Filament\Resources\JalurMasuks;

use App\Filament\Resources\JalurMasuks\Pages\ManageJalurMasuks;
use App\Models\JalurMasuk;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class JalurMasukResource extends Resource
{
    protected static ?string $model = JalurMasuk::class;

    protected static ?string $slug = 'jalur-masuk';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMap;

    protected static string|UnitEnum|null $navigationGroup = 'Konten Situs';

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'Jalur Masuk';

    protected static ?string $pluralModelLabel = 'Jalur Masuk';

    protected static ?string $recordTitleAttribute = 'nama';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('nama')->required()->maxLength(255)->placeholder('SNBP'),
                TextInput::make('waktu')->required()->maxLength(255)->placeholder('Februari'),
                TextInput::make('penilaian')->label('Bentuk penilaian')->required()->maxLength(255)->columnSpanFull(),
                TextInput::make('jurusan')->required()->maxLength(255)->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('urutan')
            ->defaultSort('urutan')
            ->paginated(false)
            ->columns([
                TextColumn::make('nama')->weight('bold'),
                TextColumn::make('penilaian')->wrap(),
                TextColumn::make('waktu'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageJalurMasuks::route('/'),
        ];
    }
}
