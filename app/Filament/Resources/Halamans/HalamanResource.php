<?php

namespace App\Filament\Resources\Halamans;

use App\Filament\Resources\Halamans\Pages\CreateHalaman;
use App\Filament\Resources\Halamans\Pages\EditHalaman;
use App\Filament\Resources\Halamans\Pages\ListHalamans;
use App\Filament\Resources\Halamans\Schemas\HalamanForm;
use App\Filament\Resources\Halamans\Tables\HalamansTable;
use App\Models\Halaman;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class HalamanResource extends Resource
{
    protected static ?string $model = Halaman::class;

    protected static ?string $slug = 'halaman';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = 'Konten Situs';

    protected static ?int $navigationSort = 0;

    protected static ?string $modelLabel = 'Halaman';

    protected static ?string $pluralModelLabel = 'Halaman';

    protected static ?string $recordTitleAttribute = 'judul';

    public static function form(Schema $schema): Schema
    {
        return HalamanForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return HalamansTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHalamans::route('/'),
            'create' => CreateHalaman::route('/create'),
            'edit' => EditHalaman::route('/{record}/edit'),
        ];
    }
}
