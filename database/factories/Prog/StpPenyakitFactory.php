<?php

namespace Database\Factories\Prog;

use App\Models\Prog\StpPenyakit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StpPenyakit>
 */
class StpPenyakitFactory extends Factory
{
    protected $model = StpPenyakit::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kode' => strtoupper(fake()->unique()->lexify('STP-????')).'-'.fake()->unique()->numberBetween(100, 999),
            'nama' => fake()->randomElement([
                'Pertusis',
                'Tetanus Neonatorum',
                'Jaundice Akut',
                'MERS CoV',
                'Kolera',
                'Chikungunya',
                'Leptospirosis',
                'MPOX',
            ]),
            'kategori' => fake()->randomElement(['zoonosis', 'vektor', 'pernafasan', 'PD3I', 'pencernaan']),
            'klb_ambang' => fake()->numberBetween(1, 5),
        ];
    }
}
