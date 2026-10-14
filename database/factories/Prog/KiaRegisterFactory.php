<?php

namespace Database\Factories\Prog;

use App\Models\Prog\KiaRegister;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KiaRegister>
 */
class KiaRegisterFactory extends Factory
{
    protected $model = KiaRegister::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $hpht = fake()->dateTimeBetween('-9 months', '-1 month');

        return [
            'pasien_id' => fake()->numberBetween(1, 999999),
            'nama_ibu' => fake()->name('female'),
            'hpht' => $hpht->format('Y-m-d'),
            'hpl' => (clone $hpht)->modify('+280 days')->format('Y-m-d'),
            'status' => fake()->randomElement(['hamil', 'hamil', 'nifas']),
            'risiko' => fake()->randomElement(['rendah', 'rendah', 'tinggi']),
        ];
    }
}
