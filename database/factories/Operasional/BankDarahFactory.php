<?php

namespace Database\Factories\Operasional;

use App\Models\Operasional\BankDarah;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BankDarah>
 */
class BankDarahFactory extends Factory
{
    protected $model = BankDarah::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'golongan' => fake()->randomElement(['A', 'B', 'AB', 'O']),
            'rhesus' => fake()->randomElement(['+', '-']),
            'komponen' => fake()->randomElement(['WB', 'PRC', 'TC', 'FFP']),
            'jumlah_kantong' => fake()->numberBetween(0, 50),
            'kedaluwarsa' => fake()->optional()->date(),
        ];
    }
}
