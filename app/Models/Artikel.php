<?php

namespace App\Models;

use App\Support\GambarResponsif;
use App\Support\SkorEeat;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Table('artikel')]
#[RouteKey('slug')]
#[Fillable([
    'judul', 'slug', 'kategori', 'ringkasan', 'isi', 'sampul', 'berkas_sampul', 'terbit_pada',
    'meta_judul', 'meta_deskripsi', 'kata_kunci', 'tag', 'noindex',
    'penulis_nama', 'penulis_peran', 'penulis_bio', 'peninjau_nama', 'sumber', 'tldr', 'faq',
])]
class Artikel extends Model
{
    public const PLATFORM_SHARE = [
        'whatsapp' => 'WhatsApp',
        'facebook' => 'Facebook',
        'x' => 'X',
        'linkedin' => 'LinkedIn',
        'telegram' => 'Telegram',
        'salin' => 'Salin tautan',
    ];

    protected static function booted(): void
    {
        static::saving(function (Artikel $artikel) {
            $artikel->slug = $artikel->slug ?: Str::slug($artikel->judul);

            if ($artikel->berkas_sampul && $artikel->isDirty('berkas_sampul')) {
                $artikel->sampul = GambarResponsif::buat($artikel->berkas_sampul, 'artikel');
            }

            $artikel->skor_eeat = SkorEeat::hitung($artikel->attributesToArray())['skor'];
        });
    }

    /**
     * Artikel yang sudah terbit (tanggal terbit sudah lewat).
     */
    #[Scope]
    protected function terbit(Builder $query): void
    {
        $query->whereNotNull('terbit_pada')->where('terbit_pada', '<=', now());
    }

    public function sudahTerbit(): bool
    {
        return $this->terbit_pada !== null && $this->terbit_pada->isPast();
    }

    /**
     * @return HasMany<Kunjungan, $this>
     */
    public function kunjungan(): HasMany
    {
        return $this->hasMany(Kunjungan::class);
    }

    /**
     * Ringkasan untuk kartu; jika kosong, ambil dari isi.
     */
    public function cuplikan(int $panjang = 160): string
    {
        return $this->ringkasan ?: Str::limit(trim(strip_tags($this->isi)), $panjang);
    }

    public function judulSeo(): string
    {
        return $this->meta_judul ?: $this->judul;
    }

    public function deskripsiSeo(): string
    {
        return $this->meta_deskripsi ?: $this->cuplikan(160);
    }

    public function catatShare(string $platform): void
    {
        $perPlatform = $this->share_platform ?? [];
        $perPlatform[$platform] = ($perPlatform[$platform] ?? 0) + 1;

        $this->forceFill(['share_platform' => $perPlatform, 'jumlah_share' => $this->jumlah_share + 1])->saveQuietly();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'terbit_pada' => 'datetime',
            'tag' => 'array',
            'sumber' => 'array',
            'faq' => 'array',
            'share_platform' => 'array',
            'noindex' => 'boolean',
        ];
    }
}
