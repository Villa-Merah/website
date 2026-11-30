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
        Schema::table('artikel', function (Blueprint $table) {
            // SEO
            $table->string('meta_judul', 70)->nullable()->after('ringkasan');
            $table->string('meta_deskripsi', 170)->nullable()->after('meta_judul');
            $table->string('kata_kunci', 100)->nullable()->after('meta_deskripsi');
            $table->json('tag')->nullable()->after('kata_kunci');
            $table->boolean('noindex')->default(false)->after('tag');

            // E-E-A-T
            $table->string('penulis_nama')->nullable()->after('noindex');
            $table->string('penulis_peran')->nullable()->after('penulis_nama');
            $table->text('penulis_bio')->nullable()->after('penulis_peran');
            $table->string('peninjau_nama')->nullable()->after('penulis_bio');
            $table->json('sumber')->nullable()->after('peninjau_nama');

            // GEO (jawaban ringkas & FAQ untuk mesin AI)
            $table->text('tldr')->nullable()->after('sumber');
            $table->json('faq')->nullable()->after('tldr');

            // Statistik
            $table->unsignedTinyInteger('skor_eeat')->default(0)->after('faq');
            $table->unsignedInteger('jumlah_view')->default(0)->after('skor_eeat');
            $table->unsignedInteger('jumlah_share')->default(0)->after('jumlah_view');
            $table->json('share_platform')->nullable()->after('jumlah_share');
        });

        // Satu baris per tayangan halaman publik. Pengunjung disimpan sebagai hash harian
        // (IP + browser + tanggal + APP_KEY), tanpa IP mentah.
        Schema::create('kunjungan', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal')->index();
            $table->string('path', 255);
            $table->char('pengunjung', 64)->index();
            $table->foreignId('artikel_id')->nullable()->constrained('artikel')->nullOnDelete();
            $table->string('sumber', 100)->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kunjungan');

        Schema::table('artikel', function (Blueprint $table) {
            $table->dropColumn([
                'meta_judul', 'meta_deskripsi', 'kata_kunci', 'tag', 'noindex',
                'penulis_nama', 'penulis_peran', 'penulis_bio', 'peninjau_nama', 'sumber',
                'tldr', 'faq', 'skor_eeat', 'jumlah_view', 'jumlah_share', 'share_platform',
            ]);
        });
    }
};
