<?php

namespace App\Http\Controllers\Demo;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

/**
 * Pemicu reset demo lewat HTTP.
 *
 * Bergantung server demo yang dapat dipanggil dari luar (mis. pipeline
 * GitLab terjadwal), melepas kewajiban SSH: cukup POST ber-header token.
 */
final class Webhook_Reset_Controller extends Controller
{
    public function reset(Request $request): JsonResponse
    {
        $tokenDikonfigurasi = (string) config('app.demo_reset_token');
        $tokenTerima = (string) $request->header('X-Demo-Token', '');

        if ($tokenDikonfigurasi === '' || ! hash_equals($tokenDikonfigurasi, $tokenTerima)) {
            return response()->json(['pesan' => 'Tolak: token demo salah atau belum diset.'], 403);
        }

        if (! config('app.demo')) {
            return response()->json(['pesan' => 'Tolak: saklar demo (APP_DEMO) tidak aktif.'], 403);
        }

        $mulai = now();
        $kode = (int) Artisan::call('demo:reset', ['--force' => true]);

        return response()->json([
            'pesan' => 'Demo direset.',
            'mulai' => $mulai->toIso8601String(),
            'selesai' => now()->toIso8601String(),
            'kode_keluar' => $kode,
        ]);

    }
}
