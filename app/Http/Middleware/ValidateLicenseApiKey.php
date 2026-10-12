<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ValidateLicenseApiKey
{
    /**
     * Handle an incoming request.
     *
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        // Ambil API key dari header
        $apiKey = $request->header('X-API-Key');

        // Ambil API key yang valid dari environment
        $validApiKey = env('LICENSE_API');

        // Validasi API key
        if (! $apiKey) {
            Log::warning('License API request without API key', [
                'ip' => $request->ip(),
                'url' => $request->fullUrl(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'API key tidak ditemukan',
            ], 401);
        }

        if ($apiKey !== $validApiKey) {
            Log::warning('License API request with invalid API key', [
                'ip' => $request->ip(),
                'url' => $request->fullUrl(),
                'provided_key' => substr($apiKey, 0, 5).'***', // Log sebagian untuk keamanan
            ]);

            return response()->json([
                'success' => false,
                'message' => 'API key tidak valid',
            ], 403);
        }

        // Log successful authentication
        Log::info('License API authenticated', [
            'ip' => $request->ip(),
            'url' => $request->fullUrl(),
        ]);

        return $next($request);
    }
}
