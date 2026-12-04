<?php

namespace App\Models;

use App\Models\Concerns\Berurutan;
use App\Support\GambarResponsif;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Program bimbel. Program utama (parent_id kosong) bisa punya program turunan,
 * mis. "Reguler Seni Rupa Desain" → Gold, Advance, Platinum.
 */
#[Table('program')]
#[Fillable(['parent_id', 'kode', 'kategori', 'judul', 'label', 'ringkas', 'paket', 'sorotan', 'untuk', 'jalur', 'format', 'durasi', 'biaya', 'detail', 'brosur', 'aktif', 'urutan'])]
class Program extends Model
{
    use Berurutan;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['paket' => 'array', 'detail' => 'array', 'brosur' => 'array', 'aktif' => 'boolean'];
    }

    protected static function booted(): void
    {
        // Brosur yang baru diunggah dari admin dibuat versi WebP 800/1600, lalu kolom unggahannya dikosongkan.
        static::saving(function (Program $program): void {
            if (! is_array($program->brosur)) {
                return;
            }

            $program->brosur = array_values(array_filter(array_map(function (array $item): ?array {
                if (filled($item['berkas'] ?? null)) {
                    $item['gambar'] = GambarResponsif::buat($item['berkas'], 'program');
                }
                unset($item['berkas']);

                return filled($item['gambar'] ?? null) ? $item : null;
            }, $program->brosur)));
        });

        // Turunan selalu satu kategori dengan program utamanya, dan hanya satu tingkat (turunan tidak punya turunan).
        static::saving(function (Program $program): void {
            if ($program->parent_id === null) {
                return;
            }

            $induk = self::query()->find($program->parent_id);

            if ($induk === null || $induk->parent_id !== null || $induk->is($program)) {
                $program->parent_id = null;

                return;
            }

            $program->kategori = $induk->kategori;
        });

        // Kategori program utama yang diubah ikut diterapkan ke turunannya.
        static::saved(function (Program $program): void {
            if ($program->parent_id === null && $program->wasChanged('kategori')) {
                $program->turunan()->update(['kategori' => $program->kategori]);
            }
        });
    }

    /**
     * @return BelongsTo<Program, $this>
     */
    public function induk(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return HasMany<Program, $this>
     */
    public function turunan(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('urutan')->orderBy('id');
    }

    /**
     * Hanya program utama (bukan turunan).
     */
    #[Scope]
    protected function utama(Builder $query): void
    {
        $query->whereNull('parent_id');
    }

    public function adalahTurunan(): bool
    {
        return $this->parent_id !== null;
    }

    /**
     * Tampil di situs: aktif, dan bila turunan, program utamanya juga aktif.
     */
    public function tampilDiSitus(): bool
    {
        return $this->aktif && (! $this->adalahTurunan() || (bool) $this->induk?->aktif);
    }

    /**
     * Ringkasan untuk kartu/tabel; turunan tanpa ringkasan memakai ringkasan program utama.
     */
    public function ringkasan(): string
    {
        return (string) ($this->ringkas ?: $this->induk?->ringkas);
    }

    /**
     * Isi satu bagian halaman detail. Teks berbaris (cocok, fasilitas) dipecah per baris.
     *
     * @return list<string>
     */
    public function daftarBaris(string $kunci): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) data_get($this->detail, $kunci, '')) ?: [])));
    }
}
