<?php

namespace App\Services\Triase;

use App\Exceptions\PelanggaranKeselamatanException;

/**
 * Perhitungan skor tanda vital di server.
 *
 * SIMGOS tidak pernah menghitung skor di server. GCS, EWSS, dan PEWSS hanyalah
 * kolom yang diisi manual, lalu interpretasi warnanya dihitung di frontend
 * (`app.js`, fungsi getHitungSkor). Petugas dapat mengisi EWSS 8 tanpa basis
 * apa pun tanpa ada peringatan.
 *
 * Apps Klinik membalik arahnya: komponen yang diisi petugas adalah mata,
 * verbal, dan motorik; skor total dihitung server. Interpretasi warna memakai
 * ambang yang terdokumentasi pada bundel frontend SIMGOS.
 */
final class PenilaiSkorVital
{
    /**
     * Hitung GCS dari komponennya.
     *
     * Rumus universal: mata 1-4, verbal 1-5, motorik 1-6, total 3-15.
     */
    public function gcs(int $mata, int $verbal, int $motorik): int
    {
        if ($mata < 1 || $mata > 4) {
            throw PelanggaranKeselamatanException::komponenTidakSah('mata', $mata, 1, 4);
        }

        if ($verbal < 1 || $verbal > 5) {
            throw PelanggaranKeselamatanException::komponenTidakSah('verbal', $verbal, 1, 5);
        }

        if ($motorik < 1 || $motorik > 6) {
            throw PelanggaranKeselamatanException::komponenTidakSah('motorik', $motorik, 1, 6);
        }

        return $mata + $verbal + $motorik;
    }

    /**
     * Tingkat kesadaran menurut tabel `gcs_kesadarans` aplikasi ini.
     *
     * Pemetaan diambil dari GcsSeeder, sehingga tetap konsisten dengan data
     * referensi yang sudah dipakai instalasi ini.
     */
    public function kesadaran(int $gcs): string
    {
        if ($gcs < 3 || $gcs > 15) {
            throw PelanggaranKeselamatanException::skorTidakSah('gcs', $gcs, 3, 15);
        }

        return match (true) {
            $gcs >= 14 => 'COMPOS MENTIS',
            $gcs >= 12 => 'APATIS',
            $gcs >= 10 => 'DELIRIUM',
            $gcs >= 7 => 'SOMNOLEN',
            $gcs >= 5 => 'SOPOR',
            $gcs === 4 => 'SEMI COMA',
            default => 'KOMA',
        };
    }

    /**
     * Interpretasi EWSS dewasa menurut ambang bundel frontend SIMGOS.
     *
     * @return array{label: string, warna: string}
     */
    public function interpretasiEwss(int $skor): array
    {
        if ($skor < 0 || $skor > 8) {
            throw PelanggaranKeselamatanException::skorTidakSah('ewss', $skor, 0, 8);
        }

        return match (true) {
            $skor <= 1 => ['label' => 'Normal', 'warna' => 'hijau'],
            $skor <= 3 => ['label' => 'Rendah', 'warna' => 'kuning'],
            $skor <= 6 => ['label' => 'Sedang', 'warna' => 'oranye'],
            default => ['label' => 'Tinggi', 'warna' => 'merah'],
        };
    }

    /**
     * Interpretasi PEWSS anak menurut ambang bundel frontend SIMGOS.
     *
     * @return array{label: string, warna: string}
     */
    public function interpretasiPewss(int $skor): array
    {
        if ($skor < 0 || $skor > 8) {
            throw PelanggaranKeselamatanException::skorTidakSah('pewss', $skor, 0, 8);
        }

        return match (true) {
            $skor <= 2 => ['label' => 'Normal', 'warna' => 'hijau'],
            $skor <= 5 => ['label' => 'Rendah', 'warna' => 'kuning'],
            $skor === 6 => ['label' => 'Sedang', 'warna' => 'oranye'],
            default => ['label' => 'Tinggi', 'warna' => 'merah'],
        };
    }

    /**
     * Salurkan skor yang cocok: PEWSS bila terisi, selain itu EWSS.
     *
     * Meniru percabangan bundel frontend: bila PEWSS lebih dari nol, PEWSS
     * dipakai; selain itu EWSS.
     *
     * @return array{label: string, warna: string, yang_dipakai: string}
     */
    public function interpretasi(int $ewss, int $pewss): array
    {
        $pakaiPewss = $pewss > 0;

        $hasil = $pakaiPewss
            ? $this->interpretasiPewss($pewss)
            : $this->interpretasiEwss($ewss);

        return $hasil + ['yang_dipakai' => $pakaiPewss ? 'pewss' : 'ewss'];
    }
}
