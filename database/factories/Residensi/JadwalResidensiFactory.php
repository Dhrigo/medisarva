<?php

namespace Database\Factories\Residensi;

use App\Models\Residensi\JadwalResidensi;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JadwalResidensi>
 */
class JadwalResidensiFactory extends Factory
{
    protected $model = JadwalResidensi::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'residen_id' => fake()->numberBetween(1, 9999),
            'pembimbing_id' => fake()->optional()->numberBetween(1, 9999),
            'unit' => fake()->randomElement(['Bedah', 'Anak', 'Obsgin', 'Penyakit Dalam']),
            'tanggal' => fake()->date(),
            'status' => 'terjadwal',
        ];
    }
}
