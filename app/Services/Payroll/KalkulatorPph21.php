<?php

namespace App\Services\Payroll;

use RuntimeException;

/**
 * Kalkulator PPh 21 pegawai tetap metode progresif tahunan disetahunkan
 * (UU HPP No. 7 Tahun 2021 Pasal 17).
 *
 * Alur per bulan: bruto (gaji + tunjangan) dikurangi biaya jabatan 5%
 * (maks Rp500.000) dan iuran pensiun menjadi neto; PKP setahun adalah
 * neto disetahunkan dikurangi PTKP; tarif progresif dikenakan atas PKP;
 * PPh 21 sebulan adalah sepersepertiga belas dari setahun. Pegawai tanpa
 * NPWP dikenai 20% lebih tinggi.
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
}
