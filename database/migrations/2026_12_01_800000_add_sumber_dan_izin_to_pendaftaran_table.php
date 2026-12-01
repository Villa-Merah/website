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
        Schema::table('pendaftaran', function (Blueprint $table) {
            $table->string('sumber', 20)->default('form')->after('cabang')->index();
            $table->boolean('izin_pemasaran')->default(false)->after('sumber');
            $table->timestamp('capi_daftar_dikirim_pada')->nullable()->after('akses_lms_dikirim_pada');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pendaftaran', function (Blueprint $table) {
            $table->dropIndex(['sumber']);
            $table->dropColumn(['sumber', 'izin_pemasaran', 'capi_daftar_dikirim_pada']);
        });
    }
};
