<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Dashboard;
use Filament\Auth\MultiFactor\App\AppAuthentication;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->profile()
            // RBAC: setiap menu wajib punya policy (app/Policies); menu tanpa policy akan error, bukan terbuka.
            ->strictAuthorization()
            // 2FA: bila wajib (ADMIN_WAJIB_2FA, bawaan true), admin tanpa authenticator diarahkan
            // ke halaman aktivasi. Bila tidak wajib, 2FA tetap bisa diaktifkan lewat menu Profil.
            ->multiFactorAuthentication([
                AppAuthentication::make()->brandName('Admin Villa Merah')->recoverable(),
            ], isRequired: fn (): bool => config('auth.admin_wajib_2fa'))
            ->brandName('Admin Villa Merah')
            ->colors([
                'primary' => Color::hex('#FCCB2A'),
                'gray' => Color::hex('#1A2957'),
            ])
            ->font('Plus Jakarta Sans')
            // Latar admin putih: mode gelap dimatikan dan latar halaman (bawaan gray-50 bernuansa navy) dibuat putih.
            ->darkMode(false)
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): string => '<style>.fi-body{background-color:#fff}</style>',
            )
            ->navigationGroups(['Program', 'Konten Situs', 'Galeri & Testimoni', 'Sistem'])
            ->sidebarCollapsibleOnDesktop()
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
