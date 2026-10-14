<?php

namespace Database\Factories\RawatInap;

use App\Models\RawatInap\TarifKamar;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TarifKamar>
 */
class TarifKamarFactory extends Factory
{
    protected $model = TarifKamar::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kode_kamar' => 'KM-'.fake()->unique()->numberBetween(100, 999),
            'nama_ruang' => fake()->unique()->word().' '.fake()->numberBetween(1, 9),
            'kelas' => fake()->randomElement(['1', '2', '3', 'VIP', 'VVIP']),
            'tarif_per_hari' => fake()->numberBetween(100000, 1500000),
            'aktif' => true,
        ];
    }
}
