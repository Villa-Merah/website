<?php

namespace App\Models;

use App\Models\Concerns\Berurutan;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table('faq')]
#[Fillable(['tanya', 'jawab', 'kategori', 'aktif', 'tampil_beranda', 'urutan'])]
class Faq extends Model
{
    use Berurutan;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['aktif' => 'boolean', 'tampil_beranda' => 'boolean'];
    }
}
