<?php

namespace App\Services\Bridging;

use App\Models\Bridging\BridgingLog;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;

/**
 * Klien HTTP bridging dengan jejak wajib.
 *
 * SIMGOS menyalakan audit hanya bila konfigurasi meminta; Apps Klinik membuat
 * jejak tidak dapat dimatikan karena sengketa klaim membutuhkan bukti.
 *
 * Token Satu Sehat disimpan pada tabel terpisah. `expires_in` yang dihardcode
 * "1h" pada SIMGOS kurang memadai; Apps Klinik menyimpan waktu kedaluwarsa
 * sebenarnya dari respons.
 */
final class KlienBridging
{
    /**
     * Jawab seluruh permintaan keluar.
     *
     * @param  array<string, string>  $header  Header khusus (tanda tangan BPJS, dsb).
     * @return array{body: array<string, mixed>|null, kode: int|null, log_id: int}
     */
    public function kirim(
        string $sistem,
        string $metode,
        string $url,
        array $body = [],
        array $header = [],
    ): array {
        $mulai = CarbonImmutable::now();

        $klien = Http::timeout(30)->withHeaders($header);

        if ($metode === 'get') {
            $respons = $klien->get($url);
        } else {
            $respons = $klien->asJson()->post($url, $body);
        }

        $isi = $respons->json();
        $durasi = $mulai->diffInMilliseconds(CarbonImmutable::now());

        $log = BridgingLog::create([
            'sistem' => $sistem,
            'endpoint' => $url,
            'metode' => $metode,
            'headers' => $this->tanpaRahasia($header),
            'request' => $body,
            'response' => $isi,
            'kode_http' => $respons->status(),
            'durasi_ms' => $durasi,
            'ip_asal' => request()?->ip(),
            'user_input' => auth()->id(),
        ]);

        return [
            'body' => $isi,
            'kode' => $respons->status(),
            'log_id' => $log->id,
        ];
    }

    /**
     * Header yang mengandung kunci atau tanda tangan tidak boleh tersimpan utuh.
     *
     * @param  array<string, string>  $header
     * @return array<string, string>
     */
    private function tanpaRahasia(array $header): array
    {
        $dilindungi = ['authorization', 'x-signature', 'x-timestamp', 'x-pass', 'client_secret'];

        return collect($header)->mapWithKeys(function ($nilai, $kunci) use ($dilindungi): array {
            $pola = strtolower($kunci);

            foreach ($dilindungi as $pemeriksaan) {
                if (str_contains($pola, $pemeriksaan)) {
                    return [$kunci => '*** (rahasia)'];
                }
            }

            return [$kunci => (string) $nilai];
        })->all();
    }

    /**
     * Ambil id terakhir untuk sengketa.
     */
    public function jejakTerakhir(string $sistem): ?BridgingLog
    {
        return BridgingLog::where('sistem', $sistem)->latest('id')->first();
    }
}
