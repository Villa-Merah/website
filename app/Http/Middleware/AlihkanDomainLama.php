<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pengunjung yang masih membuka domain lama (APP_DOMAIN_LAMA, mis. web.sivmi.id) dialihkan permanen
 * ke alamat yang sama di domain utama (APP_URL), supaya Google memindahkan peringkat dan
 * tautan lama (iklan, bio, cetakan) tetap jalan.
 */
class AlihkanDomainLama
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array(strtolower($request->getHost()), config('app.domain_lama'), true)) {
            return $next($request);
        }

        $tujuan = rtrim((string) config('app.url'), '/').$request->getRequestUri();

        // 301 untuk GET/HEAD; 308 untuk form (POST) supaya metode & isinya tidak berubah.
        return redirect()->away($tujuan, $request->isMethodSafe() ? 301 : 308);
    }
}
