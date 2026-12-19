<?php

namespace App\Jobs;

use App\Support\Integrasi;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Mengirim event "PageView" ke Meta Conversions API untuk setiap tayangan halaman publik.
 * event_id sama dengan PageView Pixel di browser, sehingga Meta menghitungnya sekali (deduplikasi).
 * Tanpa data pribadi: hanya IP, user agent, dan cookie fbp/fbc.
 */
class KirimPageViewKeMeta
{
    use Dispatchable;

    /**
     * @param  array{ip: ?string, user_agent: ?string, fbp: ?string, fbc: ?string, url: string}  $konteks
     */
    public function __construct(
        public string $eventId,
        public int $waktu,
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
                ->post('https://graph.facebook.com/'.KirimLeadKeMeta::VERSI_API."/{$pixelId}/events?access_token=".urlencode($token), array_filter([
                    'data' => [$this->payload()],
                    'test_event_code' => Integrasi::get('meta_test_event_code'),
                ]));

            if ($response->failed()) {
                Log::warning('Meta CAPI (PageView) gagal', ['status' => $response->status(), 'body' => $response->json('error.message')]);
            }
        } catch (Throwable $e) {
            Log::warning('Meta CAPI (PageView) tidak terkirim: '.$e->getMessage());
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        return [
            'event_name' => 'PageView',
            'event_time' => $this->waktu,
            'event_id' => $this->eventId,
            'action_source' => 'website',
            'event_source_url' => $this->konteks['url'],
            'user_data' => array_filter([
                'client_ip_address' => $this->konteks['ip'],
                'client_user_agent' => $this->konteks['user_agent'],
                'fbp' => $this->konteks['fbp'],
                'fbc' => $this->konteks['fbc'],
            ]),
        ];
    }
}
