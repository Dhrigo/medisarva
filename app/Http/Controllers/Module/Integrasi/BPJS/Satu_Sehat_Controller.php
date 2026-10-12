<?php

namespace App\Http\Controllers\Module\Integrasi\BPJS;

use App\Http\Controllers\Controller;
use App\Models\Settings\Set_Sehat;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class Satu_Sehat_Controller extends Controller
{
    /**
     * Endpoint diagnostic token Satu Sehat.
     *
     * Method ini hanya untuk route GET /api/get_token. Logika pengambilan token
     * tetap di get_token() yang melempar exception, supaya pemanggil internal
     * (yang bergantung pada exception itu) tidak ikut berubah.
     */
    public function tokenStatus(): JsonResponse
    {
        $startTime = microtime(true);

        try {
            $token = $this->get_token();

            return response()->json([
                'status' => 'success',
                'data' => [
                    'token_type' => $token['token_type'],
                    'expires_in' => $token['expires_in'],
                    'organization' => $token['organization'],
                ],
                'response_time' => number_format(microtime(true) - $startTime, 2),
            ]);
        } catch (ConnectionException $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'response_time' => number_format(microtime(true) - $startTime, 2),
            ], 502);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
                'response_time' => number_format(microtime(true) - $startTime, 2),
            ], 500);
        }
    }

    /**
     * Ambil token Satu Sehat dari konfigurasi database
     */
    public function get_token()
    {
        $configModel = Set_Sehat::first();

        if (! $configModel) {
            throw new \Exception('Konfigurasi Satu Sehat tidak ditemukan di database');
        }

        $baseUrl = env('SATUSEHAT_BASE_URL');
        $clientId = $configModel->client_id;
        $clientSecret = $configModel->client_secret;
        $organization = $configModel->org_id;

        if (! $clientId || ! $clientSecret) {
            throw new \Exception('Client ID/Secret Satu Sehat belum dikonfigurasi');
        }

        $response = Http::asForm()->post("{$baseUrl}/oauth2/v1/accesstoken?grant_type=client_credentials", [
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
        ]);

        if (! $response->successful()) {
            throw new ConnectionException('Gagal mengambil token Satu Sehat: '.($response->json('error_description') ?? $response->body()));
        }

        return [
            'access_token' => $response->json('access_token'),
            'expires_in' => $response->json('expires_in'),
            'token_type' => $response->json('token_type'),
            'organization' => $organization,

        ];
    }

    public function get_kfa_obat($type, $nama)
    {
        $baseUrl = env('SATUSEHAT_BASE_URL');
        $feature = "/kfa-v2/products/all?page=1&size=1000&product_type={$type}&keyword=";

        try {
            $startTime = microtime(true);

            // Validasi nama
            if (empty($nama)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Nama KFA tidak boleh kosong',
                    'response_time' => number_format(microtime(true) - $startTime, 2),
                ], 400);
            }

            // Ambil token
            $token = $this->get_token();
            if (! $token) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Unable to obtain access token',
                    'response_time' => number_format(microtime(true) - $startTime, 2),
                ], 502);
            }

            // Request ke API
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
                'Authorization' => 'Bearer '.$token['access_token'],
            ])->get(rtrim($baseUrl, '/').$feature.urlencode($nama));

            $body = $response->json();
            $responseTime = microtime(true) - $startTime;

            // Jika error atau kosong
            if (! $response->successful() || empty($body['items'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => $body['error_description'] ?? $body['metaData']['message'] ?? 'Permintaan KFA gagal',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            // Ambil item (handle jika ada struktur berbeda)
            $items = $body['items']['data'] ?? $body['items'] ?? [];

            if (empty($items)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Data KFA tidak ditemukan',
                    'response_time' => number_format($responseTime, 2),
                ], 404);
            }

            // Transform data
            $transformed = array_map(fn ($p) => [
                'kode' => $p['kfa_code'] ?? '',
                'nama' => $p['name'] ?? '',
                'nama_dagang' => $p['nama_dagang'] ?? '',
                'manufacturer' => $p['manufacturer'] ?? '',
            ], array_filter($items, fn ($p) => $p['active'] ?? false));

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

    public function get_peserta($nik)
    {
        $baseUrl = env('SATUSEHAT_BASE_URL');
        $feature = 'fhir-r4/v1/Patient?identifier=';

        try {
            $startTime = microtime(true);

            // Validasi input
            if (empty($nik)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'NIK tidak boleh kosong',
                    'response_time' => number_format(microtime(true) - $startTime, 2),
                ], 400);
            }

            // Ambil token
            $token = $this->get_token();
            if (! $token || empty($token['access_token'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Unable to obtain access token',
                    'response_time' => number_format(microtime(true) - $startTime, 2),
                ], 502);
            }

            // Request ke API
            $identifier = urlencode('https://fhir.kemkes.go.id/id/nik|'.$nik);
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
                'Authorization' => 'Bearer '.$token['access_token'],
            ])->get(rtrim($baseUrl, '/').'/'.$feature.$identifier);

            $body = $response->json();
            $responseTime = microtime(true) - $startTime;

            // Jika error atau tidak ada entry
            if (! $response->successful() || empty($body['entry'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => $body['issue'][0]['diagnostics'] ?? $body['error_description'] ?? 'Permintaan NIK gagal',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            // Ambil patientId dari entry
            $patientId = $body['entry'][0]['resource']['id'] ?? null;
            if (! $patientId && ! empty($body['entry']) && is_array($body['entry'])) {
                foreach ($body['entry'] as $entry) {
                    if (! empty($entry['resource']['id'])) {
                        $patientId = $entry['resource']['id'];
                        break;
                    }
                }
            }

            return response()->json([
                'status' => 'success',
                'data' => $patientId,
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

    public function get_practitioner($nik)
    {
        $baseUrl = env('SATUSEHAT_BASE_URL');
        $feature = 'fhir-r4/v1/Practitioner?identifier=';

        try {
            $startTime = microtime(true);

            // Validasi input
            if (empty($nik)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'NIK tidak boleh kosong',
                    'response_time' => number_format(microtime(true) - $startTime, 2),
                ], 400);
            }

            // Ambil token
            $token = $this->get_token();
            if (! $token || empty($token['access_token'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Unable to obtain access token',
                    'response_time' => number_format(microtime(true) - $startTime, 2),
                ], 502);
            }

            // Request ke API
            $identifier = urlencode('https://fhir.kemkes.go.id/id/nik|'.$nik);
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
                'Authorization' => 'Bearer '.$token['access_token'],
            ])->get(rtrim($baseUrl, '/').'/'.$feature.$identifier);

            $body = $response->json();
            $responseTime = microtime(true) - $startTime;

            // Jika error atau tidak ada entry
            if (! $response->successful() || empty($body['entry'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => $body['issue'][0]['diagnostics'] ?? $body['error_description'] ?? 'Permintaan NIK gagal',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            // Ambil patientId dari entry
            $patientId = $body['entry'][0]['resource']['id'] ?? null;
            if (! $patientId && ! empty($body['entry']) && is_array($body['entry'])) {
                foreach ($body['entry'] as $entry) {
                    if (! empty($entry['resource']['id'])) {
                        $patientId = $entry['resource']['id'];
                        break;
                    }
                }
            }

            return response()->json([
                'status' => 'success',
                'data' => $patientId,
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

    public function get_location()
    {
        $baseUrl = env('SATUSEHAT_BASE_URL');
        $feature = 'fhir-r4/v1/Location?organization=';

        try {
            $startTime = microtime(true);
            // Ambil token
            $token = $this->get_token();
            if (! $token || empty($token['access_token'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Unable to obtain access token',
                    'response_time' => number_format(microtime(true) - $startTime, 2),
                ], 502);
            }

            // Request ke API
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
                'Authorization' => 'Bearer '.$token['access_token'],
            ])->get(rtrim($baseUrl, '/').'/'.$feature.$token['organization']);

            $body = $response->json();
            $responseTime = microtime(true) - $startTime;

            // Jika error atau tidak ada entry
            if (! $response->successful() || empty($body['entry'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => $body['issue'][0]['diagnostics'] ?? $body['error_description'] ?? 'Permintaan NIK gagal',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            return response()->json([
                'status' => 'success',
                'data' => $body,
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

    public function get_peserta_nama($nama, $tanggal_lahir, $kelamin)
    {
        $baseUrl = env('SATUSEHAT_BASE_URL');
        $feature = 'fhir-r4/v1/Patient?name=';

        try {
            $startTime = microtime(true);

            // Validasi input
            if (empty($nama) || empty($tanggal_lahir)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Nama dan Tanggal Lahir tidak boleh kosong',
                    'response_time' => number_format(microtime(true) - $startTime, 2),
                ], 400);
            }

            // Ambil token
            $token = $this->get_token();
            if (! $token || empty($token['access_token'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Unable to obtain access token',
                    'response_time' => number_format(microtime(true) - $startTime, 2),
                ], 502);
            }

            // Request ke API
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
                'Authorization' => 'Bearer '.$token['access_token'],
            ])->get(rtrim($baseUrl, '/').'/'.$feature.$nama.'&birthdate='.$tanggal_lahir.'&gender='.$kelamin);

            $body = $response->json();
            $responseTime = microtime(true) - $startTime;

            // Jika error atau tidak ada entry
            if (! $response->successful() || empty($body['entry'])) {
                return response()->json([
                    'status' => 'error',
                    'message' => $body['issue'][0]['diagnostics'] ?? $body['error_description'] ?? 'Permintaan NIK gagal',
                    'response_time' => number_format($responseTime, 2),
                ], 400);
            }

            // Ambil patientId dari entry
            $patientId = [
                'id' => $body['entry'][0]['resource']['id'] ?? null,
                'nama' => $body['entry'][0]['resource']['identifier'][1]['value'] ?? null,
            ];
            if (! $patientId && ! empty($body['entry']) && is_array($body['entry'])) {
                foreach ($body['entry'] as $entry) {
                    if (! empty($entry['resource']['id'])) {
                        $patientId = $entry['resource']['id'];
                        break;
                    }
                }
            }

            return response()->json([
                'status' => 'success',
                'data' => $patientId,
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

    public function get_encounter(Request $request)
    {
        try {
            $startTime = microtime(true);

            // Validasi input
            $validated = $request->validate([
                'patient_id' => 'required|string',
                'patient_name' => 'required|string',
                'practitioner_id' => 'required|string',
                'practitioner_name' => 'required|string',
                'location_id' => 'required|string',
                'location_display' => 'required|string',
                'start_time' => 'required|date_format:Y-m-d\TH:i:sP',
            ]);

            return $this->post_encounter_data($validated);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], $e instanceof ConnectionException ? 502 : 500);
        }
    }

    public function post_encounter_data($data)
    {
        $baseUrl = env('SATUSEHAT_BASE_URL');
        $feature = 'fhir-r4/v1/Encounter';
        $startTime = microtime(true);

        // Ambil token
        $token = $this->get_token();
        if (! $token || empty($token['access_token'])) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unable to obtain access token',
                'response_time' => number_format(microtime(true) - $startTime, 2),
            ], 502);
        }

        // Siapkan body request
        $body = [
            'resourceType' => 'Encounter',
            'status' => 'arrived',
            'class' => [
                'system' => 'http://terminology.hl7.org/CodeSystem/v3-ActCode',
                'code' => 'AMB',
                'display' => 'ambulatory',
            ],
            'subject' => [
                'reference' => 'Patient/'.$data['patient_id'],
                'display' => $data['patient_name'],
            ],
            'participant' => [
                [
                    'type' => [
                        [
                            'coding' => [
                                [
                                    'system' => 'http://terminology.hl7.org/CodeSystem/v3-ParticipationType',
                                    'code' => 'ATND',
                                    'display' => 'attender',
                                ],
                            ],
                        ],
                    ],
                    'individual' => [
                        'reference' => 'Practitioner/'.$data['practitioner_id'],
                        'display' => $data['practitioner_name'],
                    ],
                ],
            ],
            'period' => [
                'start' => $data['start_time'],
            ],
            'location' => [
                [
                    'location' => [
                        'reference' => 'Location/'.$data['location_id'],
                        'display' => $data['location_display'],
                    ],
                ],
            ],
            'statusHistory' => [
                [
                    'status' => 'arrived',
                    'period' => [
                        'start' => $data['start_time'],
                    ],
                ],
            ],
            'serviceProvider' => [
                'reference' => 'Organization/'.$token['organization'],
            ],
            'identifier' => [
                [
                    'system' => 'http://sys-ids.kemkes.go.id/encounter/'.$token['organization'],
                    'value' => $data['patient_id'], // Menggunakan ID Pasien sebagai bagian dari identifier unik sementara
                ],
            ],
        ];

        // Request ke API
        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer '.$token['access_token'],
        ])->post(rtrim($baseUrl, '/').'/'.$feature, $body);

        $bodyResponse = $response->json();
        $responseTime = microtime(true) - $startTime;

        // Jika error atau tidak ada entry
        if (! $response->successful()) {
            return response()->json([
                'status' => 'error',
                'message' => $bodyResponse['issue'][0]['diagnostics'] ?? $bodyResponse['error_description'] ?? 'Gagal membuat Encounter',
                'response_time' => number_format($responseTime, 2),
            ], $response->status());
        }

        return response()->json([
            'status' => 'success',
            'data' => $bodyResponse,
            'response_time' => number_format($responseTime, 2),
        ]);
    }
}
