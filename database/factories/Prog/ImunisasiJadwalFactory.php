<?php

namespace Database\Factories\Prog;

use App\Models\Prog\ImunisasiJadwal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ImunisasiJadwal>
 */
class ImunisasiJadwalFactory extends Factory
{
    protected $model = ImunisasiJadwal::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'vaksin' => fake()->randomElement(['HepB', 'Polio', 'BCG', 'DTP', 'Hib', 'PCV', 'Rotavirus', 'MR', 'MMR', 'JE', 'Varicella', 'HepA', 'Tifoid', 'HPV', 'DBD']),
            'dosis_ke' => fake()->numberBetween(0, 4),
            'usia_bulan_min' => fake()->numberBetween(0, 18),
            'combo_grup' => fake()->optional()->randomElement(['DTP-Hib-HepB', 'MR-MMR', null]),
            'keterangan' => fake()->optional()->sentence(),
        ];
    }
}
