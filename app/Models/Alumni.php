<?php

namespace App\Models;

use App\Models\Concerns\Berurutan;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table('alumni')]
#[Fillable(['nama', 'sekolah', 'kampus', 'jurusan', 'kelompok', 'jalur', 'tahun', 'aktif', 'tampil_beranda', 'urutan'])]
class Alumni extends Model
{
    use Berurutan;

    /**
     * Urutan kelompok penerimaan di halaman kelulusan.
     */
    public const KELOMPOK = [
        'PTN Seni Rupa & Desain',
        'IUP ITB Seni Rupa & Desain',
        'PTN Arsitektur',
        'IUP PTN Arsitektur',
        'Swasta Arsitektur',
        'Luar Negeri Seni Rupa & Desain',
        'Luar Negeri Arsitektur',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['aktif' => 'boolean', 'tampil_beranda' => 'boolean'];
    }
}
