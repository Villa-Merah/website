<?php

namespace App\Policies;

use App\Enums\Peran;
use App\Models\Pendaftaran;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Lead / pendaftaran: Superadmin penuh. Pengajar hanya melihat lead cabangnya sendiri
 * (tanpa tambah, ubah status, kirim akses LMS, ekspor, atau hapus).
 */
class PendaftaranPolicy extends KebijakanDasar
{
    protected function bolehLihat(User $user): bool
    {
        return $user->punyaPeran(Peran::Pengajar);
    }

    protected function bolehLihatData(User $user, Model $model): bool
    {
        /** @var Pendaftaran $model */
        return $user->punyaPeran(Peran::Pengajar) && in_array($model->cabang, $user->kodeCabangLead(), true);
    }

    /**
     * Unduh CSV semua lead.
     */
    public function export(User $user): bool
    {
        return false;
    }
}
