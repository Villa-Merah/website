<?php

namespace App\Http\Controllers;

use App\Jobs\KirimKontakKeMeta;
use App\Models\Cabang;
use App\Models\KlikWhatsapp;
use App\Support\Integrasi;
use App\Support\Persetujuan;
use App\Support\WaktuLokal;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Throwable;

class KlikWhatsappController extends Controller
{
    private const BOT = '/bot|crawl|spider|slurp|headless|lighthouse|curl|wget|python/i';

    /**
     * Dipanggil (sendBeacon) saat pengunjung menekan tautan wa.me di situs.
     * Mencatat klik untuk dashboard; jika pengunjung setuju cookie pemasaran,
     * juga meneruskan event "Contact" ke Meta CAPI.
     */
    public function catat(Request $request): Response
    {
        $data = $request->validate([
            'nomor' => ['required', 'string', 'regex:/^\d{8,15}$/'],
            'halaman' => ['nullable', 'string', 'max:500'],
            'sumber' => ['nullable', 'string', 'max:200'],
            'event_id' => ['nullable', 'string', 'regex:/^[A-Za-z0-9\-]{8,64}$/'],
            'kode' => ['nullable', 'string', 'regex:'.KlikWhatsapp::POLA_KODE],
        ]);

        // Admin yang sedang login dan bot tidak dihitung (sama seperti statistik pengunjung).
        if ($request->user() || preg_match(self::BOT, (string) $request->userAgent())) {
            return response()->noContent();
        }

        $cabang = Cabang::query()->where('wa', $data['nomor'])->value('nama');
        $halaman = '/'.ltrim((string) parse_url((string) ($data['halaman'] ?? '/'), PHP_URL_PATH), '/');

        try {
            KlikWhatsapp::query()->create([
                'kode' => $data['kode'] ?? null,
                'tanggal' => WaktuLokal::hariIni(),
                'cabang' => $cabang ?? 'Nomor lain',
                'halaman' => Str::limit($halaman, 250, ''),
                'sumber' => filled($data['sumber'] ?? null) ? Str::limit($data['sumber'], 100, '') : null,
                'pengunjung' => hash('sha256', $request->ip().'|'.$request->userAgent().'|'.WaktuLokal::hariIni()->toDateString().'|'.config('app.key')),
                'created_at' => now(),
            ]);
        } catch (Throwable $e) {
            report($e);
        }

        if (filled($data['event_id'] ?? null) && Integrasi::aktif('meta_pixel_id') && Integrasi::aktif('meta_capi_token') && Persetujuan::pemasaran($request)) {
            KirimKontakKeMeta::dispatchAfterResponse($data['event_id'], $cabang, [
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'fbp' => $request->cookie('_fbp'),
                'fbc' => $request->cookie('_fbc'),
                'url' => url($halaman),
            ]);
        }

        return response()->noContent();
    }
}
