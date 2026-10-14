<?php

namespace Database\Factories\Radio;

use App\Models\Radio\RadioterapiJadwal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RadioterapiJadwal>
 */
class RadioterapiJadwalFactory extends Factory
{
    protected $model = RadioterapiJadwal::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pasien_id' => fake()->numberBetween(1, 999999),
            'tanggal' => fake()->date(),
            'fraksi_ke' => 1,
            'dosis_gray' => fake()->randomFloat(2, 0.5, 8),
            'jenis' => fake()->randomElement(['eksternal', 'braki', 'nuklir']),
            'status' => 'terjadwal',
            'catatan' => fake()->optional()->sentence(),
        ];
    }
}
