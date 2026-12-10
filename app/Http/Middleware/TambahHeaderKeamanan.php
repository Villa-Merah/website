<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header keamanan untuk semua respons (situs publik dan admin):
 * cegah situs/admin dibingkai situs lain (clickjacking), cegah browser menebak tipe file,
 * paksa HTTPS (HSTS), batasi data referrer, sembunyikan versi PHP, dan Content Security Policy.
 *
 * CSP situs publik memakai nonce per request + 'strict-dynamic': hanya skrip bertanda nonce
 * (bundel Vite dan snippet tracking) yang boleh jalan, beserta skrip yang dimuatnya (gtm.js, fbevents.js).
 * Panel admin (Filament/Livewire) butuh skrip inline, jadi di sana hanya object-src/base-uri/frame yang dibatasi.
 */
class TambahHeaderKeamanan
{
    public function handle(Request $request, Closure $next): Response
    {
        $cspKetat = ! $request->is('admin', 'admin/*', 'livewire*', 'filament/*');

        if ($cspKetat) {
            Vite::useCspNonce();
        }

        $response = $next($request);

        header_remove('X-Powered-By');
        $response->headers->remove('X-Powered-By');

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');

        $response->headers->set('Content-Security-Policy', implode('; ', array_filter([
            $cspKetat ? "script-src 'nonce-".Vite::cspNonce()."' 'strict-dynamic'" : null,
            "object-src 'none'",
            "base-uri 'self'",
            "frame-ancestors 'self'",
            'upgrade-insecure-requests',
        ])));

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
