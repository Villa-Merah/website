<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Akun admin tidak dibuat di sini; buat dengan `php artisan make:filament-user`.
     */
    public function run(): void
    {
        $this->call(KontenSeeder::class);
    }
}
