<?php

namespace App\Policies;

use App\Enums\Peran;
use App\Models\User;

/**
 * Menu Galeri: Superadmin dan Pengajar (konten akademik).
 */
class GaleriPolicy extends KebijakanDasar
{
    protected function bolehKelola(User $user): bool
    {
        return $user->punyaPeran(Peran::Pengajar);
    }
}
