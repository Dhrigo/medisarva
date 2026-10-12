<?php

namespace App\Services\Lab;

use App\Enums\Lab\BenderaNilai;
use App\Models\Lab\LabRentangRujukan;

/**
 * Menentukan status interpretasi hasil laboratorium terhadap rentang rujukan.
 *
 * Perbedaan dari SIMGOS:
 *
 * - SIMGOS menyimpan rentang rujukan sebagai teks bebas pada `NILAI_NORMAL`
 *   (contoh "3.5 ~ 9.5") sehingga sistem tidak dapat menentukan apakah hasil
 *   abnormal. Apps Clinic menyimpan min/max terpisah sebagai angka.
 * - SIMGOS menentukan nilai kritis dari keberadaan baris pada tabel
 *   `nilai_kritis_lab` yang diisi manual per hasil. Apps Clinic menurunkan
 *   ambang kritis dari master parameter, sehingga tidak ada entri manual.
 * - Penilaian dijalankan di server setiap kali hasil disimpan; kolom
 *   `bendera_nilai` pada hasil tidak pernah dipercaya dari sisi klien.
 */
final class PenilaiNilaiLab
{
    public function __construct(
        private readonly LabRentangRujukan $rentang,
    ) {}

    /**
     * Nilai dari rentang rujukan yang dipakai.
     */
    public function rentang(): LabRentangRujukan
    {
        return $this->rentang;
    }

    /**
     * Hitung bendera untuk sebuah hasil numerik.
     */
    public function nilai(float $hasil): BenderaNilai
    {
        // Ambang kritis diperiksa lebih dulu: nilai kritis selalu berada di
        // luar rentang normal, sehingga harus dilaporkan sebagai kritis.
        $minKritis = $this->rentang->nilai_min_kritis;
        $maxKritis = $this->rentang->nilai_max_kritis;

        if ($minKritis !== null && $hasil < (float) $minKritis) {
            return BenderaNilai::KRITIS_RENDAH;
        }

        if ($maxKritis !== null && $hasil > (float) $maxKritis) {
            return BenderaNilai::KRITIS_TINGGI;
        }

        $min = $this->rentang->nilai_min;
        $max = $this->rentang->nilai_max;

        if ($min !== null && $hasil < (float) $min) {
            return BenderaNilai::RENDAH;
        }

        if ($max !== null && $hasil > (float) $max) {
            return BenderaNilai::TINGGI;
        }

        return BenderaNilai::NORMAL;
    }

    /**
     * Hasil nonnumerik (mis. "Negatif", "Tidak Terdeteksi") tidak memiliki
     * rentang angka, sehingga selalu dianggap normal kecuali ada catatan manual pada hasil.
     */
    public function nilaiNonNumerik(): BenderaNilai
    {
        return BenderaNilai::NORMAL;
    }

    /**
     * Apakah hasil berada di luar rentang normal?
     */
    public function abnormal(float $hasil): bool
    {
        return $this->nilai($hasil)->abnormal();
    }

    /**
     * Apakah hasil berada pada ambang kritis?
     */
    public function kritis(float $hasil): bool
    {
        return $this->nilai($hasil)->kritis();
    }
}
