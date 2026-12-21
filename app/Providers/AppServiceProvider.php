<?php

namespace App\Providers;

use App\Models\Cabang;
use App\Models\Halaman;
use App\Models\Pengaturan;
use App\Models\Program;
use App\Models\User;
use App\Support\KonektorMysql;
use App\Support\WaktuLokal;
use Filament\Support\Facades\FilamentTimezone;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Koneksi yang ditolak pembatas hosting dicoba lagi, bukan langsung error.
        $this->app->bind('db.connector.mysql', KonektorMysql::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Admin menampilkan dan menerima jam dalam WIB; penyimpanan tetap UTC.
        FilamentTimezone::set(WaktuLokal::ZONA);

        // Batas wajar halaman publik per IP: pengunjung normal dan crawler mesin pencari
        // jauh di bawah ini, tapi banjir request (yang menulis data kunjungan) tertahan.
        RateLimiter::for('publik', fn (Request $request) => Limit::perMinute(180)->by($request->ip()));

        // RBAC: Superadmin lolos semua pemeriksaan, kecuali menghapus akun pengguna
        // (diputuskan UserPolicy agar Superadmin tidak menghapus akunnya sendiri).
        Gate::before(function (User $user, string $kemampuan, array $argumen): ?bool {
            if (! $user->adalahSuperadmin()) {
                return null;
            }

            if ($kemampuan === 'delete' && ($argumen[0] ?? null) instanceof User) {
                return null;
            }

            return true;
        });

        // Teks & foto pita trial class (diedit di Teks & Info Situs, tab Trial Class).
        View::composer('components.cta-trial', function ($view) {
            $view->with('teksTrial', array_merge(config('villamerah.teks_beranda.cta_trial'), Pengaturan::ambil('cta_trial') ?? []));
        });

        // Data yang dipakai layout di setiap halaman publik (navbar, footer, JSON-LD).
        View::composer('components.layouts.app', function ($view) {
            $view->with([
                'cabangSitus' => Cabang::query()->terurut()->get(),
                'sosialSitus' => collect(Pengaturan::ambil('sosial', [])),
                'jamLayanan' => Pengaturan::ambil('jam_layanan'),
                'halamanSitus' => Halaman::query()->where('aktif', true)
                    ->where(fn ($query) => $query->where('tampil_menu', true)->orWhere('tampil_footer', true))
                    ->terurut()->get(['judul', 'slug', 'tampil_menu', 'tampil_footer']),
                // Dikelompokkan per kategori (urutan kemunculan pertama) supaya judul kategori di menu tidak berulang.
                'programMenu' => Program::query()->utama()->aktif()->terurut()->get(['kode', 'judul', 'kategori', 'metode', 'jenis', 'format'])
                    ->groupBy('kategori')->flatten(1),
            ]);
        });
    }
}
