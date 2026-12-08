<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Kategori "Karya Siswa" menjadi "Gambar Suasana", ditambah kategori "Karya Bebas",
     * dan 18 karya bertema lomba egrang masuk ke Gambar Suasana.
     */
    public function up(): void
    {
        DB::table('kategori_galeri')->where('slug', 'karya')->where('nama', 'Karya Siswa')
            ->update(['nama' => 'Gambar Suasana', 'updated_at' => now()]);

        if (DB::table('kategori_galeri')->where('slug', 'karya-bebas')->doesntExist()) {
            DB::table('kategori_galeri')->insert([
                'nama' => 'Karya Bebas',
                'slug' => 'karya-bebas',
                'deskripsi' => 'Karya bebas siswa Villa Merah: tema, media, dan gaya dipilih sendiri untuk menunjukkan karakter berkarya.',
                'tata_letak' => 'masonry',
                'keterangan_foto' => null,
                'aktif' => true,
                'urutan' => (int) DB::table('kategori_galeri')->max('urutan') + 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Instalasi baru: galeri masih kosong dan diisi KontenSeeder dari config (karya egrang sudah termasuk).
        if (DB::table('galeri')->doesntExist()) {
            return;
        }

        $urutan = (int) DB::table('galeri')->where('kategori', 'karya')->max('urutan');

        foreach (config('villamerah.karya') as $karya) {
            $gambar = 'images/'.$karya['nama'];

            if (! str_starts_with($karya['nama'], 'suasana-egrang-') || DB::table('galeri')->where('gambar', $gambar)->exists()) {
                continue;
            }

            DB::table('galeri')->insert([
                'kategori' => 'karya',
                'judul' => $karya['judul'],
                'alt' => $karya['alt'],
                'gambar' => $gambar,
                'tampil_beranda' => false,
                'aktif' => true,
                'urutan' => ++$urutan,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('galeri')->where('gambar', 'like', 'images/suasana-egrang-%')->delete();
        DB::table('kategori_galeri')->where('slug', 'karya-bebas')->delete();
        DB::table('kategori_galeri')->where('slug', 'karya')->where('nama', 'Gambar Suasana')
            ->update(['nama' => 'Karya Siswa', 'updated_at' => now()]);
    }
};
