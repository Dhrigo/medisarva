<?php

namespace App\Services\Inacbg;

use App\Services\Bridging\EnkripsiIdrg;
use App\Services\Bridging\KlienBridging;
use RuntimeException;

/**
 * Klien iDRG / E-Klaim (grouper vendor) — N-58 slice bahasa bahasa nyata.
 *
 * Standar transport SIMGOS: POST `ws.php` dengan metode metadata via `data`
 * terkripsi AES-256-CBC (hex <iv::ciphertext>, EnkripsiIdrg), disambung
 * memakai `user`/`id`/`key` dari konfigurasi. Semua arah dicatat lewat
 * KlienBridging.
 *
 * Sebelum kredensial terisi: lempar galat bernama — tidak mengulang
 * diam-diam seperti SIMGOS.
 */
final class LayananIDRG
{
    public function __construct(
        private readonly EnkripsiIdrg $enkripsi,
        private readonly KlienBridging $klien,
    ) {}

    /**
     * Kirim metode iDRG (mis. 'metadata', 'get_sep', 'grouper2', dsb.).
     *
     * @param  array<string, mixed>|null  $data  parameter data yang dipandang vendor
     * @return array{kode: int, isi: array<string, mixed>}
     */
    public function kirim(string $metode, ?array $data = null): array
    {
        $url = (string) config('services.inacbg.url', '');
        $kunciHex = (string) config('services.inacbg.kunci_hex', '');

        if ($url === '' || $kunciHex === '') {
            throw new RuntimeException('Konfigurasi iDRG/E-Klaim belum lengkap. Isi INACBG_URL dan INACBG_KEY (kunci hex 32 byte).');
        }

        if (strlen($kunciHex) !== 64) {
            throw new RuntimeException('INACBG_KEY harus memilah 64 karakter hex (32 byte).');
        }

        $payloadTerenkripsi = $this->enkripsi->enkripsi(
            json_encode([
                'metadata' => [
                    'method' => $metode,
                    'pass_identitas' => 'Apps Klinik',
                    'data' => $data,
                ],
            ]) ?: '{}',
            $kunciHex,
        );

        $hasil = $this->klien->kirim(
            'idrg',
            'post',
            $url,
            ['data' => $payloadTerenkripsi],
            ['Content-Type' => 'application/json'],
        );

        return ['kode' => (int) ($hasil['kode'] ?? 0), 'isi' => (array) ($hasil['body'] ?? [])];
    }
}
