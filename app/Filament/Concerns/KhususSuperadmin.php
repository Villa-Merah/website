<?php

namespace App\Filament\Concerns;

use App\Models\User;

/**
 * Halaman / widget panel admin yang hanya untuk Superadmin
 * (statistik bisnis, pengaturan situs, integrasi & token).
 */
trait KhususSuperadmin
{
    public static function canAccess(): bool
    {
        return self::penggunaSuperadmin();
    }

    public static function canView(): bool
    {
        return self::penggunaSuperadmin();
    }

    private static function penggunaSuperadmin(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->adalahSuperadmin();
    }
}
