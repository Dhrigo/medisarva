<?php

namespace Database\Factories\Visite;

use App\Models\Module\SDM\Dokter;
use App\Models\Visite\Visite;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Visite>
 */
class VisiteFactory extends Factory
{
    protected $model = Visite::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $dokter = Dokter::create([
            'nama' => fake()->name(),
            'nik' => fake()->unique()->numerify('################'),
            'poli' => 'Umum',
            'npwp' => '-',
            'tgl_masuk' => now()->subYear()->toDateString(),
            'kewarganegaraan' => 'WNI',
        ]);

        return [
            'pendaftaran_id' => null,
            'pasien_id' => null,
            'dokter_id' => $dokter->id,
            'tanggal' => fake()->date(),
            'jam' => fake()->optional()->time('H:i:s'),
            'catatan' => fake()->optional()->sentence(),
            'status' => 'terjadwal',
            'dibuat_oleh' => null,
        ];
    }
}
