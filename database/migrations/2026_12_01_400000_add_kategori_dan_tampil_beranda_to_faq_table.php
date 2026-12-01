<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('faq', function (Blueprint $table) {
            $table->string('kategori', 60)->nullable()->after('jawab');
            $table->boolean('tampil_beranda')->default(false)->after('aktif');
        });

        // FAQ yang sudah ada adalah FAQ beranda; tetap tampil di beranda.
        DB::table('faq')->update(['kategori' => 'Seputar Villa Merah', 'tampil_beranda' => true]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('faq', function (Blueprint $table) {
            $table->dropColumn(['kategori', 'tampil_beranda']);
        });
    }
};
