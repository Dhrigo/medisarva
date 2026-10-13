<?php

namespace App\Http\Controllers\Demo;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

/**
 * Pemicu reset demo lewat HTTP.
 *
 * Dibuat ramah panel croning sederhana (mis. InfinityFree yang hanya mampu
 * kirim GET tanpa header custom): token boleh lewat header X-Demo-Token ATA
 * parameter kueri "token". Keduanya tetap tervalidasi hash_equals dan hanya
 * berlaku bila saklar demo menyala.
 */
final class Webhook_Reset_Controller extends Controller
{
    public function reset(Request $request): JsonResponse
    {
        $tokenDikonfigurasi = (string) config('app.demo_reset_token');
        $tokenTerima = (string) ($request->header('X-Demo-Token', $request->query('token', '')));

        if ($tokenDikonfigurasi === '' || $tokenTerima === '' || ! hash_equals($tokenDikonfigurasi, $tokenTerima)) {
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
