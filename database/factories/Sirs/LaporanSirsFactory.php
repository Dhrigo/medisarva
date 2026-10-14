<?php

namespace Database\Factories\Sirs;

use App\Models\Sirs\LaporanSirs;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LaporanSirs>
 */
class LaporanSirsFactory extends Factory
{
    protected $model = LaporanSirs::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $jenis = fake()->randomElement(['RL1', 'RL2', 'RL3', 'RL4', 'RL5']);
        $periode = fake()->date('Y-m');

        return [
            'jenis' => $jenis,
            'periode' => $periode,
            'payload' => [
                'jenis' => $jenis,
                'periode' => $periode,
                'total_bed' => 0,
                'terisi' => 0,
                'disusun_pada' => now()->toDateTimeString(),
            ],
            'status' => 'draf',
            'response' => null,
            'dibuat_oleh' => null,
        ];
    }
}
