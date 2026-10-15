<?php

namespace App\Services\Payroll;

use RuntimeException;

/**
 * Kalkulator PPh 21 pegawai tetap: TER bulanan (PP 58/2023 jo. PMK 168/2023)
 * untuk masa pajak berjalan dan progresif tahunan disetahunkan
 * (UU HPP No. 7 Tahun 2021 Pasal 17) untuk masa pajak terakhir/Desember.
 *
 * TER: penghasilan bruto sebulan (gaji + tunjangan, termasuk bonus/THR bulan
 * itu) langsung dikali tarif kategori A/B/C menurut status PTKP — tanpa
 * pengurang biaya jabatan/PTKP. Pegawai tanpa NPWP dikenai 20% lebih tinggi.
 */
final class KalkulatorPph21
{
    /**
     * PTKP setahun (rupiah) per status kawin/tanggungan.
     *
     * @var array<string, int>
     */
    private const PTKP = [
        'TK/0' => 54000000,
        'TK/1' => 58500000,
        'TK/2' => 63000000,
        'TK/3' => 67500000,
        'K/0' => 58500000,
        'K/1' => 63000000,
        'K/2' => 67500000,
        'K/3' => 72000000,
    ];

    private const BIAYA_JABATAN_PERSEN = 0.05;

    private const BIAYA_JABATAN_MAKS_BULAN = 500000;

    private const BIAYA_JABATAN_MAKS_TAHUN = 6000000;

    /**
     * Tarif progresif Pasal 17: [batas_atas_lapisan, tarif].
     *
     * @var list<array{int, float}>
     */
    private const LAPISAN = [
        [60000000, 0.05],
        [250000000, 0.15],
        [500000000, 0.25],
        [5000000000, 0.30],
        [PHP_INT_MAX, 0.35],
    ];

    /**
     * @return list<string>
     */
    public static function statusValid(): array
    {
        return array_keys(self::PTKP);
    }

    /**
     * Kategori TER (A/B/C) menurut status PTKP awal tahun pajak.
     */
    public static function kategoriTer(string $statusPtkp): string
    {
        return match ($statusPtkp) {
            'TK/0', 'TK/1', 'K/0' => 'A',
            'TK/2', 'TK/3', 'K/1', 'K/2' => 'B',
            'K/3' => 'C',
            default => throw new RuntimeException("Status PTKP {$statusPtkp} tidak dikenal."),
        };
    }

    /**
     * Hitung PPh 21 sebulan memakai TER atas penghasilan bruto sebulan.
     *
     * @param  float  $bruto  gaji + tunjangan (+ bonus/THR bulan itu)
     * @return array{kategori: string, tarif: float, pph21: float}
     */
    public function hitungTerBulanan(float $bruto, string $statusPtkp, bool $npwp = true): array
    {
        if ($bruto < 0) {
            throw new RuntimeException('Bruto tidak boleh negatif.');
        }

        $kategori = self::kategoriTer($statusPtkp);
        $tarif = $this->tarifTer($kategori, $bruto);
        $pajak = $bruto * $tarif;

        if (! $npwp && $pajak > 0) {
            $pajak *= 1.2;
        }

        return [
            'kategori' => $kategori,
            'tarif' => $tarif,
            'pph21' => round($pajak, 2),
        ];
    }

    /**
     * Hitung PPh 21 sebulan dari penghasilan bruto sebulan.
     *
     * @param  float  $bruto  gaji + tunjangan sebulan (rupiah)
     * @param  string  $statusPtkp  salah satu dari statusValid()
     * @param  float  $iuranPensiun  iuran pensiun/JHT dibayar pegawai sebulan
     * @param  bool  $npwp  false bila pegawai tidak ber-NPWP (+20%)
     * @return array{ptkp: int, biaya_jabatan: float, pkp_setahun: int, pph21_setahun: float, pph21_sebulan: float}
     */
    public function hitungBulanan(float $bruto, string $statusPtkp, float $iuranPensiun = 0.0, bool $npwp = true): array
    {
        if (! isset(self::PTKP[$statusPtkp])) {
            throw new RuntimeException("Status PTKP {$statusPtkp} tidak dikenal.");
        }

        if ($bruto < 0 || $iuranPensiun < 0) {
            throw new RuntimeException('Bruto dan iuran pensiun tidak boleh negatif.');
        }

        $biayaJabatan = min($bruto * self::BIAYA_JABATAN_PERSEN, self::BIAYA_JABATAN_MAKS_BULAN);
        $neto = max(0.0, $bruto - $biayaJabatan - $iuranPensiun);

        $pkp = (int) (floor(($neto * 12 - self::PTKP[$statusPtkp]) / 1000) * 1000);
        $pkp = max(0, $pkp);

        $pphSetahun = $this->progresif($pkp);

        if (! $npwp && $pphSetahun > 0) {
            $pphSetahun *= 1.2;
        }

        return [
            'ptkp' => self::PTKP[$statusPtkp],
            'biaya_jabatan' => round($biayaJabatan, 2),
            'pkp_setahun' => $pkp,
            'pph21_setahun' => round($pphSetahun, 2),
            'pph21_sebulan' => round($pphSetahun / 12, 2),
        ];
    }

    private function progresif(int $pkp): float
    {
        $pajak = 0.0;
        $sisa = $pkp;
        $bawah = 0;

        foreach (self::LAPISAN as [$atas, $tarif]) {
            if ($sisa <= 0) {
                break;
            }

            $lapis = min($sisa, $atas - $bawah);
            $pajak += $lapis * $tarif;
            $sisa -= $lapis;
            $bawah = $atas;
        }

        return $pajak;
    }

    /**
     * Hitung PPh 21 setahun dari total bruto + iuran setahun (rekonsiliasi
     * masa pajak terakhir): biaya jabatan 5% maks Rp6 juta, kurangi PTKP,
     * tarif progresif Pasal 17. Tanpa NPWP +20%.
     *
     * @return array{ptkp: int, biaya_jabatan: float, pkp: int, pph21_setahun: float}
     */
    public function hitungSetahun(float $brutoSetahun, string $statusPtkp, float $iuranSetahun = 0.0, bool $npwp = true): array
    {
        if (! isset(self::PTKP[$statusPtkp])) {
            throw new RuntimeException("Status PTKP {$statusPtkp} tidak dikenal.");
        }

        if ($brutoSetahun < 0 || $iuranSetahun < 0) {
            throw new RuntimeException('Bruto dan iuran setahun tidak boleh negatif.');
        }

        $biayaJabatan = min($brutoSetahun * self::BIAYA_JABATAN_PERSEN, self::BIAYA_JABATAN_MAKS_TAHUN);
        $neto = max(0.0, $brutoSetahun - $biayaJabatan - $iuranSetahun);

        $pkp = (int) (floor(($neto - self::PTKP[$statusPtkp]) / 1000) * 1000);
        $pkp = max(0, $pkp);

        $pajak = $this->progresif($pkp);

        if (! $npwp && $pajak > 0) {
            $pajak *= 1.2;
        }

        return [
            'ptkp' => self::PTKP[$statusPtkp],
            'biaya_jabatan' => round($biayaJabatan, 2),
            'pkp' => $pkp,
            'pph21_setahun' => round($pajak, 2),
        ];
    }

    /**
     * Tarif TER untuk satu kategori pada bruto tertentu: lapisan pertama
     * yang batas atasnya tidak dilampaui bruto.
     */
    private function tarifTer(string $kategori, float $bruto): float
    {
        foreach (self::TER[$kategori] as [$atas, $tarif]) {
            if ($bruto <= $atas) {
                return $tarif;
            }
        }

        return 0.34;
    }

    /**
     * Tabel TER bulanan PMK 168/2023: [batas_atas_bruto, tarif] per kategori.
     *
     * @var array<string, list<array{int, float}>>
     */
    private const TER = [
        'A' => [
            [5400000, 0.0], [5650000, 0.0025], [5950000, 0.005], [6300000, 0.0075],
            [6750000, 0.01], [7500000, 0.0125], [8550000, 0.015], [9650000, 0.0175],
            [10050000, 0.02], [10350000, 0.0225], [10700000, 0.025], [11050000, 0.03],
            [11600000, 0.035], [12500000, 0.04], [13750000, 0.05], [15100000, 0.06],
            [16950000, 0.07], [19750000, 0.08], [24150000, 0.09], [26450000, 0.10],
            [28000000, 0.11], [30050000, 0.12], [32400000, 0.13], [35400000, 0.14],
            [39100000, 0.15], [43850000, 0.16], [47800000, 0.17], [51400000, 0.18],
            [56300000, 0.19], [62200000, 0.20], [68600000, 0.21], [77500000, 0.22],
            [89000000, 0.23], [103000000, 0.24], [125000000, 0.25], [157000000, 0.26],
            [206000000, 0.27], [337000000, 0.28], [454000000, 0.29], [550000000, 0.30],
            [695000000, 0.31], [910000000, 0.32], [1400000000, 0.33], [PHP_INT_MAX, 0.34],
        ],
        'B' => [
            [6200000, 0.0], [6500000, 0.0025], [6850000, 0.005], [7300000, 0.0075],
            [9200000, 0.01], [10750000, 0.015], [11250000, 0.02], [11600000, 0.025],
            [12600000, 0.03], [13600000, 0.04], [14950000, 0.05], [16400000, 0.06],
            [18450000, 0.07], [21850000, 0.08], [26000000, 0.09], [27700000, 0.10],
            [29350000, 0.11], [31450000, 0.12], [33950000, 0.13], [37100000, 0.14],
            [41100000, 0.15], [45800000, 0.16], [49500000, 0.17], [53800000, 0.18],
            [58500000, 0.19], [64000000, 0.20], [71000000, 0.21], [80000000, 0.22],
            [93000000, 0.23], [109000000, 0.24], [129000000, 0.25], [163000000, 0.26],
            [211000000, 0.27], [374000000, 0.28], [459000000, 0.29], [555000000, 0.30],
            [704000000, 0.31], [957000000, 0.32], [1405000000, 0.33], [PHP_INT_MAX, 0.34],
        ],
        'C' => [
            [6600000, 0.0], [6950000, 0.0025], [7350000, 0.005], [7800000, 0.0075],
            [8850000, 0.01], [9800000, 0.0125], [10950000, 0.015], [11200000, 0.0175],
            [12050000, 0.02], [12950000, 0.03], [14150000, 0.04], [15550000, 0.05],
            [17050000, 0.06], [19500000, 0.07], [22700000, 0.08], [26600000, 0.09],
            [28100000, 0.10], [30100000, 0.11], [32600000, 0.12], [35400000, 0.13],
            [38900000, 0.14], [43000000, 0.15], [47400000, 0.16], [51200000, 0.17],
            [55800000, 0.18], [60400000, 0.19], [66700000, 0.20], [74500000, 0.21],
            [83200000, 0.22], [95600000, 0.23], [110000000, 0.24], [134000000, 0.25],
            [169000000, 0.26], [221000000, 0.27], [390000000, 0.28], [463000000, 0.29],
            [561000000, 0.30], [709000000, 0.31], [965000000, 0.32], [1419000000, 0.33],
            [PHP_INT_MAX, 0.34],
        ],
    ];
}
