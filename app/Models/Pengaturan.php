<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Teks dan info situs (hero, jam layanan, media sosial, data kelulusan)
 * yang disimpan sebagai pasangan kunci-nilai JSON.
 */
#[Table('pengaturan')]
#[Fillable(['kunci', 'nilai'])]
class Pengaturan extends Model
{
    private const CACHE = 'pengaturan.semua';

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget(self::CACHE));
        static::deleted(fn () => Cache::forget(self::CACHE));
    }

    /**
     * Ambil nilai pengaturan, mendukung dot notation (mis. "hero.judul").
     */
    public static function ambil(string $kunci, mixed $bawaan = null): mixed
    {
        $semua = Cache::rememberForever(self::CACHE, fn () => static::query()->pluck('nilai', 'kunci')->all());

        return data_get($semua, $kunci, $bawaan);
    }

    /**
     * URL media sosial berdasarkan nama (mis. "YouTube").
     */
    public static function sosial(string $nama): ?string
    {
        return collect(static::ambil('sosial', []))->firstWhere('nama', $nama)['url'] ?? null;
    }

    public static function simpan(string $kunci, mixed $nilai): void
    {
        static::query()->updateOrCreate(['kunci' => $kunci], ['nilai' => $nilai]);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['nilai' => 'array'];
    }
}
