<?php

namespace Database\Factories\Prog;

use App\Models\Prog\KbPeserta;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KbPeserta>
 */
class KbPesertaFactory extends Factory
{
    protected $model = KbPeserta::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pasien_id' => fake()->numberBetween(1, 999999),
            'metode' => fake()->randomElement(['IUD', 'implant', 'suntik', 'pil', 'kondom', 'MOP', 'MOW']),
            'tanggal_pasang' => fake()->dateTimeBetween('-1 year', 'now')->format('Y-m-d'),
            'kontrol_berikutnya' => fake()->optional()->dateTimeBetween('now', '+1 year')?->format('Y-m-d'),
            'status' => fake()->randomElement(['aktif', 'aktif', 'aktif', 'lepas']),
        ];
    }
}
