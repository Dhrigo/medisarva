<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\Settings\License;
use App\Models\Settings\Web_Setting;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class LicenseController extends Controller
{
    /**
     * Display license information for settings page
     */
    public function show()
    {
        try {
            $license = License::first();

            if (! $license) {
                // Jika belum ada data license, buat data kosong
                $license = License::create([
                    'license_key' => '',
                    'license_type' => '',
                    'product_id' => '',
                    'start_date' => null,
                    'end_date' => null,
                    'status' => 'inactive',
                ]);
            }

            // Format tanggal untuk display
            $data = [
                'license_key' => $license->license_key ?? '',
                'license_type' => $license->license_type ?? '',
                'start_date' => $license->start_date ? Carbon::parse($license->start_date)->format('d-m-Y') : '',
                'end_date' => $license->end_date ? Carbon::parse($license->end_date)->format('d-m-Y') : '',
                'status' => ucfirst($license->status ?? 'inactive'),
            ];

            return response()->json([
                'success' => true,
                'data' => $data,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil data license: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update license key and validate
     */
    public function update(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'license_key' => 'required|string|min:10',
            ], [
                'license_key.required' => 'License key wajib diisi',
                'license_key.min' => 'License key minimal 10 karakter',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => $validator->errors()->first(),
                ], 422);
            }

            $license = License::first();

            if (! $license) {
                $license = new License;
            }

            // Validasi license key dengan API eksternal
            $validationResult = $this->validateLicenseKey($request->license_key);

            if (! $validationResult['valid']) {
                // Jika tidak valid, jangan simpan ke database
                return response()->json([
                    'success' => false,
                    'message' => $validationResult['message'],
                    'data' => [
                        'license_key' => $request->license_key,
                        'license_type' => '',
                        'product_id' => '',
                        'start_date' => '',
                        'end_date' => '',
                        'status' => 'inactive',
                    ],
                ]);
            }

            // Jika valid, simpan data dari response API
            $licenseData = $validationResult['data'];

            $license->license_key = $request->license_key;
            $license->status = $licenseData['status'] ?? 'active';
            $license->license_type = $licenseData['license_type'] ?? '';
            $license->product_id = $licenseData['product_id'] ?? '';

            // Parse end_date dari response API (format: YYYY-MM-DD)
            if (isset($licenseData['end_date'])) {
                try {
                    $license->end_date = Carbon::parse($licenseData['end_date']);
                } catch (\Exception $e) {
                    Log::warning('Failed to parse end_date: '.$e->getMessage());
                    $license->end_date = null;
                }
            }

            // Set start_date ke sekarang jika belum ada
            if (! $license->start_date) {
                $license->start_date = now();
            }

            $license->save();

            return response()->json([
                'success' => true,
                'message' => 'License key berhasil divalidasi dan diaktifkan',
                'data' => [
                    'license_key' => $license->license_key,
                    'license_type' => $license->license_type ?? '',
                    'product_id' => $license->product_id ?? '',
                    'start_date' => $license->start_date ? Carbon::parse($license->start_date)->format('d-m-Y') : '',
                    'end_date' => $license->end_date ? Carbon::parse($license->end_date)->format('d-m-Y') : '',
                    'status' => ucfirst($license->status),
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat memvalidasi license: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update license from server (called by license server)
     * Endpoint untuk server license mengupdate data license di client
     */
    public function updateFromServer(Request $request)
    {
        try {
            // Validasi input
            $validator = Validator::make($request->all(), [
                'license_key' => 'required|string',
                'client_code' => 'required|string',
                'status' => 'required|string|in:active,expired,inactive,suspended',
                'license_type' => 'nullable|string',
                'product_id' => 'nullable|string',
                'end_date' => 'nullable|date',
            ], [
                'license_key.required' => 'License key wajib diisi',
                'client_code.required' => 'Client code wajib diisi',
                'status.required' => 'Status wajib diisi',
                'status.in' => 'Status tidak valid',
                'end_date.date' => 'Format end date tidak valid',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => $validator->errors()->first(),
                    'errors' => $validator->errors(),
                ], 422);
            }

            // Verifikasi client_code sesuai dengan klinik ini
            $webSetting = Web_Setting::first();

            if (! $webSetting || $webSetting->kode_klinik !== $request->client_code) {
                Log::warning('License update attempt with invalid client_code', [
                    'provided' => $request->client_code,
                    'expected' => $webSetting->kode_klinik ?? 'not set',
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Client code tidak sesuai',
                ], 403);
            }

            // Cari atau buat license record
            $license = License::first();

            if (! $license) {
                $license = new License;
            }

            // Update data license
            $license->license_key = $request->license_key;
            $license->status = $request->status;
            $license->license_type = $request->license_type ?? $license->license_type;
            $license->product_id = $request->product_id ?? $license->product_id;

            // Update end_date jika ada
            if ($request->has('end_date') && $request->end_date) {
                try {
                    $license->end_date = Carbon::parse($request->end_date);
                } catch (\Exception $e) {
                    Log::warning('Failed to parse end_date from server: '.$e->getMessage());
                }
            }

            // Set start_date jika belum ada dan status active
            if (! $license->start_date && $request->status === 'active') {
                $license->start_date = now();
            }

            $license->save();

            Log::info('License updated from server', [
                'license_key' => $license->license_key,
                'status' => $license->status,
                'product_id' => $license->product_id,
                'client_code' => $request->client_code,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'License berhasil diupdate',
                'data' => [
                    'license_key' => $license->license_key,
                    'status' => $license->status,
                    'license_type' => $license->license_type,
                    'product_id' => $license->product_id,
                    'start_date' => $license->start_date ? ($license->start_date instanceof \Carbon\Carbon ? $license->start_date->format('Y-m-d') : $license->start_date) : null,
                    'end_date' => $license->end_date ? ($license->end_date instanceof \Carbon\Carbon ? $license->end_date->format('Y-m-d') : $license->end_date) : null,
                ],
            ]);

        } catch (\Exception $e) {
            Log::error('Error updating license from server: '.$e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengupdate license: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Validate license key with external API
     */
    private function validateLicenseKey($licenseKey)
    {
        try {
            // Ambil konfigurasi dari environment
            $licenseServer = env('LICENSE_SERVER');
            $apiKey = env('LICENSE_API');

            if (! $licenseServer || ! $apiKey) {
                Log::error('License server configuration not found in .env');

                return [
                    'valid' => false,
                    'message' => 'Konfigurasi server license tidak ditemukan',
                ];
            }

            // Ambil data client dari web_settings
            $webSetting = Web_Setting::first();

            if (! $webSetting) {
                Log::error('Web settings not found');

                return [
                    'valid' => false,
                    'message' => 'Data klinik tidak ditemukan',
                ];
            }

            // Siapkan data untuk dikirim ke API
            $payload = [
                'license_key' => $licenseKey,
                'client_name' => $webSetting->nama ?? '',
                'client_code' => $webSetting->kode_klinik ?? '',
            ];

            // Panggil API license server
            $response = Http::timeout(10)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'X-API-Key' => $apiKey,
                ])
                ->post($licenseServer.'/api/license/check', $payload);

            // Cek response
            if ($response->successful()) {
                $data = $response->json();

                if (isset($data['success']) && $data['success'] && isset($data['license_key_valid']) && $data['license_key_valid']) {
                    return [
                        'valid' => true,
                        'data' => $data['license_data'] ?? [],
                        'message' => 'License key valid',
                    ];
                } else {
                    return [
                        'valid' => false,
                        'message' => $data['message'] ?? 'License key tidak valid',
                    ];
                }
            } else {
                Log::error('License API error', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return [
                    'valid' => false,
                    'message' => 'Gagal menghubungi server license',
                ];
            }

        } catch (\Exception $e) {
            Log::error('License validation exception: '.$e->getMessage());

            return [
                'valid' => false,
                'message' => 'Terjadi kesalahan saat validasi: '.$e->getMessage(),
            ];
        }
    }
}
