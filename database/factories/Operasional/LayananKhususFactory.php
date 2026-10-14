<?php

namespace Database\Factories\Operasional;

use App\Models\Operasional\LayananKhusus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LayananKhusus>
 */
class LayananKhususFactory extends Factory
{
    protected $model = LayananKhusus::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'jenis' => fake()->randomElement(['ICU', 'HCU', 'NICU', 'HD']),
            'nama_ruang' => 'Ruang '.fake()->unique()->word(),
            'kapasitas' => fake()->numberBetween(2, 20),
            'terisi' => 0,
            'aktif' => true,
        ];
    }
}
