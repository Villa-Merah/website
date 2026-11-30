<?php

namespace App\Models;

use App\Models\Concerns\Berurutan;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table('testimoni')]
#[Fillable(['nama', 'hasil', 'kutipan', 'tampil_beranda', 'aktif', 'urutan'])]
class Testimoni extends Model
{
    use Berurutan;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['tampil_beranda' => 'boolean', 'aktif' => 'boolean'];
    }
}
