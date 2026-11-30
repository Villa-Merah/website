<?php

namespace App\Models;

use App\Models\Concerns\Berurutan;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table('program')]
#[Fillable(['kode', 'kategori', 'judul', 'ringkas', 'paket', 'sorotan', 'aktif', 'urutan'])]
class Program extends Model
{
    use Berurutan;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['paket' => 'array', 'aktif' => 'boolean'];
    }
}
