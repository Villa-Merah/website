<?php

namespace App\Support;

use App\Models\Pengaturan;
use Illuminate\Http\Request;

/**
 * Status persetujuan cookie pengunjung, dibaca dari cookie "vm_consent"
 * yang ditulis banner cookie (JavaScript).
 *
 * Jika banner dimatikan di admin, semua kategori dianggap disetujui.
 */
class Persetujuan
{
    public const COOKIE = 'vm_consent';

    public static function bannerAktif(): bool
    {
        return (bool) Pengaturan::ambil('cookie.aktif', true);
    }

    /**
     * Versi kebijakan. Jika diganti di admin, pengunjung diminta memilih ulang.
     */
    public static function versi(): string
    {
        return (string) Pengaturan::ambil('cookie.versi', '1');
    }

    /**
     * @return array{analitik: bool, pemasaran: bool, sudah_memilih: bool}
     */
    public static function dari(?Request $request = null): array
    {
        if (! self::bannerAktif()) {
            return ['analitik' => true, 'pemasaran' => true, 'sudah_memilih' => true];
        }

        $data = json_decode((string) ($request ?? request())->cookie(self::COOKIE), true);

        if (! is_array($data) || ($data['v'] ?? null) !== self::versi()) {
            return ['analitik' => false, 'pemasaran' => false, 'sudah_memilih' => false];
        }

        return [
            'analitik' => (bool) ($data['analitik'] ?? false),
            'pemasaran' => (bool) ($data['pemasaran'] ?? false),
            'sudah_memilih' => true,
        ];
    }

    public static function pemasaran(?Request $request = null): bool
    {
        return self::dari($request)['pemasaran'];
    }
}
