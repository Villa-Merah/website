<?php

namespace App\Policies;

use App\Enums\Peran;
use App\Models\User;

/**
 * Kategori Galeri: sama dengan menu Galeri (Superadmin dan Pengajar).
 * Larangan menghapus kategori sistem/berisi foto ada di model KategoriGaleri.
 */
class KategoriGaleriPolicy extends KebijakanDasar
{
    protected function bolehKelola(User $user): bool
    {
        return $user->punyaPeran(Peran::Pengajar);
    }
}
