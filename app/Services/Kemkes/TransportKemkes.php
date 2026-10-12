<?php

namespace App\Services\Kemkes;

/**
 * Pengangkut HTTP ke pelaporan Kemenkes (SIRS/SIRANAP/SITB/SISRUTE/
 * RSOnline).
 */
interface TransportKemkes
{
    /**
     * @param  array<string, mixed>  $payload
     * @return array{kod_http: int, isi: array<string, mixed>}
     */
    public function kirimLaporan(string $sistem, string $jenis, array $payload): array;
}
