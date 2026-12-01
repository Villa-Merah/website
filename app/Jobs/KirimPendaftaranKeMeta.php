<?php

namespace App\Jobs;

use App\Models\Pendaftaran;
use App\Support\Integrasi;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Mengirim event "CompleteRegistration" ke Meta Conversions API saat admin mengubah
 * status lead menjadi "Mendaftar program" (lead dari form, WhatsApp, Instagram, atau datang langsung).
 * Hanya untuk lead yang memberi izin pengukuran iklan. Nomor HP & nama dikirim sebagai hash SHA-256.
 * Dikirim sekali per lead (event_id tetap: "daftar-{id}").
 */
class KirimPendaftaranKeMeta
{
    use Dispatchable;

    /**
     * Sumber lead → action_source Meta.
     */
    private const ACTION_SOURCE = [
        'whatsapp' => 'chat',
        'instagram' => 'chat',
        'datang' => 'physical_store',
    ];

    public function __construct(public Pendaftaran $pendaftaran) {}

    public function handle(): void
    {
        $pixelId = Integrasi::get('meta_pixel_id');
        $token = Integrasi::get('meta_capi_token');

        if (! $pixelId || ! $token || $this->pendaftaran->capi_daftar_dikirim_pada) {
            return;
        }

        try {
            $response = Http::timeout(5)
                ->asJson()
                ->post('https://graph.facebook.com/'.KirimLeadKeMeta::VERSI_API."/{$pixelId}/events?access_token=".urlencode($token), array_filter([
                    'data' => [$this->payload()],
                    'test_event_code' => Integrasi::get('meta_test_event_code'),
                ]));

            if ($response->failed()) {
                Log::warning('Meta CAPI (CompleteRegistration) gagal', ['status' => $response->status(), 'body' => $response->json('error.message')]);

                return;
            }

            $this->pendaftaran->forceFill(['capi_daftar_dikirim_pada' => now()])->saveQuietly();
        } catch (Throwable $e) {
            Log::warning('Meta CAPI (CompleteRegistration) tidak terkirim: '.$e->getMessage());
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        $telepon = preg_replace('/^(\+?62|0)/', '62', preg_replace('/\D/', '', $this->pendaftaran->whatsapp));
        $namaDepan = mb_strtolower(trim(strtok($this->pendaftaran->nama, ' ') ?: ''));

        return [
            'event_name' => 'CompleteRegistration',
            'event_time' => time(),
            'event_id' => 'daftar-'.$this->pendaftaran->id,
            'action_source' => self::ACTION_SOURCE[$this->pendaftaran->sumber] ?? 'system_generated',
            'user_data' => array_filter([
                'ph' => [hash('sha256', $telepon)],
                'fn' => $namaDepan !== '' ? [hash('sha256', $namaDepan)] : null,
                'em' => filled($this->pendaftaran->email) ? [hash('sha256', mb_strtolower(trim($this->pendaftaran->email)))] : null,
                'country' => [hash('sha256', 'id')],
            ]),
            'custom_data' => [
                'content_name' => 'Program '.$this->pendaftaran->minat,
                'content_category' => $this->pendaftaran->kelas,
                'status' => 'Mendaftar program',
            ],
        ];
    }
}
