<?php

namespace Database\Factories\Depo;

use App\Models\Depo\DepoFarmasi;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DepoFarmasi>
 */
class DepoFarmasiFactory extends Factory
{
    protected $model = DepoFarmasi::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kode' => 'DPO-'.$this->faker->unique()->bothify('###??'),
            'nama' => 'Depo '.$this->faker->words(2, true),
            'ruang' => $this->faker->optional()->word(),
            'aktif' => true,
        ];
    }
}
