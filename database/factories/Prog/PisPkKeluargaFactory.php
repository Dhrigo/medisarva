<?php

namespace Database\Factories\Prog;

use App\Models\Prog\PisPkKeluarga;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PisPkKeluarga>
 */
class PisPkKeluargaFactory extends Factory
{
    protected $model = PisPkKeluarga::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'no_kk' => fake()->unique()->numerify('################'),
            'alamat' => fake()->address(),
            'jml_anggota' => fake()->numberBetween(1, 6),
        ];
    }
}
