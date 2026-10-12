<?php

namespace App\Services\Pelayanan;

/**
 * Aturan skor skala penilaian, terversifikasi dari SIMGOS.
 *
 * Morse Fall Risk mengikuti referensi JENIS 186-191 pada
 * `master.referensi` yang terbukti melalui ROUTINE `grafikSkalaMorse`.
 * Skor adalah penjumlahan bobot tiap pilihan komponen.
 */
final class AturanSkala
{
    /**
     * Bobot pilihan per komponen Morse (0, 10, 15, 20, 25).
     *
     * @return array<string, array<int, int>>
     */
    public static function morse(): array
    {
        return [
            'riwayat_jatuh' => [
                0 => 0,   // tidak pernah jatuh
                1 => 25,  // pernah jatuh 3 bulan terakhir
            ],
            'diagnosis' => [
                0 => 0,   // tanpa diagnosis lebih dari satu
                1 => 15,  // lebih dari satu diagnosis (teduh)
            ],
            'alat_bantu' => [
                0 => 0,   // tanpa alat bantu/kursi roll/rem
                1 => 15,  // bergantung meja/kursi/pegangan
            ],
            'heparin' => [
                0 => 0,
                1 => 20,  // mendapat heparin (suspensi pipa rumpap)
            ],
            'gaya_berjalan' => [
                0 => 0,   // normal, tidur di kasur
                1 => 10,  // lemah
                2 => 20,  // terganggu
            ],
            'kesadaran' => [
                0 => 0,   // orientasi baik
                1 => 15,  // amnesia atau disorientasi
            ],
        ];
    }
}
