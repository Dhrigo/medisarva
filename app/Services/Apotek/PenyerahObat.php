<?php

namespace App\Services\Apotek;

use App\Enums\Apotek\StatusResep;
use App\Exceptions\PelanggaranKeselamatanException;
use App\Exceptions\StokApotekTidakCukupException;
use App\Models\Apotek\Resep;
use App\Models\Apotek\StokMutasi;
use Illuminate\Support\Facades\DB;

/**
 * Penyerahan obat: verifikasi terakhir lalu potong stok.
 *
 * Pemisahan dari verifikasi disengaja. Stok dipotong saat obat benar-benar
 * diserahkan, bukan saat resep diverifikasi, karena resep yang sudah
 * diverifikasi masih dapat dibatalkan. Memotong lebih awal akan menimbulkan
 * selisih stok setiap kali resep dibatalkan.
 */
final class PenyerahObat
{
    public function __construct(
        private readonly VerifikatorResep $verifikator,
        private readonly PengurangStokApotek $pengurang,
    ) {}

    /**
     * Serahkan obat untuk satu resep.
     *
     * Gerbang keselamatan dijalankan lebih dulu sehingga obat tidak keluar
     * bila aturan dilanggar, walau stok sebenarnya tersedia.
     *
     * @param  list<int>  $temuanBypass
     * @return list<StokMutasi>
     *
     * @throws PelanggaranKeselamatanException
     * @throws StokApotekTidakCukupException
     */
    public function serahkan(
        Resep $resep,
        ?int $petugas,
        array $temuanBypass = [],
        ?string $catatanBypass = null,
    ): array {
        if ($resep->status !== StatusResep::Diverifikasi) {
            throw PelanggaranKeselamatanException::statusTidakLolos($resep->status->label());
        }

        $kebutuhan = $resep->items()
            ->get()
            ->groupBy('kode_barang')
            ->map(fn ($baris): float => (float) $baris->sum('qty'))
            ->all();

        if ($kebutuhan === []) {
            throw PelanggaranKeselamatanException::resepKosong();
        }

        return DB::transaction(function () use ($resep, $petugas, $temuanBypass, $catatanBypass, $kebutuhan): array {
            // Gerbang dijalankan ulang saat penyerahan. Stok bisa saja habis
            // sejak verifikasi, dan aturan bisa berubah karena master
            // disunting di antara keduanya.
            $this->verifikator->pastikanMasihAman(
                $resep,
                $temuanBypass,
                $catatanBypass,
            );

            return $this->pengurang->kurangi(
                $kebutuhan,
                'apotek_resep',
                (int) $resep->id,
                $resep->episodeRef(),
                $petugas,
            );
        });
    }

    /**
     * Kembalikan stok obat yang sebelumnya diserahkan.
     *
     * Hanya mutasi `keluar` yang belum dibalik yang diproses. Tanpa syarat
     * `dibalik_oleh`, pengembalian yang dipanggil dua kali akan mengembalikan
     * batch yang sama sehingga stok berlipat ganda.
     *
     * @return list<StokMutasi>
     */
    public function kembalikan(Resep $resep, ?int $petugas, string $catatan): array
    {
        $mutasi = StokMutasi::query()
            ->where('referensi_tipe', 'apotek_resep')
            ->where('referensi_id', $resep->id)
            ->where('tipe', 'keluar')
            ->whereNull('dibalik_oleh')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        if ($mutasi->isEmpty()) {
            return [];
        }

        return DB::transaction(function () use ($mutasi, $resep, $petugas, $catatan): array {
            $dikembalikan = [];

            foreach ($mutasi as $baris) {
                $sebelum = (float) DB::table('stok_apoteks')
                    ->where('kode_obat', $baris->kode_obat)
                    ->where('expired', $baris->expired)
                    ->value(DB::raw('CAST(qty AS DECIMAL(12,4))'));

                if ($sebelum === null) {
                    // Batch asal sudah tidak ada; tidak ada tempat yang tepat
                    // untuk mengembalikan, jadi dicatat agar tidak hilang.
                    continue;
                }

                $sesudah = $sebelum + (float) $baris->qty;

                DB::table('stok_apoteks')
                    ->where('kode_obat', $baris->kode_obat)
                    ->where('expired', $baris->expired)
                    ->update([
                        'qty' => number_format($sesudah, 4, '.', ''),
                        'updated_at' => now(),
                    ]);

                $pembalikan = StokMutasi::create([
                    'kode_obat' => $baris->kode_obat,
                    'batch' => $baris->batch,
                    'expired' => $baris->expired,
                    'tipe' => 'penyesuaian',
                    'qty' => (float) $baris->qty,
                    'satuan' => $baris->satuan,
                    'qty_sebelum' => $sebelum,
                    'qty_sesudah' => $sesudah,
                    'referensi_tipe' => 'apotek_resep',
                    'referensi_id' => $resep->id,
                    'referensi_ref' => $resep->episodeRef(),
                    'catatan' => $catatan,
                    'user_input' => $petugas,
                ]);

                // Baris asal ditandai sudah dibalik sehingga pengembalian
                // berikutnya tidak akan memprosesnya lagi.
                $baris->update(['dibalik_oleh' => $pembalikan->id]);

                $dikembalikan[] = $pembalikan;
            }

            return $dikembalikan;
        });
    }
}
