<?php

namespace Database\Factories;

use App\Models\Halaman;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Halaman>
 */
class HalamanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $judul = fake()->unique()->words(3, true);

        return [
            'judul' => str($judul)->title()->toString(),
            'slug' => str($judul)->slug()->toString(),
            'isi' => '<p>'.fake()->paragraph().'</p>',
            'aktif' => true,
        ];
    }

    public function draf(): static
    {
        return $this->state(['aktif' => false]);
    }
}
