<?php

namespace App\Policies;

use App\Enums\Peran;
use App\Models\User;

/**
 * Menu Testimoni: Superadmin dan Pengajar (konten akademik).
 */
class TestimoniPolicy extends KebijakanDasar
{
    protected function bolehKelola(User $user): bool
    {
        return $user->punyaPeran(Peran::Pengajar);
    }
}
