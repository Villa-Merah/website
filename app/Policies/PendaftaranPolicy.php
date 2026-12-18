<?php

namespace App\Policies;

use App\Enums\Peran;
use App\Models\Pendaftaran;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Lead / pendaftaran: Superadmin penuh.
 * CS melihat lead semua cabang, menambah lead manual, serta mengubah status & catatan
 * (tanpa hapus, ekspor, atau kirim akses LMS).
 * Pengajar hanya melihat lead cabangnya sendiri (tanpa tambah, ubah, ekspor, atau hapus).
 */
class PendaftaranPolicy extends KebijakanDasar
{
    protected function bolehLihat(User $user): bool
    {
        return $user->punyaPeran(Peran::Pengajar, Peran::Cs);
    }

    protected function bolehLihatData(User $user, Model $model): bool
    {
        if ($user->punyaPeran(Peran::Cs)) {
            return true;
        }

        /** @var Pendaftaran $model */
        return $user->punyaPeran(Peran::Pengajar) && in_array($model->cabang, $user->kodeCabangLead(), true);
    }

    protected function bolehKelola(User $user): bool
    {
        return $user->punyaPeran(Peran::Cs);
    }

    public function delete(User $user, Model $model): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function reorder(User $user): bool
    {
        return false;
    }

    public function replicate(User $user, Model $model): bool
    {
        return false;
    }

    /**
     * Kirim email akses LMS ke siswa baru.
     */
    public function kirimAksesLms(User $user, Pendaftaran $pendaftaran): bool
    {
        return false;
    }

    /**
     * Unduh CSV semua lead.
     */
    public function export(User $user): bool
    {
        return false;
    }
}
