<?php

namespace App\Models;

use App\Models\Concerns\Berurutan;
use Database\Factories\KategoriGaleriFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Table('kategori_galeri')]
#[Fillable(['nama', 'slug', 'deskripsi', 'tata_letak', 'keterangan_foto', 'aktif', 'urutan'])]
class KategoriGaleri extends Model
{
    /** @use HasFactory<KategoriGaleriFactory> */
    use Berurutan, HasFactory;

    /**
     * Kategori yang dipakai bagian beranda: slug-nya dikunci dan tidak bisa dihapus.
     */
    public const SISTEM = ['kegiatan', 'karya', 'art_camp'];

    public const TATA_LETAK = [
        'masonry' => 'Masonry (foto utuh, tidak dipotong)',
        'mozaik' => 'Mozaik (lebar-sempit bergantian, foto dipotong)',
    ];

    protected static function booted(): void
    {
        static::creating(function (KategoriGaleri $kategori) {
            $kategori->slug = Str::slug($kategori->slug ?: $kategori->nama);
        });

        // Slug dikunci setelah dibuat (dipakai foto & tautan); hapus hanya bila aman.
        static::updating(function (KategoriGaleri $kategori) {
            $kategori->slug = $kategori->getOriginal('slug');
        });
        static::deleting(fn (KategoriGaleri $kategori): bool => $kategori->bisaDihapus());
    }

    /**
     * @return HasMany<Galeri, $this>
     */
    public function foto(): HasMany
    {
        return $this->hasMany(Galeri::class, 'kategori', 'slug');
    }

    public function adalahSistem(): bool
    {
        return in_array($this->slug, self::SISTEM, true);
    }

    public function bisaDihapus(): bool
    {
        return ! $this->adalahSistem() && ! $this->foto()->exists();
    }

    /**
     * Id bagian di halaman galeri, mis. "art-camp" untuk tautan #art-camp.
     */
    public function jangkar(): string
    {
        return str_replace('_', '-', $this->slug);
    }

    /**
     * @return array<string, string>
     */
    public static function pilihan(): array
    {
        return static::query()->terurut()->pluck('nama', 'slug')->all();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }
}
