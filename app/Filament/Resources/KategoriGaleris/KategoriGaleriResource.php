<?php

namespace App\Filament\Resources\KategoriGaleris;

use App\Filament\Resources\KategoriGaleris\Pages\ManageKategoriGaleris;
use App\Models\KategoriGaleri;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

class KategoriGaleriResource extends Resource
{
    protected static ?string $model = KategoriGaleri::class;

    protected static ?string $slug = 'kategori-galeri';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static string|UnitEnum|null $navigationGroup = 'Galeri & Testimoni';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'Kategori Galeri';

    protected static ?string $pluralModelLabel = 'Kategori Galeri';

    protected static ?string $recordTitleAttribute = 'nama';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('nama')->required()->maxLength(100)
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (?string $state, Set $set, string $operation): void {
                        if ($operation === 'create') {
                            $set('slug', Str::slug((string) $state));
                        }
                    }),
                TextInput::make('slug')->label('Slug (alamat bagian)')
                    ->required()->alphaDash()->maxLength(30)
                    ->unique(ignoreRecord: true)
                    ->disabledOn('edit')
                    ->helperText('Dipakai untuk tautan galeri#slug. Tidak bisa diubah setelah dibuat.'),
                Textarea::make('deskripsi')->rows(2)->maxLength(500)->columnSpanFull()
                    ->helperText('Tampil di bawah judul kategori di halaman Galeri. Opsional.'),
                Select::make('tata_letak')->label('Tata letak')->options(KategoriGaleri::TATA_LETAK)
                    ->default('masonry')->selectablePlaceholder(false)->required(),
                TextInput::make('keterangan_foto')->label('Keterangan seragam di bawah foto')->maxLength(100)
                    ->helperText('Kosongkan untuk memakai judul masing-masing foto.'),
                Toggle::make('aktif')->label('Tampil di halaman Galeri')->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('urutan')
            ->defaultSort('urutan')
            ->columns([
                TextColumn::make('nama')->weight('bold')->searchable()
                    ->description(fn (KategoriGaleri $record): string => '#'.$record->jangkar()),
                TextColumn::make('foto_count')->label('Jumlah foto')->counts('foto'),
                TextColumn::make('tata_letak')->label('Tata letak')->badge()
                    ->formatStateUsing(fn (string $state): string => Str::before(KategoriGaleri::TATA_LETAK[$state] ?? $state, ' (')),
                ToggleColumn::make('aktif'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()->hidden(fn (KategoriGaleri $record): bool => ! $record->bisaDihapus()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageKategoriGaleris::route('/'),
        ];
    }
}
