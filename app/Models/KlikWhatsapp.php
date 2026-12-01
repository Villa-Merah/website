<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Satu klik tombol/tautan WhatsApp di situs. Tanpa data pribadi:
 * pengunjung = hash harian (sama seperti tabel kunjungan).
 */
#[Table('klik_whatsapp')]
#[Fillable(['tanggal', 'cabang', 'halaman', 'sumber', 'pengunjung', 'created_at'])]
class KlikWhatsapp extends Model
{
    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }
}
