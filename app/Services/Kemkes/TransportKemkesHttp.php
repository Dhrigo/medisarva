<?php

namespace App\Services\Kemkes;

use App\Services\Bridging\PencatatLog;
use Illuminate\Support\Facades\Http;

/**
 * Transport HTTP nyata ke layanan pelaporan Kemenkes
 * (SIRS, SIRANAP, SITB, SISRUTE, RSOnline).
 *
 * Kredensial per sistem dibaca dari config `services.kemkes.{sistem}`
 * (url, id, key) — meniru lima sub-layanan SIMGOS yang semuanya pasangan
 * id+key. Semua arah tercatat via PencatatLog.
 */
final class TransportKemkesHttp implements TransportKemkes
{
    public function __construct(private readonly PencatatLog $pencatat) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return array{kod_http: int, isi: array<string, mixed>}
     */
    public function kirimLaporan(string $sistem, string $jenis, array $payload): array
    {
        $sistem = strtolower((string) $sistem);
        $konfig = config("services.kemkes.$sistem", []);

        $base = (string) ($konfig['url'] ?? '');

        if ($base === '') {
            throw new \RuntimeException(
                "Konfigurasi kemkes.$sistem belum lengkap. Isi url (+ id/key) untuk mengaktifkan pelaporan.",
            );
        }

        $endpoint = rtrim($base, '/').'/'.ltrim($jenis, '/');
        $mulai = microtime(true);

        $headers = [];
        $aktor = null;

        // Tiga skema autentikasi per subsistem (kenyataan portal Kemenkes):
        //  'basic'  → HTTP Basic (RS-Online Apigility);
        //  'bearer' → Bearer token pembawa sekali saja;
        //  'xid'    → pasangan header X-Id + X-Key (pola lama SIMGOS).
        $skema = strtolower((string) ($konfig['skema'] ?? 'xid'));

        if ($skema === 'basic' && ! empty($konfig['user']) && isset($konfig['pass'])) {
            $headers['Authorization'] = 'Basic '.base64_encode(
                $konfig['user'].':'.(string) $konfig['pass'],
            );
            $aktor = $konfig['user'];
        } elseif ($skema === 'bearer' && ! empty($konfig['token'])) {
            $headers['Authorization'] = 'Bearer '.(string) $konfig['token'];
            $aktor = 'bearer';
        } else {
            if (! empty($konfig['id'])) {
                $headers['X-Id'] = (string) $konfig['id'];
            }

            if (! empty($konfig['key'])) {
                $headers['X-Key'] = (string) $konfig['key'];
            }
            $aktor = $konfig['id'] ?? null;
        }

        try {
            $respons = Http::withHeaders($headers)
                ->acceptJson()
                ->timeout((int) config('services.kemkes.timeout', 30))
                ->post($endpoint, $payload);

            $kode = $respons->status();
            $isi = $respons->json() ?? [];
        } catch (\Throwable $gagal) {
            $kode = 0;
            $isi = ['galat_transport' => $gagal->getMessage()];
        } finally {
            $durasi = (int) ((microtime(true) - $mulai) * 1000);
        }

        $this->pencatat->catat(
            'kemkes-'.$sistem,
            $endpoint,
            'POST',
            count($headers) > 0 ? ['skema' => $skema, 'total' => count($headers)] : null,
            $payload,
            $isi,
            $kode,
            $durasi,
            request()?->ip(),
            $aktor ? null : null,
        );

        return ['kod_http' => $kode, 'isi' => $isi];
    }
}
