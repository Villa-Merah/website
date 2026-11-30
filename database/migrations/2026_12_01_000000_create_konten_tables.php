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
        Schema::create('pengaturan', function (Blueprint $table) {
            $table->id();
            $table->string('kunci')->unique();
            $table->json('nilai')->nullable();
            $table->timestamps();
        });

        Schema::create('cabang', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 40)->unique();
            $table->string('nama');
            $table->string('alamat');
            $table->string('telepon', 40)->nullable();
            $table->string('wa', 20);
            $table->string('wa_label', 30);
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
        });

        Schema::create('program', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 40)->unique();
            $table->string('kategori', 60);
            $table->string('judul');
            $table->text('ringkas');
            $table->json('paket')->nullable();
            $table->string('sorotan')->nullable();
            $table->boolean('aktif')->default(true);
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
        });

        Schema::create('jalur_masuk', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('penilaian');
            $table->string('jurusan');
            $table->string('waktu');
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
        });

        Schema::create('faq', function (Blueprint $table) {
            $table->id();
            $table->string('tanya');
            $table->text('jawab');
            $table->boolean('aktif')->default(true);
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
        });

        Schema::create('testimoni', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('hasil');
            $table->text('kutipan')->nullable();
            $table->boolean('tampil_beranda')->default(false);
            $table->boolean('aktif')->default(true);
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
        });

        Schema::create('video', function (Blueprint $table) {
            $table->id();
            $table->string('youtube_id', 20);
            $table->string('judul');
            $table->string('label', 60)->nullable();
            $table->boolean('tampil_beranda')->default(false);
            $table->boolean('aktif')->default(true);
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
        });

        Schema::create('alumni', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('kampus');
            $table->string('jurusan');
            $table->string('jalur', 40)->nullable();
            $table->string('tahun', 10)->nullable();
            $table->boolean('aktif')->default(true);
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
        });

        Schema::create('galeri', function (Blueprint $table) {
            $table->id();
            $table->string('kategori', 30)->index();
            $table->string('judul');
            $table->string('alt', 300);
            $table->string('gambar')->nullable();
            $table->string('berkas')->nullable();
            $table->boolean('tampil_beranda')->default(false);
            $table->boolean('aktif')->default(true);
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
        });

        Schema::create('artikel', function (Blueprint $table) {
            $table->id();
            $table->string('judul');
            $table->string('slug')->unique();
            $table->string('kategori', 60)->nullable();
            $table->string('ringkasan', 300)->nullable();
            $table->longText('isi');
            $table->string('sampul')->nullable();
            $table->string('berkas_sampul')->nullable();
            $table->timestamp('terbit_pada')->nullable()->index();
            $table->timestamps();
        });

        Schema::table('pendaftaran', function (Blueprint $table) {
            $table->string('status', 20)->default('baru')->index()->after('catatan');
            $table->text('catatan_admin')->nullable()->after('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pendaftaran', function (Blueprint $table) {
            $table->dropColumn(['status', 'catatan_admin']);
        });

        foreach (['artikel', 'galeri', 'alumni', 'video', 'testimoni', 'faq', 'jalur_masuk', 'program', 'cabang', 'pengaturan'] as $tabel) {
            Schema::dropIfExists($tabel);
        }
    }
};
