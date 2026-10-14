<?php

namespace Database\Factories\Residensi;

use App\Models\Residensi\JadwalResidensi;
use App\Models\Residensi\LogbookResidensi;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LogbookResidensi>
 */
class LogbookResidensiFactory extends Factory
{
    protected $model = LogbookResidensi::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'jadwal_id' => JadwalResidensi::factory(),
            'kegiatan' => fake()->sentence(),
            'diverifikasi' => false,
            'diverifikasi_oleh' => null,
        ];
    }
}
