<?php

namespace Database\Factories\Prog;

use App\Models\Prog\StpLaporan;
use App\Models\Prog\StpPenyakit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StpLaporan>
 */
class StpLaporanFactory extends Factory
{
    protected $model = StpLaporan::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'penyakit_id' => StpPenyakit::factory(),
            'tahun' => 2026,
            'minggu_ke' => fake()->numberBetween(1, 53),
            'suspek' => fake()->numberBetween(0, 10),
            'konfirmasi' => fake()->numberBetween(0, 3),
            'klb' => false,
        ];
    }
}
