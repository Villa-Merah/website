<?php

namespace App\Filament\Resources\Promos;

use App\Filament\Resources\Promos\Pages\CreatePromo;
use App\Filament\Resources\Promos\Pages\EditPromo;
use App\Filament\Resources\Promos\Pages\ListPromos;
use App\Models\Promo;
use App\Support\GambarResponsif;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ReplicateAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class PromoResource extends Resource
{
    protected static ?string $model = Promo::class;

    protected static ?string $slug = 'promo';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGift;

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Promo & Pop-up';

    protected static ?string $modelLabel = 'Promo';

    protected static ?string $pluralModelLabel = 'Promo & Pop-up';

    protected static ?string $recordTitleAttribute = 'nama_internal';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Group::make()->columnSpan(['lg' => 2])->components([
                    Section::make('Isi pop-up')->columns(2)->components([
                        TextInput::make('nama_internal')->label('Nama internal')->required()->maxLength(255)
                            ->placeholder('Promo pendaftaran Januari')->helperText('Hanya terlihat di admin & laporan GA4.')->columnSpanFull(),
                        TextInput::make('label')->label('Label kuning')->maxLength(60)->placeholder('Promo terbatas'),
                        TextInput::make('judul')->required()->maxLength(255)->placeholder('Gratis biaya pendaftaran'),
                        Textarea::make('deskripsi')->rows(3)->maxLength(500)->columnSpanFull()
                            ->helperText('Singkat dan jujur. Tulis syarat utama, mis. "untuk 10 pendaftar pertama bulan ini".'),
                        FileUpload::make('berkas')->label('Gambar (opsional)')->image()->acceptedFileTypes(GambarResponsif::TIPE_UNGGAHAN)->disk('public')->directory('promo/asli')->visibility('public')
                            ->maxSize(10 * 1024)->helperText('Rasio 16:9 paling pas. Otomatis diperkecil ke WebP.')->columnSpanFull(),
                    ]),
                    Section::make('Tombol aksi')->columns(2)->components([
                        TextInput::make('tombol_teks')->label('Teks tombol')->required()->maxLength(60)->default('Daftar Trial Class'),
                        Select::make('tujuan')->label('Tujuan tombol')->options(Promo::TUJUAN)->required()->default('daftar')->live(),
                        TextInput::make('tujuan_url')->label('Tautan')->url()->columnSpanFull()
                            ->visible(fn (Get $get): bool => $get('tujuan') === 'url')
                            ->required(fn (Get $get): bool => $get('tujuan') === 'url'),
                    ]),
                    Section::make('Kapan pop-up muncul')->columns(2)->components([
                        Radio::make('pemicu')->options(Promo::PEMICU)->default('tunda')->required()->live()->columnSpanFull(),
                        TextInput::make('tunda_detik')->label('Tunda (detik)')->numeric()->minValue(1)->maxValue(120)->default(5)
                            ->visible(fn (Get $get): bool => $get('pemicu') === 'tunda'),
                        TextInput::make('scroll_persen')->label('Setelah menggulir (%)')->numeric()->minValue(10)->maxValue(100)->default(50)->suffix('%')
                            ->visible(fn (Get $get): bool => $get('pemicu') === 'scroll'),
                        Select::make('frekuensi')->label('Seberapa sering')->options(Promo::FREKUENSI)->default('hari')->required()->live(),
                        TextInput::make('frekuensi_hari')->label('Muncul lagi setelah')->numeric()->minValue(1)->maxValue(90)->default(3)->suffix('hari')
                            ->visible(fn (Get $get): bool => $get('frekuensi') === 'hari'),
                        CheckboxList::make('halaman')->label('Tampil di halaman')->options(Promo::HALAMAN)->columns(2)->columnSpanFull()
                            ->helperText('Kosongkan untuk menampilkan di semua halaman. Pop-up tidak muncul tepat setelah pengunjung mengirim form.'),
                    ]),
                ]),

                Group::make()->columnSpan(['lg' => 1])->components([
                    Section::make('Status & jadwal')->components([
                        Toggle::make('aktif')->default(true),
                        DateTimePicker::make('mulai_pada')->label('Mulai tayang')->seconds(false)->helperText('Kosongkan = mulai sekarang.'),
                        DateTimePicker::make('selesai_pada')->label('Selesai tayang')->seconds(false)->after('mulai_pada')
                            ->helperText('Pop-up otomatis berhenti setelah tanggal ini.'),
                        Toggle::make('hitung_mundur')->label('Tampilkan hitung mundur')
                            ->helperText('Hanya ke tanggal selesai yang benar-benar berlaku. Jangan memakai batas waktu palsu.')
                            ->disabled(fn (Get $get): bool => blank($get('selesai_pada'))),
                    ]),
                    Section::make('Hasil')->visibleOn('edit')->components([
                        // Hanya tampilan (bukan isian), supaya tidak ikut divalidasi saat promo disimpan.
                        TextEntry::make('jumlah_tampil')->label('Tampil')->numeric(),
                        TextEntry::make('jumlah_klik')->label('Klik tombol')->numeric(),
                        TextEntry::make('jumlah_tutup')->label('Ditutup')->numeric(),
                    ]),
                ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('urutan')
            ->defaultSort('urutan')
            ->description('Jika beberapa promo tayang di halaman yang sama, yang paling atas yang ditampilkan. Seret untuk mengatur prioritas.')
            ->columns([
                TextColumn::make('nama_internal')->label('Promo')->weight('bold')->searchable()
                    ->description(fn (Promo $record): string => $record->judul),
                TextColumn::make('status')->badge()->state(fn (Promo $record): string => $record->status())
                    ->color(fn (string $state): string => match ($state) {
                        'Tayang' => 'success',
                        'Terjadwal' => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('selesai_pada')->label('Selesai')->dateTime('d M Y, H:i')->placeholder('Tanpa batas'),
                TextColumn::make('jumlah_tampil')->label('Tampil')->numeric()->sortable(),
                TextColumn::make('jumlah_klik')->label('Klik')->numeric()->sortable(),
                TextColumn::make('ctr')->label('CTR')->state(fn (Promo $record): string => $record->ctr() === null ? '–' : number_format($record->ctr(), 1, ',', '.').'%'),
                ToggleColumn::make('aktif'),
            ])
            ->recordActions([
                Action::make('pratinjau')->icon(Heroicon::OutlinedEye)->color('gray')
                    ->url(fn (Promo $record): string => route(collect($record->halaman ?: ['beranda'])->map(fn ($h) => str_replace('.*', '.index', $h))->first()).'?promo_pratinjau='.$record->id)
                    ->openUrlInNewTab(),
                EditAction::make(),
                ReplicateAction::make()->label('Duplikat')
                    ->mutateRecordDataUsing(fn (array $data): array => [...$data, 'nama_internal' => $data['nama_internal'].' (salinan)', 'aktif' => false])
                    ->beforeReplicaSaved(fn (Promo $replica) => $replica->forceFill(['jumlah_tampil' => 0, 'jumlah_klik' => 0, 'jumlah_tutup' => 0])),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPromos::route('/'),
            'create' => CreatePromo::route('/create'),
            'edit' => EditPromo::route('/{record}/edit'),
        ];
    }
}
