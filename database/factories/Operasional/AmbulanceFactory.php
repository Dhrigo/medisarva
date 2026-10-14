<?php

namespace Database\Factories\Operasional;

use App\Models\Operasional\Ambulance;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ambulance>
 */
class AmbulanceFactory extends Factory
{
    protected $model = Ambulance::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nopol' => fake()->unique()->regexify('[A-Z]{1,2}[0-9]{4}[A-Z]{2}'),
            'supir' => fake()->optional()->name(),
            'status' => 'siaga',
            'tarif_per_km' => fake()->numberBetween(0, 15000),
        ];
    }
}
