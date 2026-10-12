<?php

namespace App\Services\Apotek;

use App\Enums\Apotek\StatusResep;
use App\Exceptions\PelanggaranKeselamatanException;
use App\Models\Apotek\Resep;
use App\Models\Apotek\StokMutasi;
use Illuminate\Support\Facades\DB;

/**
 * Pembatalan resep beserta pengembalian stok bila obat sudah diserahkan.
 *
 * Pembatalan tanpa pengembalian akan membuat stok berkurang permanen untuk
 * obat yang tidak lagi diberikan pasien, sehingga inventarisasi tidak pernah
 * cocok dengan fisik.
 */
final class PembatalResep
{
    public function __construct(
        private readonly VerifikatorResep $verifikator,
        private readonly PenyerahObat $penyerah,
    ) {}

    /**
     * Batalkan resep dan kembalikan stok bila sudah pernah diserahkan.
     *
     * Resep yang hanya draf atau sudah diverifikasi belum memotong stok, jadi
     * pengembalian tidak dijalankan. Ini dipertahankan secara eksplisit agar
     * tidak ada baris penyesuaian palsu pada ledger.
     *
     * @return array{resep: Resep, dikembalikan: list<StokMutasi>}
     *
     * @throws PelanggaranKeselamatanException
     */
    public function batalkan(Resep $resep, ?int $petugas, string $catatan): array
    {
        if (! $resep->status->bolehKe(StatusResep::Dibatalkan)) {
            throw PelanggaranKeselamatanException::statusTidakLolos($resep->status->label());
        }

        $sudahDiserahkan = StokMutasi::query()
            ->where('referensi_tipe', 'apotek_resep')
            ->where('referensi_id', $resep->id)
            ->where('tipe', 'keluar')
            ->whereNull('dibalik_oleh')
            ->exists();

        return DB::transaction(function () use ($resep, $petugas, $catatan, $sudahDiserahkan): array {
            $dikembalikan = $sudahDiserahkan
                ? $this->penyerah->kembalikan($resep, $petugas, $catatan)
                : [];

            $resep->update(['status' => StatusResep::Dibatalkan]);

            return ['resep' => $resep, 'dikembalikan' => $dikembalikan];
        });
    }

    /**
     * Apakah resep ini sudah pernah memotong stok?
     *
     * Dipakai antarmuka untuk menampilkan peringatan sebelum batal.
     */
    public function sudahMempotongStok(Resep $resep): bool
    {
        return StokMutasi::query()
            ->where('referensi_tipe', 'apotek_resep')
            ->where('referensi_id', $resep->id)
            ->where('tipe', 'keluar')
            ->whereNull('dibalik_oleh')
            ->exists();
    }
}
