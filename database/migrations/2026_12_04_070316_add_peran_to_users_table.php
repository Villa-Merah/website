<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * RBAC: peran pengguna + cabang (untuk Pengajar). Akun yang sudah ada sebelumnya
     * adalah admin, jadi dijadikan Superadmin agar tidak terkunci.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('peran', 20)->default('tamu')->index()->after('email');
            $table->string('cabang_kode', 40)->nullable()->after('peran');
        });

        DB::table('users')->update(['peran' => 'superadmin']);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['peran']);
            $table->dropColumn(['peran', 'cabang_kode']);
        });
    }
};
