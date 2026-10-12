<?php

namespace App\Services\Kemkes;

use App\Models\Kemkes\KemkesLaporanAntrean;
use Illuminate\Support\Facades\DB;

/**
 * Antrean pelaporan ke layanan Kemenkes (SIRS RL, SIRANAP, SITB, SISRUTE,
 * RSOnline).
 *
 * SIMGOS menaruh 27 tabel RL terpisah sehingga jaringan dijatuhkan saat build
 * tidak bisa disambung. Apps Klinik menyatukan pada satu antrean berpering:
 * 200/201 -> terkirim; 400 -> gagal permanen; lainnya menunggu diulang.
 */
final class LayananPelaporanKemkes
{
    public function __construct(private TransportKemkes $transport) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function daftarkan(string $sistem, string $jenis, \DateTimeInterface $periodeAwal, ?\DateTimeInterface $periodeAkhir = null, ?array $payload = null, ?int $buatOleh = null): KemkesLaporanAntrean
    {
        return KemkesLaporanAntrean::query()->updateOrCreate([
            'sistem' => $sistem,
            'jenis' => $jenis,
            'periode_awal' => $periodeAwal->format('Y-m-d'),
            'periode_akhir' => $periodeAkhir?->format('Y-m-d'),
        ], [
            'payload' => $payload,
            'buat_oleh' => $buatOleh,
        ])->fresh();
    }

    public function kirim(KemkesLaporanAntrean $entri): KemkesLaporanAntrean
    {
        return DB::transaction(function () use ($entri): KemkesLaporanAntrean {
            $terkunci = KemkesLaporanAntrean::query()
                ->whereKey($entri->id)
                ->lockForUpdate()
                ->first();

            if ($terkunci->status_request !== KemkesLaporanAntrean::STATUS_MENUNGGU) {
                return $terkunci;
            }

            $hasil = $this->transport->kirimLaporan($terkunci->sistem, $terkunci->jenis, (array) $terkunci->payload);
            $kode = (int) ($hasil['kod_http'] ?? 0);

            $status = match (true) {
                in_array($kode, [200, 201], true) => 'terkirim',
                in_array($kode, [400], true) => 'gagal_permanen',
                default => 'menunggu',
            };

            $terkunci->update([
                'status_request' => $status,
                'respons' => $hasil['isi'],
                'kode_http' => $kode,
                'kirim_pada' => now(),
                'percobaan' => $terkunci->percobaan + 1,
            ]);

            return $terkunci;
        });
    }
}
