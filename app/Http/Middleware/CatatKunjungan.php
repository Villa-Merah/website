<?php

namespace App\Http\Middleware;

use App\Models\Kunjungan;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Mencatat tayangan halaman publik untuk statistik pengunjung di admin.
 * Privasi: IP tidak disimpan; pengunjung dikenali lewat hash harian yang
 * berganti setiap hari, sehingga tidak bisa dilacak lintas hari.
 */
class CatatKunjungan
{
    private const BOT = '/bot|crawl|spider|slurp|facebookexternalhit|whatsapp|telegram|preview|lighthouse|headless|curl|wget|python|monitor|uptime/i';

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($this->perluDicatat($request, $response)) {
            try {
                Kunjungan::query()->create([
                    'tanggal' => today(),
                    'path' => Str::limit('/'.ltrim($request->path(), '/'), 250, ''),
                    'pengunjung' => hash('sha256', $request->ip().'|'.$request->userAgent().'|'.today()->toDateString().'|'.config('app.key')),
                    'artikel_id' => $request->attributes->get('artikel_id'),
                    'sumber' => $this->sumber($request),
                    'created_at' => now(),
                ]);
            } catch (Throwable $e) {
                report($e);
            }
        }

        return $response;
    }

    private function perluDicatat(Request $request, Response $response): bool
    {
        return $request->isMethod('GET')
            && $response->getStatusCode() === 200
            && ! $request->expectsJson()
            && ! $request->header('Purpose') && ! $request->header('Sec-Purpose')
            && ! preg_match(self::BOT, (string) $request->userAgent())
            && str_contains((string) $response->headers->get('Content-Type'), 'text/html');
    }

    /**
     * Domain asal pengunjung (google.com, instagram.com, …) atau "langsung".
     */
    private function sumber(Request $request): ?string
    {
        if ($utm = $request->query('utm_source')) {
            return Str::limit((string) $utm, 100, '');
        }

        $host = parse_url((string) $request->headers->get('referer'), PHP_URL_HOST);

        if (! $host || $host === $request->getHost()) {
            return null;
        }

        return Str::limit(preg_replace('/^(www\.|m\.|l\.|lm\.)/', '', $host), 100, '');
    }
}
