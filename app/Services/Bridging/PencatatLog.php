<?php

namespace App\Services\Bridging;

use App\Models\Bridging\BridgingLog;
use Illuminate\Support\Facades\Log;

/**
 * Pencatat jejak bridging ke tabel `bridging_logs`.
 *
 * Temuan N-58: SIMGOS membiarkan writeLog default false sehingga panggilan
 * ke BPJS/Kemkes berangkat tanpa jejak. Apps Klinik kebalikannya: setiap
 * transport memanggil pencatat ini; kegagalan pencatatan tidak boleh
 * menggagalarkan transport (log aplikasi menerima).
 */
final class PencatatLog
{
    /**
     * Catat satu panggilan bridging.
     *
     * @param  array<string, mixed>|null  $headers
     * @param  array<string, mixed>|null  $request
     * @param  array<string, mixed>|null  $respons
     */
    public function catat(
        string $sistem,
        string $endpoint,
        string $metode,
        ?array $headers = null,
        ?array $request = null,
        ?array $respons = null,
        ?int $kodeHttp = null,
        ?int $durasiMs = null,
        ?string $ipAsal = null,
        ?int $userInput = null,
    ): void {
        try {
            // Bodi besar dibatasi: jejak harus ditemukan, bukan memakan tabel.
            $batis = 65535;

            BridgingLog::create([
                'sistem' => substr($sistem, 0, 20),
                'endpoint' => substr($endpoint, 0, 191),
                'metode' => substr($metode, 0, 10),
                'headers' => $this->batasi($headers, $batis),
                'request' => $this->batasi($request, $batis),
                'response' => $this->batasi($respons, $batis),
                'kode_http' => $kodeHttp,
                'durasi_ms' => $durasiMs,
                'ip_asal' => $ipAsal,
                'user_input' => $userInput,
            ]);
        } catch (\Throwable $gagali) {
            Log::warning('Gagal mencatat bridging log', [
                'sistem' => $sistem,
                'galat' => $gagali->getMessage(),
            ]);
        }
    }

    /**
     * @param  array<string, mixed>|null  $data
     * @return array<string, mixed>|null
     */
    private function batasi(?array $data, int $batis): ?array
    {
        if ($data === null) {
            return null;
        }

        $teks = json_encode($data);

        if ($teks !== null && strlen($teks) > $batis) {
            return ['__terpangkas' => true, 'cuplikan' => substr($teks, 0, $batis)];
        }

        return $data;
    }
}
