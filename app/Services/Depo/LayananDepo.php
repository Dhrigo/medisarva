<?php

namespace App\Services\Depo;

use App\Exceptions\DepoException;
use App\Models\Depo\DepoStok;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Kelola stok depo farmasi.
 *
 * Depo berdiri sendiri: penambahan dan distribusi hanya menyentuh tabel
 * depo_stoks. Distribusi bersifat keluar dari depo untuk nomor rawat
 * tertentu tanpa mencatat ke tabel gudang/apotek lain.
 */
final class LayananDepo
{
    /**
     * Tambah stok barang pada satu depo.
     *
     * @param  array{kode_barang: string, nama_barang?: string, satuan?: string, qty: mixed}  $data
     */
    public function tambahStok(int $depoId, array $data): DepoStok
    {
        $qty = (float) ($data['qty'] ?? 0);

        if ($qty <= 0) {
            throw DepoException::qtyTidakValid();
        }

        return DB::transaction(function () use ($depoId, $data, $qty): DepoStok {
            $sekarang = DepoStok::query()
                ->where('depo_id', $depoId)
                ->where('kode_barang', $data['kode_barang'])
                ->lockForUpdate()
                ->value('qty');

            return DepoStok::query()->updateOrCreate(
                ['depo_id' => $depoId, 'kode_barang' => $data['kode_barang']],
                [
                    'nama_barang' => $data['nama_barang'] ?? $data['kode_barang'],
                    'satuan' => $data['satuan'] ?? 'pcs',
                    'qty' => (float) ($sekarang ?? 0) + $qty,
                ],
            );
        });
    }

    /**
     * Distribusikan stok keluar dari depo.
     *
     * @param  array{kode_barang: string, qty: mixed, no_rawat?: ?string}  $data
     * @return array{sisa: float}
     */
    public function distribusi(int $depoId, array $data): array
    {
        $qty = (float) ($data['qty'] ?? 0);

        if ($qty <= 0) {
            throw DepoException::qtyTidakValid();
        }

        return DB::transaction(function () use ($depoId, $data, $qty): array {
            $stok = DepoStok::query()
                ->where('depo_id', $depoId)
                ->where('kode_barang', $data['kode_barang'])
                ->lockForUpdate()
                ->first();

            if ($stok === null) {
                throw DepoException::stokTidakDitemukan($data['kode_barang']);
            }

            $tersedia = (float) $stok->qty;

            if ($tersedia < $qty) {
                throw DepoException::stokKurang($tersedia);
            }

            $sisa = $tersedia - $qty;
            $stok->qty = $sisa;
            $stok->save();

            return ['sisa' => $sisa];
        });
    }

    /**
     * Daftar stok satu depo, urut kode barang.
     *
     * @return Collection<int, DepoStok>
     */
    public function stok(int $depoId): Collection
    {
        return DepoStok::query()
            ->where('depo_id', $depoId)
            ->orderBy('kode_barang')
            ->get();
    }
}
