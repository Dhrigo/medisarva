<?php

namespace Database\Factories\Prog;

use App\Models\Prog\PisPkIndikator;
use App\Models\Prog\PisPkKeluarga;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PisPkIndikator>
 */
class PisPkIndikatorFactory extends Factory
{
    protected $model = PisPkIndikator::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'keluarga_id' => PisPkKeluarga::factory(),
            'kode' => 'IKS01',
            'nilai' => fake()->boolean(),
            'berlaku' => true,
        ];
    }
}
