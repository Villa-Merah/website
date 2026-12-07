<?php

namespace App\Filament\Resources\Galeris;

use App\Filament\Resources\Galeris\Pages\ManageGaleris;
use App\Models\Galeri;
use App\Models\KategoriGaleri;
use App\Support\GambarResponsif;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class GaleriResource extends Resource
{
    protected static ?string $model = Galeri::class;

    protected static ?string $slug = 'galeri';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|UnitEnum|null $navigationGroup = 'Galeri & Testimoni';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'Foto Galeri';

    protected static ?string $pluralModelLabel = 'Galeri';

    protected static ?string $recordTitleAttribute = 'judul';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                FileUpload::make('berkas')
                    ->label('Foto')
                    ->image()->acceptedFileTypes(GambarResponsif::TIPE_UNGGAHAN)
                    ->disk('public')
                    ->directory('galeri/asli')
                    ->visibility('public')
                    ->maxSize(15 * 1024)
                    ->required(fn (?Galeri $record): bool => blank($record?->gambar))
                    ->helperText('JPG/PNG sampai 15 MB. Otomatis diperkecil ke WebP. Pastikan sudah ada izin siswa.')
                    ->columnSpanFull(),
                Select::make('kategori')->options(fn (): array => KategoriGaleri::pilihan())->required()->default('karya')
                    ->helperText('Kategori baru dibuat di menu Kategori Galeri.'),
                TextInput::make('judul')->required()->maxLength(255),
                Textarea::make('alt')
                    ->label('Deskripsi gambar (alt)')
                    ->required()
                    ->maxLength(300)
                    ->rows(2)
                    ->helperText('Jelaskan isi foto dalam satu kalimat. Penting untuk SEO dan pembaca layar.')
                    ->columnSpanFull(),
                Toggle::make('tampil_beranda')->label('Tampil di Beranda'),
                Toggle::make('aktif')->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('urutan')
            ->defaultSort('urutan')
            ->columns([
                ImageColumn::make('pratinjau')
                    ->state(fn (Galeri $record): ?string => $record->gambar ? asset("{$record->gambar}-800.webp") : null)
                    ->imageHeight(64),
                TextColumn::make('judul')->searchable()->weight('bold')->wrap(),
                TextColumn::make('kategoriGaleri.nama')->label('Kategori')->badge(),
                ToggleColumn::make('tampil_beranda')->label('Beranda'),
                ToggleColumn::make('aktif'),
            ])
            ->filters([
                SelectFilter::make('kategori')->options(fn (): array => KategoriGaleri::pilihan()),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageGaleris::route('/'),
        ];
    }
}
