<?php

namespace Database\Factories\Transplantasi;

use App\Models\Transplantasi\AntrianTransplantasi;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AntrianTransplantasi>
 */
class AntrianTransplantasiFactory extends Factory
{
    protected $model = AntrianTransplantasi::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pasien_id' => fake()->numberBetween(1, 9999),
            'organ' => fake()->randomElement(['ginjal', 'hati', 'jantung', 'paru']),
            'gol_darah' => fake()->randomElement(['A', 'B', 'AB', 'O']),
            'tanggal_daftar' => fake()->date(),
            'status' => 'menunggu',
            'prioritas' => 0,
        ];
    }
}
