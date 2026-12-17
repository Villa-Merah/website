<?php

namespace App\Filament\Resources\Programs;

use App\Filament\Resources\Programs\Pages\ManagePrograms;
use App\Models\Program;
use App\Support\GambarResponsif;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\ImageEntry;
use Filament\Navigation\NavigationItem;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

use function Filament\Support\original_request;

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

    /**
     * Ikon menu per kategori; kategori lain memakai ikon topi wisuda.
     *
     * @var array<string, Heroicon>
     */
    private const IKON_KATEGORI = [
        'Seni Rupa & Desain' => Heroicon::OutlinedPaintBrush,
        'Arsitektur' => Heroicon::OutlinedBuildingLibrary,
        'Online' => Heroicon::OutlinedComputerDesktop,
        'Lainnya' => Heroicon::OutlinedSparkles,
    ];

    /**
     * Satu menu sidebar per kategori program (urut sesuai program utama), lalu "Semua program".
     *
     * @return array<NavigationItem>
     */
    public static function getNavigationItems(): array
    {
        $polaRute = static::getNavigationItemActiveRoutePattern();
        $menuAktif = fn (?string $kategori): bool => original_request()->routeIs($polaRute)
            && original_request()->query('kategori') === $kategori;

        return Program::query()->utama()->whereNotNull('kategori')->where('kategori', '!=', '')->terurut()
            ->pluck('kategori')->unique()->values()
            ->map(fn (string $kategori, int $urutan): NavigationItem => NavigationItem::make($kategori)
                ->key(static::class.'.'.$kategori)
                ->group('Program')
                ->icon(self::IKON_KATEGORI[$kategori] ?? Heroicon::OutlinedAcademicCap)
                ->sort($urutan)
                ->url(ManagePrograms::getUrl(['kategori' => $kategori]))
                ->isActiveWhen(fn (): bool => $menuAktif($kategori)))
            ->push(NavigationItem::make('Semua program')
                ->key(static::class)
                ->group('Program')
                ->icon(Heroicon::OutlinedQueueList)
                ->sort(99)
                ->url(ManagePrograms::getUrl())
                ->isActiveWhen(fn (): bool => $menuAktif(null)))
            ->all();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(2)->components(self::komponenForm());
    }

    /**
     * Isian program (dipakai form edit dan aksi "Tambah turunan").
     *
     * @return array<int, Component>
     */
    public static function komponenForm(bool $aksiTurunan = false): array
    {
        return [
            Select::make('parent_id')->label('Program utama')
                // Di aksi "Tambah turunan" program utama sudah pasti (baris yang diklik).
                ->hidden($aksiTurunan)
                ->options(fn (?Program $record): array => Program::query()->utama()->when($record, fn ($q) => $q->whereKeyNot($record->getKey()))->terurut()->pluck('judul', 'id')->all())
                ->placeholder('— Ini program utama —')
                ->live()
                ->disabled(fn (?Program $record): bool => (bool) $record?->turunan()->exists())
                ->helperText(fn (?Program $record): string => $record?->turunan()->exists()
                    ? 'Program ini punya turunan, jadi tetap menjadi program utama.'
                    : 'Pilih bila ini turunan, mis. "Gold" di bawah "Reguler Seni Rupa Desain". Kategori mengikuti program utama.')
                ->columnSpanFull(),
            TextInput::make('judul')->required()->maxLength(255),
            TextInput::make('kategori')->maxLength(60)->datalist(['Seni Rupa & Desain', 'Arsitektur', 'Lainnya'])
                ->hidden($aksiTurunan)
                ->required(fn (Get $get): bool => blank($get('parent_id')))
                ->disabled(fn (Get $get): bool => filled($get('parent_id')))
                ->helperText(fn (Get $get): ?string => filled($get('parent_id')) ? 'Otomatis sama dengan program utama.' : null),
            Select::make('metode')->label('Metode belajar')
                ->options(collect(Program::METODE)->mapWithKeys(fn (string $keterangan, string $metode): array => [$metode => "{$metode} ({$keterangan})"])->all())
                ->placeholder('— Tanpa metode —')
                ->hidden($aksiTurunan)
                ->disabled(fn (Get $get): bool => filled($get('parent_id')))
                ->helperText(fn (Get $get): string => filled($get('parent_id')) ? 'Otomatis sama dengan program utama.' : 'Mengelompokkan program di halaman Program dan menu.'),
            Select::make('jenis')->label('Jenis program')
                ->options(array_combine(Program::JENIS, Program::JENIS))
                ->placeholder('— Tanpa jenis —')
                ->hidden($aksiTurunan)
                ->disabled(fn (Get $get): bool => filled($get('parent_id')))
                ->helperText(fn (Get $get): ?string => filled($get('parent_id')) ? 'Otomatis sama dengan program utama.' : 'Kosongkan untuk Hybrid atau program Lainnya.'),
            TextInput::make('kode')->required()->alphaDash()->maxLength(40)->unique(ignoreRecord: ! $aksiTurunan)
                ->helperText('Alamat halaman detail, mis. /program/srd-gold.'),
            TextInput::make('sorotan')->maxLength(255)->helperText('Satu kalimat keunggulan, tampil di kotak kuning.'),
            Textarea::make('ringkas')->label('Ringkasan')->rows(3)->columnSpanFull()
                ->required(fn (Get $get): bool => ! $aksiTurunan && blank($get('parent_id')))
                ->helperText(fn (Get $get): ?string => filled($get('parent_id')) ? 'Boleh kosong: memakai ringkasan program utama.' : null),
            TagsInput::make('paket')->label('Paket (tanpa halaman sendiri)')->placeholder('Ketik nama paket lalu Enter')->columnSpanFull()
                ->helperText('Tampil sebagai label bila program ini belum punya turunan.')
                ->visible(fn (Get $get): bool => ! $aksiTurunan && blank($get('parent_id'))),
            Repeater::make('brosur')->label('Gambar brosur')->columnSpanFull()->reorderable()->grid(3)->defaultItems(0)->collapsible()
                ->helperText('Tampil di halaman detail program. JPG/PNG sampai 15 MB, otomatis diperkecil ke WebP.')
                ->itemLabel(fn (array $state): ?string => $state['label'] ?? null)
                ->components([
                    ImageEntry::make('pratinjau')->hiddenLabel()
                        ->state(fn (Get $get): ?string => filled($get('gambar')) ? asset($get('gambar').'-800.webp') : null)
                        ->imageHeight(160),
                    FileUpload::make('berkas')->label(fn (Get $get): string => filled($get('gambar')) ? 'Ganti gambar' : 'Unggah gambar')
                        ->image()->acceptedFileTypes(GambarResponsif::TIPE_UNGGAHAN)->disk('public')->directory('program/asli')->visibility('public')->maxSize(15 * 1024)
                        ->required(fn (Get $get): bool => blank($get('gambar'))),
                    Hidden::make('gambar'),
                    TextInput::make('label')->placeholder('Tatap muka / Online / Gelombang 2')->maxLength(60),
                    TextInput::make('alt')->label('Deskripsi gambar (alt)')->maxLength(200),
                ]),
            Section::make('Tabel perbandingan')
                ->description('Tampil di tabel halaman Program. Kolom yang kosong ditampilkan sebagai "–".')
                ->columns(3)->columnSpanFull()
                ->components([
                    TextInput::make('label')->label('Label kecil')->maxLength(40)->datalist(['Populer', 'Paket hemat', 'Unggulan', 'Baru'])
                        ->helperText('Mis. "Populer". Tulis hanya bila benar.'),
                    TextInput::make('untuk')->label('Untuk')->maxLength(100)->placeholder('Kelas XII & alumni'),
                    TextInput::make('jalur')->label('Jalur seleksi')->maxLength(100)->placeholder('SNBP / SNBT / Mandiri'),
                    TextInput::make('format')->label('Format')->maxLength(100)->placeholder('Tatap muka / Hybrid / Online'),
                    TextInput::make('durasi')->label('Lama belajar')->maxLength(60)->placeholder('9 bulan'),
                    TextInput::make('biaya')->label('Biaya')->maxLength(60)->placeholder('Rp 9.000.000')
                        ->helperText('Kosongkan untuk "Hubungi kami".'),
                ]),
            Section::make('Halaman detail (/program/kode)')
                ->description('Bagian yang dikosongkan tidak ditampilkan. Tulis hanya yang benar dan masih berlaku.')
                ->collapsible()->collapsed()->columnSpanFull()
                ->components([
                    Grid::make(3)->components([
                        TextInput::make('detail.angkatan')->label('Angkatan')->placeholder('Angkatan 2027'),
                        TextInput::make('detail.sesi')->label('Jumlah sesi')->placeholder('78 sesi · 120 menit'),
                        TextInput::make('detail.jadwal')->label('Hari belajar')->placeholder('Sabtu / Minggu'),
                        TextInput::make('detail.frekuensi')->label('Frekuensi')->placeholder('Seminggu 1×'),
                        TextInput::make('detail.mulai')->label('Mulai')->placeholder('Agustus 2027'),
                        TextInput::make('detail.akhir')->label('Selesai')->placeholder('April 2028'),
                        TextInput::make('detail.kelas')->label('Jumlah siswa')->placeholder('10 per kelas'),
                        TextInput::make('detail.lokasi')->label('Lokasi')->placeholder('Bandung · Jakarta · Online'),
                        TextInput::make('detail.catatan_biaya')->label('Catatan di bawah biaya')->placeholder('Bisa dicicil 2×'),
                        TextInput::make('detail.diskon')->label('Diskon spesial')->placeholder('Rp 6.000.000')->helperText('Kosong = tanpa diskon.'),
                        TextInput::make('detail.catatan_diskon')->label('Keterangan diskon')->placeholder('Untuk 10 pendaftar pertama di bulan ini'),
                    ]),
                    Textarea::make('detail.deskripsi')->label('Deskripsi pembuka')->rows(2)
                        ->helperText('Kosong = memakai Ringkasan.'),
                    Textarea::make('detail.cocok')->label('Cocok jika kamu… (satu poin per baris)')->rows(4),
                    Textarea::make('detail.kurikulum_intro')->label('Pengantar kurikulum')->rows(2),
                    Repeater::make('detail.kurikulum')->label('Modul kurikulum')->reorderable()->grid(2)->defaultItems(0)
                        ->components([
                            TextInput::make('judul')->required(),
                            Textarea::make('isi')->rows(2),
                        ]),
                    Textarea::make('detail.fasilitas')->label('Fasilitas (satu per baris)')->rows(5),
                    Repeater::make('detail.paket_harga')->label('Pilihan paket & harga')->reorderable()->grid(2)->defaultItems(0)
                        ->components([
                            TextInput::make('nama')->required(),
                            TextInput::make('label')->label('Label kecil')->placeholder('Hemat'),
                            Textarea::make('isi')->label('Keterangan')->rows(2),
                            TextInput::make('harga')->placeholder('Rp 9.000.000')->helperText('Kosong = "Hubungi kami".'),
                        ]),
                    Repeater::make('detail.faq')->label('FAQ program')->reorderable()->defaultItems(0)
                        ->components([
                            TextInput::make('tanya')->label('Pertanyaan')->required(),
                            Textarea::make('jawab')->label('Jawaban')->required()->rows(2),
                        ]),
                    Grid::make(3)->components([
                        Textarea::make('detail.testimoni_kutipan')->label('Kutipan testimoni')->rows(2)->columnSpan(3)
                            ->helperText('Hanya kutipan asli dari alumni yang sudah memberi izin.'),
                        TextInput::make('detail.testimoni_nama')->label('Nama alumni'),
                        TextInput::make('detail.testimoni_keterangan')->label('Keterangan')->placeholder('SMAK Penabur · alumni Intensif SNBT')->columnSpan(2),
                    ]),
                ]),
            Toggle::make('aktif')->default(true),
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('urutan')
            ->defaultSort('urutan')
            ->paginated(false)
            ->columns([
                TextColumn::make('judul')->searchable()->weight('bold')
                    ->formatStateUsing(fn (string $state, Program $record): string => $record->adalahTurunan() ? "↳ {$state}" : $state)
                    ->description(fn (Program $record): ?string => $record->adalahTurunan() ? 'Turunan: '.$record->induk?->judul : ($record->turunan_count ? $record->turunan_count.' turunan' : null)),
                TextColumn::make('kategori')->badge(),
                TextColumn::make('metode')->label('Metode')
                    ->state(fn (Program $record): string => implode(' · ', array_filter([$record->metode, $record->jenis])))
                    ->placeholder('–'),
                TextColumn::make('untuk'),
                TextColumn::make('biaya')->placeholder('Hubungi kami'),
                ToggleColumn::make('aktif'),
            ])
            ->filters([
                SelectFilter::make('metode')->label('Metode')
                    ->options(array_combine(array_keys(Program::METODE), array_keys(Program::METODE))),
                SelectFilter::make('parent_id')->label('Turunan dari')
                    ->options(fn (): array => Program::query()->utama()->terurut()->pluck('judul', 'id')->all()),
                TernaryFilter::make('jenis')->label('Jenis')
                    ->placeholder('Semua')->trueLabel('Program utama')->falseLabel('Turunan')
                    ->queries(true: fn (Builder $q) => $q->whereNull('parent_id'), false: fn (Builder $q) => $q->whereNotNull('parent_id')),
            ])
            ->recordActions([
                Action::make('tambahTurunan')->label('Tambah turunan')->icon(Heroicon::OutlinedPlus)->color('gray')
                    ->visible(fn (Program $record): bool => ! $record->adalahTurunan())
                    ->modalHeading(fn (Program $record): string => "Tambah turunan: {$record->judul}")
                    ->schema(self::komponenForm(aksiTurunan: true))
                    ->fillForm(fn (Program $record): array => ['kode' => $record->kode.'-', 'aktif' => true])
                    ->action(function (array $data, Program $record): void {
                        Program::query()->create([...$data, 'parent_id' => $record->id]);
                        Notification::make()->success()->title('Turunan ditambahkan')->send();
                    }),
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
