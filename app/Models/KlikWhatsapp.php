<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;

/**
 * Satu klik tombol/tautan WhatsApp di situs. Tanpa data pribadi:
 * pengunjung = hash harian (sama seperti tabel kunjungan).
 */
#[Table('klik_whatsapp')]
#[Fillable(['tanggal', 'cabang', 'halaman', 'sumber', 'pengunjung', 'created_at'])]
class KlikWhatsapp extends Model
{
    use MassPrunable;

    public const UPDATED_AT = null;

    /**
     * Dihapus otomatis (jadwal harian model:prune) setelah 25 bulan:
     * cukup untuk perbandingan 12 bulan di dashboard, tanpa menimbun data.
     *
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::query()->where('created_at', '<', now()->subMonths(25));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }
}
