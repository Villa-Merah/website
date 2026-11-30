<?php

namespace App\Models;

use App\Models\Concerns\Berurutan;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table('jalur_masuk')]
#[Fillable(['nama', 'penilaian', 'jurusan', 'waktu', 'urutan'])]
class JalurMasuk extends Model
{
    use Berurutan;
}
