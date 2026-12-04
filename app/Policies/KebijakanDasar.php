<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Dasar semua policy panel admin. Bawaan: hanya Superadmin (lewat Gate::before
 * di AppServiceProvider) yang boleh apa pun. Policy turunan cukup menimpa
 * bolehLihat() / bolehKelola() / bolehKelolaData() untuk membuka akses peran lain.
 *
 * Panel memakai strictAuthorization(), jadi setiap kemampuan yang diperiksa Filament
 * harus ada di sini.
 */
abstract class KebijakanDasar
{
    /**
     * Boleh membuka menu & melihat daftar.
     */
    protected function bolehLihat(User $user): bool
    {
        return $this->bolehKelola($user);
    }

    /**
     * Boleh membuat data baru dan mengelola data secara umum.
     */
    protected function bolehKelola(User $user): bool
    {
        return false;
    }

    /**
     * Boleh mengubah / menghapus satu data tertentu.
     */
    protected function bolehKelolaData(User $user, Model $model): bool
    {
        return $this->bolehKelola($user);
    }

    /**
     * Boleh melihat satu data tertentu.
     */
    protected function bolehLihatData(User $user, Model $model): bool
    {
        return $this->bolehLihat($user);
    }

    public function viewAny(User $user): bool
    {
        return $this->bolehLihat($user);
    }

    public function view(User $user, Model $model): bool
    {
        return $this->bolehLihatData($user, $model);
    }

    public function create(User $user): bool
    {
        return $this->bolehKelola($user);
    }

    public function update(User $user, Model $model): bool
    {
        return $this->bolehKelolaData($user, $model);
    }

    public function delete(User $user, Model $model): bool
    {
        return $this->bolehKelolaData($user, $model);
    }

    public function deleteAny(User $user): bool
    {
        return $this->bolehKelola($user);
    }

    public function reorder(User $user): bool
    {
        return $this->bolehKelola($user);
    }

    public function replicate(User $user, Model $model): bool
    {
        return $this->bolehKelolaData($user, $model);
    }

    public function restore(User $user, Model $model): bool
    {
        return false;
    }

    public function restoreAny(User $user): bool
    {
        return false;
    }

    public function forceDelete(User $user, Model $model): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }
}
