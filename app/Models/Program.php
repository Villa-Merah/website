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
 *
 * Susunan menu: kategori (SRD/Arsitektur) → metode (Offline/Online/Hybrid) → jenis (Reguler/Intensif) → turunan (paket).
 * Metode dan jenis diisi di program utama; turunan mengikutinya.
 */
#[Table('program')]
#[Fillable(['parent_id', 'kode', 'kategori', 'metode', 'jenis', 'judul', 'label', 'ringkas', 'paket', 'sorotan', 'untuk', 'jalur', 'format', 'durasi', 'biaya', 'detail', 'brosur', 'aktif', 'urutan'])]
class Program extends Model
{
    use Berurutan;

    /**
     * Cara belajar beserta keterangannya, berurutan sesuai tampilan.
     *
     * @var array<string, string>
     */
    public const METODE = [
        'Offline' => 'Tatap muka',
        'Online' => 'Live streaming',
        'Hybrid' => 'Kombinasi offline dan online',
    ];

    /**
     * @var list<string>
     */
    public const JENIS = ['Reguler', 'Intensif'];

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

        // Turunan selalu satu kategori, metode, dan jenis dengan program utamanya, dan hanya satu tingkat (turunan tidak punya turunan).
        static::saving(function (Program $program): void {
            if ($program->parent_id === null) {
                return;
            }

            $induk = self::query()->find($program->parent_id);

            if ($induk === null || $induk->parent_id !== null || $induk->is($program)) {
                $program->parent_id = null;

                return;
            }

            $program->fill($induk->only(['kategori', 'metode', 'jenis']));
        });

        // Kategori, metode, dan jenis program utama yang diubah ikut diterapkan ke turunannya.
        static::saved(function (Program $program): void {
            if ($program->parent_id === null && $program->wasChanged(['kategori', 'metode', 'jenis'])) {
                $program->turunan()->update($program->only(['kategori', 'metode', 'jenis']));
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
     * Label singkat untuk pengunjung, mis. "Reguler", "Online · Intensif", atau "Hybrid".
     * "Offline" tidak ditulis karena tatap muka adalah bawaan.
     */
    public function labelMetode(): string
    {
        return implode(' · ', array_filter([$this->metode === 'Offline' ? null : $this->metode, $this->jenis]));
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
     * Spesifikasi paket (seperti tabel di brosur) untuk kartu paket dan sidebar detail.
     * Bagian yang kosong memakai isi program utama.
     *
     * @return array<string, string>
     */
    public function spesifikasi(): array
    {
        $detail = fn (string $kunci): mixed => data_get($this->detail, $kunci) ?: data_get($this->induk?->detail, $kunci);
        $kolom = fn (string $nama): mixed => $this->{$nama} ?: $this->induk?->{$nama};

        return array_filter([
            'Jenjang' => $kolom('untuk'),
            'Jumlah sesi' => $detail('sesi'),
            'Hari belajar' => $detail('jadwal'),
            'Frekuensi' => $detail('frekuensi'),
            'Mulai' => $detail('mulai'),
            'Selesai' => $detail('akhir'),
            'Lama belajar' => $kolom('durasi'),
            'Jumlah siswa' => $detail('kelas'),
        ], fn (mixed $nilai): bool => filled($nilai));
    }

    /**
     * Diskon paket beserta keterangannya, atau null bila tidak ada diskon.
     *
     * @return array{nominal: string, keterangan: string}|null
     */
    public function diskon(): ?array
    {
        $nominal = data_get($this->detail, 'diskon');

        if (blank($nominal)) {
            return null;
        }

        return [
            'nominal' => (string) $nominal,
            'keterangan' => (string) (data_get($this->detail, 'catatan_diskon') ?: 'Untuk 10 pendaftar pertama di bulan ini'),
        ];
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
