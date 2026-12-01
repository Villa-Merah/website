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
        Schema::table('alumni', function (Blueprint $table) {
            $table->string('sekolah')->nullable()->after('nama');
            $table->string('kelompok', 60)->nullable()->after('jurusan')->index();
            $table->boolean('tampil_beranda')->default(false)->after('aktif');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('alumni', function (Blueprint $table) {
            $table->dropIndex(['kelompok']);
            $table->dropColumn(['sekolah', 'kelompok', 'tampil_beranda']);
        });
    }
};
