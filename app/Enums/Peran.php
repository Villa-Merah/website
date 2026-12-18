<?php

namespace App\Enums;

/**
 * Peran pengguna (RBAC). Hak akses per menu diatur di app/Policies;
 * Superadmin selalu lolos semua pemeriksaan (Gate::before di AppServiceProvider).
 */
enum Peran: string
{
    case Superadmin = 'superadmin';
    case Pengajar = 'pengajar';
    case Kontributor = 'kontributor';
    case Cs = 'cs';
    case SiswaOrtu = 'siswa_ortu';
    case Tamu = 'tamu';

    public function label(): string
    {
        return match ($this) {
            self::Superadmin => 'Superadmin',
            self::Pengajar => 'Pengajar',
            self::Kontributor => 'Kontributor',
            self::Cs => 'Customer Service (CS)',
            self::SiswaOrtu => 'Siswa / Orang tua',
            self::Tamu => 'Tamu',
        };
    }

    public function keterangan(): string
    {
        return match ($this) {
            self::Superadmin => 'Akses penuh ke semua menu, termasuk pengguna, pengaturan, dan integrasi.',
            self::Pengajar => 'Galeri, testimoni, alumni, dan FAQ. Melihat lead cabangnya sendiri.',
            self::Kontributor => 'Menulis draf artikel miliknya sendiri. Penerbitan oleh Superadmin.',
            self::Cs => 'Mengelola lead semua cabang: menambah lead manual, mengubah status, dan menulis catatan. Tanpa ekspor, hapus, atau kirim akses LMS.',
            self::SiswaOrtu => 'Belum punya halaman. Tidak bisa masuk panel admin.',
            self::Tamu => 'Peran bawaan akun baru. Tidak bisa masuk panel admin.',
        };
    }

    /**
     * Peran yang boleh masuk panel admin (/admin).
     */
    public function bisaMasukAdmin(): bool
    {
        return in_array($this, [self::Superadmin, self::Pengajar, self::Kontributor, self::Cs], true);
    }

    /**
     * @return array<string, string>
     */
    public static function opsi(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $peran): array => [$peran->value => $peran->label()])->all();
    }
}
