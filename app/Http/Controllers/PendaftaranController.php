<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePendaftaranRequest;
use App\Jobs\KirimLeadKeMeta;
use App\Jobs\KirimLeadKeTiktok;
use App\Models\Pendaftaran;
use App\Support\Integrasi;
use App\Support\PenjagaForm;
use App\Support\Persetujuan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;

class PendaftaranController extends Controller
{
    /**
     * Simpan pendaftaran trial class, kirim event Lead ke Meta (CAPI) dan TikTok (Events API),
     * lalu arahkan ke WhatsApp cabang.
     */
    public function store(StorePendaftaranRequest $request): RedirectResponse
    {
        $pendaftaran = Pendaftaran::create([
            ...$request->safe()->except([PenjagaForm::HONEYPOT, PenjagaForm::TOKEN]),
            'sumber' => 'form',
            // Izin pengukuran iklan mengikuti pilihan cookie pemasaran pengunjung.
            'izin_pemasaran' => Persetujuan::pemasaran($request),
        ]);

        // ID yang sama dipakai Pixel (browser) dan CAPI (server) agar tidak dihitung dua kali.
        $eventId = 'lead-'.$pendaftaran->id.'-'.Str::lower(Str::random(8));

        // CAPI hanya dikirim jika pengunjung menyetujui cookie pemasaran, dan sekali per nomor
        // per 24 jam, supaya kiriman berulang (atau spam) tidak menggandakan Lead di Meta.
        $bolehDikirim = Persetujuan::pemasaran($request) && ! $pendaftaran->pernahDaftarDalam24Jam();

        if ($bolehDikirim && Integrasi::aktif('meta_pixel_id') && Integrasi::aktif('meta_capi_token')) {
            KirimLeadKeMeta::dispatchAfterResponse($pendaftaran, $eventId, [
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'fbp' => $request->cookie('_fbp'),
                'fbc' => $request->cookie('_fbc'),
                'url' => route('kontak'),
            ]);
        }

        if ($bolehDikirim && Integrasi::aktif('tiktok_pixel_id') && Integrasi::aktif('tiktok_events_token')) {
            KirimLeadKeTiktok::dispatchAfterResponse($pendaftaran, $eventId, [
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'ttp' => $request->cookie('_ttp'),
                'url' => route('kontak'),
            ]);
        }

        return redirect()
            ->to(route('kontak').'#daftar')
            ->with('pendaftaran_nama', $pendaftaran->nama)
            ->with('pendaftaran_wa_url', $pendaftaran->whatsappUrl())
            ->with('pendaftaran_event_id', $eventId)
            ->with('pendaftaran_minat', $pendaftaran->minat)
            // Dipakai Pixel di halaman terima kasih (di-hash oleh Pixel di browser), hanya dengan izin pemasaran.
            ->with('pendaftaran_pencocokan', $pendaftaran->izin_pemasaran ? $pendaftaran->dataPencocokanMeta() : []);
    }
}
