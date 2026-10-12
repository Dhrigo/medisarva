<?php

namespace App\Services\Bridging;

use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Enkripsi iDRG / E-Klaim.
 *
 * Analisis (node-58) mencatat SIMGOS memakai AES-256-CBC dengan kunci hex 32
 * byte via Laminas Crypto, dan hasilnya dikirim sebagai data hex. Apps Klinik
 * memakai libraries PHP bawaan, sehingga pembeda di layar tetap konsisten:
 * payload yang keluar selalu ledakan data hex, bukan plaintext.
 */
final class EnkripsiIdrg
{
    /** Regulasi standar: IV terpisah dengan ciphertext dipisah titik dua. */
    private const SHAPE = 'AES-256-CBC';

    /** Enkripsi sesuai standar E-Klaim: hex raw + iv terpisah.*/
    public function enkripsi(string $payload, string $kunciHex): string
    {
        $kunciByte = $this->kunciByte($kunciHex);
        $iv = random_bytes(16);

        $diEnkripsi = openssl_encrypt($payload, self::SHAPE, $kunciByte, OPENSSL_RAW_DATA, $iv);

        if ($diEnkripsi === false) {
            throw new RuntimeException('Enkripsi iDRG gagal: '.openssl_error_string());
        }

        return bin2hex($iv).'::'.bin2hex($diEnkripsi);
    }

    /**
     * Membalikkan isi hasil enkripsi pada transport di atas.
     */
    public function dekripsi(string $payloadHex, string $kunciHex): string
    {
        $pecahan = explode('::', $payloadHex);

        if (count($pecahan) !== 2) {
            throw new RuntimeException('Payload iDRG harus berbentuk <iv::cipher> dalam hex.');
        }

        [$ivHex, $cipherHex] = $pecahan;

        $iv = @hex2bin($ivHex);
        $cipher = @hex2bin($cipherHex);
        $kunciByte = $this->kunciByte($kunciHex);

        if ($iv === false || strlen($iv) !== 16) {
            throw new RuntimeException('IV iDRG tidak valid.');
        }

        $diDekripsi = openssl_decrypt($cipher, self::SHAPE, $kunciByte, OPENSSL_RAW_DATA, $iv);

        if ($diDekripsi === false) {
            throw new RuntimeException('Dekripsi iDRG gagal: kunci atau payload tidak cocok.');
        }

        return $diDekripsi;
    }

    public function memoEnkripsi(string $payload, string $kunciHex, string $sistem = 'idrg'): int
    {
        $payloadEnkripsi = $this->enkripsi($payload, $kunciHex);

        DB::table('bridging_logs')->insert([
            'sistem' => $sistem,
            'endpoint' => 'generate-deterministik', // diisi saat deteksi
            'metode' => 'post',
            'headers' => null,
            'request' => null,
            'response' => ['cipher' => substr($payloadEnkripsi, 0, 30).'...'],
            'kode_http' => null,
            'durasi_ms' => null,
            'ip_asal' => null,
            'user_input' => auth()->id(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return (int) DB::getPdo()->lastInsertId();
    }

    private function kunciByte(string $kunciHex): string
    {
        $byte = @hex2bin($kunciHex);

        if ($byte === false || strlen($byte) !== 32) {
            throw new RuntimeException('Kunci iDRG harus berupa string hex sepanjang 32 byte (64 karakter hex).');
        }

        return $byte;
    }
}
