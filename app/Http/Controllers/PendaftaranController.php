<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePendaftaranRequest;
use App\Jobs\KirimLeadKeMeta;
use App\Models\Pendaftaran;
use App\Support\Integrasi;
use App\Support\Persetujuan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;

class PendaftaranController extends Controller
{
    /**
     * Simpan pendaftaran trial class, kirim event Lead ke Meta (CAPI),
     * lalu arahkan ke WhatsApp cabang.
     */
    public function store(StorePendaftaranRequest $request): RedirectResponse
    {
        $pendaftaran = Pendaftaran::create([
            ...$request->validated(),
            'sumber' => 'form',
            // Izin pengukuran iklan mengikuti pilihan cookie pemasaran pengunjung.
            'izin_pemasaran' => Persetujuan::pemasaran($request),
        ]);

        // ID yang sama dipakai Pixel (browser) dan CAPI (server) agar tidak dihitung dua kali.
        $eventId = 'lead-'.$pendaftaran->id.'-'.Str::lower(Str::random(8));

        // CAPI hanya dikirim jika pengunjung menyetujui cookie pemasaran.
        if (Integrasi::aktif('meta_pixel_id') && Integrasi::aktif('meta_capi_token') && Persetujuan::pemasaran($request)) {
            KirimLeadKeMeta::dispatchAfterResponse($pendaftaran, $eventId, [
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'fbp' => $request->cookie('_fbp'),
                'fbc' => $request->cookie('_fbc'),
                'url' => route('kontak'),
            ]);
        }

        return redirect()
            ->to(route('kontak').'#daftar')
            ->with('pendaftaran_nama', $pendaftaran->nama)
            ->with('pendaftaran_wa_url', $pendaftaran->whatsappUrl())
            ->with('pendaftaran_event_id', $eventId)
            ->with('pendaftaran_minat', $pendaftaran->minat);
    }
}
