<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('promo', function (Blueprint $table) {
            $table->id();
            $table->string('nama_internal');
            $table->string('label', 60)->nullable();
            $table->string('judul');
            $table->text('deskripsi')->nullable();
            $table->string('gambar')->nullable();
            $table->string('berkas')->nullable();

            $table->string('tombol_teks', 60)->default('Daftar Trial Class');
            $table->string('tujuan', 20)->default('daftar');
            $table->string('tujuan_url')->nullable();

            $table->timestamp('mulai_pada')->nullable();
            $table->timestamp('selesai_pada')->nullable();
            $table->boolean('hitung_mundur')->default(false);

            $table->json('halaman')->nullable();
            $table->string('pemicu', 20)->default('tunda');
            $table->unsignedSmallInteger('tunda_detik')->default(5);
            $table->unsignedTinyInteger('scroll_persen')->default(50);
            $table->string('frekuensi', 20)->default('hari');
            $table->unsignedSmallInteger('frekuensi_hari')->default(3);

            $table->boolean('aktif')->default(true);
            $table->unsignedInteger('urutan')->default(0);

            $table->unsignedInteger('jumlah_tampil')->default(0);
            $table->unsignedInteger('jumlah_klik')->default(0);
            $table->unsignedInteger('jumlah_tutup')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('promo');
    }
};
