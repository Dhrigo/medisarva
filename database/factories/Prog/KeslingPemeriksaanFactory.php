<?php

namespace Database\Factories\Prog;

use App\Models\Prog\KeslingPemeriksaan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KeslingPemeriksaan>
 */
class KeslingPemeriksaanFactory extends Factory
{
    protected $model = KeslingPemeriksaan::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'jenis' => fake()->randomElement(['air', 'jamban', 'limbah', 'vektor']),
            'lokasi' => fake()->streetAddress(),
            'tanggal' => fake()->dateTimeBetween('-3 months', 'now')->format('Y-m-d'),
            'hasil' => fake()->randomElement(['baik', 'cukup', 'kurang']),
            'tindak_lanjut' => fake()->optional()->sentence(),
            'petugas' => fake()->optional()->name(),
        ];
    }
}
