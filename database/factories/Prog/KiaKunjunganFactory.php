<?php

namespace Database\Factories\Prog;

use App\Models\Prog\KiaKunjungan;
use App\Models\Prog\KiaRegister;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KiaKunjungan>
 */
class KiaKunjunganFactory extends Factory
{
    protected $model = KiaKunjungan::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'register_id' => KiaRegister::factory(),
            'tanggal' => fake()->dateTimeBetween('-3 months', 'now')->format('Y-m-d'),
            'jenis' => fake()->randomElement(['ANC', 'PNC', 'bayi', 'balita']),
            'bb' => fake()->randomFloat(1, 40, 90),
            'tb' => fake()->randomFloat(1, 140, 175),
            'tensi' => fake()->randomElement(['110/70', '120/80', '100/60']),
            'djj' => fake()->numberBetween(110, 160),
            'keluhan' => fake()->optional()->sentence(),
            'tindakan' => fake()->optional()->sentence(3),
        ];
    }
}
