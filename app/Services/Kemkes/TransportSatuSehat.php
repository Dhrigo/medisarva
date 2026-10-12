<?php

namespace App\Services\Kemkes;

/**
 * Pengangkut HTTP ke Satu Sehat. Dibaris supaya uji dapat menyuntikkan
 * transport palsu tanpa jaringan.
 */
interface TransportSatuSehat
{
    /**
     * Kirim payload FHIR R4 ke resource Satu Sehat.
     *
     * @param  array<string, mixed>  $payload
     * @return array{kod_http: int, isi: array<string, mixed>}
     */
    public function kirim(string $resource, array $payload): array;
}
