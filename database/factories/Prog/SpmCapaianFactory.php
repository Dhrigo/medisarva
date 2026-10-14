<?php

namespace Database\Factories\Prog;

use App\Models\Prog\SpmCapaian;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SpmCapaian>
 */
class SpmCapaianFactory extends Factory
{
    protected $model = SpmCapaian::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $periode = fake()->date('Y-m');

        return [
            'indikator' => fake()->randomElement([
                'Kunjungan ibu hamil K4',
                'Persalinan di faskes',
                'Imunisasi dasar lengkap',
                'Penderita TB diobati',
            ]),
            'target' => 100,
            'capaian' => fake()->randomFloat(1, 0, 100),
            'periode' => $periode,
        ];
    }
}
