<?php

namespace App\Filament\Resources\Alumnis;

use App\Filament\Resources\Alumnis\Pages\ManageAlumnis;
use App\Models\Alumni;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

class AlumniResource extends Resource
{
    protected static ?string $model = Alumni::class;

    protected static ?string $slug = 'alumni';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    protected static string|UnitEnum|null $navigationGroup = 'Galeri & Testimoni';

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'Alumni Diterima';

    protected static ?string $pluralModelLabel = 'Alumni Diterima';

    protected static ?string $recordTitleAttribute = 'nama';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('nama')->required()->maxLength(255)->helperText('Hanya dengan izin siswa.'),
                TextInput::make('kampus')->required()->maxLength(255)->placeholder('ITB'),
                TextInput::make('jurusan')->required()->maxLength(255)->placeholder('FSRD'),
                Select::make('jalur')->options(['SNBP' => 'SNBP', 'SNBT' => 'SNBT', 'Mandiri' => 'Mandiri']),
                TextInput::make('tahun')->maxLength(10)->placeholder('2026'),
                Toggle::make('aktif')->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('urutan')
            ->defaultSort('urutan')
            ->paginated(false)
            ->columns([
                TextColumn::make('nama')->searchable()->weight('bold'),
                TextColumn::make('kampus'),
                TextColumn::make('jurusan'),
                TextColumn::make('jalur')->badge(),
                TextColumn::make('tahun'),
                ToggleColumn::make('aktif'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageAlumnis::route('/'),
        ];
    }
}
