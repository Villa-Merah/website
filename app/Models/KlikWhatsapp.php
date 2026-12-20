<?php

namespace App\Models;

use App\Support\WaktuLokal;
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
#[Fillable(['kode', 'tanggal', 'cabang', 'halaman', 'sumber', 'pengunjung', 'created_at'])]
class KlikWhatsapp extends Model
{
    use MassPrunable;

    public const UPDATED_AT = null;

    /**
     * Kode unik yang ditambahkan ke pesan WhatsApp (dibuat di resources/js/app.js),
     * tanpa huruf/angka yang mudah tertukar (0/O, 1/I).
     */
    public const POLA_KODE = '/^VM-[2-9A-HJ-NP-Z]{5}$/';

    /**
     * Rapikan kode yang diketik admin: "vm 7k3qp", "7K3QP", atau "VM-7K3QP" → "VM-7K3QP".
     */
    public static function rapikanKode(?string $kode): ?string
    {
        $inti = preg_replace('/^VM/', '', preg_replace('/[^A-Z0-9]/', '', strtoupper((string) $kode)));

        return $inti === '' ? null : 'VM-'.$inti;
    }

    /**
     * Asal klik dalam satu baris untuk admin, mis. "8 Des 2026, 14.03 · halaman /program/gold · sumber: instagram · Bandung".
     */
    public function ringkasan(): string
    {
        return collect([
            $this->created_at?->timezone(WaktuLokal::ZONA)->translatedFormat('j M Y, H.i'),
            'halaman '.$this->halaman,
            'sumber: '.($this->sumber ?: 'langsung'),
            $this->cabang,
        ])->filter()->implode(' · ');
    }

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
        return ['tanggal' => 'date', 'created_at' => 'datetime'];
    }
}
