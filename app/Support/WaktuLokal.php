<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * Waktu disimpan dalam UTC (app.timezone), tetapi ditampilkan, diketik admin,
 * dan dikelompokkan per hari menurut WIB.
 */
final class WaktuLokal
{
    public const ZONA = 'Asia/Jakarta';

    /**
     * Tanggal kalender hari ini di WIB. Seperti kolom "tanggal": tanpa makna jam.
     */
    public static function hariIni(): Carbon
    {
        return Carbon::parse(now(self::ZONA)->toDateString());
    }

    /**
     * Tanggal kalender WIB dari sebuah waktu UTC.
     */
    public static function tanggal(Carbon $waktu): Carbon
    {
        return Carbon::parse(self::dari($waktu)->toDateString());
    }

    /**
     * Waktu yang sama, dalam zona WIB, untuk ditampilkan.
     */
    public static function dari(Carbon $waktu): Carbon
    {
        return $waktu->copy()->setTimezone(self::ZONA);
    }
}
