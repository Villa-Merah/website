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
        // Halaman bebas yang dibuat dari admin, tampil di /{slug}.
        Schema::create('halaman', function (Blueprint $table) {
            $table->id();
            $table->string('judul');
            $table->string('slug')->unique();
            $table->string('label')->nullable();
            $table->longText('isi')->nullable();
            $table->string('meta_judul')->nullable();
            $table->string('meta_deskripsi')->nullable();
            $table->boolean('aktif')->default(false);
            $table->boolean('tampil_menu')->default(false);
            $table->boolean('tampil_footer')->default(false);
            $table->boolean('noindex')->default(false);
            $table->unsignedInteger('urutan')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('halaman');
    }
};
