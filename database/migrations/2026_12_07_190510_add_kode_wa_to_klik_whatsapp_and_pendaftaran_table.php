<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kode unik per klik WhatsApp (mis. VM-7K3QP) yang ikut tertulis di pesan chat,
     * agar admin bisa mencocokkan chat dengan halaman & sumber kampanye asalnya.
     */
    public function up(): void
    {
        Schema::table('klik_whatsapp', function (Blueprint $table) {
            $table->string('kode', 12)->nullable()->index()->after('id');
        });

        Schema::table('pendaftaran', function (Blueprint $table) {
            $table->string('kode_wa', 12)->nullable()->index()->after('sumber');
        });
    }

    public function down(): void
    {
        Schema::table('klik_whatsapp', function (Blueprint $table) {
            $table->dropColumn('kode');
        });

        Schema::table('pendaftaran', function (Blueprint $table) {
            $table->dropColumn('kode_wa');
        });
    }
};
