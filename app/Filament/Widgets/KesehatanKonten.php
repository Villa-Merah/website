<?php

namespace App\Filament\Widgets;

use App\Filament\Concerns\KhususSuperadmin;
use App\Filament\Resources\Artikels\ArtikelResource;
use App\Filament\Resources\Galeris\GaleriResource;
use App\Filament\Resources\Promos\PromoResource;
use App\Filament\Resources\Testimonis\TestimoniResource;
use App\Models\Artikel;
use App\Models\Galeri;
use App\Models\Pengaturan;
use App\Models\Promo;
use App\Models\Testimoni;
use App\Support\SkorEeat;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Kondisi konten situs: apa yang sudah lengkap dan apa yang perlu dikerjakan.
 */
class KesehatanKonten extends StatsOverviewWidget
{
    use KhususSuperadmin;

    protected static ?int $sort = 11;

    protected int|string|array $columnSpan = 'full';

    protected ?string $pollingInterval = null;

    protected function getHeading(): ?string
    {
        return 'Kesehatan konten';
    }

    protected function getColumns(): int|array
    {
        return ['md' => 3, 'xl' => 6];
    }

    protected function getStats(): array
    {
        $terbit = Artikel::query()->terbit()->count();
        $draf = Artikel::query()->whereNull('terbit_pada')->count();
        $rataSkor = (int) round((float) Artikel::query()->terbit()->avg('skor_eeat'));
        $artikelTerakhir = Artikel::query()->terbit()->max('terbit_pada');
        $hariSejakArtikel = $artikelTerakhir ? (int) now()->diffInDays($artikelTerakhir, true) : null;
        $tanpaKutipan = Testimoni::query()->aktif()->whereNull('kutipan')->count();
        $statistikKosong = collect(Pengaturan::ambil('kelulusan.statistik', []))->filter(fn ($s) => blank($s['nilai'] ?? null))->count();

        return [
            Stat::make('Artikel terbit', $terbit)
                ->description($draf.' draf · '.($hariSejakArtikel === null ? 'belum ada artikel' : "terakhir {$hariSejakArtikel} hari lalu"))
                ->color($hariSejakArtikel === null || $hariSejakArtikel > 14 ? 'warning' : 'success')
                ->icon(Heroicon::OutlinedNewspaper)
                ->url(ArtikelResource::getUrl('index')),
            Stat::make('Rata-rata skor E-E-A-T', $terbit ? $rataSkor.'/100' : '–')
                ->description($terbit ? SkorEeat::predikat($rataSkor) : 'Terbitkan artikel pertama')
                ->color($terbit ? SkorEeat::warna($rataSkor) : 'gray')
                ->icon(Heroicon::OutlinedChartBar),
            Stat::make('Foto & karya galeri', Galeri::query()->aktif()->count())
                ->description(Galeri::query()->aktif()->where('tampil_beranda', true)->count().' tampil di Beranda')
                ->icon(Heroicon::OutlinedPhoto)
                ->url(GaleriResource::getUrl('index')),
            Stat::make('Testimoni tanpa kutipan', $tanpaKutipan)
                ->description($tanpaKutipan ? 'Lengkapi dengan kata-kata asli alumni' : 'Semua testimoni lengkap')
                ->color($tanpaKutipan ? 'warning' : 'success')
                ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                ->url(TestimoniResource::getUrl('index')),
            Stat::make('Data kelulusan kosong', $statistikKosong)
                ->description($statistikKosong ? 'Isi angka rekap di Teks & Info Situs' : 'Data kelulusan lengkap')
                ->color($statistikKosong ? 'warning' : 'success')
                ->icon(Heroicon::OutlinedTrophy),
            Stat::make('Promo tayang', Promo::query()->tayang()->count())
                ->description(Promo::query()->count().' promo tersimpan')
                ->icon(Heroicon::OutlinedGift)
                ->url(PromoResource::getUrl('index')),
        ];
    }
}
