<?php

namespace App\Models;

use App\Models\Concerns\Berurutan;
use App\Support\GambarResponsif;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table('galeri')]
#[Fillable(['kategori', 'judul', 'alt', 'gambar', 'berkas', 'tampil_beranda', 'aktif', 'urutan'])]
class Galeri extends Model
{
    use Berurutan;

    public const KATEGORI = [
        'kegiatan' => 'Kegiatan Kelas',
        'karya' => 'Karya Siswa',
        'art_camp' => 'Art Camp',
    ];

    /**
     * Pilihan rasio slider foto kegiatan di beranda (nilai CSS aspect-ratio).
     */
    public const RASIO_SLIDER = [
        '21/9' => 'Sinematik lebar (21:9)',
        '16/9' => 'Lebar (16:9)',
        '3/2' => 'Foto kamera (3:2)',
        '4/3' => 'Standar (4:3)',
        '1/1' => 'Persegi (1:1)',
        '4/5' => 'Tegak (4:5)',
    ];

    /**
     * Bagian foto yang tetap terlihat saat terpotong oleh rasio slider (nilai CSS object-position).
     */
    public const FOKUS_SLIDER = [
        'center' => 'Tengah',
        'center top' => 'Atas',
        'center bottom' => 'Bawah',
    ];

    protected static function booted(): void
    {
        // Setiap ada unggahan baru, buat varian WebP untuk situs.
        static::saving(function (Galeri $galeri) {
            if ($galeri->berkas && $galeri->isDirty('berkas')) {
                $galeri->gambar = GambarResponsif::buat($galeri->berkas, 'galeri');
            }
        });
    }

    public function isPortrait(): bool
    {
        $path = public_path("{$this->gambar}-800.webp");
        [$lebar, $tinggi] = is_file($path) ? getimagesize($path) : [1, 1];

        return $tinggi > $lebar;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['tampil_beranda' => 'boolean', 'aktif' => 'boolean'];
    }
}
