<?php

namespace App\Models;

use App\Models\Concerns\Berurutan;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table('video')]
#[Fillable(['youtube_id', 'judul', 'label', 'tampil_beranda', 'aktif', 'urutan'])]
class Video extends Model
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
