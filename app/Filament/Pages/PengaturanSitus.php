<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\KhususSuperadmin;
use App\Models\Cabang;
use App\Models\Galeri;
use App\Models\Pengaturan;
use App\Models\Program;
use App\Support\GambarResponsif;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\ImageEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;
use UnitEnum;

/**
 * Teks dan info situs yang tidak berbentuk daftar: hero Beranda,
 * sejarah gedung, data kelulusan, jam layanan, dan media sosial.
 */
class PengaturanSitus extends Page
{
    use KhususSuperadmin;

    private const KUNCI = ['hero', 'pilihan', 'alasan', 'testimoni_beranda', 'karya_beranda', 'panduan_beranda', 'cta_trial', 'sejarah', 'kelulusan', 'halaman_program', 'jam_layanan', 'cabang_online', 'sosial'];

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Konten Situs';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Teks & Info Situs';

    protected static ?string $title = 'Teks & Info Situs';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(collect(self::KUNCI)->mapWithKeys(fn (string $kunci) => [
            $kunci => Pengaturan::ambil($kunci) ?? config("villamerah.teks_beranda.{$kunci}"),
        ])->all());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Tabs::make()->tabs([
                    Tab::make('Pembuka')->components([
                        Section::make('Teks pembuka (hero)')->columns(3)->components([
                            TextInput::make('hero.label')->label('Label kuning')->required()->columnSpanFull(),
                            TextInput::make('hero.judul_awal')->label('Judul: awal')->required(),
                            TextInput::make('hero.judul_sorot')->label('Judul: kata sorotan (kuning)')->required(),
                            TextInput::make('hero.judul_akhir')->label('Judul: akhir'),
                            Textarea::make('hero.deskripsi')->label('Deskripsi')->required()->rows(3)->columnSpanFull(),
                            TagsInput::make('hero.poin')->label('Poin singkat di bawah tombol')->columnSpanFull(),
                        ]),
                        Section::make('Video latar')
                            ->description('Video tidak dikompres otomatis di server. Kompres dulu sebelum diunggah: MP4 (H.264), 10–20 detik, tanpa teks, ujung video menyambung ke awal. Suara otomatis dimatikan.')
                            ->columns(3)
                            ->components([
                                FileUpload::make('hero.video')->label('Video desktop')
                                    ->acceptedFileTypes(['video/mp4', 'video/webm'])->maxSize(40 * 1024)
                                    ->disk('public')->directory('situs/video')->visibility('public')
                                    ->helperText('1920×1080 atau 1280×720, maks. 40 MB (ideal di bawah 6 MB). Kosong = video bawaan.'),
                                FileUpload::make('hero.video_hp')->label('Video HP (opsional)')
                                    ->acceptedFileTypes(['video/mp4', 'video/webm'])->maxSize(20 * 1024)
                                    ->disk('public')->directory('situs/video')->visibility('public')
                                    ->helperText('Versi lebih kecil (mis. 1280×720, di bawah 3 MB). Kosong = memakai video desktop.'),
                                FileUpload::make('hero.poster')->label('Gambar diam (poster)')
                                    ->image()->acceptedFileTypes(GambarResponsif::TIPE_UNGGAHAN)->maxSize(3 * 1024)
                                    ->disk('public')->directory('situs/video')->visibility('public')
                                    ->helperText('Frame pertama video, tampil sebelum video berjalan dan saat mode hemat data. Sangat disarankan.'),
                                Toggle::make('hero.video_bawaan')->label('Kembali ke video bawaan (hapus video unggahan)')->columnSpanFull(),
                            ]),
                        Section::make('Kartu kecil di kanan hero')->columns(2)->components([
                            TextInput::make('hero.kartu_label')->label('Label kuning')->helperText('Kosongkan untuk menyembunyikan kartu.'),
                            TextInput::make('hero.kartu_isi')->label('Isi'),
                        ]),
                    ]),
                    Tab::make('Kamu yang mana?')->components([
                        TextInput::make('pilihan.label')->label('Label kuning')->required(),
                        TextInput::make('pilihan.judul')->label('Judul')->required(),
                        Textarea::make('pilihan.deskripsi')->label('Deskripsi')->rows(2),
                        Repeater::make('pilihan.item')->label('Kartu pilihan')->minItems(1)->maxItems(6)->reorderable()->grid(3)
                            ->components([
                                TextInput::make('label')->label('Label kecil')->required()->placeholder('Kelas XII & alumni'),
                                TextInput::make('judul')->required(),
                                Textarea::make('isi')->required()->rows(3),
                                Select::make('program')->label('Tautan ke program')
                                    ->options(fn (): array => Program::query()->terurut()->pluck('judul', 'kode')->all()),
                            ]),
                    ]),
                    Tab::make('Kenapa Villa Merah')->components([
                        TextInput::make('alasan.label')->label('Label kuning')->required(),
                        Grid::make(3)->components([
                            TextInput::make('alasan.judul_awal')->label('Judul: awal')->required(),
                            TextInput::make('alasan.judul_sorot')->label('Judul: kata sorotan (kuning)')->required(),
                            TextInput::make('alasan.judul_akhir')->label('Judul: akhir'),
                        ]),
                        Repeater::make('alasan.item')->label('Kartu alasan (bernomor otomatis)')->minItems(1)->maxItems(8)->reorderable()->grid(2)
                            ->components([
                                TextInput::make('judul')->required(),
                                Textarea::make('isi')->required()->rows(2),
                                // Tanpa foto: kartu memakai foto kelas bawaan sesuai urutan.
                                ...self::fieldFoto(altWajib: false),
                            ]),
                        Section::make('Slider foto kegiatan')
                            ->description('Foto diatur di menu Galeri: kategori "Kegiatan Kelas" yang dicentang tampil di beranda (maks. 8).')
                            ->columns(3)
                            ->components([
                                Select::make('alasan.slider_rasio')->label('Ukuran di desktop')->options(Galeri::RASIO_SLIDER)->default('21/9')->selectablePlaceholder(false),
                                Select::make('alasan.slider_rasio_hp')->label('Ukuran di HP')->options(Galeri::RASIO_SLIDER)->default('16/9')->selectablePlaceholder(false),
                                Select::make('alasan.slider_fokus')->label('Fokus foto')->options(Galeri::FOKUS_SLIDER)->default('center')->selectablePlaceholder(false)
                                    ->helperText('Bagian foto yang tetap terlihat bila terpotong.'),
                            ]),
                    ]),
                    Tab::make('Testimoni')->components([
                        TextInput::make('testimoni_beranda.label')->label('Label kuning')->required(),
                        Grid::make(3)->components([
                            TextInput::make('testimoni_beranda.judul_awal')->label('Judul: awal')->required(),
                            TextInput::make('testimoni_beranda.judul_sorot')->label('Judul: kata sorotan (kuning)')->required(),
                            TextInput::make('testimoni_beranda.judul_akhir')->label('Judul: akhir'),
                        ]),
                        TextInput::make('testimoni_beranda.tombol')->label('Teks tombol ke halaman testimoni')
                            ->helperText('Video dan kutipan di bawahnya diatur di menu Video dan Testimoni. Kosongkan untuk menyembunyikan tombol.'),
                    ]),
                    Tab::make('Karya Siswa')->components([
                        TextInput::make('karya_beranda.label')->label('Label kuning')->required(),
                        Grid::make(3)->components([
                            TextInput::make('karya_beranda.judul_awal')->label('Judul: awal')->required(),
                            TextInput::make('karya_beranda.judul_sorot')->label('Judul: kata sorotan (kuning)')->required(),
                            TextInput::make('karya_beranda.judul_akhir')->label('Judul: akhir'),
                        ]),
                        TextInput::make('karya_beranda.tombol')->label('Teks tombol ke galeri')->helperText('Kosongkan untuk menyembunyikan tombol.'),
                        Section::make('Keterangan di bawah foto')
                            ->description('Foto karya diatur di menu Galeri: kategori "Karya Siswa" yang dicentang tampil di beranda (maks. 4).')
                            ->columns(3)
                            ->components([
                                TextInput::make('karya_beranda.keterangan_awal')->label('Awal'),
                                TextInput::make('karya_beranda.keterangan_tebal')->label('Bagian tebal'),
                                TextInput::make('karya_beranda.keterangan_akhir')->label('Akhir'),
                            ]),
                    ]),
                    Tab::make('Panduan Gratis')->components([
                        TextInput::make('panduan_beranda.label')->label('Label kuning')->required(),
                        Grid::make(3)->components([
                            TextInput::make('panduan_beranda.judul_awal')->label('Judul: awal')->required(),
                            TextInput::make('panduan_beranda.judul_sorot')->label('Judul: kata sorotan (kuning)')->required(),
                            TextInput::make('panduan_beranda.judul_akhir')->label('Judul: akhir'),
                        ]),
                        Textarea::make('panduan_beranda.deskripsi')->label('Deskripsi')->rows(2),
                        TextInput::make('panduan_beranda.tombol')->label('Teks tombol ke semua artikel')
                            ->helperText('Kartu di bawahnya otomatis berisi 3 artikel terbaru dari menu Artikel. Kosongkan untuk menyembunyikan tombol.'),
                    ]),
                    Tab::make('Trial Class')->columns(2)->components([
                        Grid::make(1)->components([
                            TextInput::make('cta_trial.label')->label('Label kecil di atas judul'),
                            TextInput::make('cta_trial.judul')->label('Judul')->required(),
                            Textarea::make('cta_trial.deskripsi')->label('Deskripsi')->rows(3),
                            TextInput::make('cta_trial.tombol')->label('Teks tombol')->required()
                                ->helperText('Tombol menuju formulir pendaftaran di halaman Kontak. Pita ini tampil di bawah setiap halaman.'),
                        ]),
                        Grid::make(1)->components([
                            ...self::fieldFoto('cta_trial.', altWajib: false),
                            Toggle::make('cta_trial.hapus_gambar')->label('Hapus foto (pita tanpa gambar)'),
                        ]),
                    ]),
                    Tab::make('Halaman Program')->components([
                        Grid::make(2)->components([
                            TextInput::make('halaman_program.judul_awal')->label('Judul: awal')->placeholder('Satu tujuan,'),
                            TextInput::make('halaman_program.judul_sorot')->label('Judul: kata sorotan (kuning)')->placeholder('banyak jalan masuk.'),
                        ]),
                        Textarea::make('halaman_program.deskripsi')->label('Deskripsi')->rows(2),
                        Section::make('Banner konsultasi')->columns(2)->components([
                            TextInput::make('halaman_program.konsultasi_judul')->label('Judul')->placeholder('Belum yakin? Konsultasi gratis 15 menit.'),
                            TextInput::make('halaman_program.konsultasi_isi')->label('Isi')->placeholder('Kami bantu petakan jalur seleksi & program.'),
                        ]),
                        Repeater::make('halaman_program.panduan')->label('Panduan "Mana yang cocok untukku?"')->reorderable()->maxItems(8)->grid(2)
                            ->components([
                                TextInput::make('kondisi')->required()->placeholder('Kelas XII'),
                                Textarea::make('isi')->label('Rekomendasi')->required()->rows(2)
                                    ->placeholder('Nilai rapor bagus & sekolah eligible → Intensif SNBP.'),
                            ]),
                    ]),
                    Tab::make('Sejarah Gedung')->columns(2)->components([
                        Grid::make(1)->components([
                            TextInput::make('sejarah.label')->label('Label kuning')->required(),
                            TextInput::make('sejarah.judul')->label('Judul')->required(),
                            Textarea::make('sejarah.isi')->label('Isi')->required()->rows(6),
                        ]),
                        Grid::make(1)->components(self::fieldFoto('sejarah.')),
                    ]),
                    Tab::make('Data Kelulusan')->components([
                        TextInput::make('kelulusan.periode')->label('Periode rekap')->placeholder('2026')
                            ->helperText('Tampil sebagai: "Rekap kelulusan seleksi …". Daftar nama alumni dikelola di menu Alumni Diterima.'),
                        Repeater::make('kelulusan.statistik')->label('Angka statistik')->columns(2)->reorderable()->maxItems(4)
                            ->components([
                                TextInput::make('label')->required(),
                                TextInput::make('nilai')->label('Angka')->placeholder('Kosongkan bila belum ada data rekap')
                                    ->helperText('Hanya isi dengan data rekap resmi.'),
                            ]),
                        TagsInput::make('kelulusan.kampus')->label('Kampus tujuan alumni'),
                    ]),
                    Tab::make('Kontak & Sosial')->components([
                        TextInput::make('jam_layanan')->label('Jam layanan')->required(),
                        Select::make('cabang_online')->label('Pendaftar kelas online diarahkan ke cabang')
                            ->options(fn (): array => Cabang::query()->terurut()->pluck('nama', 'kode')->all())->required(),
                        Repeater::make('sosial')->label('Media sosial')->columns(2)->reorderable()
                            ->components([
                                TextInput::make('nama')->required()->placeholder('Instagram'),
                                TextInput::make('url')->required()->url(),
                            ]),
                    ]),
                ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('simpan')
                ->footer([
                    Actions::make([
                        Action::make('simpan')->label('Simpan perubahan')->submit('simpan'),
                    ]),
                ]),
        ]);
    }

    /**
     * Isian foto: pratinjau foto saat ini, unggah pengganti, dan teks alt.
     *
     * @return array<int, Component>
     */
    private static function fieldFoto(string $awalan = '', bool $altWajib = true): array
    {
        return [
            ImageEntry::make($awalan.'pratinjau')
                ->label('Foto saat ini')
                ->state(fn (Get $get): ?string => filled($get($awalan.'gambar')) ? asset($get($awalan.'gambar').'-800.webp') : null)
                ->imageHeight(140),
            FileUpload::make($awalan.'berkas')
                ->label('Ganti foto')
                ->image()->acceptedFileTypes(GambarResponsif::TIPE_UNGGAHAN)
                ->disk('public')
                ->directory('situs/asli')
                ->visibility('public')
                ->maxSize(15 * 1024)
                ->helperText('Opsional. JPG/PNG sampai 15 MB, otomatis diperkecil ke WebP.'),
            Hidden::make($awalan.'gambar'),
            Textarea::make($awalan.'alt')->label('Deskripsi foto (alt)')->required($altWajib)->rows(2)->maxLength(300),
        ];
    }

    /**
     * Ubah foto yang baru diunggah menjadi varian WebP, lalu kosongkan kolom unggahannya.
     *
     * @param  array<string, mixed>  $foto
     * @return array<string, mixed>
     */
    private function prosesFoto(array $foto): array
    {
        if (filled($foto['berkas'] ?? null)) {
            $foto['gambar'] = GambarResponsif::buat($foto['berkas'], 'situs');
        }

        unset($foto['berkas'], $foto['pratinjau']);

        return $foto;
    }

    /**
     * Video latar hero: hapus file lama yang diganti, atau semua file unggahan bila kembali ke video bawaan.
     *
     * @param  array<string, mixed>  $hero
     * @param  array<string, mixed>  $lama
     * @return array<string, mixed>
     */
    private function prosesVideo(array $hero, array $lama): array
    {
        $kembaliKeBawaan = (bool) ($hero['video_bawaan'] ?? false);
        unset($hero['video_bawaan']);

        foreach (['video', 'video_hp', 'poster'] as $kunci) {
            $baru = $kembaliKeBawaan ? null : ($hero[$kunci] ?? null);
            $sebelumnya = $lama[$kunci] ?? null;

            if (filled($sebelumnya) && $sebelumnya !== $baru && str_starts_with((string) $sebelumnya, 'situs/video/')) {
                Storage::disk('public')->delete($sebelumnya);
            }

            $hero[$kunci] = $baru;
        }

        // Bersihkan file yatim di folder video (mis. unggahan yang batal dipakai).
        $dipakai = array_filter([$hero['video'], $hero['video_hp'], $hero['poster']]);
        foreach (Storage::disk('public')->files('situs/video') as $file) {
            if (! in_array($file, $dipakai, true)) {
                Storage::disk('public')->delete($file);
            }
        }

        return $hero;
    }

    public function simpan(): void
    {
        $data = $this->form->getState();

        $data['sejarah'] = $this->prosesFoto($data['sejarah'] ?? []);
        $data['cta_trial'] = $this->prosesFoto($data['cta_trial'] ?? []);
        if ($data['cta_trial']['hapus_gambar'] ?? false) {
            $data['cta_trial']['gambar'] = null;
        }
        unset($data['cta_trial']['hapus_gambar']);
        $data['alasan']['item'] = array_values(array_map(fn (array $kartu): array => $this->prosesFoto($kartu), $data['alasan']['item'] ?? []));
        $data['hero'] = $this->prosesVideo($data['hero'] ?? [], Pengaturan::ambil('hero', []));

        foreach (self::KUNCI as $kunci) {
            Pengaturan::simpan($kunci, $data[$kunci] ?? null);
        }

        $this->mount();

        Notification::make()->success()->title('Perubahan disimpan')->send();
    }
}
