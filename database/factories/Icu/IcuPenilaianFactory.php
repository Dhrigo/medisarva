<?php

namespace Database\Factories\Icu;

use App\Models\Icu\IcuPenilaian;
use App\Models\Operasional\LayananKhusus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IcuPenilaian>
 */
class IcuPenilaianFactory extends Factory
{
    protected $model = IcuPenilaian::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $ventilator = fake()->boolean();
        $skor = $ventilator
            ? fake()->numberBetween(40, 100)
            : fake()->numberBetween(0, 100);

        return [
            'layanan_id' => LayananKhusus::factory(),
            'pasien_id' => fake()->numberBetween(1, 999999),
            'tanggal' => fake()->date(),
            'ventilator' => $ventilator,
            'skor' => $skor,
            'kategori' => $skor <= 30 ? 'ringan' : ($skor <= 70 ? 'sedang' : 'berat'),
            'catatan' => fake()->optional()->sentence(),
        ];
    }
}
