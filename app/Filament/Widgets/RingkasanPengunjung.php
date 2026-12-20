<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\KhususSuperadmin;
use App\Filament\Resources\Pendaftarans\PendaftaranResource;
use App\Models\KlikWhatsapp;
use App\Models\Pendaftaran;
use App\Models\PersetujuanCookie;
use App\Support\PeriodeDashboard;
use App\Support\StatistikPengunjung;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class RingkasanPengunjung extends StatsOverviewWidget
{
    use InteractsWithPageFilters;
    use KhususSuperadmin;

    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    protected ?string $pollingInterval = null;

    protected function getHeading(): ?string
    {
        return 'Ringkasan · '.PeriodeDashboard::dari($this->pageFilters)->label();
    }

    protected function getDescription(): ?string
    {
        return 'Dibanding periode sebelumnya dengan panjang yang sama. Pengunjung dihitung dari situs sendiri (tanpa cookie); bot & admin tidak dihitung.';
    }

    protected function getColumns(): int|array
    {
        return ['md' => 2, 'xl' => 4];
    }

    protected function getStats(): array
    {
        $periode = PeriodeDashboard::dari($this->pageFilters);
        $lalu = $periode->sebelumnya();

        $harian = StatistikPengunjung::rentang($periode->mulai, $periode->selesai);
        $harianLalu = StatistikPengunjung::rentang($lalu->mulai, $lalu->selesai);
        $grafik = StatistikPengunjung::kelompokkan($harian, $periode->perBulan());

        $unik = $harian->sum('unik');
        $tayangan = $harian->sum('tayangan');
        $pendaftar = Pendaftaran::query()->whereBetween('created_at', $periode->rentangWaktu())->count();
        $pendaftarLalu = Pendaftaran::query()->whereBetween('created_at', $lalu->rentangWaktu())->count();
        // Konversi form: hanya lead dari form website (lead WA/IG/cabang tidak berasal dari kunjungan yang tercatat).
        $pendaftarForm = Pendaftaran::query()->where('sumber', 'form')->whereBetween('created_at', $periode->rentangWaktu())->count();
        $pendaftarFormLalu = Pendaftaran::query()->where('sumber', 'form')->whereBetween('created_at', $lalu->rentangWaktu())->count();
        $konversi = $unik > 0 ? $pendaftarForm / $unik * 100 : 0;
        $konversiLalu = $harianLalu->sum('unik') > 0 ? $pendaftarFormLalu / $harianLalu->sum('unik') * 100 : 0;
        $belumDihubungi = Pendaftaran::query()->where('status', 'baru')->count();

        $klikWa = KlikWhatsapp::query()->whereBetween('tanggal', $periode->rentangTanggal());
        $jumlahKlikWa = (clone $klikWa)->count();
        $pengunjungKlikWa = (clone $klikWa)->distinct()->count('pengunjung');
        $jumlahKlikWaLalu = KlikWhatsapp::query()->whereBetween('tanggal', $lalu->rentangTanggal())->count();
        $konversiWa = $unik > 0 ? min(100, $pengunjungKlikWa / $unik * 100) : 0;

        $persetujuan = PersetujuanCookie::query()->whereBetween('created_at', $periode->rentangWaktu());
        $totalPersetujuan = (clone $persetujuan)->count();
        $setujuPemasaran = $totalPersetujuan > 0 ? (clone $persetujuan)->where('pemasaran', true)->count() / $totalPersetujuan * 100 : null;

        return [
            $this->bandingkan(Stat::make('Pengunjung', $this->angka($unik)), $unik, $harianLalu->sum('unik'))
                ->chart($grafik->pluck('unik')->values()->all())
                ->icon(Heroicon::OutlinedUsers),
            $this->bandingkan(Stat::make('Tayangan halaman', $this->angka($tayangan)), $tayangan, $harianLalu->sum('tayangan'))
                ->chart($grafik->pluck('tayangan')->values()->all())
                ->icon(Heroicon::OutlinedEye),
            $this->bandingkan(Stat::make('Pendaftar trial class', $this->angka($pendaftar)), $pendaftar, $pendaftarLalu)
                ->icon(Heroicon::OutlinedUserPlus),
            $this->bandingkan(Stat::make('Konversi form', number_format($konversi, 1, ',', '.').'%'), $konversi, $konversiLalu)
                ->icon(Heroicon::OutlinedArrowTrendingUp),
            $this->bandingkan(Stat::make('Klik WhatsApp', $this->angka($jumlahKlikWa)), $jumlahKlikWa, $jumlahKlikWaLalu)
                ->icon(Heroicon::OutlinedChatBubbleOvalLeft),
            Stat::make('Konversi WA', number_format($konversiWa, 1, ',', '.').'%')
                ->description($this->angka($pengunjungKlikWa).' dari '.$this->angka($unik).' pengunjung klik WA')
                ->icon(Heroicon::OutlinedChatBubbleLeftRight),
            Stat::make('Belum dihubungi', $this->angka($belumDihubungi))
                ->description($belumDihubungi > 0 ? 'Klik untuk menindaklanjuti' : 'Semua sudah ditindaklanjuti')
                ->descriptionIcon($belumDihubungi > 0 ? Heroicon::OutlinedExclamationTriangle : Heroicon::OutlinedCheckCircle)
                ->color($belumDihubungi > 0 ? 'danger' : 'success')
                ->url(PendaftaranResource::getUrl('index', ['filters' => ['status' => ['value' => 'baru']]]))
                ->icon(Heroicon::OutlinedBellAlert),
            Stat::make('Setuju cookie pemasaran', $setujuPemasaran === null ? '–' : number_format($setujuPemasaran, 0).'%')
                ->description($this->angka($totalPersetujuan).' pengunjung memilih')
                ->icon(Heroicon::OutlinedShieldCheck),
        ];
    }

    private function bandingkan(Stat $stat, float|int $sekarang, float|int $sebelumnya): Stat
    {
        $perubahan = PeriodeDashboard::perubahan($sekarang, $sebelumnya);

        if ($perubahan === null) {
            return $stat->description('Baru ada data di periode ini')->color('success');
        }

        $naik = $perubahan >= 0;

        return $stat
            ->description(($naik ? '+' : '').number_format($perubahan, 1, ',', '.').'% dari periode lalu')
            ->descriptionIcon($naik ? Heroicon::ArrowTrendingUp : Heroicon::ArrowTrendingDown)
            ->color($perubahan == 0 ? 'gray' : ($naik ? 'success' : 'danger'));
    }

    private function angka(int|float $nilai): string
    {
        return number_format($nilai, 0, ',', '.');
    }
}
