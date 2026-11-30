<?php

namespace App\Filament\Resources\Cabangs;

use App\Filament\Resources\Cabangs\Pages\ManageCabangs;
use App\Models\Cabang;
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

class CabangResource extends Resource
{
    protected static ?string $model = Cabang::class;

    protected static ?string $slug = 'cabang';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static string|UnitEnum|null $navigationGroup = 'Konten Situs';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'Cabang';

    protected static ?string $pluralModelLabel = 'Cabang';

    protected static ?string $recordTitleAttribute = 'nama';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('nama')->required()->maxLength(255),
                TextInput::make('kode')->required()->alphaDash()->maxLength(40)->unique(ignoreRecord: true)
                    ->helperText('Kode unik tanpa spasi, mis. bandung. Dipakai di data pendaftar, sebaiknya tidak diubah.'),
                TextInput::make('alamat')->required()->maxLength(255)->columnSpanFull(),
                TextInput::make('telepon')->maxLength(40),
                TextInput::make('wa')->label('Nomor WhatsApp (format 62…)')->required()->regex('/^62\d{8,13}$/')->placeholder('6285720070066'),
                TextInput::make('wa_label')->label('Nomor WhatsApp (tampilan)')->required()->placeholder('0857-2007-0066'),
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
                TextColumn::make('alamat')->wrap(),
                TextColumn::make('wa_label')->label('WhatsApp'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageCabangs::route('/'),
        ];
    }
}
