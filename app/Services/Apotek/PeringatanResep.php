<?php

namespace App\Services\Apotek;

use App\Enums\Apotek\PelanggaranKeselamatan;

/**
 * Tingkat pertama dari dua tingkat penegakan.
 *
 * SIMGOS memeriksa formularium antibiotik saat resep dibuat dan mengembalikan
 * nilai peringatan dengan `success` tetap `true`, sehingga dokter melihat
 * peringatan tetapi tetap dapat melanjutkan. Aturan yang sebenarnya ditegakkan
 * hanya saat kunjungan ditutup.
 *
 * Apps Clinic menirunya: `PeringatanResep` hanya memberi tahu, tidak pernah
 * menolak. Penolakan prescribing bukan wewenang layar ini; penolakan terjadi
 * di gerbang.
 */
final class PeringatanResep
{
    /**
     * @return list<array<string, mixed>>
     */
    public function untuk(KonteksGerbang $konteks): array
    {
        $semua = [];

        foreach ($this->semuaAturan($konteks) as $temuan) {
            $semua[] = $temuan->keArray() + ['tahap' => 'peringatan'];
        }

        return $semua;
    }

    public function adaPeringatan(KonteksGerbang $konteks): bool
    {
        return $this->untuk($konteks) !== [];
    }

    /**
     * @return list<TemuanKeselamatan>
     */
    private function semuaAturan(KonteksGerbang $konteks): array
    {
        $hari = $konteks->hariPelayanan();
        $temuan = [];

        foreach ($konteks->items as $item) {
            $hariDiizinkan = $konteks->restriksiHari[$item->kodeBarang] ?? null;

            if ($hariDiizinkan !== null && ! in_array($hari, $hariDiizinkan, true)) {
                $temuan[] = new TemuanKeselamatan(
                    PelanggaranKeselamatan::RestriksiHari,
                    $item->nama.' tidak lazim diberikan pada hari pelayanan ini.',
                    ['kode_barang' => $item->kodeBarang, 'nama' => $item->nama, 'hari_pelayanan' => $hari],
                );
            }

            $syarat = $konteks->restriksiVariabel[$item->kodeBarang] ?? null;

            if ($syarat === null) {
                continue;
            }

            $catatan = [];

            if (isset($syarat['formularium']) && $konteks->formulariumResep < $syarat['formularium']) {
                $catatan[] = "formularium minimal {$syarat['formularium']}";
            }

            if (isset($syarat['diagnosis']) && $syarat['diagnosis'] !== []
                && array_intersect($syarat['diagnosis'], $konteks->diagnosis) === []) {
                $catatan[] = 'indikasi diagnosis '.implode(', ', $syarat['diagnosis']).' tidak ditemukan';
            }

            if (isset($syarat['dpjp']) && $syarat['dpjp'] !== []
                && array_intersect($syarat['dpjp'], $konteks->dpjp) === []) {
                $catatan[] = 'DPJP prescribing tidak sesuai';
            }

            if ($catatan !== []) {
                $temuan[] = new TemuanKeselamatan(
                    PelanggaranKeselamatan::RestriksiVariabel,
                    $item->nama.': '.implode('; ', $catatan).'.',
                    ['kode_barang' => $item->kodeBarang, 'nama' => $item->nama, 'catatan' => $catatan],
                );
            }
        }

        return $temuan;
    }
}
