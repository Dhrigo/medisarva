<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Uji pembatasan laju endpoint publik pendaftaran-online: 30/menit per IP,
 * permintaan ke-31 ditolak 429 agar tidak bisa membanjiri antrean.
 */
final class ThrottlePublikTest extends TestCase
{
    use RefreshDatabase;

    public function test_ambil_antrian_dibatasi_tiga_puluh_per_menit(): void
    {
        $payload = [
            'penjamin' => 'umum',
            'search' => 'tidak-ada',
            'poli_id' => 1,
            'tanggal' => now()->toDateString(),
            'jam' => '08:00',
        ];

        for ($i = 0; $i < 30; $i++) {
            $this->postJson('/pendaftaran-online/ambil-antrian', $payload)
                ->assertStatus(302);
        }

        $this->postJson('/pendaftaran-online/ambil-antrian', $payload)
            ->assertStatus(429);
    }
}
