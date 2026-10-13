<?php

namespace App\Services\Bridging;

use App\Models\Bridging\KunciToken;
use Illuminate\Support\Facades\Http;

/**
 * Token Satu Sehat (Kemkes/IHS).
 *
 * SIMGOS menghardcode expires_in '1h' meski respons menandai nilai sebenarnya,
 * sehingga token yang kedaluwarsa lebih awal membuat antrean menunggu. Apps
 * Klinik menyimpan kedaluwarsa dari respons dan memakai ulang token selama
 * masih berlaku.
 */
final class PengelolaTokenSatuSehat
{
    /**
     * Ambil token aktif atau jalankan pembaharuan bila sudah mendekati akhir.
     */
    public function token(): string
    {
        $kunci = KunciToken::where('sistem', 'satusehat')->first();

        if ($kunci !== null && $kunci->masihBerlaku()) {
            return (string) $kunci->access_token;
        }

        return $this->terbaru();
    }

    /**
     * Jalankan OAuth client_credentials lalu simpan kedaluwarsa nyata.
     */
    public function terbaru(): string
    {
        $url = (string) config('services.satu_sehat.auth_url', '');
        $clientId = (string) config('services.satu_sehat.client_id', '');
        $clientSecret = (string) config('services.satu_sehat.client_secret', '');

        if ($url === '' || $clientId === '' || $clientSecret === '') {
            throw new \RuntimeException(
                'Konfigurasi Satu Sehat belum lengkap. Isi satu_sehat.auth_url, client_id, dan client_secret.'
            );
        }

        // Gateway Apigee Satu Sehat menuntut grant_type pada QUERY STRING,
        // bukan di badan permintaan — di badan ia membalas 401 walau kredensial
        // benar (laporan serapan 14 Okt dengan kredensial riil sandbox).
        $respons = Http::asForm()->post(
            $url.(str_contains($url, '?') ? '&' : '?').'grant_type=client_credentials',
            [
                'client_id' => $clientId,
                'client_secret' => $clientSecret,
            ],
        );

        if (! $respons->successful()) {
            throw new \RuntimeException('Pengambilan token Satu Sehat gagal: HTTP '.$respons->status());
        }

        $isi = $respons->json();
        $token = (string) ($isi['access_token'] ?? '');

        if ($token === '') {
            throw new \RuntimeException('Respons Satu Sehat tanpa access_token.');
        }

        // expires_in dari respons, bukan hardcode. Nilai dalam detik.
        $kedaluwarsaDetik = (int) ($isi['expires_in'] ?? 3600);

        KunciToken::updateOrCreate(
            ['sistem' => 'satusehat'],
            [
                'access_token' => $token,
                'kedaluwarsa' => now()->addSeconds(max($kedaluwarsaDetik - 30, 30)),
            ],
        );

        return $token;
    }
}
