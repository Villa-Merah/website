<?php

namespace App\Models;

use App\Models\Concerns\Berurutan;
use Database\Factories\HalamanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * Halaman bebas (mis. Tentang Kami, Syarat & Ketentuan) yang dikelola dari admin dan tampil di /{slug}.
 */
#[Table('halaman')]
#[RouteKey('slug')]
#[Fillable(['judul', 'slug', 'label', 'isi', 'meta_judul', 'meta_deskripsi', 'aktif', 'tampil_menu', 'tampil_footer', 'noindex', 'urutan'])]
class Halaman extends Model
{
    /** @use HasFactory<HalamanFactory> */
    use Berurutan, HasFactory;

    /** Slug yang tidak boleh dipakai karena bentrok dengan sistem. */
    private const SLUG_SISTEM = ['admin', 'livewire', 'storage', 'build', 'images', 'up', 'filament', 'login', 'logout'];

    protected static function booted(): void
    {
        static::saving(function (Halaman $halaman) {
            $halaman->slug = Str::slug($halaman->slug ?: $halaman->judul);
        });
    }

    /**
     * Slug yang sudah dipakai rute situs (mis. program, galeri, artikel) atau sistem.
     *
     * @return list<string>
     */
    public static function slugTerpakai(): array
    {
        return collect(Route::getRoutes()->getRoutes())
            ->map(fn ($rute): string => Str::before(trim($rute->uri(), '/'), '/'))
            ->reject(fn (string $segmen): bool => $segmen === '' || str_contains($segmen, '{'))
            ->merge(self::SLUG_SISTEM)
            ->unique()
            ->values()
            ->all();
    }

    public function judulSeo(): string
    {
        return $this->meta_judul ?: $this->judul;
    }

    public function deskripsiSeo(): string
    {
        return $this->meta_deskripsi ?: Str::limit(trim(strip_tags((string) $this->isi)), 160);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
            'tampil_menu' => 'boolean',
            'tampil_footer' => 'boolean',
            'noindex' => 'boolean',
        ];
    }
}
