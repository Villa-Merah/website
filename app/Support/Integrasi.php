<?php

namespace App\Support;

use App\Models\Pengaturan;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

/**
 * Akses ID tracking & token integrasi yang diatur dari admin (menu Integrasi & SEO).
 * Token rahasia (Meta CAPI, TikTok Events API) disimpan terenkripsi dengan APP_KEY.
 */
class Integrasi
{
    public const RAHASIA = ['meta_capi_token', 'tiktok_events_token'];

    public static function get(string $kunci): ?string
    {
        $nilai = Pengaturan::ambil("integrasi.{$kunci}");

        if (blank($nilai)) {
            return null;
        }

        if (in_array($kunci, self::RAHASIA, true)) {
            try {
                return Crypt::decryptString($nilai);
            } catch (DecryptException) {
                return null;
            }
        }

        return trim((string) $nilai);
    }

    public static function aktif(string $kunci): bool
    {
        return filled(self::get($kunci));
    }

    public static function enkripsi(?string $nilai): ?string
    {
        return blank($nilai) ? null : Crypt::encryptString($nilai);
    }
}
