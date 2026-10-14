<?php

namespace Database\Factories\Forensik;

use App\Models\Forensik\VisumForensik;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VisumForensik>
 */
class VisumForensikFactory extends Factory
{
    protected $model = VisumForensik::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $sekarang = now();

        return [
            'nama' => fake()->name(),
            'no_identitas' => fake()->optional()->numerify('################'),
            'tanggal' => fake()->date(),
            'jenis' => fake()->randomElement(['hidup', 'mati']),
            'no_surat' => sprintf('VRM/%04d/%02d/%s', $sekarang->year, $sekarang->month, fake()->unique()->numerify('###')),
            'hasil' => fake()->optional()->paragraph(),
            'dokter_id' => null,
            'status' => 'draf',
        ];
    }
}
