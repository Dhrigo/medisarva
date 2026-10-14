<?php

namespace Database\Factories\Depo;

use App\Models\Depo\DepoFarmasi;
use App\Models\Depo\DepoStok;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DepoStok>
 */
class DepoStokFactory extends Factory
{
    protected $model = DepoStok::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'depo_id' => DepoFarmasi::factory(),
            'kode_barang' => 'BRG-'.$this->faker->unique()->bothify('####??'),
            'nama_barang' => ucfirst($this->faker->words(2, true)),
            'satuan' => 'pcs',
            'qty' => $this->faker->randomFloat(2, 0, 100),
        ];
    }
}
