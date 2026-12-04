<?php

namespace App\Policies;

use App\Enums\Peran;
use App\Models\User;

/**
 * Menu Faq: Superadmin dan Pengajar (konten akademik).
 */
class FaqPolicy extends KebijakanDasar
{
    protected function bolehKelola(User $user): bool
    {
        return $user->punyaPeran(Peran::Pengajar);
    }
}
