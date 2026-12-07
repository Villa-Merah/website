<?php

namespace App\Filament\Resources\Halamans\Schemas;

use App\Models\Halaman;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class HalamanForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Group::make()->columnSpan(['lg' => 2])->components([
                    Section::make('Isi halaman')->components([
                        TextInput::make('judul')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Get $get, Set $set, ?string $state, ?Halaman $record) {
                                if (! $record && blank($get('slug'))) {
                                    $set('slug', Str::slug((string) $state));
                                }
                            }),
                        TextInput::make('label')
                            ->label('Label kecil di atas judul')
                            ->maxLength(60)
                            ->placeholder('Tentang Kami'),
                        RichEditor::make('isi')
                            ->required()
                            ->toolbarButtons([
                                ['bold', 'italic', 'underline', 'strike', 'link', 'highlight'],
                                ['h2', 'h3', 'lead'],
                                ['alignStart', 'alignCenter', 'alignEnd'],
                                ['blockquote', 'bulletList', 'orderedList', 'horizontalRule'],
                                ['attachFiles', 'table'],
                                ['clearFormatting', 'undo', 'redo'],
                            ])
                            ->fileAttachmentsDisk('public')
                            ->fileAttachmentsDirectory('halaman/lampiran')
                            ->fileAttachmentsVisibility('public')
                            ->fileAttachmentsAcceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif'])
                            ->fileAttachmentsMaxSize(5 * 1024)
                            ->resizableImages()
                            ->helperText('Pakai Heading 2/3 untuk subjudul. Sisipkan gambar lewat ikon klip kertas (JPG/PNG/WebP, maks. 5 MB).')
                            ->extraInputAttributes(['style' => 'min-height: 24rem']),
                    ]),
                ]),

                Group::make()->columnSpan(['lg' => 1])->components([
                    Section::make('Publikasi')->components([
                        Toggle::make('aktif')
                            ->label('Terbitkan')
                            ->helperText('Matikan untuk menyimpan sebagai draf. Draf hanya bisa dilihat admin.'),
                        TextInput::make('slug')
                            ->label('Slug (alamat URL)')
                            ->required()
                            ->alphaDash()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->rule(fn () => Rule::notIn(Halaman::slugTerpakai()))
                            ->validationMessages(['not_in' => 'Alamat ini sudah dipakai halaman lain di situs. Pilih slug lain.'])
                            ->prefix(url('/').'/'),
                        Toggle::make('tampil_menu')->label('Tampilkan di menu atas'),
                        Toggle::make('tampil_footer')->label('Tampilkan di footer'),
                        TextInput::make('urutan')
                            ->numeric()
                            ->default(0)
                            ->helperText('Urutan di menu/footer, angka kecil tampil lebih dulu.'),
                    ]),

                    Section::make('Meta tag SEO')->icon(Heroicon::OutlinedMagnifyingGlass)->collapsible()->components([
                        TextInput::make('meta_judul')->label('Meta judul')->maxLength(70)
                            ->helperText('Kosongkan untuk memakai judul halaman.'),
                        Textarea::make('meta_deskripsi')->label('Meta deskripsi')->rows(3)->maxLength(170)
                            ->helperText('Ideal 120–160 karakter. Kosongkan untuk diambil dari isi.'),
                        Toggle::make('noindex')->label('Sembunyikan dari Google (noindex)'),
                    ]),
                ]),
            ]);
    }
}
