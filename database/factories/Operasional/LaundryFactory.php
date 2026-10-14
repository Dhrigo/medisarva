<?php

namespace Database\Factories\Operasional;

use App\Models\Operasional\Laundry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Laundry>
 */
class LaundryFactory extends Factory
{
    protected $model = Laundry::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'jenis_linen' => fake()->randomElement(['Sprei', 'Selimut', 'Handuk', 'Baju operasi']),
            'qty_kotor' => fake()->numberBetween(0, 100),
            'qty_bersih' => fake()->numberBetween(0, 100),
            'tanggal' => fake()->date(),
            'catatan' => null,
        ];
    }
}
