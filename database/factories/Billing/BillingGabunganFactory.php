<?php

namespace Database\Factories\Billing;

use App\Models\Billing\BillingGabungan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BillingGabungan>
 */
class BillingGabunganFactory extends Factory
{
    protected $model = BillingGabungan::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'pendaftaran_id' => fake()->numberBetween(1, 9999),
            'pasien_id' => null,
            'tanggal_masuk' => fake()->date(),
            'tanggal_keluar' => null,
            'nama_ruang' => fake()->word(),
            'kelas' => fake()->randomElement(['1', '2', '3', 'VIP']),
            'total_akomodasi' => 0,
            'total_visite' => 0,
            'total_tindakan' => 0,
            'total_obat' => 0,
            'total' => 0,
            'status' => 'draf',
            'tagihan_id' => null,
            'dibuat_oleh' => null,
        ];
    }
}
