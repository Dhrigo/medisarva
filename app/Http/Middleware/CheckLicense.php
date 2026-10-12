<?php

namespace App\Http\Middleware;

use App\Services\LicenseService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CheckLicense
{
    /**
     * Handle an incoming request.
     *
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        // Skip check untuk route tertentu
        $excludedRoutes = [
            'login',
            'logout',
            'password.*',
            'api/license/*',
        ];

        foreach ($excludedRoutes as $pattern) {
            if ($request->is($pattern)) {
                return $next($request);
            }
        }

        // Cek license
        $licenseCheck = LicenseService::checkLicense();

        // Jika license tidak valid
        if (! $licenseCheck['valid']) {
            $user = Auth::user();

            // Jika user bisa renew (admin/manajemen), redirect ke halaman license
            if ($user && LicenseService::canRenewLicense($user)) {
                // Simpan info license di session untuk ditampilkan di frontend
                session([
                    'license_invalid' => true,
                    'license_status' => $licenseCheck['status'],
                    'license_message' => $licenseCheck['message'],
                    'license_data' => $licenseCheck['license_data'] ?? null,
                ]);

                // Jika request adalah API, return JSON
                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'license_invalid' => true,
                        'message' => $licenseCheck['message'],
                        'status' => $licenseCheck['status'],
                        'can_renew' => true,
                    ], 403);
                }

                // Jika bukan di halaman license, redirect
                if (! $request->is('license-renewal')) {
                    return redirect()->route('license.renewal');
                }
            } else {
                // User biasa tidak bisa akses, logout
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                if ($request->expectsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'License tidak valid. Silakan hubungi administrator.',
                    ], 403);
                }

                return redirect()->route('login')
                    ->with('error', 'License tidak valid. Silakan hubungi administrator.');
            }
        }

        // Jika ada warning (license akan expired), simpan di session
        if (isset($licenseCheck['warning']) && $licenseCheck['warning']) {
            session(['license_warning' => $licenseCheck['message']]);
        }

        return $next($request);
    }
}
