<?php

namespace Database\Factories\Prog;

use App\Models\Prog\GiziAcuan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GiziAcuan>
 */
class GiziAcuanFactory extends Factory
{
    protected $model = GiziAcuan::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'bulan' => fake()->unique()->numberBetween(0, 60),
            'bb_median_l' => fake()->randomFloat(1, 3, 20),
            'bb_median_p' => fake()->randomFloat(1, 3, 20),
            'tb_median_l' => fake()->randomFloat(1, 45, 115),
            'tb_median_p' => fake()->randomFloat(1, 45, 115),
        ];
    }
}
