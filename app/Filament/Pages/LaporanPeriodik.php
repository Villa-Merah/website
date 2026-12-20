<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\KhususSuperadmin;
use App\Support\LaporanPeriode;
use App\Support\PeriodeDashboard;
use App\Support\WaktuLokal;
use BackedEnum;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Laporan kinerja per periode (PDF): hasil, insight, analisa perbaikan, dan rekomendasi pengembangan.
 */
class LaporanPeriodik extends Page
{
    use KhususSuperadmin;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentChartBar;

    protected static ?int $navigationSort = 0;

    protected static ?string $navigationLabel = 'Laporan Periode';

    protected static ?string $title = 'Laporan Periode';

    protected static ?string $slug = 'laporan-periode';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(['periode' => 'bulan_lalu']);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Pilih periode')
                    ->columns(['md' => 3])
                    ->components([
                        Select::make('periode')
                            ->label('Periode')
                            ->options(LaporanPeriode::PILIHAN)
                            ->selectablePlaceholder(false)
                            ->required()
                            ->live(),
                        DatePicker::make('mulai')
                            ->label('Dari tanggal')
                            ->maxDate(WaktuLokal::hariIni())
                            ->required()
                            ->visible(fn (Get $get): bool => $get('periode') === 'kustom'),
                        DatePicker::make('selesai')
                            ->label('Sampai tanggal')
                            ->maxDate(WaktuLokal::hariIni())
                            ->afterOrEqual('mulai')
                            ->required()
                            ->visible(fn (Get $get): bool => $get('periode') === 'kustom'),
                        Text::make(fn (Get $get): string => 'Rentang: '.LaporanPeriode::periode([
                            'periode' => $get('periode'),
                            'mulai' => $get('mulai'),
                            'selesai' => $get('selesai'),
                        ])->label())
                            ->columnSpanFull(),
                        Textarea::make('catatan')
                            ->label('Catatan pengelola (opsional)')
                            ->helperText('Kegiatan, kendala, atau konteks yang tidak tercatat di sistem, misalnya Art Camp, libur sekolah, atau kampanye iklan. Dicetak di bagian Ringkasan.')
                            ->rows(4)
                            ->maxLength(2000)
                            ->columnSpanFull(),
                    ]),
                Section::make('Isi laporan')
                    ->description('PDF A4 dengan perbandingan terhadap periode sebelumnya yang sama panjang.')
                    ->collapsible()
                    ->components([
                        Text::make('1. Ringkasan eksekutif: 8 angka utama (pengunjung, tayangan, lead, trial, mendaftar, closing, konversi form, klik WA) dan grafik tren.'),
                        Text::make('2. Lead & konversi: corong, status, rincian per sumber dan per cabang, serta lead yang tertunda.'),
                        Text::make('3. Profil calon siswa: kelas, minat jurusan, pengisi form, hari dan jam lead masuk.'),
                        Text::make('4–5. Trafik website, konten & promosi: sumber pengunjung, halaman teratas, klik WA, artikel, dan promo.'),
                        Text::make('6. Insight: temuan positif, yang perlu perhatian, dan info penting dari data.'),
                        Text::make('7. Analisa perbaikan: masalah, tindakan, dan ukuran berhasil, diurutkan menurut prioritas.'),
                        Text::make('8. Rekomendasi pengembangan: peluang kanal, program, segmen, dan sistem laporan.'),
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('unduh')
                ->footer([
                    Actions::make([
                        Action::make('unduh')
                            ->label('Unduh PDF')
                            ->icon(Heroicon::OutlinedArrowDownTray)
                            ->submit('unduh'),
                    ]),
                ]),
        ]);
    }

    public function unduh(): StreamedResponse
    {
        $data = $this->form->getState();
        $periode = LaporanPeriode::periode($data);

        $isi = self::buatPdf($periode, $data['catatan'] ?? null);
        $nama = 'laporan-villa-merah-'.$periode->mulai->format('Ymd').'-'.$periode->selesai->format('Ymd').'.pdf';

        return response()->streamDownload(fn () => print ($isi), $nama, ['Content-Type' => 'application/pdf']);
    }

    /**
     * Render laporan ke PDF A4 beserta nomor halaman di kaki.
     */
    public static function buatPdf(PeriodeDashboard $periode, ?string $catatan = null): string
    {
        $pdf = Pdf::loadView('filament.laporan.periode-pdf', LaporanPeriode::susun($periode, $catatan))
            ->setPaper('a4')
            ->setOption(['chroot' => public_path(), 'isRemoteEnabled' => false]);

        $dompdf = $pdf->getDomPDF();
        $dompdf->render();

        $kanvas = $dompdf->getCanvas();
        $huruf = $dompdf->getFontMetrics()->getFont('DejaVu Sans');
        $kanvas->page_script(function (int $nomor, int $jumlah, $kanvas) use ($huruf, $periode): void {
            if ($nomor === 1) {
                return;
            }
            $kanvas->text(45, 815, 'Laporan Villa Merah · '.$periode->label(), $huruf, 7, [0.36, 0.40, 0.52]);
            $kanvas->text(500, 815, "Hal. {$nomor} / {$jumlah}", $huruf, 7, [0.36, 0.40, 0.52]);
        });

        return $dompdf->output();
    }
}
