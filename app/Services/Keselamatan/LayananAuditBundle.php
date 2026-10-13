<?php

namespace App\Services\Keselamatan;

use App\Models\Module\Keselamatan\AuditBundle;
use App\Models\Module\Keselamatan\AuditBundleHasil;
use App\Models\Module\Keselamatan\AuditBundleItem;
use Illuminate\Support\Facades\DB;

/**
 * Layanan audit bundle keselamatan (12 paket Kemenkes via Khanza).
 *
 * Skor dihitung DI SERVER (pola C4): bila penyajian validasi item bukan
 * milik paket, elemen diabaikan tetap tercatat di `jawaban_tak_dikenal`
 * sehingga tidak boleh main menaikkan skor.
 */
final class LayananAuditBundle
{
    /**
     * Simpan satu audit dan kembalikan hasil dari skor dihitung server.
     *
     * @param  array<int, array{item_id: int, ya: bool, tidak_aplikabel?: bool}>  $jawaban
     * @return array{hasil: AuditBundleHasil, skor: int, lain: int}
     */
    public function simpan(
        AuditBundle $bundle,
        string $tanggal,
        array $jawaban,
        ?string $lokasi = null,
        ?string $nomorRegister = null,
        ?string $catatan = null,
        ?int $petugasId = null,
    ): array {
        $itemsValid = AuditBundleItem::query()
            ->where('audit_bundle_id', $bundle->id)
            ->where('aktif', true)
            ->pluck('id')
            ->flip();

        $berlaku = [];
        $ya = 0;
        $terbaca = 0;
        $tidakDipakai = 0;

        foreach ($jawaban as $j) {
            $idItem = (int) ($j['item_id'] ?? 0);

            if (! $itemsValid->offsetExists($idItem)) {
                $tidakDipakai++;

                continue;
            }

            $tidakAplikabel = (bool) ($j['tidak_aplikabel'] ?? false);
            $jawab = (bool) ($j['ya'] ?? false);

            if (! $tidakAplikabel) {
                $terbaca++;
                if ($jawab) {
                    $ya++;
                }
            }

            $berlaku[] = [
                'item_id' => $idItem,
                'ya' => $jawab,
                'tidak_aplikabel' => $tidakAplikabel,
            ];
        }

        // Nol item terbaca (semuanya tidak praktikabel) → skor 0, bukan NaN.
        $skor = $terbaca > 0 ? (int) round($ya / $terbaca * 100) : 0;

        $hasil = DB::transaction(function () use ($bundle, $tanggal, $lokasi, $nomorRegister, $berlaku, $skor, $catatan, $petugasId) {
            return AuditBundleHasil::create([
                'audit_bundle_id' => $bundle->id,
                'tanggal' => $tanggal,
                'lokasi' => $lokasi,
                'nomor_register' => $nomorRegister,
                'jawaban' => $berlaku,
                'skor_persen' => $skor,
                'catatan' => $catatan,
                'petugas_id' => $petugasId,
            ]);
        });

        return ['hasil' => $hasil, 'skor' => $skor, 'lain' => $tidakDipakai];
    }
}
