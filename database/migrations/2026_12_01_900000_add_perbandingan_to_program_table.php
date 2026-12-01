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
        Schema::table('program', function (Blueprint $table) {
            $table->string('label', 40)->nullable()->after('judul');
            $table->string('untuk', 100)->nullable()->after('sorotan');
            $table->string('jalur', 100)->nullable()->after('untuk');
            $table->string('format', 100)->nullable()->after('jalur');
            $table->string('durasi', 60)->nullable()->after('format');
            $table->string('biaya', 60)->nullable()->after('durasi');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('program', function (Blueprint $table) {
            $table->dropColumn(['label', 'untuk', 'jalur', 'format', 'durasi', 'biaya']);
        });
    }
};
