<?php

namespace Database\Factories\Sirs;

use App\Models\Sirs\SirsIndikator;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SirsIndikator>
 */
class SirsIndikatorFactory extends Factory
{
    protected $model = SirsIndikator::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tanggal' => fake()->unique()->date('Y-m-d'),
            'total_bed' => fake()->numberBetween(0, 200),
            'terisi' => 0,
            'masuk' => 0,
            'keluar' => 0,
            'mati' => 0,
            'bor' => 0,
            'alos' => 0,
            'toi' => 0,
            'bto' => 0,
        ];
    }
}
