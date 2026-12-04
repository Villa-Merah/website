<?php

namespace App\Policies;

use App\Enums\Peran;
use App\Models\Artikel;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Artikel: Superadmin penuh. Kontributor hanya membuat dan mengelola draf miliknya sendiri;
 * begitu artikel diberi tanggal terbit (oleh Superadmin), kontributor tidak bisa mengubahnya lagi.
 */
class ArtikelPolicy extends KebijakanDasar
{
    protected function bolehLihat(User $user): bool
    {
        return $user->punyaPeran(Peran::Kontributor);
    }

    public function create(User $user): bool
    {
        return $user->punyaPeran(Peran::Kontributor);
    }

    protected function bolehLihatData(User $user, Model $model): bool
    {
        /** @var Artikel $model */
        return $user->punyaPeran(Peran::Kontributor) && $model->penulis_id === $user->id;
    }

    protected function bolehKelolaData(User $user, Model $model): bool
    {
        /** @var Artikel $model */
        return $this->bolehLihatData($user, $model) && $model->terbit_pada === null;
    }
}
