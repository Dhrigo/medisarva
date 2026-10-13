<?php

namespace App\Services\Aset;

use App\Models\Module\Aset\Aset;
use App\Models\Module\Aset\AsetPindah;
use Illuminate\Support\Carbon;

/**
 * Layanan aset: pencatatan perpindahan lokasi dan hitungan depresiasi.
 *
 * Depresiasi memakai garis lurus 5% per tahun, dibatasi 20 tahun sehingga
 * aset tidak pernah bernilai negatif; aset tanpa umur dianggap tetap bernilai
 * penuh sesuai harga belinya.
 */
final class LayananAset
{
    public function pindah(Aset $aset, string $lokasiBaru, ?string $catatan, ?string $tanggal): AsetPindah
    {
        return AsetPindah::create([
            'aset_id' => $aset->id,
            'lokasi_baru' => $lokasiBaru,
            'tanggal' => $tanggal ?? Carbon::today()->toDateString(),
            'catatan' => $catatan,
        ]);
    }

    public function nilaiSekarang(Aset $aset, ?int $pindahTahun = null): float
    {
        $hargaBeli = (float) $aset->harga_beli;
        $umur = $pindahTahun ?? $aset->umur_tahun;

        if ($umur === null || $umur < 1) {
            return round($hargaBeli, 2);
        }

        $nilai = $hargaBeli - ($hargaBeli * 0.05 * min($umur, 20));

        return round(max(0.0, $nilai), 2);
    }
}
