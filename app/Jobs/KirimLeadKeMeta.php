<?php

namespace App\Jobs;

use App\Models\Pendaftaran;
use App\Support\Integrasi;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Mengirim event "Lead" ke Meta Conversions API (CAPI) dari server.
 * event_id sama dengan event Pixel di browser, sehingga Meta menghitungnya
 * sekali saja (deduplikasi). Data pribadi dikirim dalam bentuk hash SHA-256.
 */
class KirimLeadKeMeta
{
    use Dispatchable;

    public const VERSI_API = 'v21.0';

    /**
     * @param  array{ip: ?string, user_agent: ?string, fbp: ?string, fbc: ?string, url: string}  $konteks
     */
    public function __construct(
        public Pendaftaran $pendaftaran,
        public string $eventId,
        public array $konteks,
    ) {}

    public function handle(): void
    {
        $pixelId = Integrasi::get('meta_pixel_id');
        $token = Integrasi::get('meta_capi_token');

        if (! $pixelId || ! $token) {
            return;
        }

        try {
            $response = Http::timeout(5)
                ->asJson()
                ->post('https://graph.facebook.com/'.self::VERSI_API."/{$pixelId}/events?access_token=".urlencode($token), array_filter([
                    'data' => [$this->payload()],
                    'test_event_code' => Integrasi::get('meta_test_event_code'),
                ]));

            if ($response->failed()) {
                Log::warning('Meta CAPI gagal', ['status' => $response->status(), 'body' => $response->json('error.message')]);
            }
        } catch (Throwable $e) {
            Log::warning('Meta CAPI tidak terkirim: '.$e->getMessage());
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
            'event_name' => 'Lead',
            'event_time' => $this->pendaftaran->created_at?->timestamp ?? time(),
            'event_id' => $this->eventId,
            'action_source' => 'website',
            'event_source_url' => $this->konteks['url'],
            'user_data' => array_filter([
                'ph' => [hash('sha256', $telepon)],
                'fn' => $namaDepan !== '' ? [hash('sha256', $namaDepan)] : null,
                'country' => [hash('sha256', 'id')],
                'client_ip_address' => $this->konteks['ip'],
                'client_user_agent' => $this->konteks['user_agent'],
                'fbp' => $this->konteks['fbp'],
                'fbc' => $this->konteks['fbc'],
            ]),
            'custom_data' => [
                'content_name' => 'Trial Class '.$this->pendaftaran->minat,
                'content_category' => $this->pendaftaran->kelas,
            ],
        ];
    }
}
