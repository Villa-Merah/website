<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Bukti persetujuan cookie (UU PDP): kapan, pilihan apa, versi kebijakan mana.
     * Pengunjung disimpan sebagai hash, tanpa IP mentah.
     */
    public function up(): void
    {
        Schema::create('persetujuan_cookie', function (Blueprint $table) {
            $table->id();
            $table->char('pengunjung', 64)->index();
            $table->boolean('analitik')->default(false);
            $table->boolean('pemasaran')->default(false);
            $table->string('versi', 20);
            $table->timestamp('created_at')->nullable()->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('persetujuan_cookie');
    }
};
