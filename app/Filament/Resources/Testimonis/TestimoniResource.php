<?php

namespace App\Filament\Resources\Testimonis;

use App\Filament\Resources\Testimonis\Pages\ManageTestimonis;
use App\Models\Testimoni;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

class TestimoniResource extends Resource
{
    protected static ?string $model = Testimoni::class;

    protected static ?string $slug = 'testimoni';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string|UnitEnum|null $navigationGroup = 'Galeri & Testimoni';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'Testimoni';

    protected static ?string $pluralModelLabel = 'Testimoni';

    protected static ?string $recordTitleAttribute = 'nama';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('nama')->required()->maxLength(255),
                TextInput::make('hasil')->label('Hasil (kampus & jurusan)')->required()->maxLength(255)->placeholder('Diterima FSRD ITB'),
                Textarea::make('kutipan')->rows(4)->columnSpanFull()->helperText('Salin kata-kata asli siswa/orang tua. Pastikan sudah ada izin.'),
                Toggle::make('tampil_beranda')->label('Tampil di Beranda'),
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
                TextColumn::make('hasil'),
                IconColumn::make('kutipan')->label('Ada kutipan')->boolean()->state(fn ($record): bool => filled($record->kutipan)),
                ToggleColumn::make('tampil_beranda')->label('Beranda'),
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
            'index' => ManageTestimonis::route('/'),
        ];
    }
}
