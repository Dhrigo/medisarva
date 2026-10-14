<?php

namespace Database\Factories\Penelitian;

use App\Models\Penelitian\Penelitian;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Penelitian>
 */
class PenelitianFactory extends Factory
{
    protected $model = Penelitian::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'judul' => fake()->sentence(6),
            'ketua_id' => fake()->optional()->numberBetween(1, 9999),
            'status' => 'draft',
            'tanggal_mulai' => null,
            'tanggal_selesai' => null,
            'catatan' => fake()->optional()->sentence(),
        ];
    }
}
