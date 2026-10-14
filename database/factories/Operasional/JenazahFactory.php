<?php

namespace Database\Factories\Operasional;

use App\Models\Operasional\Jenazah;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Jenazah>
 */
class JenazahFactory extends Factory
{
    protected $model = Jenazah::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama' => fake()->name(),
            'no_rm' => fake()->optional()->numerify('RM######'),
            'tanggal_masuk' => fake()->dateTime(),
            'tanggal_keluar' => null,
            'status' => 'dititip',
            'penanggung_jawab' => fake()->optional()->name(),
        ];
    }
}
