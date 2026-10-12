<?php

namespace App\Services\Apotek;

use App\Exceptions\StokApotekTidakCukupException;
use App\Models\Apotek\StokMutasi;
use Illuminate\Support\Facades\DB;

/**
 * Pengurangan stok saat obat diserahkan.
 *
 * Pengurangan dilakukan saat penyerahan, bukan saat verifikasi. Resep yang baru
 * diverifikasi masih dapat dibatalkan; bila stok dipotong lebih awal,
 * pembatalan akan menyebabkan selisih yang tidak dapat dijelaskan.
 *
 * Tiap batch dikurangi dengan satu pernyataan bersyarat. Pernyataan itu
 * mengambil kunci baris database, sehingga dua apoteker yang mengambil batch
 * terakhir hanya akan berhasil satu; yang lain melihat jumlah baris
 * terpengaruh nol dan mengetahui stok sudah habis.
 */
final class PengurangStokApotek
{
    /**
     * Kurangi stok dengan urutan kedaluwarsa terdekat lebih dulu.
     *
     * @param  array<string, float>  $kebutuhan  Kode barang ke jumlah yang diambil.
     * @return list<StokMutasi>
     *
     * @throws StokApotekTidakCukupException
     */
    public function kurangi(
        array $kebutuhan,
        string $referensiTipe,
        ?int $referensiId,
        ?string $referensiRef,
        ?int $petugas,
    ): array {
        $mutasi = [];

        foreach ($kebutuhan as $kode => $qty) {
            if ($qty <= 0) {
                continue;
            }

            $mutasi = [
                ...$mutasi,
                ...$this->kurangiSatu((string) $kode, (float) $qty, $referensiTipe, $referensiId, $referensiRef, $petugas),
            ];
        }

        return $mutasi;
    }

    /**
     * @return list<StokMutasi>
     *
     * @throws StokApotekTidakCukupException
     */
    private function kurangiSatu(
        string $kode,
        float $qty,
        string $referensiTipe,
        ?int $referensiId,
        ?string $referensiRef,
        ?int $petugas,
    ): array {
        return DB::transaction(function () use ($kode, $qty, $referensiTipe, $referensiId, $referensiRef, $petugas): array {
            // Batch paling cepat kedaluwarsa lebih dulu: obat yang hampir
            // kedaluwarsa tidak boleh tertinggal karena batch baru dipakai.
            $batch = DB::table('stok_apoteks')
                ->select('id', 'expired', 'satuan')
                ->where('kode_obat', $kode)
                ->whereRaw('CAST(qty AS DECIMAL(12,4)) > 0')
                ->orderByRaw('expired IS NULL, expired ASC')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $sisa = $qty;
            $mutasi = [];

            foreach ($batch as $baris) {
                if ($sisa <= 0.0001) {
                    break;
                }

                $tersedia = (float) DB::table('stok_apoteks')
                    ->where('id', $baris->id)
                    ->value(DB::raw('CAST(qty AS DECIMAL(12,4))'));

                $diambil = min($tersedia, $sisa);

                if ($diambil <= 0) {
                    continue;
                }

                // Pernyataan bersyarat: pengurangan hanya berhasil bila stok
                // masih cukup. Kunci baris di atas sudah menjaga, dan syarat
                // kedua mencegah pengurangan melebihi saldo bila ada proses lain
                // yang lebih dulu lolos.
                $terperbarui = DB::table('stok_apoteks')
                    ->where('id', $baris->id)
                    ->whereRaw('CAST(qty AS DECIMAL(12,4)) >= ?', [$diambil])
                    ->update([
                        'qty' => DB::raw('CAST(qty AS DECIMAL(12,4)) - '.$this->angkaSql($diambil)),
                        'updated_at' => now(),
                    ]);

                if ($terperbarui === 0) {
                    continue;
                }

                $mutasi[] = StokMutasi::create([
                    'kode_obat' => $kode,
                    'batch' => null,
                    'expired' => $baris->expired,
                    'tipe' => 'keluar',
                    'qty' => $diambil,
                    'satuan' => $baris->satuan,
                    'qty_sebelum' => $tersedia,
                    'qty_sesudah' => $tersedia - $diambil,
                    'referensi_tipe' => $referensiTipe,
                    'referensi_id' => $referensiId,
                    'referensi_ref' => $referensiRef,
                    'user_input' => $petugas,
                ]);

                $sisa -= $diambil;
            }

            if ($sisa > 0.0001) {
                throw StokApotekTidakCukupException::untuk($kode, $qty, $qty - $sisa);
            }

            return $mutasi;
        });
    }

    /**
     * Angka untuk disisipkan ke SQL tanpa pembungkus string.
     */
    private function angkaSql(float $nilai): string
    {
        return number_format($nilai, 4, '.', '');
    }
}
