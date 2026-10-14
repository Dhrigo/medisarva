<?php

namespace Database\Factories\Hd;

use App\Models\Hd\HdJadwal;
use App\Models\Operasional\LayananKhusus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HdJadwal>
 */
class HdJadwalFactory extends Factory
{
    protected $model = HdJadwal::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pasien_id' => fake()->numberBetween(1, 999999),
            'layanan_id' => LayananKhusus::factory(),
            'tanggal' => fake()->date(),
            'sesi' => fake()->numberBetween(1, 3),
            'status' => 'terjadwal',
            'catatan' => fake()->optional()->sentence(),
        ];
    }
}
