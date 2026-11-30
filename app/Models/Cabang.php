<?php

namespace App\Models;

use App\Models\Concerns\Berurutan;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table('cabang')]
#[Fillable(['kode', 'nama', 'alamat', 'telepon', 'wa', 'wa_label', 'urutan'])]
class Cabang extends Model
{
    use Berurutan;
}
