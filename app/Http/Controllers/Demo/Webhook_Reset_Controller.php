<?php

namespace App\Http\Controllers\Demo;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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

        // Proxy NAT/hosting sering membatasi 60 detik per permintaan; reset
        // penuh (seed + katalog 116k) bisa lebih. Jalankan proses di latar,
        // balas cepat — tanpa mengunci reviewer di menit-menit dugaan reset.
        // PHP_BINARY di bawah FPM menunjuk php-fpm, bukan CLI — pakai jalur
        // CLI yang deterministik bila ada.
        $php = is_executable('/usr/bin/php') ? '/usr/bin/php' : PHP_BINARY;
        $artisan = base_path('artisan');
        $log = storage_path('logs/demo-reset.log');
        // Rotasi sederhana: tiap run baru mulai dari log kosong agar berkas
        // tak tumbuh tanpa batas (satu reset ≈ 40 KB).
        @file_put_contents($log, '');
        $cmd = sprintf(
            'nohup %s %s demo:reset --force >> %s 2>&1 & echo $!',
            escapeshellarg($php),
            escapeshellarg($artisan),
            escapeshellarg($log),
        );
        shell_exec($cmd);

        return response()->json([
            'pesan' => 'Reset demo diperintahkan — berjalan di latar belakang.',
            'mulai' => $mulai->toIso8601String(),
        ], 202);
    }
}
