<?php

namespace Database\Factories\Bpjs;

use App\Models\Bpjs\Sep;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Sep>
 */
class SepFactory extends Factory
{
    protected $model = Sep::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'no_sep' => fake()->unique()->numerify('SEP##########'),
            'no_kartu' => fake()->numerify('################'),
            'no_rm' => fake()->optional()->numerify('RM######'),
            'nama_pasien' => fake()->name(),
            'tanggal_sep' => fake()->date(),
            'jenis_pelayanan' => fake()->randomElement(['ranap', 'rajal']),
            'kelas_rawat' => fake()->optional()->randomElement(['1', '2', '3']),
            'kode_diagnosa' => fake()->optional()->lexify('???').fake()->randomDigit(),
            'kode_poli' => fake()->optional()->lexify('???'),
            'kode_dokter' => fake()->optional()->numerify('D#########'),
            'status' => 'terbit',
            'status_bridging' => 'menunggu',
            'catatan' => fake()->optional()->sentence(),
            'dibuat_oleh' => null,
        ];
    }
}
