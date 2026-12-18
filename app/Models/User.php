<?php

namespace App\Models;

use App\Enums\Peran;
use Database\Factories\UserFactory;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthentication;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthenticationRecovery;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'peran', 'cabang_kode'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, HasAppAuthentication, HasAppAuthenticationRecovery
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, InteractsWithAppAuthentication, InteractsWithAppAuthenticationRecovery, Notifiable;

    /**
     * Hanya Superadmin, Pengajar, Kontributor, dan CS yang boleh masuk panel admin.
     * Situs tidak punya pendaftaran akun publik; akun dibuat Superadmin lewat menu Pengguna.
     * Login wajib memakai 2FA (aplikasi authenticator), lihat AdminPanelProvider.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $panel->getId() === 'admin' && $this->peran->bisaMasukAdmin();
    }

    public function adalahSuperadmin(): bool
    {
        return $this->peran === Peran::Superadmin;
    }

    public function punyaPeran(Peran ...$peran): bool
    {
        return in_array($this->peran, $peran, true);
    }

    /**
     * @return BelongsTo<Cabang, $this>
     */
    public function cabang(): BelongsTo
    {
        return $this->belongsTo(Cabang::class, 'cabang_kode', 'kode');
    }

    /**
     * Kode cabang yang lead-nya boleh dilihat pengajar ini. Pendaftar online ikut
     * cabang yang menangani kelas online (pengaturan "cabang_online").
     *
     * @return list<string>
     */
    public function kodeCabangLead(): array
    {
        if (! $this->cabang_kode) {
            return [];
        }

        return Pengaturan::ambil('cabang_online') === $this->cabang_kode
            ? [$this->cabang_kode, 'online']
            : [$this->cabang_kode];
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'peran' => Peran::class,
        ];
    }
}
