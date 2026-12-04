<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pemilik artikel (akun yang membuatnya). Kontributor hanya bisa mengelola artikel miliknya.
     */
    public function up(): void
    {
        Schema::table('artikel', function (Blueprint $table) {
            $table->foreignId('penulis_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('artikel', function (Blueprint $table) {
            $table->dropConstrainedForeignId('penulis_id');
        });
    }
};
