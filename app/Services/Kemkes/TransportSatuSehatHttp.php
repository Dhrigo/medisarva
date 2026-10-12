<?php

namespace App\Services\Kemkes;

use App\Services\Bridging\PencatatLog;
use App\Services\Bridging\PengelolaTokenSatuSehat;
use Illuminate\Support\Facades\Http;

/**
 * Transport HTTP nyata ke Satu Sehat (FHIR R4).
 *
 * Driver dipasangkan ke antrean ketika kredensial terisi (services.satu_sehat
 * di config). Semua arah dicatat lewat PencatatLog — termasuk kode HTTP dan
 * durasi — sehingga audit bridge tidak lagi bergantung config writeLog.
 */
final class TransportSatuSehatHttp implements TransportSatuSehat
{
    public function __construct(
        private readonly PengelolaTokenSatuSehat $token,
        private readonly PencatatLog $pencatat,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return array{kod_http: int, isi: array<string, mixed>}
     */
    public function kirim(string $resource, array $payload): array
    {
        $base = (string) config('services.satu_sehat.url', '');

        if ($base === '') {
            throw new \RuntimeException('Konfigurasi Satu Sehat belum lengkap. Isi satu_sehat.url untuk mengaktifkan pengiriman.');
        }

        $endpoint = rtrim($base, '/').'/'.$resource;
        $mulai = microtime(true);

        try {
            $respons = Http::withToken($this->token->token())
                ->acceptJson()
                ->timeout((int) config('services.satu_sehat.timeout', 30))
                ->post($endpoint, $payload);

            $kode = $respons->status();
            $isi = $respons->json() ?? [];
        } catch (\Throwable $gagal) {
            // Galat jaringan mengikuti aturan mesin antrean: bukan salah satu
            // kod_http dari eksternal maka tetap menunggu; kirim kode 0.
            $kode = 0;
            $isi = ['galat_transport' => $gagal->getMessage()];
        } finally {
            $durasi = (int) ((microtime(true) - $mulai) * 1000);
        }

        $this->pencatat->catat(
            'satusehat',
            $endpoint,
            'POST',
            null,
            $payload,
            $isi,
            $kode,
            $durasi,
            request()?->ip(),
        );

        return ['kod_http' => $kode, 'isi' => $isi];
    }
}
