<?php

namespace App\Support;

use App\Models\Alumni;
use Illuminate\Support\Collection;

/**
 * Angka untuk infografis data kelulusan (dihitung dari tabel alumni, bukan diketik manual).
 * Setiap baris alumni = satu penerimaan.
 */
class InfografisKelulusan
{
    /**
     * @param  Collection<int, Alumni>  $alumni
     * @return array{total: int, kampus: list<array{label: string, nilai: int}>, jalur: list<array{label: string, nilai: int}>, rumpun: list<array{label: string, nilai: int}>}
     */
    public static function dari(Collection $alumni, int $batasKampus = 8): array
    {
        $perKampus = $alumni->countBy('kampus')->sortDesc();
        $kampus = $perKampus->take($batasKampus)->map(fn (int $nilai, string $label): array => ['label' => $label, 'nilai' => $nilai])->values();
        $sisa = $perKampus->skip($batasKampus)->sum();

        if ($sisa > 0) {
            $kampus->push(['label' => 'Kampus lainnya', 'nilai' => $sisa]);
        }

        return [
            'total' => $alumni->count(),
            'kampus' => $kampus->all(),
            'jalur' => self::baris($alumni->countBy(fn (Alumni $item): string => self::jalur((string) $item->kelompok))),
            'rumpun' => self::baris($alumni->countBy(fn (Alumni $item): string => str_contains((string) $item->kelompok, 'Arsitektur') ? 'Arsitektur' : 'Seni Rupa & Desain')),
        ];
    }

    private static function jalur(string $kelompok): string
    {
        return match (true) {
            str_starts_with($kelompok, 'IUP') => 'IUP / internasional',
            str_starts_with($kelompok, 'Luar Negeri') => 'Kampus luar negeri',
            str_starts_with($kelompok, 'Swasta') => 'Kampus swasta',
            default => 'PTN reguler',
        };
    }

    /**
     * @param  Collection<string, int>  $hitungan
     * @return list<array{label: string, nilai: int}>
     */
    private static function baris(Collection $hitungan): array
    {
        return $hitungan->sortDesc()->map(fn (int $nilai, string $label): array => ['label' => $label, 'nilai' => $nilai])->values()->all();
    }
}
