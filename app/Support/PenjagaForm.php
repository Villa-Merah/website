<?php

namespace App\Support;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

/**
 * Penjaga form publik dari bot tanpa captcha:
 * - honeypot: kolom tersembunyi yang hanya diisi bot;
 * - token waktu: form yang dikirim kurang dari beberapa detik setelah dimuat
 *   (atau token hilang/dipalsukan) dianggap otomatis.
 */
class PenjagaForm
{
    public const HONEYPOT = 'situs_web';

    public const TOKEN = 'dimuat';

    public const MINIMAL_DETIK = 3;

    public const MAKSIMAL_JAM = 24;

    /**
     * Token terenkripsi berisi waktu form dimuat. Ditaruh di input tersembunyi.
     */
    public static function token(): string
    {
        return Crypt::encryptString((string) now()->timestamp);
    }

    /**
     * Pesan kesalahan bila token tidak lolos, atau null bila aman.
     */
    public static function periksa(mixed $token): ?string
    {
        try {
            $dimuat = (int) Crypt::decryptString((string) $token);
        } catch (DecryptException) {
            return 'Form tidak valid. Muat ulang halaman lalu kirim lagi.';
        }

        $umur = now()->timestamp - $dimuat;

        if ($umur < self::MINIMAL_DETIK) {
            return 'Form terkirim terlalu cepat. Tunggu sebentar lalu kirim lagi.';
        }

        if ($umur > self::MAKSIMAL_JAM * 3600) {
            return 'Halaman sudah terlalu lama dibuka. Muat ulang lalu kirim lagi.';
        }

        return null;
    }
}
