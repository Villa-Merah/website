<?php

namespace App\Filament\Resources\Programs;

use App\Filament\Resources\Programs\Pages\ManagePrograms;
use App\Models\Program;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

class ProgramResource extends Resource
{
    protected static ?string $model = Program::class;

    protected static ?string $slug = 'program';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string|UnitEnum|null $navigationGroup = 'Konten Situs';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'Program';

    protected static ?string $pluralModelLabel = 'Program';

    protected static ?string $recordTitleAttribute = 'judul';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('judul')->required()->maxLength(255),
                TextInput::make('kategori')->required()->maxLength(60)->datalist(['Seni Rupa & Desain', 'Arsitektur', 'Online', 'Lainnya']),
                TextInput::make('kode')->required()->alphaDash()->maxLength(40)->unique(ignoreRecord: true)
                    ->helperText('Dipakai sebagai tautan, mis. /program#arsitektur.'),
                TextInput::make('sorotan')->maxLength(255)->helperText('Satu kalimat keunggulan, tampil di kotak kuning.'),
                Textarea::make('ringkas')->label('Ringkasan')->required()->rows(3)->columnSpanFull(),
                TagsInput::make('paket')->placeholder('Ketik nama paket lalu Enter')->columnSpanFull(),
                Section::make('Tabel perbandingan')
                    ->description('Tampil di tabel halaman Program. Kolom yang kosong ditampilkan sebagai "–".')
                    ->columns(3)->columnSpanFull()
                    ->components([
                        TextInput::make('label')->label('Label kecil')->maxLength(40)->datalist(['Populer', 'Paket hemat', 'Unggulan', 'Baru'])
                            ->helperText('Mis. "Populer". Tulis hanya bila benar.'),
                        TextInput::make('untuk')->label('Untuk')->maxLength(100)->placeholder('Kelas XII & alumni'),
                        TextInput::make('jalur')->label('Jalur seleksi')->maxLength(100)->placeholder('SNBP / SNBT / Mandiri'),
                        TextInput::make('format')->label('Format')->maxLength(100)->placeholder('Tatap muka / Hybrid / Online'),
                        TextInput::make('durasi')->label('Durasi')->maxLength(60)->placeholder('± 6 bulan'),
                        TextInput::make('biaya')->label('Biaya')->maxLength(60)->placeholder('Rp 9.000.000')
                            ->helperText('Kosongkan untuk "Hubungi kami".'),
                    ]),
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
                TextColumn::make('judul')->searchable()->weight('bold'),
                TextColumn::make('kategori')->badge(),
                TextColumn::make('untuk'),
                TextColumn::make('biaya')->placeholder('Hubungi kami'),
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
            'index' => ManagePrograms::route('/'),
        ];
    }
}
