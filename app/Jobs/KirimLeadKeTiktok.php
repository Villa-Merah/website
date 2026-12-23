<?php

namespace App\Jobs;

use App\Models\Pendaftaran;
use App\Support\Integrasi;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Mengirim event "SubmitForm" ke TikTok Events API dari server.
 * event_id sama dengan event Pixel TikTok di browser, sehingga TikTok menghitungnya
 * sekali saja (deduplikasi). Email & nomor HP dikirim dalam bentuk hash SHA-256.
 */
class KirimLeadKeTiktok
{
    use Dispatchable;

    public const ENDPOINT = 'https://business-api.tiktok.com/open_api/v1.3/event/track/';

    /**
     * @param  array{ip: ?string, user_agent: ?string, ttp: ?string, url: string}  $konteks
     */
    public function __construct(
        public Pendaftaran $pendaftaran,
        public string $eventId,
        public array $konteks,
    ) {}

    public function handle(): void
    {
        $pixelId = Integrasi::get('tiktok_pixel_id');
        $token = Integrasi::get('tiktok_events_token');

        if (! $pixelId || ! $token) {
            return;
        }

        try {
            $response = Http::timeout(5)
                ->withHeaders(['Access-Token' => $token])
                ->asJson()
                ->post(self::ENDPOINT, array_filter([
                    'event_source' => 'web',
                    'event_source_id' => $pixelId,
                    'test_event_code' => Integrasi::get('tiktok_test_event_code'),
                    'data' => [$this->payload()],
                ]));

            if ($response->failed() || $response->json('code') !== 0) {
                Log::warning('TikTok Events API gagal', ['status' => $response->status(), 'code' => $response->json('code'), 'body' => $response->json('message')]);
            }
        } catch (Throwable $e) {
            Log::warning('TikTok Events API tidak terkirim: '.$e->getMessage());
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        $pencocokan = $this->pendaftaran->dataPencocokanMeta();

        return [
            'event' => 'SubmitForm',
            'event_time' => $this->pendaftaran->created_at?->timestamp ?? time(),
            'event_id' => $this->eventId,
            'user' => array_filter([
                // TikTok meminta format E.164 lengkap dengan "+" sebelum di-hash.
                'phone' => isset($pencocokan['ph']) ? hash('sha256', '+'.$pencocokan['ph']) : null,
                'email' => isset($pencocokan['em']) ? hash('sha256', $pencocokan['em']) : null,
                'ttp' => $this->konteks['ttp'],
                'ip' => $this->konteks['ip'],
                'user_agent' => $this->konteks['user_agent'],
            ]),
            'page' => ['url' => $this->konteks['url']],
            'properties' => array_filter([
                'content_name' => 'Trial Class '.$this->pendaftaran->minat,
                'content_category' => $this->pendaftaran->kelas,
            ]),
        ];
    }
}
