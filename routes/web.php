<?php

use App\Http\Controllers\ArtikelController;
use App\Http\Controllers\HalamanController;
use App\Http\Controllers\KlikWhatsappController;
use App\Http\Controllers\PendaftaranController;
use App\Http\Controllers\PrivasiController;
use App\Http\Controllers\PromoController;
use App\Http\Controllers\SeoController;
use App\Http\Middleware\CatatKunjungan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware(['throttle:publik', CatatKunjungan::class])->group(function () {
    Route::controller(HalamanController::class)->group(function () {
        Route::get('/', 'beranda')->name('beranda');
        Route::get('/program', 'program')->name('program');
        Route::get('/program/{program:kode}', 'programDetail')->name('program.detail');
        Route::get('/jalur-masuk', 'jalurMasuk')->name('jalur-masuk');
        Route::get('/galeri', 'galeri')->name('galeri');
        Route::get('/testimoni', 'testimoni')->name('testimoni');
        Route::get('/kontak', 'kontak')->name('kontak');
        Route::get('/faq', 'faq')->name('faq');
        Route::get('/kelulusan', 'kelulusan')->name('kelulusan');
    });

    Route::get('/kebijakan-privasi', [PrivasiController::class, 'kebijakan'])->name('privasi');

    Route::get('/artikel', [ArtikelController::class, 'index'])->name('artikel.index');
    Route::get('/artikel/{artikel}', [ArtikelController::class, 'show'])->name('artikel.show');

    // Halaman bebas dari admin (/{slug}); harus paling akhir agar tidak menimpa rute lain.
    // Slug tak dikenal diteruskan ke pengalihan alamat artikel web lama.
    Route::get('/{halaman}', [HalamanController::class, 'halaman'])
        ->where('halaman', '(?!(?:admin|livewire|storage|filament|up)$)[a-z0-9]+(?:-[a-z0-9]+)*')
        ->missing(fn (Request $request) => app(ArtikelController::class)->alihkanAlamatLama($request))
        ->name('halaman.show');
});

Route::post('/artikel/{artikel}/bagikan', [ArtikelController::class, 'bagikan'])
    ->middleware('throttle:20,1')
    ->name('artikel.bagikan');

Route::post('/promo/{promo}/catat', [PromoController::class, 'catat'])
    ->middleware('throttle:30,1')
    ->name('promo.catat');

Route::post('/whatsapp/klik', [KlikWhatsappController::class, 'catat'])
    ->middleware('throttle:30,1')
    ->name('whatsapp.klik');

Route::post('/persetujuan-cookie', [PrivasiController::class, 'catat'])
    ->middleware('throttle:10,1')
    ->name('persetujuan-cookie');

Route::post('/daftar', [PendaftaranController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('daftar');

Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');
Route::get('/llms.txt', [SeoController::class, 'llms'])->name('llms');

// Alamat artikel web lama (/{slug}/) → /artikel/{slug}; selain itu 404.
Route::fallback([ArtikelController::class, 'alihkanAlamatLama']);
