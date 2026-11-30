<?php

namespace App\Models;

use App\Models\Concerns\Berurutan;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table('alumni')]
#[Fillable(['nama', 'kampus', 'jurusan', 'jalur', 'tahun', 'aktif', 'urutan'])]
class Alumni extends Model
{
    use Berurutan;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['aktif' => 'boolean'];
    }
}
