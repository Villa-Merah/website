<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Membuat varian WebP 800px dan 1600px dari gambar yang diunggah lewat admin.
 * Hasilnya disimpan di disk "public" dan dirujuk dengan path dasar
 * (tanpa akhiran -800.webp), misalnya "storage/galeri/abc".
 */
class GambarResponsif
{
    /**
     * Tipe gambar yang boleh diunggah admin. SVG sengaja tidak diterima (bisa berisi script).
     */
    public const TIPE_UNGGAHAN = ['image/jpeg', 'image/png', 'image/webp'];

    public const UKURAN = [800, 1600];

    public static function buat(string $berkas, string $folder): string
    {
        // Foto kamera HP (mis. 6000x4000) butuh ~100 MB RAM saat diolah GD.
        if (ini_get('memory_limit') !== '-1') {
            ini_set('memory_limit', '512M');
        }

        $disk = Storage::disk('public');
        $sumber = $disk->path($berkas);
        $gambar = imagecreatefromstring((string) file_get_contents($sumber));

        $lebar = imagesx($gambar);
        $tinggi = imagesy($gambar);
        $dasar = $folder.'/'.Str::beforeLast(basename($berkas), '.');

        foreach (self::UKURAN as $ukuran) {
            $skala = min(1, $ukuran / max($lebar, $tinggi));
            $hasil = imagescale($gambar, (int) round($lebar * $skala), (int) round($tinggi * $skala), IMG_BICUBIC);
            $disk->makeDirectory($folder);
            imagewebp($hasil, $disk->path("{$dasar}-{$ukuran}.webp"), 80);
            unset($hasil);
        }

        unset($gambar);

        return 'storage/'.$dasar;
    }
}
