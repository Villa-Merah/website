<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kategori_galeri', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('slug')->unique();
            $table->text('deskripsi')->nullable();
            $table->string('tata_letak')->default('masonry');
            $table->string('keterangan_foto')->nullable();
            $table->boolean('aktif')->default(true);
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
        });

        // Kategori yang sebelumnya tetap di kode; slug-nya dipakai bagian beranda.
        DB::table('kategori_galeri')->insert([
            [
                'nama' => 'Kegiatan Kelas',
                'slug' => 'kegiatan',
                'deskripsi' => null,
                'tata_letak' => 'mozaik',
                'keterangan_foto' => null,
                'aktif' => true,
                'urutan' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nama' => 'Karya Siswa',
                'slug' => 'karya',
                'deskripsi' => 'Gambar Narasi (Gambar Suasana): satu cerita utuh dalam satu bidang gambar, lengkap dengan tokoh, suasana, perspektif, dan pesan. Bentuk ini termasuk yang diujikan di tes gambar.',
                'tata_letak' => 'masonry',
                'keterangan_foto' => 'Gambar Narasi (Suasana)',
                'aktif' => true,
                'urutan' => 2,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nama' => 'Art Camp',
                'slug' => 'art_camp',
                'deskripsi' => 'Sosialisasi jalur masuk, try out skolastik, workshop maket dan melukis, serta sharing bersama seniman, dalam satu acara.',
                'tata_letak' => 'masonry',
                'keterangan_foto' => null,
                'aktif' => true,
                'urutan' => 3,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('kategori_galeri');
    }
};
