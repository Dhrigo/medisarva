<?php

namespace Database\Factories\Prog;

use App\Models\Prog\ImunisasiRiwayat;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ImunisasiRiwayat>
 */
class ImunisasiRiwayatFactory extends Factory
{
    protected $model = ImunisasiRiwayat::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pasien_id' => fake()->numberBetween(1, 9999),
            'jadwal_id' => null,
            'vaksin' => fake()->randomElement(['HepB', 'Polio', 'BCG', 'DTP', 'Hib', 'PCV', 'Rotavirus', 'MR', 'MMR', 'JE', 'Varicella', 'HepA', 'Tifoid', 'HPV', 'DBD']),
            'dosis_ke' => fake()->numberBetween(0, 4),
            'tanggal' => fake()->date(),
            'usia_bulan' => fake()->optional()->numberBetween(0, 24),
            'merk' => fake()->optional()->word(),
            'no_batch' => fake()->optional()->bothify('BATCH-####'),
            'tempat' => fake()->optional()->word(),
            'petugas' => fake()->optional()->name(),
            'reaksi' => fake()->optional()->sentence(),
        ];
    }
}
