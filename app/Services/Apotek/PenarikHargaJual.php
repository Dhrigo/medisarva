<?php

namespace App\Services\Apotek;

use App\Models\Master\Farmasi\MarginPenjaminFarmasi;

/**
 * Harga akhir obat per penjamin: harga klanik + margin master penjamin
 * (temuan #3 C3 — SIMGOS menghardcode pilihan 1/2/3 tanpa fondasi SK).
 *
 * Aturan:
 *   1. Bila penjamin memiliki baris margin master → harga naik dengan
 *      persen margin (0–100, tervalidasi di mutator model) dan jejak
 *      nomor SK ikut diserahkan ke pemanggil.
 *   2. Bila penjamin tak punya margin → harga dasar apa adanya (tanpa SK),
 *      sehingga tak ada perubahan di pasar-umum yang tidak diatur SK.
 */
final class PenarikHargaJual
{
    /**
     * @return array{harga: float, sumber: string, nomor_sk: string|null, tanggal_sk: string|null}
     */
    public function hargaAkhir(?float $hargaDasar, ?int $penjaminId = null): array
    {
        $dasar = (float) ($hargaDasar ?? 0);

        if ($penjaminId === null || $dasar <= 0) {
            return ['harga' => $dasar, 'sumber' => 'dasar', 'nomor_sk' => null, 'tanggal_sk' => null];
        }

        $margin = MarginPenjaminFarmasi::query()
            ->where('penjamin_id', $penjaminId)
            ->orderBy('id')
            ->first();

        if ($margin === null) {
            return ['harga' => $dasar, 'sumber' => 'dasar', 'nomor_sk' => null, 'tanggal_sk' => null];
        }

        $naik = round($dasar * (1 + ((float) $margin->margin_percent / 100)), 2);

        return [
            'harga' => $naik,
            'sumber' => 'margin',
            'nomor_sk' => $margin->nomor_sk,
            'tanggal_sk' => $margin->tanggal_sk?->toDateString(),
        ];
    }
}
