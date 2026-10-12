<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LicenseRenewalController extends Controller
{
    /**
     * Show license renewal page
     */
    public function index(Request $request): Response|RedirectResponse
    {
        // Cek apakah ada session flag untuk license renewal
        if (! session('can_renew_license')) {
            // Jika tidak ada flag, redirect ke login
            return Inertia::location(route('login'));
        }

        // Ambil data dari session
        $licenseStatus = session('license_status', 'unknown');
        $licenseMessage = session('license_message', 'License tidak valid');
        $licenseData = session('license_data', null);

        return Inertia::render('license/renewal', [
            'license_status' => $licenseStatus,
            'license_message' => $licenseMessage,
            'license_data' => $licenseData,
            'can_renew' => true,
        ]);
    }

    /**
     * Clear license session and redirect to login
     */
    public function continue(Request $request)
    {
        // Clear license session flags
        $request->session()->forget([
            'license_invalid',
            'license_status',
            'license_message',
            'license_data',
            'can_renew_license',
            'attempted_user_id',
        ]);

        return redirect()->route('login');
    }
}
