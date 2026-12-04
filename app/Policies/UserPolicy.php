<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Menu Pengguna: khusus Superadmin. Superadmin tidak bisa menghapus akunnya sendiri
 * (mencegah panel kehilangan admin terakhir).
 */
class UserPolicy extends KebijakanDasar
{
    /**
     * Gate::before sengaja melewatkan kemampuan ini untuk Superadmin,
     * supaya aturan "tidak menghapus diri sendiri" tetap berlaku.
     */
    public function delete(User $user, Model $model): bool
    {
        return $user->adalahSuperadmin() && ! $user->is($model);
    }
}
