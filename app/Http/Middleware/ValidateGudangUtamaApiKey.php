<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ValidateGudangUtamaApiKey
{
    /**
     * Handle an incoming request untuk API Gudang Utama.
     * Middleware ini khusus untuk memverifikasi request dari/ke gudang utama.
     *
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {

        
        // Ambil API key dari environment
        $expectedApiKey = env('GUDANG_API_KEY', null);

        // Jika API key tidak diset di .env
        if (! $expectedApiKey) {
            Log::error('GUDANG_API_KEY belum diset di file .env', [
                'ip' => $request->ip(),
                'url' => $request->fullUrl(),
                'method' => $request->method(),
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Server configuration error',
                'message' => 'API key gudang utama belum dikonfigurasi',
            ], 500);
        }

        // Ambil API key dari request
        $providedApiKey = $this->extractApiKey($request);

        // Jika tidak ada API key yang diberikan
        if (!$providedApiKey) {

            
            return response()->json([
                'success' => false,
                'error' => 'Unauthorized',
                'message' => 'API key required untuk mengakses endpoint gudang utama',
            ], 401);
        }

        // Validasi API key menggunakan hash_equals untuk mencegah timing attacks
        if (!hash_equals($expectedApiKey, $providedApiKey)) {
            Log::error('API key gudang utama tidak valid', [
                'ip' => $request->ip(),
                'url' => $request->fullUrl(),
                'method' => $request->method(),
                'user_agent' => $request->userAgent(),
                'provided_key_length' => strlen($providedApiKey),
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Unauthorized',
                'message' => 'Invalid API key',
            ], 401);
        }
        

        
        // Tambahkan informasi ke request untuk digunakan di controller
        $request->merge([
            'api_verified' => true,
            'api_verified_at' => now(),
        ]);

        $response = $next($request);
        

        
        return $response;
    }

    /**
     * Extract API key dari request
     * Mendukung beberapa format:
     * 1. Authorization: Bearer {token}
     * 2. X-API-Key: {token}
     * 3. X-Gudang-API-Key: {token} (khusus untuk gudang utama)
     * 4. Query parameter: ?api_key={token} (tidak direkomendasikan untuk production)
     *
     * @return string|null
     */
    private function extractApiKey(Request $request)
    {
        // 1. Cek dari Authorization header (Bearer token) - Prioritas tertinggi
        $authHeader = $request->header('Authorization');
        if ($authHeader && preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
            return trim($matches[1]);
        }

        // 2. Cek dari X-Gudang-API-Key header (khusus untuk gudang utama)
        $gudangApiKeyHeader = $request->header('X-Gudang-API-Key');
        if ($gudangApiKeyHeader) {
            return trim($gudangApiKeyHeader);
        }

        // 3. Cek dari X-API-Key header (standar umum)
        $apiKeyHeader = $request->header('X-API-Key');
        if ($apiKeyHeader) {
            return trim($apiKeyHeader);
        }

        // 4. Cek dari query parameter (tidak direkomendasikan untuk production)
        // Hanya digunakan untuk testing/development
        if (app()->environment('local', 'development')) {
            $apiKeyQuery = $request->query('api_key');
            if ($apiKeyQuery) {

                return trim($apiKeyQuery);
            }
        }

        return null;
    }
}
