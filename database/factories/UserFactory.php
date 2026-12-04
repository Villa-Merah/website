<?php

namespace Database\Factories;

use App\Enums\Peran;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            // Akun uji bawaan = Superadmin yang sudah mengaktifkan 2FA (wajib di panel admin).
            'peran' => Peran::Superadmin,
            'app_authentication_secret' => 'JBSWY3DPEHPK3PXP',
        ];
    }

    public function peran(Peran $peran, ?string $cabangKode = null): static
    {
        return $this->state(fn (array $attributes) => [
            'peran' => $peran,
            'cabang_kode' => $cabangKode,
        ]);
    }

    /**
     * Admin yang belum mengaktifkan 2FA.
     */
    public function tanpa2fa(): static
    {
        return $this->state(fn (array $attributes) => [
            'app_authentication_secret' => null,
        ]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
