<?php

namespace Database\Factories\Operasional;

use App\Models\Operasional\CssdPaket;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CssdPaket>
 */
class CssdPaketFactory extends Factory
{
    protected $model = CssdPaket::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nama_paket' => 'Paket '.fake()->word(),
            'jenis' => fake()->randomElement(['instrumen', 'linen', 'jahit']),
            'status' => 'kotor',
            'tanggal_status' => fake()->optional()->date(),
            'catatan' => null,
        ];
    }
}
