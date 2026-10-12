<?php

namespace App\Http\Controllers\Module\Integrasi\BPJS;

use App\Http\Controllers\Controller;
use App\Models\Module\Pasien\Pasien;
use App\Models\Settings\Set_Bpjs;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use LZCompressor\LZString;

class Pcare_Controller extends Controller
{
    /**
     * Ambil token BPJS
     */
    private function token(): array
    {
        $bpjsConfig = Set_Bpjs::first();

        if (! $bpjsConfig) {
            throw new \Exception('Konfigurasi BPJS tidak ditemukan di database');
        }

        $cons_id = $bpjsConfig->CONSID;
        $secret_key = $bpjsConfig->SECRET_KEY;
        $username = $bpjsConfig->USERNAME;
        $password = $bpjsConfig->PASSWORD;
        $user_key = $bpjsConfig->USER_KEY;
        // APP_CODE sekarang diambil dari .env (kolom di DB sudah dihapus)
        $app_code = env('BPJS_App_code', '095');

        date_default_timezone_set('UTC');
        $timestamp = strval(time());

        $signature = base64_encode(hash_hmac('sha256', "{$cons_id}&{$timestamp}", $secret_key, true));

        $authorization = 'Basic '.base64_encode("{$username}:{$password}:{$app_code}");

        return [
            'headers' => [
                'X-cons-id' => $cons_id,
                'X-Timestamp' => $timestamp,
                'X-Signature' => $signature,
                'X-Authorization' => $authorization,
                'user_key' => $user_key,
            ],
            'key_decrypt' => $cons_id.$secret_key.$timestamp,
        ];
    }

    /**
     * Dekripsi dan dekompresi response BPJS
     */
    private function decryptBpjsResponse(string $encryptedString, array $token): ?array
    {
        try {
            // 🔑 Generate key dan IV
            $key_hash = hex2bin(hash('sha256', $token['key_decrypt']));
            $iv = substr($key_hash, 0, 16);

            // 🔓 Dekripsi
            $decrypted = openssl_decrypt(
                base64_decode($encryptedString),
                'AES-256-CBC',
                $key_hash,
                OPENSSL_RAW_DATA,
                $iv
            );

            if (! $decrypted) {
                Log::error('Dekripsi gagal', ['encrypted' => substr($encryptedString, 0, 30)]);

                return null;
            }

            // 📦 Dekompresi LZString
            $jsonString = LZString::decompressFromEncodedURIComponent($decrypted);
            if (! $jsonString) {
                Log::error('Dekompresi gagal');

                return null;
            }

            // 📄 Konversi JSON ke array
            $data = json_decode($jsonString, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                Log::error('JSON decode gagal', ['error' => json_last_error_msg()]);

                return null;
            }

            return $data;
        } catch (\Exception $e) {
            Log::error('Error dekripsi BPJS', ['message' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * diagnosa
     */
    public function get_diagnosa($nama)
    {
        $BASE_URL = env('BPJS_BaseUrl');
        $SERVICE_NAME = env('BPJS_Pcare_Service');
        $feature = 'diagnosa';
        $token = $this->token(); // ambil cons_id, secret_key, timestamp, headers

        try {
            $startTime = microtime(true);

            // Request ke BPJS
            $response = Http::withHeaders(array_merge(
                ['Content-Type' => 'application/json; charset=utf-8'],
                $token['headers']
            ))->get("{$BASE_URL}/{$SERVICE_NAME}/{$feature}/{$nama}/0/100");

            $body = json_decode($response->body(), true);
            $responseTime = microtime(true) - $startTime;

            // Jika error metadata
            if (($body['metaData']['code'] ?? 0) != 200 || empty($body['response'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => $body['metaData']['message'] ?? 'Permintaan BPJS gagal',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            // Dekripsi
            $data = $this->decryptBpjsResponse($body['response'], $token);

            if (! $data || empty($data['list'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Data tidak ditemukan',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            $transformed = array_map(fn ($p) => [
                'kode' => $p['kdDiag'],
                'nama' => $p['nmDiag'],
                'status_rujuk' => ! empty($p['nonSpesialis']) ? 'TIDAK' : 'YA',
            ], $data['list']);

            return response()->json([
                'status' => 'success',
                'data' => $transformed,
                'response_time' => number_format($responseTime, 2),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'response_time' => number_format(microtime(true) - $startTime, 2),
            ], $e instanceof ConnectionException ? 502 : 500);
        }
    }

    /**
     * dokter
     */
    public function get_dokter()
    {
        $BASE_URL = env('BPJS_BaseUrl');
        $SERVICE_NAME = env('BPJS_Pcare_Service');
        $feature = 'dokter';
        $token = $this->token(); // ambil cons_id, secret_key, timestamp, headers

        try {
            $startTime = microtime(true);

            // Request ke BPJS
            $response = Http::withHeaders(array_merge(
                ['Content-Type' => 'application/json; charset=utf-8'],
                $token['headers']
            ))->get("{$BASE_URL}/{$SERVICE_NAME}/{$feature}/0/100");

            $body = json_decode($response->body(), true);
            $responseTime = microtime(true) - $startTime;

            // Jika error metadata
            if (($body['metaData']['code'] ?? 0) != 200 || empty($body['response'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => $body['metaData']['message'] ?? 'Permintaan BPJS gagal',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            // Dekripsi
            $data = $this->decryptBpjsResponse($body['response'], $token);

            if (! $data || empty($data['list'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Data tidak ditemukan',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            $transformed = array_map(fn ($p) => [
                'kode' => $p['kdDokter'],
                'nama' => $p['nmDokter'],
            ], $data['list']);

            return response()->json([
                'status' => 'success',
                'data' => $transformed,
                'response_time' => number_format($responseTime, 2),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'response_time' => number_format(microtime(true) - $startTime, 2),
            ], $e instanceof ConnectionException ? 502 : 500);
        }
    }

    /**
     * kesadaran
     */
    public function get_kesadaran()
    {
        $BASE_URL = env('BPJS_BaseUrl');
        $SERVICE_NAME = env('BPJS_Pcare_Service');
        $feature = 'kesadaran';
        $token = $this->token(); // ambil cons_id, secret_key, timestamp, headers

        try {
            $startTime = microtime(true);

            // Request ke BPJS
            $response = Http::withHeaders(array_merge(
                ['Content-Type' => 'application/json; charset=utf-8'],
                $token['headers']
            ))->get("{$BASE_URL}/{$SERVICE_NAME}/{$feature}");

            $body = json_decode($response->body(), true);
            $responseTime = microtime(true) - $startTime;

            // Jika error metadata
            if (($body['metaData']['code'] ?? 0) != 200 || empty($body['response'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => $body['metaData']['message'] ?? 'Permintaan BPJS gagal',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            // Dekripsi
            $data = $this->decryptBpjsResponse($body['response'], $token);

            if (! $data || empty($data['list'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Data tidak ditemukan',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            $transformed = array_map(fn ($p) => [
                'kode' => $p['kdSadar'],
                'nama' => $p['nmSadar'],
            ], $data['list']);

            return response()->json([
                'status' => 'success',
                'data' => $transformed,
                'response_time' => number_format($responseTime, 2),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'response_time' => number_format(microtime(true) - $startTime, 2),
            ], $e instanceof ConnectionException ? 502 : 500);
        }
    }

    /**
     * Kunjungan
     */
    public function get_rujukan($nokunjung)
    {
        $BASE_URL = env('BPJS_BaseUrl');
        $SERVICE_NAME = env('BPJS_Pcare_Service');
        $feature = 'kunjungan/rujukan';
        $token = $this->token(); // ambil cons_id, secret_key, timestamp, headers

        try {
            $startTime = microtime(true);

            // Request ke BPJS
            $response = Http::withHeaders(array_merge(
                ['Content-Type' => 'application/json; charset=utf-8'],
                $token['headers']
            ))->get("{$BASE_URL}/{$SERVICE_NAME}/{$feature}/{$nokunjung}");

            $body = json_decode($response->body(), true);
            $responseTime = microtime(true) - $startTime;

            // Jika error metadata
            if (($body['metaData']['code'] ?? 0) != 200 || empty($body['response'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => $body['metaData']['message'] ?? 'Permintaan BPJS gagal',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            // Dekripsi
            $data = $this->decryptBpjsResponse($body['response'], $token);

            if (! $data || empty($data['response'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Data tidak ditemukan',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            return response()->json([
                'status' => 'success',
                'data' => $data['response'],
                'response_time' => number_format($responseTime, 2),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'response_time' => number_format(microtime(true) - $startTime, 2),
            ], $e instanceof ConnectionException ? 502 : 500);
        }
    }

    public function get_riwayat_rujukan($data)
    {
        $BASE_URL = env('BPJS_BaseUrl');
        $SERVICE_NAME = env('BPJS_Pcare_Service');
        $feature = 'kunjungan/peserta';
        $token = $this->token(); // ambil cons_id, secret_key, timestamp, headers

        try {
            $startTime = microtime(true);

            // Request ke BPJS
            $response = Http::withHeaders(array_merge(
                ['Content-Type' => 'application/json; charset=utf-8'],
                $token['headers']
            ))->get("{$BASE_URL}/{$SERVICE_NAME}/{$feature}/{$data}");

            $body = json_decode($response->body(), true);
            $responseTime = microtime(true) - $startTime;

            $successCodes = [200, 201];

            if (! in_array($body['metaData']['code'] ?? 0, $successCodes) || empty($body['response'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => $body['metaData']['message'] ?? 'Permintaan BPJS gagal',
                    'response_time' => number_format($responseTime, 2),
                    'raw' => $body, // opsional
                ], 400);
            }

            // Dekripsi
            $data = $this->decryptBpjsResponse($body['response'], $token);

            if (! $data || empty($data)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Data tidak ditemukan',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            return response()->json([
                'status' => 'success',
                'data' => $data,
                'response_time' => number_format($responseTime, 2),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'response_time' => number_format(microtime(true) - $startTime, 2),
            ], $e instanceof ConnectionException ? 502 : 500);
        }
    }

    public function add_rujukan($data)
    {
        $BASE_URL = env('BPJS_BaseUrl');
        $SERVICE_NAME = env('BPJS_Pcare_Service');
        $feature = 'kunjungan/v1';
        $token = $this->token(); // ambil cons_id, secret_key, timestamp, headers

        try {
            $startTime = microtime(true);

            // Request ke BPJS
            $response = Http::withHeaders(array_merge(
                ['Content-Type' => 'text/plain; charset=utf-8'],
                $token['headers']
            ))->post("{$BASE_URL}/{$SERVICE_NAME}/{$feature}", $data);

            $body = json_decode($response->body(), true);
            $responseTime = microtime(true) - $startTime;

            $successCodes = [200, 201];

            if (! in_array($body['metaData']['code'] ?? 0, $successCodes) || empty($body['response'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => $body['metaData']['message'] ?? 'Permintaan BPJS gagal',
                    'response_time' => number_format($responseTime, 2),
                    'raw' => $body, // opsional
                ], 400);
            }

            // Dekripsi
            $data = $this->decryptBpjsResponse($body['response'], $token);

            if (! $data || empty($data)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Data tidak ditemukan',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            return response()->json([
                'status' => 'success',
                'data' => $data,
                'response_time' => number_format($responseTime, 2),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'response_time' => number_format(microtime(true) - $startTime, 2),
            ], $e instanceof ConnectionException ? 502 : 500);
        }
    }

    public function update_rujukan($data)
    {
        $BASE_URL = env('BPJS_BaseUrl');
        $SERVICE_NAME = env('BPJS_Pcare_Service');
        $feature = 'kunjungan';
        $token = $this->token(); // ambil cons_id, secret_key, timestamp, headers

        try {
            $startTime = microtime(true);

            // Request ke BPJS
            $response = Http::withHeaders(array_merge(
                ['Content-Type' => 'application/json; charset=utf-8'],
                $token['headers']
            ))->put("{$BASE_URL}/{$SERVICE_NAME}/{$feature}", $data);

            $body = json_decode($response->body(), true);
            $responseTime = microtime(true) - $startTime;

            $successCodes = [200, 201];

            if (! in_array($body['metaData']['code'] ?? 0, $successCodes) || empty($body['response'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => $body['metaData']['message'] ?? 'Permintaan BPJS gagal',
                    'response_time' => number_format($responseTime, 2),
                    'raw' => $body, // opsional
                ], 400);
            }

            // Dekripsi
            $data = $this->decryptBpjsResponse($body['response'], $token);

            if (! $data || empty($data)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Data tidak ditemukan',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            return response()->json([
                'status' => 'success',
                'data' => $data,
                'response_time' => number_format($responseTime, 2),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'response_time' => number_format(microtime(true) - $startTime, 2),
            ], $e instanceof ConnectionException ? 502 : 500);
        }
    }

    public function delete_rujukan($data)
    {
        $BASE_URL = env('BPJS_BaseUrl');
        $SERVICE_NAME = env('BPJS_Pcare_Service');
        $feature = 'kunjungan';
        $token = $this->token(); // ambil cons_id, secret_key, timestamp, headers

        try {
            $startTime = microtime(true);

            // Request ke BPJS
            $response = Http::withHeaders(array_merge(
                ['Content-Type' => 'application/json; charset=utf-8'],
                $token['headers']
            ))->delete("{$BASE_URL}/{$SERVICE_NAME}/{$feature}/{$data}");

            $body = json_decode($response->body(), true);
            $responseTime = microtime(true) - $startTime;

            $successCodes = [200, 201];

            if (! in_array($body['metaData']['code'] ?? 0, $successCodes) || empty($body['response'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => $body['metaData']['message'] ?? 'Permintaan BPJS gagal',
                    'response_time' => number_format($responseTime, 2),
                    'raw' => $body, // opsional
                ], 400);
            }

            // Dekripsi
            $data = $this->decryptBpjsResponse($body['response'], $token);

            if (! $data || empty($data)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Data tidak ditemukan',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            return response()->json([
                'status' => 'success',
                'data' => $data,
                'response_time' => number_format($responseTime, 2),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'response_time' => number_format(microtime(true) - $startTime, 2),
            ], $e instanceof ConnectionException ? 502 : 500);
        }
    }

    /**
     * MCU
     */
    public function get_mcu($nokunjung)
    {
        $BASE_URL = env('BPJS_BaseUrl');
        $SERVICE_NAME = env('BPJS_Pcare_Service');
        $feature = 'MCU/kunjungan';
        $token = $this->token(); // ambil cons_id, secret_key, timestamp, headers

        try {
            $startTime = microtime(true);

            // Request ke BPJS
            $response = Http::withHeaders(array_merge(
                ['Content-Type' => 'application/json; charset=utf-8'],
                $token['headers']
            ))->get("{$BASE_URL}/{$SERVICE_NAME}/{$feature}/{$nokunjung}");

            $body = json_decode($response->body(), true);
            $responseTime = microtime(true) - $startTime;

            // Jika error metadata
            if (($body['metaData']['code'] ?? 0) != 200 || empty($body['response'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => $body['metaData']['message'] ?? 'Permintaan BPJS gagal',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            // Dekripsi
            $data = $this->decryptBpjsResponse($body['response'], $token);

            if (! $data || empty($data['list'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Data tidak ditemukan',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            return response()->json([
                'status' => 'success',
                'data' => $data,
                'response_time' => number_format($responseTime, 2),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'response_time' => number_format(microtime(true) - $startTime, 2),
            ], $e instanceof ConnectionException ? 502 : 500);
        }
    }

    public function add_mcu($data)
    {
        $BASE_URL = env('BPJS_BaseUrl');
        $SERVICE_NAME = env('BPJS_Pcare_Service');
        $feature = 'MCU';
        $token = $this->token(); // ambil cons_id, secret_key, timestamp, headers

        try {
            $startTime = microtime(true);

            // Request ke BPJS
            $response = Http::withHeaders(array_merge(
                ['Content-Type' => 'application/json; charset=utf-8'],
                $token['headers']
            ))->post("{$BASE_URL}/{$SERVICE_NAME}/{$feature}", $data);

            $body = json_decode($response->body(), true);
            $responseTime = microtime(true) - $startTime;

            // Jika error metadata
            if (($body['metaData']['code'] ?? 0) != 200 || empty($body['response'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => $body['metaData']['message'] ?? 'Permintaan BPJS gagal',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            // Dekripsi
            $data = $this->decryptBpjsResponse($body['response'], $token);

            if (! $data || empty($data['list'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Data tidak ditemukan',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            return response()->json([
                'status' => 'success',
                'data' => $data,
                'response_time' => number_format($responseTime, 2),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'response_time' => number_format(microtime(true) - $startTime, 2),
            ], $e instanceof ConnectionException ? 502 : 500);
        }
    }

    public function update_mcu($data)
    {
        $BASE_URL = env('BPJS_BaseUrl');
        $SERVICE_NAME = env('BPJS_Pcare_Service');
        $feature = 'MCU';
        $token = $this->token(); // ambil cons_id, secret_key, timestamp, headers

        try {
            $startTime = microtime(true);

            // Request ke BPJS
            $response = Http::withHeaders(array_merge(
                ['Content-Type' => 'application/json; charset=utf-8'],
                $token['headers']
            ))->put("{$BASE_URL}/{$SERVICE_NAME}/{$feature}", $data);

            $body = json_decode($response->body(), true);
            $responseTime = microtime(true) - $startTime;

            // Jika error metadata
            if (($body['metaData']['code'] ?? 0) != 200 || empty($body['response'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => $body['metaData']['message'] ?? 'Permintaan BPJS gagal',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            // Dekripsi
            $data = $this->decryptBpjsResponse($body['response'], $token);

            if (! $data || empty($data['list'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Data tidak ditemukan',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            return response()->json([
                'status' => 'success',
                'data' => $data,
                'response_time' => number_format($responseTime, 2),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'response_time' => number_format(microtime(true) - $startTime, 2),
            ], $e instanceof ConnectionException ? 502 : 500);
        }
    }

    public function delete_mcu($kodemcu, $nokunjung)
    {
        $BASE_URL = env('BPJS_BaseUrl');
        $SERVICE_NAME = env('BPJS_Pcare_Service');
        $feature = 'MCU';
        $token = $this->token(); // ambil cons_id, secret_key, timestamp, headers

        try {
            $startTime = microtime(true);

            // Request ke BPJS
            $response = Http::withHeaders(array_merge(
                ['Content-Type' => 'application/json; charset=utf-8'],
                $token['headers']
            ))->delete("{$BASE_URL}/{$SERVICE_NAME}/{$feature}/{$kodemcu}/kunjungan/{$nokunjung}");

            $body = json_decode($response->body(), true);
            $responseTime = microtime(true) - $startTime;

            // Jika error metadata
            if (($body['metaData']['code'] ?? 0) != 200 || empty($body['response'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => $body['metaData']['message'] ?? 'Permintaan BPJS gagal',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            // Dekripsi
            $data = $this->decryptBpjsResponse($body['response'], $token);

            if (! $data || empty($data['list'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Data tidak ditemukan',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            return response()->json([
                'status' => 'success',
                'data' => $data,
                'response_time' => number_format($responseTime, 2),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'response_time' => number_format(microtime(true) - $startTime, 2),
            ], $e instanceof ConnectionException ? 502 : 500);
        }
    }

    /**
     * Obat
     */
    public function get_dpho($kode)
    {
        $BASE_URL = env('BPJS_BaseUrl');
        $SERVICE_NAME = env('BPJS_Pcare_Service');
        $feature = 'obat/dpho';
        $token = $this->token(); // ambil cons_id, secret_key, timestamp, headers

        try {
            $startTime = microtime(true);

            // Request ke BPJS
            $response = Http::withHeaders(array_merge(
                ['Content-Type' => 'application/json; charset=utf-8'],
                $token['headers']
            ))->get("{$BASE_URL}/{$SERVICE_NAME}/{$feature}/{$kode}/0/100");

            $body = json_decode($response->body(), true);
            $responseTime = microtime(true) - $startTime;

            // Jika error metadata
            if (($body['metaData']['code'] ?? 0) != 200 || empty($body['response'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => $body['metaData']['message'] ?? 'Permintaan BPJS gagal',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            // Dekripsi
            $data = $this->decryptBpjsResponse($body['response'], $token);

            if (! $data || empty($data['list'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Data tidak ditemukan',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            return response()->json([
                'status' => 'success',
                'data' => $data,
                'response_time' => number_format($responseTime, 2),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'response_time' => number_format(microtime(true) - $startTime, 2),
            ], $e instanceof ConnectionException ? 502 : 500);
        }
    }

    public function get_dpho_kunjungan($noKunjungan)
    {
        $BASE_URL = env('BPJS_BaseUrl');
        $SERVICE_NAME = env('BPJS_Pcare_Service');
        $feature = 'obat/kunjungan';
        $token = $this->token(); // ambil cons_id, secret_key, timestamp, headers

        try {
            $startTime = microtime(true);

            // Request ke BPJS
            $response = Http::withHeaders(array_merge(
                ['Content-Type' => 'application/json; charset=utf-8'],
                $token['headers']
            ))->get("{$BASE_URL}/{$SERVICE_NAME}/{$feature}/{$noKunjungan}");

            $body = json_decode($response->body(), true);
            $responseTime = microtime(true) - $startTime;

            // Jika error metadata
            if (($body['metaData']['code'] ?? 0) != 200 || empty($body['response'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => $body['metaData']['message'] ?? 'Permintaan BPJS gagal',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            // Dekripsi
            $data = $this->decryptBpjsResponse($body['response'], $token);

            if (! $data || empty($data['list'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Data tidak ditemukan',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            return response()->json([
                'status' => 'success',
                'data' => $data,
                'response_time' => number_format($responseTime, 2),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'response_time' => number_format(microtime(true) - $startTime, 2),
            ], $e instanceof ConnectionException ? 502 : 500);
        }
    }

    public function add_obat($data)
    {
        $BASE_URL = env('BPJS_BaseUrl');
        $SERVICE_NAME = env('BPJS_Pcare_Service');
        $feature = 'obat/kunjungan';
        $token = $this->token(); // ambil cons_id, secret_key, timestamp, headers

        try {
            $startTime = microtime(true);

            // Request ke BPJS
            $response = Http::withHeaders(array_merge(
                ['Content-Type' => 'application/json; charset=utf-8'],
                $token['headers']
            ))->post("{$BASE_URL}/{$SERVICE_NAME}/{$feature}", $data);

            $body = json_decode($response->body(), true);
            $responseTime = microtime(true) - $startTime;

            // Jika error metadata
            if (($body['metaData']['code'] ?? 0) != 200 || empty($body['response'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => $body['metaData']['message'] ?? 'Permintaan BPJS gagal',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            // Dekripsi
            $data = $this->decryptBpjsResponse($body['response'], $token);

            if (! $data || empty($data['list'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Data tidak ditemukan',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            return response()->json([
                'status' => 'success',
                'data' => $data,
                'response_time' => number_format($responseTime, 2),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'response_time' => number_format(microtime(true) - $startTime, 2),
            ], $e instanceof ConnectionException ? 502 : 500);
        }
    }

    public function delete_obat($kodeobat, $nokunjung)
    {
        $BASE_URL = env('BPJS_BaseUrl');
        $SERVICE_NAME = env('BPJS_Pcare_Service');
        $feature = 'obat';
        $token = $this->token(); // ambil cons_id, secret_key, timestamp, headers

        try {
            $startTime = microtime(true);

            // Request ke BPJS
            $response = Http::withHeaders(array_merge(
                ['Content-Type' => 'application/json; charset=utf-8'],
                $token['headers']
            ))->delete("{$BASE_URL}/{$SERVICE_NAME}/{$feature}/{$kodeobat}/kunjungan/{$nokunjung}");

            $body = json_decode($response->body(), true);
            $responseTime = microtime(true) - $startTime;

            // Jika error metadata
            if (($body['metaData']['code'] ?? 0) != 200 || empty($body['response'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => $body['metaData']['message'] ?? 'Permintaan BPJS gagal',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            // Dekripsi
            $data = $this->decryptBpjsResponse($body['response'], $token);

            if (! $data || empty($data['list'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Data tidak ditemukan',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            return response()->json([
                'status' => 'success',
                'data' => $data,
                'response_time' => number_format($responseTime, 2),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'response_time' => number_format(microtime(true) - $startTime, 2),
            ], $e instanceof ConnectionException ? 502 : 500);
        }
    }

    /**
     * Pendaftaran
     */
    public function get_pendaftaran_nourut($no, $tanggal)
    {
        $BASE_URL = env('BPJS_BaseUrl');
        $SERVICE_NAME = env('BPJS_Pcare_Service');
        $feature = 'pendaftaran/noUrut';
        $token = $this->token(); // ambil cons_id, secret_key, timestamp, headers

        try {
            $startTime = microtime(true);

            // Request ke BPJS
            $response = Http::withHeaders(array_merge(
                ['Content-Type' => 'application/json; charset=utf-8'],
                $token['headers']
            ))->get("{$BASE_URL}/{$SERVICE_NAME}/{$feature}/{$no}/tglDaftar/{$tanggal}");

            $body = json_decode($response->body(), true);
            $responseTime = microtime(true) - $startTime;

            $successCodes = [200, 201];

            if (! in_array($body['metaData']['code'] ?? 0, $successCodes) || empty($body['response'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => $body['metaData']['message'] ?? 'Permintaan BPJS gagal',
                    'response_time' => number_format($responseTime, 2),
                    'raw' => $body, // opsional
                ], 400);
            }

            // Dekripsi
            $data = $this->decryptBpjsResponse($body['response'], $token);

            if (! $data || empty($data)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Data tidak ditemukan',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            return response()->json([
                'status' => 'success',
                'data' => $data,
                'response_time' => number_format($responseTime, 2),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'response_time' => number_format(microtime(true) - $startTime, 2),
            ], $e instanceof ConnectionException ? 502 : 500);
        }
    }

    public function get_pendaftaran_provider($tanggal)
    {
        $BASE_URL = env('BPJS_BaseUrl');
        $SERVICE_NAME = env('BPJS_Pcare_Service');
        $feature = 'pendaftaran/tglDaftar';
        $token = $this->token(); // ambil cons_id, secret_key, timestamp, headers

        try {
            $startTime = microtime(true);

            // Request ke BPJS
            $response = Http::withHeaders(array_merge(
                ['Content-Type' => 'application/json; charset=utf-8'],
                $token['headers']
            ))->get("{$BASE_URL}/{$SERVICE_NAME}/{$feature}/{$tanggal}/0/100");

            $body = json_decode($response->body(), true);
            $responseTime = microtime(true) - $startTime;

            $successCodes = [200, 201];

            if (! in_array($body['metaData']['code'] ?? 0, $successCodes) || empty($body['response'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => $body['metaData']['message'] ?? 'Permintaan BPJS gagal',
                    'response_time' => number_format($responseTime, 2),
                    'raw' => $body, // opsional
                ], 400);
            }

            // Dekripsi
            $data = $this->decryptBpjsResponse($body['response'], $token);

            if (! $data || empty($data)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Data tidak ditemukan',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            return response()->json([
                'status' => 'success',
                'data' => $data,
                'response_time' => number_format($responseTime, 2),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'response_time' => number_format(microtime(true) - $startTime, 2),
            ], $e instanceof ConnectionException ? 502 : 500);
        }
    }

    public function add_pendaftaran($data)
    {
        $BASE_URL = env('BPJS_BaseUrl');
        $SERVICE_NAME = env('BPJS_Pcare_Service');
        $feature = 'pendaftaran';
        $token = $this->token(); // ambil cons_id, secret_key, timestamp, headers

        try {
            $startTime = microtime(true);

            // Request ke BPJS
            $response = Http::withHeaders(array_merge(
                ['Content-Type' => 'text/plain; charset=utf-8'],
                $token['headers']
            ))->post("{$BASE_URL}/{$SERVICE_NAME}/{$feature}", $data);

            $body = json_decode($response->body(), true);
            $responseTime = microtime(true) - $startTime;

            $successCodes = [200, 201];

            if (! in_array($body['metaData']['code'] ?? 0, $successCodes) || empty($body['response'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => $body['metaData']['message'] ?? 'Permintaan BPJS gagal',
                    'response_time' => number_format($responseTime, 2),
                    'raw' => $body, // opsional
                ], 400);
            }

            // Dekripsi
            $data = $this->decryptBpjsResponse($body['response'], $token);

            if (! $data || empty($data)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Data tidak ditemukan',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            return response()->json([
                'status' => 'success',
                'data' => $data,
                'response_time' => number_format($responseTime, 2),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'response_time' => number_format(microtime(true) - $startTime, 2),
            ], $e instanceof ConnectionException ? 502 : 500);
        }
    }

    public function delete_pendaftaran($no, $tanggal, $nourut, $kbpoli)
    {
        $BASE_URL = env('BPJS_BaseUrl');
        $SERVICE_NAME = env('BPJS_Pcare_Service');
        $feature = 'pendaftaran/peserta';
        $token = $this->token(); // ambil cons_id, secret_key, timestamp, headers

        try {
            $startTime = microtime(true);

            // Request ke BPJS
            $response = Http::withHeaders(array_merge(
                ['Content-Type' => 'application/json; charset=utf-8'],
                $token['headers']
            ))->delete("{$BASE_URL}/{$SERVICE_NAME}/{$feature}/{$no}/tglDaftar/{$tanggal}/noUrut/{$nourut}/kdPoli/{$kbpoli}");

            $body = json_decode($response->body(), true);
            $responseTime = microtime(true) - $startTime;

            $successCodes = [200, 201];

            if (! in_array($body['metaData']['code'] ?? 0, $successCodes) || empty($body['response'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => $body['metaData']['message'] ?? 'Permintaan BPJS gagal',
                    'response_time' => number_format($responseTime, 2),
                    'raw' => $body, // opsional
                ], 400);
            }

            // Dekripsi
            $data = $this->decryptBpjsResponse($body['response'], $token);

            if (! $data || empty($data)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Data tidak ditemukan',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            return response()->json([
                'status' => 'success',
                'data' => $data,
                'response_time' => number_format($responseTime, 2),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'response_time' => number_format(microtime(true) - $startTime, 2),
            ], $e instanceof ConnectionException ? 502 : 500);
        }
    }

    /**
     * peserta
     */
    public function get_peserta($no)
    {
        $BASE_URL = env('BPJS_BaseUrl');
        $SERVICE_NAME = env('BPJS_Pcare_Service');
        $feature = 'peserta';
        $token = $this->token(); // ambil cons_id, secret_key, timestamp, headers

        $feature_jenis = null;
        if (strlen($no) === 13) {
            $feature_jenis = 'noka';
        } elseif (strlen($no) === 16) {
            $feature_jenis = 'nik';
        } else {
            return response()->json([
                'status' => 'error',
                'message' => 'Nomor peserta tidak valid',
                'response_time' => number_format(0, 2),
            ], 400);
        }
        try {
            $startTime = microtime(true);

            // Request ke BPJS
            $response = Http::withHeaders(array_merge(
                ['Content-Type' => 'application/json; charset=utf-8'],
                $token['headers']
            ))->get("{$BASE_URL}/{$SERVICE_NAME}/{$feature}/{$feature_jenis}/{$no}");

            $body = json_decode($response->body(), true);
            $responseTime = microtime(true) - $startTime;

            // Jika error metadata
            if (($body['metaData']['code'] ?? 0) != 200 || empty($body['response'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => $body['metaData']['message'] ?? 'Permintaan BPJS gagal',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            // Dekripsi
            $data = $this->decryptBpjsResponse($body['response'], $token);

            if (! $data || empty($data)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Data tidak ditemukan',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            // Simpan ke database jika pasien ditemukan
            try {
                $pasien = Pasien::where('no_bpjs', $data['noKartu'] ?? '')
                    ->orWhere('nik', $data['nik'] ?? '')
                    ->first();

                if ($pasien) {
                    $pasien->update([
                        'pst_prol' => $data['pstProl'] ?? null,
                        'pst_prb' => $data['pstPrb'] ?? null,
                    ]);
                }
            } catch (\Exception $e) {
                // Log error but continue returning data
                Log::error('Gagal update data pstProl/pstPrb pasien', ['error' => $e->getMessage()]);
            }

            return response()->json([
                'status' => 'success',
                'data' => $data,
                'response_time' => number_format($responseTime, 2),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'response_time' => number_format(microtime(true) - $startTime, 2),
            ], $e instanceof ConnectionException ? 502 : 500);
        }
    }

    /**
     * poli
     */
    public function get_poli()
    {
        $BASE_URL = env('BPJS_BaseUrl');
        $SERVICE_NAME = env('BPJS_Pcare_Service');
        $feature = 'poli/fktp';
        $token = $this->token(); // ambil cons_id, secret_key, timestamp, headers

        try {
            $startTime = microtime(true);

            // Request ke BPJS
            $response = Http::withHeaders(array_merge(
                ['Content-Type' => 'application/json; charset=utf-8'],
                $token['headers']
            ))->get("{$BASE_URL}/{$SERVICE_NAME}/{$feature}/0/500");

            $body = json_decode($response->body(), true);
            $responseTime = microtime(true) - $startTime;

            // Jika error metadata
            if (($body['metaData']['code'] ?? 0) != 200 || empty($body['response'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => $body['metaData']['message'] ?? 'Permintaan BPJS gagal',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            // Dekripsi
            $data = $this->decryptBpjsResponse($body['response'], $token);

            if (! $data || empty($data['list'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Data tidak ditemukan',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            // Transformasi hasil
            $transformed = array_map(fn ($p) => [
                'kode' => $p['kdPoli'],
                'nama' => $p['nmPoli'],
                'jenis' => ($p['poliSakit'] ?? false) ? 'pengobatan penyakit' : 'pelayanan kesehatan',
            ], $data['list']);

            return response()->json([
                'status' => 'success',
                'data' => $transformed,
                'response_time' => number_format($responseTime, 2),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'response_time' => number_format(microtime(true) - $startTime, 2),
            ], $e instanceof ConnectionException ? 502 : 500);
        }
    }

    /**
     * provider
     */
    public function get_provider()
    {
        $BASE_URL = env('BPJS_BaseUrl');
        $SERVICE_NAME = env('BPJS_Pcare_Service');
        $feature = 'provider';
        $token = $this->token(); // ambil cons_id, secret_key, timestamp, headers

        try {
            $startTime = microtime(true);

            // Request ke BPJS
            $response = Http::withHeaders(array_merge(
                ['Content-Type' => 'application/json; charset=utf-8'],
                $token['headers']
            ))->get("{$BASE_URL}/{$SERVICE_NAME}/{$feature}/0/100");

            $body = json_decode($response->body(), true);
            $responseTime = microtime(true) - $startTime;

            // Jika error metadata
            if (($body['metaData']['code'] ?? 0) != 200 || empty($body['response'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => $body['metaData']['message'] ?? 'Permintaan BPJS gagal',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            // Dekripsi
            $data = $this->decryptBpjsResponse($body['response'], $token);

            if (! $data || empty($data['list'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Data tidak ditemukan',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            $transformed = array_map(fn ($p) => [
                'kode' => $p['kdProvider'],
                'nama' => $p['nmProvider'],
            ], $data['list']);

            return response()->json([
                'status' => 'success',
                'data' => $transformed,
                'response_time' => number_format($responseTime, 2),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'response_time' => number_format(microtime(true) - $startTime, 2),
            ], $e instanceof ConnectionException ? 502 : 500);
        }
    }

    /**
     * Spesialis
     */
    public function get_spesialis()
    {
        $BASE_URL = env('BPJS_BaseUrl');
        $SERVICE_NAME = env('BPJS_Pcare_Service');
        $feature = 'spesialis';
        $token = $this->token(); // ambil cons_id, secret_key, timestamp, headers

        try {
            $startTime = microtime(true);

            // Request ke BPJS
            $response = Http::withHeaders(array_merge(
                ['Content-Type' => 'application/json; charset=utf-8'],
                $token['headers']
            ))->get("{$BASE_URL}/{$SERVICE_NAME}/{$feature}");

            $body = json_decode($response->body(), true);
            $responseTime = microtime(true) - $startTime;

            // Validasi metadata code
            if (($body['metaData']['code'] ?? 0) != 200) {
                return response()->json([
                    'status' => 'error',
                    'message' => $body['metaData']['message'] ?? 'Permintaan BPJS gagal',
                    'metadata_code' => $body['metaData']['code'] ?? 0,
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            // Validasi response exists (bisa berupa string terenkripsi)
            if (! isset($body['response'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Response BPJS tidak ditemukan',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            // Dekripsi
            $data = $this->decryptBpjsResponse($body['response'], $token);

            // Validasi hasil dekripsi
            if (! $data) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Gagal mendekripsi response BPJS',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            if (! isset($data['list']) || ! is_array($data['list']) || empty($data['list'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Data spesialis tidak ditemukan atau kosong',
                    'data_structure' => is_array($data) ? array_keys($data) : 'not_array',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            // Transformasi hasil dengan validasi
            $transformed = [];
            foreach ($data['list'] as $p) {
                if (isset($p['kdSpesialis']) && isset($p['nmSpesialis'])) {
                    $transformed[] = [
                        'kode' => $p['kdSpesialis'],
                        'nama' => $p['nmSpesialis'],
                    ];
                }
            }

            return response()->json([
                'status' => 'success',
                'data' => $transformed,
                'total' => count($transformed),
                'response_time' => number_format($responseTime, 2),
            ]);
        } catch (\Exception $e) {

            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'error_detail' => config('app.debug') ? [
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                ] : null,
                'response_time' => number_format(microtime(true) - $startTime, 2),
            ], $e instanceof ConnectionException ? 502 : 500);
        }
    }

    public function get_sub_spesialis($kode)
    {
        $BASE_URL = env('BPJS_BaseUrl');
        $SERVICE_NAME = env('BPJS_Pcare_Service');
        $feature = 'spesialis';
        $token = $this->token(); // ambil cons_id, secret_key, timestamp, headers

        try {
            $startTime = microtime(true);

            // Request ke BPJS
            $response = Http::withHeaders(array_merge(
                ['Content-Type' => 'application/json; charset=utf-8'],
                $token['headers']
            ))->get("{$BASE_URL}/{$SERVICE_NAME}/{$feature}/{$kode}/subspesialis");

            $body = json_decode($response->body(), true);
            $responseTime = microtime(true) - $startTime;

            // Validasi metadata code
            if (($body['metaData']['code'] ?? 0) != 200) {
                return response()->json([
                    'status' => 'error',
                    'message' => $body['metaData']['message'] ?? 'Permintaan BPJS gagal',
                    'metadata_code' => $body['metaData']['code'] ?? 0,
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            // Validasi response exists
            if (! isset($body['response'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Response BPJS tidak ditemukan',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            // Dekripsi
            $data = $this->decryptBpjsResponse($body['response'], $token);

            // Validasi hasil dekripsi
            if (! $data) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Gagal mendekripsi response BPJS',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            if (! isset($data['list']) || ! is_array($data['list']) || empty($data['list'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Data subspesialis tidak ditemukan atau kosong',
                    'data_structure' => is_array($data) ? array_keys($data) : 'not_array',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            // Transformasi hasil dengan validasi
            $transformed = [];
            foreach ($data['list'] as $p) {
                if (isset($p['kdSubSpesialis']) && isset($p['nmSubSpesialis'])) {
                    $transformed[] = [
                        'kode' => $p['kdSubSpesialis'],
                        'nama' => $p['nmSubSpesialis'],
                        'poli_rujuk' => $p['kdPoliRujuk'] ?? null,
                    ];
                }
            }

            return response()->json([
                'status' => 'success',
                'data' => $transformed,
                'total' => count($transformed),
                'response_time' => number_format($responseTime, 2),
            ]);
        } catch (\Exception $e) {

            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'error_detail' => config('app.debug') ? [
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                ] : null,
                'response_time' => number_format(microtime(true) - $startTime, 2),
            ], $e instanceof ConnectionException ? 502 : 500);
        }
    }

    public function get_sarana()
    {
        $BASE_URL = env('BPJS_BaseUrl');
        $SERVICE_NAME = env('BPJS_Pcare_Service');
        $feature = 'spesialis/sarana';
        $token = $this->token(); // ambil cons_id, secret_key, timestamp, headers

        try {
            $startTime = microtime(true);

            // Request ke BPJS
            $response = Http::withHeaders(array_merge(
                ['Content-Type' => 'application/json; charset=utf-8'],
                $token['headers']
            ))->get("{$BASE_URL}/{$SERVICE_NAME}/{$feature}");

            $body = json_decode($response->body(), true);
            $responseTime = microtime(true) - $startTime;

            // Jika error metadata
            if (($body['metaData']['code'] ?? 0) != 200 || empty($body['response'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => $body['metaData']['message'] ?? 'Permintaan BPJS gagal',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            // Dekripsi
            $data = $this->decryptBpjsResponse($body['response'], $token);

            if (! $data || empty($data['list'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Data tidak ditemukan',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            $transformed = array_map(fn ($p) => [
                'kode' => $p['kdSarana'],
                'nama' => $p['nmSarana'],
            ], $data['list']);

            return response()->json([
                'status' => 'success',
                'data' => $transformed,
                'response_time' => number_format($responseTime, 2),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'response_time' => number_format(microtime(true) - $startTime, 2),
            ], $e instanceof ConnectionException ? 502 : 500);
        }
    }

    public function get_khusus()
    {
        $BASE_URL = env('BPJS_BaseUrl');
        $SERVICE_NAME = env('BPJS_Pcare_Service');
        $feature = 'spesialis/khusus';
        $token = $this->token(); // ambil cons_id, secret_key, timestamp, headers

        try {
            $startTime = microtime(true);

            // Request ke BPJS
            $response = Http::withHeaders(array_merge(
                ['Content-Type' => 'application/json; charset=utf-8'],
                $token['headers']
            ))->get("{$BASE_URL}/{$SERVICE_NAME}/{$feature}");

            $body = json_decode($response->body(), true);
            $responseTime = microtime(true) - $startTime;

            // Jika error metadata
            if (($body['metaData']['code'] ?? 0) != 200 || empty($body['response'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => $body['metaData']['message'] ?? 'Permintaan BPJS gagal',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            // Dekripsi
            $data = $this->decryptBpjsResponse($body['response'], $token);

            if (! $data || empty($data['list'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Data tidak ditemukan',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            $transformed = array_map(fn ($p) => [
                'kode' => $p['kdSarana'],
                'nama' => $p['nmSarana'],
            ], $data['list']);

            return response()->json([
                'status' => 'success',
                'data' => $transformed,
                'response_time' => number_format($responseTime, 2),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'response_time' => number_format(microtime(true) - $startTime, 2),
            ], $e instanceof ConnectionException ? 502 : 500);
        }
    }

    public function get_faskes_rujukan_subspesialis($subspesialis, $sarana, $tgl)
    {
        $BASE_URL = env('BPJS_BaseUrl');
        $SERVICE_NAME = env('BPJS_Pcare_Service');
        $feature = 'spesialis/rujuk/subspesialis';
        $token = $this->token(); // ambil cons_id, secret_key, timestamp, headers

        try {
            $startTime = microtime(true);

            // Request ke BPJS
            $response = Http::withHeaders(array_merge(
                ['Content-Type' => 'application/json; charset=utf-8'],
                $token['headers']
            ))->get("{$BASE_URL}/{$SERVICE_NAME}/{$feature}/{$subspesialis}/sarana/{$sarana}/tglEstRujuk/{$tgl}");

            $body = json_decode($response->body(), true);
            $responseTime = microtime(true) - $startTime;

            // Jika error metadata
            if (($body['metaData']['code'] ?? 0) != 200 || empty($body['response'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => $body['metaData']['message'] ?? 'Permintaan BPJS gagal',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            // Dekripsi
            $data = $this->decryptBpjsResponse($body['response'], $token);

            if (! $data || empty($data['list'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Data tidak ditemukan',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            return response()->json([
                'status' => 'success',
                'data' => $data,
                'response_time' => number_format($responseTime, 2),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'response_time' => number_format(microtime(true) - $startTime, 2),
            ], $e instanceof ConnectionException ? 502 : 500);
        }
    }

    public function get_faskes_rujukan_khusus($khusus, $nokartu, $tgl)
    {
        $BASE_URL = env('BPJS_BaseUrl');
        $SERVICE_NAME = env('BPJS_Pcare_Service');
        $feature = 'spesialis/rujuk/khusus';
        $token = $this->token(); // ambil cons_id, secret_key, timestamp, headers

        try {
            $startTime = microtime(true);

            // Request ke BPJS
            $response = Http::withHeaders(array_merge(
                ['Content-Type' => 'application/json; charset=utf-8'],
                $token['headers']
            ))->get("{$BASE_URL}/{$SERVICE_NAME}/{$feature}/{$khusus}/noKartu/{$nokartu}/tglEstRujuk/{$tgl}");

            $body = json_decode($response->body(), true);
            $responseTime = microtime(true) - $startTime;

            // Jika error metadata
            if (($body['metaData']['code'] ?? 0) != 200 || empty($body['response'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => $body['metaData']['message'] ?? 'Permintaan BPJS gagal',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            // Dekripsi
            $data = $this->decryptBpjsResponse($body['response'], $token);

            if (! $data || empty($data['list'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Data tidak ditemukan',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            return response()->json([
                'status' => 'success',
                'data' => $data,
                'response_time' => number_format($responseTime, 2),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'response_time' => number_format(microtime(true) - $startTime, 2),
            ], $e instanceof ConnectionException ? 502 : 500);
        }
    }

    public function get_faskes_rujukan_khusus_subspesialis($khusus, $subspesialis, $nokartu, $tgl)
    {
        $BASE_URL = env('BPJS_BaseUrl');
        $SERVICE_NAME = env('BPJS_Pcare_Service');
        $feature = 'spesialis/rujuk/khusus';
        $token = $this->token(); // ambil cons_id, secret_key, timestamp, headers

        try {
            $startTime = microtime(true);

            // Request ke BPJS
            $response = Http::withHeaders(array_merge(
                ['Content-Type' => 'application/json; charset=utf-8'],
                $token['headers']
            ))->get("{$BASE_URL}/{$SERVICE_NAME}/{$feature}/{$khusus}/subspesialis/{$subspesialis}/noKartu/{$nokartu}/tglEstRujuk/{$tgl}");

            $body = json_decode($response->body(), true);
            $responseTime = microtime(true) - $startTime;

            // Jika error metadata
            if (($body['metaData']['code'] ?? 0) != 200 || empty($body['response'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => $body['metaData']['message'] ?? 'Permintaan BPJS gagal',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            // Dekripsi
            $data = $this->decryptBpjsResponse($body['response'], $token);

            if (! $data || empty($data['list'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Data tidak ditemukan',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            return response()->json([
                'status' => 'success',
                'data' => $data,
                'response_time' => number_format($responseTime, 2),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'response_time' => number_format(microtime(true) - $startTime, 2),
            ], $e instanceof ConnectionException ? 502 : 500);
        }
    }

    /**
     * Status Pulang
     */
    public function get_status_pulang($boolean)
    {
        $BASE_URL = env('BPJS_BaseUrl');
        $SERVICE_NAME = env('BPJS_Pcare_Service');
        $feature = 'statuspulang/rawatInap';
        $token = $this->token(); // ambil cons_id, secret_key, timestamp, headers

        try {
            $startTime = microtime(true);

            // Request ke BPJS
            $response = Http::withHeaders(array_merge(
                ['Content-Type' => 'application/json; charset=utf-8'],
                $token['headers']
            ))->get("{$BASE_URL}/{$SERVICE_NAME}/{$feature}/{$boolean}");

            $body = json_decode($response->body(), true);
            $responseTime = microtime(true) - $startTime;

            // Jika error metadata
            if (($body['metaData']['code'] ?? 0) != 200 || empty($body['response'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => $body['metaData']['message'] ?? 'Permintaan BPJS gagal',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            // Dekripsi
            $data = $this->decryptBpjsResponse($body['response'], $token);

            if (! $data || empty($data['list'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Data tidak ditemukan',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            // Transformasi hasil
            $transformed = array_map(fn ($p) => [
                'kode' => $p['kdStatusPulang'],
                'nama' => $p['nmStatusPulang'],
            ], $data['list']);

            return response()->json([
                'status' => 'success',
                'data' => $transformed,
                'response_time' => number_format($responseTime, 2),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'response_time' => number_format(microtime(true) - $startTime, 2),
            ], $e instanceof ConnectionException ? 502 : 500);
        }
    }

    /**
     * tindakan
     */
    public function get_tindakan_kunjungan($nokunjung)
    {
        $BASE_URL = env('BPJS_BaseUrl');
        $SERVICE_NAME = env('BPJS_Pcare_Service');
        $feature = 'tindakan/kunjungan';
        $token = $this->token(); // ambil cons_id, secret_key, timestamp, headers

        try {
            $startTime = microtime(true);

            // Request ke BPJS
            $response = Http::withHeaders(array_merge(
                ['Content-Type' => 'application/json; charset=utf-8'],
                $token['headers']
            ))->get("{$BASE_URL}/{$SERVICE_NAME}/{$feature}/{$nokunjung}");

            $body = json_decode($response->body(), true);
            $responseTime = microtime(true) - $startTime;

            // Jika error metadata
            if (($body['metaData']['code'] ?? 0) != 200 || empty($body['response'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => $body['metaData']['message'] ?? 'Permintaan BPJS gagal',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            // Dekripsi
            $data = $this->decryptBpjsResponse($body['response'], $token);

            if (! $data || empty($data['list'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Data tidak ditemukan',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            return response()->json([
                'status' => 'success',
                'data' => $data,
                'response_time' => number_format($responseTime, 2),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'response_time' => number_format(microtime(true) - $startTime, 2),
            ], $e instanceof ConnectionException ? 502 : 500);
        }
    }

    public function get_tindakan($kodejalan)
    {
        $BASE_URL = env('BPJS_BaseUrl');
        $SERVICE_NAME = env('BPJS_Pcare_Service');
        $feature = 'tindakan/kdTkp';
        $token = $this->token(); // ambil cons_id, secret_key, timestamp, headers

        try {
            $startTime = microtime(true);

            // Request ke BPJS
            $response = Http::withHeaders(array_merge(
                ['Content-Type' => 'application/json; charset=utf-8'],
                $token['headers']
            ))->get("{$BASE_URL}/{$SERVICE_NAME}/{$feature}/{$kodejalan}/0/100");

            $body = json_decode($response->body(), true);
            $responseTime = microtime(true) - $startTime;

            // Jika error metadata
            if (($body['metaData']['code'] ?? 0) != 200 || empty($body['response'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => $body['metaData']['message'] ?? 'Permintaan BPJS gagal',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            // Dekripsi
            $data = $this->decryptBpjsResponse($body['response'], $token);

            if (! $data || empty($data['list'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Data tidak ditemukan',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            return response()->json([
                'status' => 'success',
                'data' => $data,
                'response_time' => number_format($responseTime, 2),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'response_time' => number_format(microtime(true) - $startTime, 2),
            ], $e instanceof ConnectionException ? 502 : 500);
        }
    }

    public function add_tindakan($data)
    {
        $BASE_URL = env('BPJS_BaseUrl');
        $SERVICE_NAME = env('BPJS_Pcare_Service');
        $feature = 'tindakan';
        $token = $this->token(); // ambil cons_id, secret_key, timestamp, headers

        try {
            $startTime = microtime(true);

            // Request ke BPJS
            $response = Http::withHeaders(array_merge(
                ['Content-Type' => 'application/json; charset=utf-8'],
                $token['headers']
            ))->post("{$BASE_URL}/{$SERVICE_NAME}/{$feature}", $data);

            $body = json_decode($response->body(), true);
            $responseTime = microtime(true) - $startTime;

            // Jika error metadata
            if (($body['metaData']['code'] ?? 0) != 200 || empty($body['response'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => $body['metaData']['message'] ?? 'Permintaan BPJS gagal',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            // Dekripsi
            $data = $this->decryptBpjsResponse($body['response'], $token);

            if (! $data || empty($data['list'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Data tidak ditemukan',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            return response()->json([
                'status' => 'success',
                'data' => $data,
                'response_time' => number_format($responseTime, 2),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'response_time' => number_format(microtime(true) - $startTime, 2),
            ], $e instanceof ConnectionException ? 502 : 500);
        }
    }

    public function update_tindakan($data)
    {
        $BASE_URL = env('BPJS_BaseUrl');
        $SERVICE_NAME = env('BPJS_Pcare_Service');
        $feature = 'tindakan';
        $token = $this->token(); // ambil cons_id, secret_key, timestamp, headers

        try {
            $startTime = microtime(true);

            // Request ke BPJS
            $response = Http::withHeaders(array_merge(
                ['Content-Type' => 'application/json; charset=utf-8'],
                $token['headers']
            ))->put("{$BASE_URL}/{$SERVICE_NAME}/{$feature}", $data);

            $body = json_decode($response->body(), true);
            $responseTime = microtime(true) - $startTime;

            // Jika error metadata
            if (($body['metaData']['code'] ?? 0) != 200 || empty($body['response'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => $body['metaData']['message'] ?? 'Permintaan BPJS gagal',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            // Dekripsi
            $data = $this->decryptBpjsResponse($body['response'], $token);

            if (! $data || empty($data['list'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Data tidak ditemukan',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            return response()->json([
                'status' => 'success',
                'data' => $data,
                'response_time' => number_format($responseTime, 2),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'response_time' => number_format(microtime(true) - $startTime, 2),
            ], $e instanceof ConnectionException ? 502 : 500);
        }
    }

    public function delete_tindakan($kodejalan, $noKunjungan)
    {
        $BASE_URL = env('BPJS_BaseUrl');
        $SERVICE_NAME = env('BPJS_Pcare_Service');
        $feature = 'tindakan';
        $token = $this->token(); // ambil cons_id, secret_key, timestamp, headers

        try {
            $startTime = microtime(true);

            // Request ke BPJS
            $response = Http::withHeaders(array_merge(
                ['Content-Type' => 'application/json; charset=utf-8'],
                $token['headers']
            ))->delete("{$BASE_URL}/{$SERVICE_NAME}/{$feature}/{$kodejalan}/kunjungan/{$noKunjungan}");

            $body = json_decode($response->body(), true);
            $responseTime = microtime(true) - $startTime;

            // Jika error metadata
            if (($body['metaData']['code'] ?? 0) != 200 || empty($body['response'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => $body['metaData']['message'] ?? 'Permintaan BPJS gagal',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            // Dekripsi
            $data = $this->decryptBpjsResponse($body['response'], $token);

            if (! $data || empty($data['list'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Data tidak ditemukan',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            return response()->json([
                'status' => 'success',
                'data' => $data,
                'response_time' => number_format($responseTime, 2),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'response_time' => number_format(microtime(true) - $startTime, 2),
            ], $e instanceof ConnectionException ? 502 : 500);
        }
    }

    /**
     * Alergi
     */
    public function get_alergi($kode)
    {
        $BASE_URL = env('BPJS_BaseUrl');
        $SERVICE_NAME = env('BPJS_Pcare_Service');
        $feature = 'alergi/jenis';
        $token = $this->token(); // ambil cons_id, secret_key, timestamp, headers

        try {
            $startTime = microtime(true);

            // Request ke BPJS
            $response = Http::withHeaders(array_merge(
                ['Content-Type' => 'application/json; charset=utf-8'],
                $token['headers']
            ))->get("{$BASE_URL}/{$SERVICE_NAME}/{$feature}/{$kode}");

            $body = json_decode($response->body(), true);
            $responseTime = microtime(true) - $startTime;

            // Jika error metadata
            if (($body['metaData']['code'] ?? 0) != 200 || empty($body['response'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => $body['metaData']['message'] ?? 'Permintaan BPJS gagal',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            // Dekripsi
            $data = $this->decryptBpjsResponse($body['response'], $token);

            if (! $data || empty($data['list'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Data tidak ditemukan',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            // Transformasi hasil
            $jenisMapping = [
                '01' => 'Makanan',
                '02' => 'Udara',
                '03' => 'Obat',
            ];

            $transformed = array_map(fn ($p) => [
                'kode' => $p['kdAlergi'],
                'nama' => $p['nmAlergi'],
                'jenis' => $jenisMapping[$kode] ?? 'Lainnya',
            ], $data['list']);

            return response()->json([
                'status' => 'success',
                'data' => $transformed,
                'response_time' => number_format($responseTime, 2),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'response_time' => number_format(microtime(true) - $startTime, 2),
            ], $e instanceof ConnectionException ? 502 : 500);
        }
    }

    /**
     * prognosa
     */
    public function get_prognosa()
    {
        $BASE_URL = env('BPJS_BaseUrl');
        $SERVICE_NAME = env('BPJS_Pcare_Service');
        $feature = 'prognosa';
        $token = $this->token(); // ambil cons_id, secret_key, timestamp, headers

        try {
            $startTime = microtime(true);

            // Request ke BPJS
            $response = Http::withHeaders(array_merge(
                ['Content-Type' => 'application/json; charset=utf-8'],
                $token['headers']
            ))->get("{$BASE_URL}/{$SERVICE_NAME}/{$feature}");

            $body = json_decode($response->body(), true);
            $responseTime = microtime(true) - $startTime;

            // Jika error metadata
            if (($body['metaData']['code'] ?? 0) != 200 || empty($body['response'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => $body['metaData']['message'] ?? 'Permintaan BPJS gagal',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            // Dekripsi
            $data = $this->decryptBpjsResponse($body['response'], $token);

            if (! $data || empty($data['list'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Data tidak ditemukan',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            $transformed = array_map(fn ($p) => [
                'kode' => $p['kdPrognosa'],
                'nama' => $p['nmPrognosa'],
            ], $data['list']);

            return response()->json([
                'status' => 'success',
                'data' => $transformed,
                'response_time' => number_format($responseTime, 2),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'response_time' => number_format(microtime(true) - $startTime, 2),
            ], $e instanceof ConnectionException ? 502 : 500);
        }
    }

    /**
     * Skirining
     */
    public function get_skirining($no_kartu)
    {
        $BASE_URL = env('BPJS_BaseUrl');
        $SERVICE_NAME = env('BPJS_Pcare_Service');
        $feature = 'skrinning/peserta';
        $token = $this->token(); // ambil cons_id, secret_key, timestamp, headers

        try {
            $startTime = microtime(true);

            // Request ke BPJS
            $response = Http::withHeaders(array_merge(
                ['Content-Type' => 'application/json; charset=utf-8'],
                $token['headers']
            ))->get("{$BASE_URL}/{$SERVICE_NAME}/{$feature}/{$no_kartu}/1/10");

            $body = json_decode($response->body(), true);
            $responseTime = microtime(true) - $startTime;

            // Jika error metadata
            if (($body['metaData']['code'] ?? 0) != 200 || empty($body['response'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => $body['metaData']['message'] ?? 'Permintaan BPJS gagal',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            // Dekripsi
            $data = $this->decryptBpjsResponse($body['response'], $token);

            if (! $data || empty($data['list'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Data tidak ditemukan',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            $transformed = array_map(fn ($p) => [
                'kode' => $p['kdPrognosa'],
                'nama' => $p['nmPrognosa'],
            ], $data['list']);

            return response()->json([
                'status' => 'success',
                'data' => $transformed,
                'response_time' => number_format($responseTime, 2),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'response_time' => number_format(microtime(true) - $startTime, 2),
            ], $e instanceof ConnectionException ? 502 : 500);
        }
    }

    public function get_rekap_skirining()
    {
        $BASE_URL = env('BPJS_BaseUrl');
        $SERVICE_NAME = env('BPJS_Pcare_Service');
        $feature = 'skrinning/rekap';
        $token = $this->token(); // ambil cons_id, secret_key, timestamp, headers

        try {
            $startTime = microtime(true);

            // Request ke BPJS
            $response = Http::withHeaders(array_merge(
                ['Content-Type' => 'application/json; charset=utf-8'],
                $token['headers']
            ))->get("{$BASE_URL}/{$SERVICE_NAME}/{$feature}");

            $body = json_decode($response->body(), true);
            $responseTime = microtime(true) - $startTime;

            // Jika error metadata
            if (($body['metaData']['code'] ?? 0) != 200 || empty($body['response'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => $body['metaData']['message'] ?? 'Permintaan BPJS gagal',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            // Dekripsi
            $data = $this->decryptBpjsResponse($body['response'], $token);

            if (! $data || empty($data['list'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Data tidak ditemukan',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            $transformed = array_map(fn ($p) => [
                'kode' => $p['kdPrognosa'],
                'nama' => $p['nmPrognosa'],
            ], $data['list']);

            return response()->json([
                'status' => 'success',
                'data' => $transformed,
                'response_time' => number_format($responseTime, 2),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'response_time' => number_format(microtime(true) - $startTime, 2),
            ], $e instanceof ConnectionException ? 502 : 500);
        }
    }

    public function get_skirining_prolanis_dm($no_kartu)
    {
        $BASE_URL = env('BPJS_BaseUrl');
        $SERVICE_NAME = env('BPJS_Pcare_Service');
        $feature = 'skrinning/prolanis/dm';
        $token = $this->token(); // ambil cons_id, secret_key, timestamp, headers

        try {
            $startTime = microtime(true);

            // Request ke BPJS
            $response = Http::withHeaders(array_merge(
                ['Content-Type' => 'application/json; charset=utf-8'],
                $token['headers']
            ))->get("{$BASE_URL}/{$SERVICE_NAME}/{$feature}/{$no_kartu}/1/10");

            $body = json_decode($response->body(), true);
            $responseTime = microtime(true) - $startTime;

            // Jika error metadata
            if (($body['metaData']['code'] ?? 0) != 200 || empty($body['response'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => $body['metaData']['message'] ?? 'Permintaan BPJS gagal',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            // Dekripsi
            $data = $this->decryptBpjsResponse($body['response'], $token);

            if (! $data || empty($data['list'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Data tidak ditemukan',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            $transformed = array_map(fn ($p) => [
                'kode' => $p['kdPrognosa'],
                'nama' => $p['nmPrognosa'],
            ], $data['list']);

            return response()->json([
                'status' => 'success',
                'data' => $transformed,
                'response_time' => number_format($responseTime, 2),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'response_time' => number_format(microtime(true) - $startTime, 2),
            ], $e instanceof ConnectionException ? 502 : 500);
        }
    }

    public function get_skirining_prolanis_ht($no_kartu)
    {
        $BASE_URL = env('BPJS_BaseUrl');
        $SERVICE_NAME = env('BPJS_Pcare_Service');
        $feature = 'skrinning/prolanis/ht';
        $token = $this->token(); // ambil cons_id, secret_key, timestamp, headers

        try {
            $startTime = microtime(true);

            // Request ke BPJS
            $response = Http::withHeaders(array_merge(
                ['Content-Type' => 'application/json; charset=utf-8'],
                $token['headers']
            ))->get("{$BASE_URL}/{$SERVICE_NAME}/{$feature}/{$no_kartu}/1/10");

            $body = json_decode($response->body(), true);
            $responseTime = microtime(true) - $startTime;

            // Jika error metadata
            if (($body['metaData']['code'] ?? 0) != 200 || empty($body['response'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => $body['metaData']['message'] ?? 'Permintaan BPJS gagal',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            // Dekripsi
            $data = $this->decryptBpjsResponse($body['response'], $token);

            if (! $data || empty($data['list'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Data tidak ditemukan',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            $transformed = array_map(fn ($p) => [
                'kode' => $p['kdPrognosa'],
                'nama' => $p['nmPrognosa'],
            ], $data['list']);

            return response()->json([
                'status' => 'success',
                'data' => $transformed,
                'response_time' => number_format($responseTime, 2),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'response_time' => number_format(microtime(true) - $startTime, 2),
            ], $e instanceof ConnectionException ? 502 : 500);
        }
    }
}
