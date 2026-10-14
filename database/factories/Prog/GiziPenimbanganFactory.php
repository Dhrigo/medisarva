<?php

namespace Database\Factories\Prog;

use App\Models\Prog\GiziPenimbangan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GiziPenimbangan>
 */
class GiziPenimbanganFactory extends Factory
{
    protected $model = GiziPenimbangan::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pasien_id' => fake()->numberBetween(1, 9999),
            'tanggal' => fake()->dateTimeBetween('-3 months', 'now')->format('Y-m-d'),
            'umur_bulan' => fake()->numberBetween(0, 60),
            'jk' => fake()->randomElement(['L', 'P']),
            'bb' => fake()->randomFloat(1, 3, 20),
            'tb' => fake()->randomFloat(1, 45, 115),
            'status_bb_u' => null,
            'status_tb_u' => null,
            'status_bb_tb' => null,
            'petugas' => fake()->optional()->name(),
        ];
    }
}
