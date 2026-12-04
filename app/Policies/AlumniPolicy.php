<?php

namespace App\Policies;

use App\Enums\Peran;
use App\Models\User;

/**
 * Menu Alumni: Superadmin dan Pengajar (konten akademik).
 */
class AlumniPolicy extends KebijakanDasar
{
    protected function bolehKelola(User $user): bool
    {
        return $user->punyaPeran(Peran::Pengajar);
    }
}
