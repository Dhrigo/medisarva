<?php

namespace App\Services\Aset;

use App\Models\Module\Aset\Aset;
use App\Models\Module\Aset\AsetOpname;
use App\Models\Module\Aset\AsetPindah;
use Illuminate\Support\Carbon;
use RuntimeException;

/**
 * Layanan aset: pencatatan perpindahan lokasi dan hitungan depresiasi.
 *
 * Depresiasi memakai garis lurus 5% per tahun, dibatasi 20 tahun sehingga
 * aset tidak pernah bernilai negatif; aset tanpa umur dianggap tetap bernilai
 * penuh sesuai harga belinya.
 */
final class LayananAset
{
    /**
     * Kondisi fisik aset yang diakui.
     *
     * @var list<string>
     */
    public const KONDISI = ['baik', 'rusak_ringan', 'rusak_berat', 'hilang'];

    public function pindah(Aset $aset, string $lokasiBaru, ?string $catatan, ?string $tanggal): AsetPindah
    {
        $pindah = AsetPindah::create([
            'aset_id' => $aset->id,
            'lokasi_baru' => $lokasiBaru,
            'tanggal' => $tanggal ?? Carbon::today()->toDateString(),
            'catatan' => $catatan,
        ]);

        $aset->forceFill(['lokasi' => $lokasiBaru])->save();

        return $pindah;
    }

    /**
     * Catat opname fisik: kondisi aset diselaraskan dengan temuan; aset
     * yang fisiknya tidak ada otomatis berkondisi hilang.
     *
     * @param  array{tanggal?: ?string, fisik_ada?: bool, kondisi?: ?string, petugas?: ?string, catatan?: ?string}  $data
     */
    public function opname(Aset $aset, array $data): AsetOpname
    {
        $fisikAda = (bool) ($data['fisik_ada'] ?? true);
        $kondisi = $fisikAda ? (string) ($data['kondisi'] ?? 'baik') : 'hilang';

        if (! in_array($kondisi, self::KONDISI, true)) {
            throw new RuntimeException("Kondisi {$kondisi} tidak dikenal.");
        }

        $opname = AsetOpname::create([
            'aset_id' => $aset->id,
            'tanggal' => $data['tanggal'] ?? Carbon::today()->toDateString(),
            'fisik_ada' => $fisikAda,
            'kondisi' => $kondisi,
            'petugas' => $data['petugas'] ?? null,
            'catatan' => $data['catatan'] ?? null,
        ]);

        $aset->forceFill(['kondisi' => $kondisi])->save();

        return $opname;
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
