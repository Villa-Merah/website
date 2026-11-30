<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

trait Berurutan
{
    /**
     * Urutkan sesuai kolom "urutan" yang diatur dari admin.
     */
    #[Scope]
    protected function terurut(Builder $query): void
    {
        $query->orderBy('urutan')->orderBy('id');
    }

    /**
     * Hanya data yang aktif ditampilkan di situs.
     */
    #[Scope]
    protected function aktif(Builder $query): void
    {
        $query->where('aktif', true);
    }
}
