<?php

namespace App\Filament\Resources\Artikels\Schemas;

use App\Models\Artikel;
use App\Support\GambarResponsif;
use App\Support\SkorEeat;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

class ArtikelForm
{
    /** Field yang ikut dinilai skor E-E-A-T. */
    private const DINILAI = [
        'judul', 'isi', 'meta_judul', 'meta_deskripsi', 'kata_kunci', 'penulis_nama', 'penulis_peran',
        'penulis_bio', 'peninjau_nama', 'sumber', 'tldr', 'faq',
    ];

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Group::make()->columnSpan(['lg' => 2])->components([
                    Section::make('Isi artikel')->components([
                        TextInput::make('judul')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Get $get, Set $set, ?string $state, ?Artikel $record) {
                                if (! $record && blank($get('slug'))) {
                                    $set('slug', Str::slug((string) $state));
                                }
                            }),
                        RichEditor::make('isi')
                            ->required()
                            ->live(onBlur: true)
                            ->toolbarButtons([
                                ['bold', 'italic', 'underline', 'strike', 'link', 'highlight'],
                                ['h2', 'h3', 'lead'],
                                ['alignStart', 'alignCenter', 'alignEnd'],
                                ['blockquote', 'bulletList', 'orderedList', 'horizontalRule'],
                                ['attachFiles', 'table'],
                                ['clearFormatting', 'undo', 'redo'],
                            ])
                            ->fileAttachmentsDisk('public')
                            ->fileAttachmentsDirectory('artikel/lampiran')
                            ->fileAttachmentsVisibility('public')
                            ->fileAttachmentsAcceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif'])
                            ->fileAttachmentsMaxSize(5 * 1024)
                            ->resizableImages()
                            ->helperText('Sisipkan gambar: taruh kursor di tempat gambar, klik ikon klip kertas (Lampirkan file), pilih gambar (JPG/PNG/WebP, maks. 5 MB), lalu isi teks alternatif. Tarik sudut gambar untuk mengubah ukurannya. Pakai Heading 2/3 untuk subjudul.')
                            ->extraInputAttributes(['style' => 'min-height: 24rem']),
                    ]),

                    Section::make('Ringkasan & FAQ untuk mesin AI (GEO)')
                        ->icon(Heroicon::OutlinedSparkles)
                        ->description('ChatGPT, Gemini, dan Google AI Overview paling sering mengutip jawaban yang singkat, lugas, dan berbentuk tanya-jawab.')
                        ->collapsible()
                        ->components([
                            Textarea::make('tldr')->label('Ringkasan jawaban (TL;DR)')->rows(3)->maxLength(600)->live(onBlur: true)
                                ->helperText('2–3 kalimat yang langsung menjawab inti judul. Tampil di atas isi artikel.'),
                            Repeater::make('faq')->label('FAQ')->live()->collapsible()->reorderable()->addActionLabel('Tambah pertanyaan')
                                ->itemLabel(fn (array $state): ?string => $state['tanya'] ?? null)
                                ->components([
                                    TextInput::make('tanya')->label('Pertanyaan')->required()->live(onBlur: true),
                                    Textarea::make('jawab')->label('Jawaban')->required()->rows(2)->live(onBlur: true),
                                ])
                                ->helperText('Ditandai sebagai FAQPage (schema.org) agar mudah dibaca Google & mesin AI.'),
                        ]),

                    Section::make('Penulis, peninjau & sumber (E-E-A-T)')
                        ->icon(Heroicon::OutlinedShieldCheck)
                        ->description('Menunjukkan bahwa artikel ditulis orang yang berpengalaman, ditinjau ahli, dan bersumber jelas.')
                        ->collapsible()
                        ->columns(2)
                        ->components([
                            TextInput::make('penulis_nama')->label('Nama penulis')->maxLength(255)->live(onBlur: true),
                            TextInput::make('penulis_peran')->label('Peran / kredensial')->maxLength(255)->live(onBlur: true)
                                ->placeholder('Pengajar Seni Rupa Villa Merah, alumni FSRD ITB'),
                            Textarea::make('penulis_bio')->label('Bio singkat penulis')->rows(3)->live(onBlur: true)->columnSpanFull()
                                ->helperText('Pengalaman nyata: lama mengajar, jumlah portofolio yang pernah dibimbing, keahlian.'),
                            TextInput::make('peninjau_nama')->label('Ditinjau oleh')->maxLength(255)->live(onBlur: true)->columnSpanFull()
                                ->placeholder('Nama pengajar senior / ahli'),
                            Repeater::make('sumber')->label('Sumber & referensi')->live()->columnSpanFull()->reorderable()->addActionLabel('Tambah sumber')
                                ->columns(2)
                                ->components([
                                    TextInput::make('judul')->label('Nama sumber')->placeholder('Panduan Ujian Gambar SSU ITB 2026')->live(onBlur: true),
                                    TextInput::make('url')->label('URL')->url()->required()->live(onBlur: true),
                                ]),
                        ]),
                ]),

                Group::make()->columnSpan(['lg' => 1])->components([
                    Section::make('Skor E-E-A-T & SEO')
                        ->icon(Heroicon::OutlinedChartBar)
                        ->components([
                            View::make('filament.artikel.skor-eeat')
                                ->viewData(fn (Get $get): array => [
                                    'hasil' => SkorEeat::hitung(collect(self::DINILAI)->mapWithKeys(fn (string $field) => [$field => $get($field)])->all()),
                                    'pratinjau' => [
                                        'judul' => ($get('meta_judul') ?: $get('judul') ?: 'Judul artikel').' | Bimbel Gambar Villa Merah',
                                        'url' => url('/artikel/'.($get('slug') ?: 'slug-artikel')),
                                        'deskripsi' => $get('meta_deskripsi') ?: Str::limit(trim(strip_tags((string) $get('isi'))), 160),
                                    ],
                                ]),
                        ]),

                    Section::make('Publikasi')->components([
                        DateTimePicker::make('terbit_pada')
                            ->label('Tanggal terbit')
                            ->seconds(false)
                            // Hanya Superadmin yang menerbitkan; Kontributor menyimpan draf.
                            ->disabled(fn (): bool => ! (auth()->user()?->adalahSuperadmin() ?? false))
                            ->helperText(fn (): string => (auth()->user()?->adalahSuperadmin() ?? false)
                                ? 'Kosongkan untuk menyimpan sebagai draf. Isi tanggal mendatang untuk menjadwalkan.'
                                : 'Artikel kamu disimpan sebagai draf. Superadmin akan meninjau dan menerbitkannya.'),
                        TextInput::make('slug')
                            ->label('Slug (alamat URL)')
                            ->required()
                            ->alphaDash()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->live(onBlur: true)
                            ->prefix('/artikel/'),
                        TextInput::make('kategori')
                            ->maxLength(60)
                            ->datalist(['Info Jalur Masuk', 'Tips Portofolio', 'Tes Gambar', 'Info Jurusan', 'Kegiatan']),
                        Textarea::make('ringkasan')
                            ->label('Ringkasan kartu')
                            ->rows(2)
                            ->maxLength(300)
                            ->helperText('Tampil di kartu daftar artikel.'),
                        FileUpload::make('berkas_sampul')
                            ->label('Gambar sampul')
                            ->image()->acceptedFileTypes(GambarResponsif::TIPE_UNGGAHAN)
                            ->disk('public')
                            ->directory('artikel/asli')
                            ->visibility('public')
                            ->maxSize(15 * 1024)
                            ->helperText('Juga dipakai sebagai gambar saat dibagikan ke media sosial.'),
                    ]),

                    Section::make('Meta tag SEO')->icon(Heroicon::OutlinedMagnifyingGlass)->components([
                        TextInput::make('kata_kunci')->label('Kata kunci fokus')->maxLength(100)->live(onBlur: true)
                            ->placeholder('tes gambar ITB'),
                        TextInput::make('meta_judul')->label('Meta judul')->maxLength(70)->live(onBlur: true)
                            ->helperText(fn (?string $state): string => Str::length((string) $state).'/60 karakter. Kosongkan untuk memakai judul artikel.'),
                        Textarea::make('meta_deskripsi')->label('Meta deskripsi')->rows(3)->maxLength(170)->live(onBlur: true)
                            ->helperText(fn (?string $state): string => Str::length((string) $state).' karakter (ideal 120–160).'),
                        TagsInput::make('tag')->label('Tag / meta keywords')->placeholder('Ketik lalu Enter'),
                        Toggle::make('noindex')->label('Sembunyikan dari Google (noindex)')
                            ->helperText('Aktifkan untuk artikel internal/pengumuman sementara.'),
                    ]),
                ]),
            ]);
    }
}
