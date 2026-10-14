<?php

namespace Database\Factories\RawatInap;

use App\Models\RawatInap\MutasiRuang;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MutasiRuang>
 */
class MutasiRuangFactory extends Factory
{
    protected $model = MutasiRuang::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pendaftaran_id' => null,
            'pasien_id' => null,
            'kamar_asal' => 'A-'.fake()->numberBetween(101, 110),
            'kamar_tujuan' => 'A-'.fake()->numberBetween(201, 210),
            'kelas_asal' => '2',
            'kelas_tujuan' => '1',
            'tanggal' => fake()->date(),
            'alasan' => fake()->sentence(),
            'dibuat_oleh' => null,
        ];
    }
}
