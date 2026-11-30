<?php

namespace App\Providers;

use App\Models\Cabang;
use App\Models\Pengaturan;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Data yang dipakai layout di setiap halaman publik (navbar, footer, JSON-LD).
        View::composer('components.layouts.app', function ($view) {
            $view->with([
                'cabangSitus' => Cabang::query()->terurut()->get(),
                'sosialSitus' => collect(Pengaturan::ambil('sosial', [])),
                'jamLayanan' => Pengaturan::ambil('jam_layanan'),
            ]);
        });
    }
}
