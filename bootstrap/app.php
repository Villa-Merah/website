<?php

use App\Http\Middleware\AlihkanDomainLama;
use App\Http\Middleware\TambahHeaderKeamanan;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Cookie Meta Pixel dibuat oleh JavaScript Meta, bukan Laravel; dibaca apa adanya untuk CAPI.
        // vm_consent ditulis banner cookie (JavaScript) agar pilihan pengunjung terbaca di server.
        $middleware->encryptCookies(except: ['_fbp', '_fbc', '_ttp', 'vm_consent']);

        // Domain lama (web.sivmi.id) langsung dialihkan sebelum sesi/kunjungan tercatat.
        $middleware->prepend(AlihkanDomainLama::class);

        // Global (termasuk panel admin Filament yang memakai grup middleware sendiri).
        $middleware->append(TambahHeaderKeamanan::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
