<?php

namespace Database\Factories;

use App\Models\KategoriGaleri;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KategoriGaleri>
 */
class KategoriGaleriFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $nama = fake()->unique()->words(2, true);

        return [
            'nama' => ucfirst($nama),
            'slug' => str($nama)->slug()->toString(),
            'deskripsi' => fake()->sentence(),
            'tata_letak' => 'masonry',
            'aktif' => true,
        ];
    }
}
