<?php

namespace App\Console\Commands;

use App\Models\Settings\License;
use App\Models\Settings\Web_Setting;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CheckLicenseKey extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'license:check';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check license key validity with license server';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        try {
            // Log untuk memastikan penjadwalan berjalan setiap 5 menit
            Log::info('License check command executed at: '.now()->toDateTimeString());

            $this->info('Starting license key validation...');

            // Get current license
            $license = License::first();

            if (! $license || empty($license->license_key)) {
                $this->warn('No license key found in database');
                Log::warning('License check failed: No license key found');

                return 1;
            }

            $this->info('Checking license key: '.substr($license->license_key, 0, 10).'...');

            // Validate license key
            $validationResult = $this->validateLicenseKey($license->license_key);

            if ($validationResult['valid']) {
                // Update license data if validation successful
                $licenseData = $validationResult['data'];

                $license->status = $licenseData['status'] ?? 'active';
                $license->license_type = $licenseData['license_type'] ?? $license->license_type;

                // Update end_date if provided
                if (isset($licenseData['end_date'])) {
                    try {
                        $license->end_date = Carbon::parse($licenseData['end_date']);
                    } catch (\Exception $e) {
                        Log::warning('Failed to parse end_date during scheduled check: '.$e->getMessage());
                    }
                }

                $license->save();

                $this->info('License validation successful: '.$validationResult['message']);
                Log::info('Scheduled license check completed successfully', [
                    'license_key' => substr($license->license_key, 0, 10).'...',
                    'status' => $license->status,
                    'end_date' => $license->end_date ? $license->end_date->format('Y-m-d') : null,
                ]);

                return 0;

            } else {
                // License validation failed
                $this->error('License validation failed: '.$validationResult['message']);

                // Update status to inactive if validation failed
                $license->status = 'inactive';
                $license->save();

                Log::error('Scheduled license check failed', [
                    'license_key' => substr($license->license_key, 0, 10).'...',
                    'error' => $validationResult['message'],
                ]);

                return 1;
            }

        } catch (\Exception $e) {
            $this->error('Error during license check: '.$e->getMessage());

            Log::error('Scheduled license check exception', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'executed_at' => now()->toDateTimeString(),
            ]);

            return 1;
        }
    }

    /**
     * Validate license key with external API
     * (Copied from LicenseController)
     */
    private function validateLicenseKey($licenseKey)
    {
        try {
            // Get configuration from environment
            $licenseServer = env('LICENSE_SERVER');
            $apiKey = env('LICENSE_API');

            if (! $licenseServer || ! $apiKey) {
                Log::error('License server configuration not found in .env');

                return [
                    'valid' => false,
                    'message' => 'Konfigurasi server license tidak ditemukan',
                ];
            }

            // Get client data from web_settings
            $webSetting = Web_Setting::first();

            if (! $webSetting) {
                Log::error('Web settings not found');

                return [
                    'valid' => false,
                    'message' => 'Data klinik tidak ditemukan',
                ];
            }

            // Prepare data to send to API
            $payload = [
                'license_key' => $licenseKey,
                'client_name' => $webSetting->nama ?? '',
                'client_code' => $webSetting->kode_klinik ?? '',
            ];

            // Call license server API
            $response = Http::timeout(10)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'X-API-Key' => $apiKey,
                ])
                ->post($licenseServer.'/api/license/check', $payload);

            // Check response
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
                Log::error('License API error during scheduled check', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return [
                    'valid' => false,
                    'message' => 'Gagal menghubungi server license',
                ];
            }

        } catch (\Exception $e) {
            Log::error('License validation exception during scheduled check: '.$e->getMessage());

            return [
                'valid' => false,
                'message' => 'Terjadi kesalahan saat validasi: '.$e->getMessage(),
            ];
        }
    }
}
