<?php

namespace App\Services\Gudang;

use App\Exceptions\StokApotekTidakCukupException;
use App\Models\Gudang\GudangBarang;
use App\Models\Gudang\GudangStok;
use App\Models\Gudang\MutasiStok;
use Illuminate\Support\Facades\DB;

/**
 * Pemakaian BHP di layanan.
 *
 * SIMGOS memakai tabel `layanan.pemakaian_bhp` yang otomatis mengurangikan
 * `transaksi_stok_ruangan` sehingga tidak ada pencatatan ganda. Apps Klinik
 * meniru alur itu dengan satu tindakan: input pengeluaran langsung menjadi
 * mutasi stok.
 */
final class LayananPemakaianBhp
{
    /**
     * Keluar barang dari satu ruang (atau tanpa ruang).
     *
     * @param  array<string, float>  $kebutuhan  Kode barang ke jumlah.
     * @param  string|null  $ruang  Ruang pelayanan.
     * @return list<MutasiStok>
     */
    public function keluarkan(
        array $kebutuhan,
        ?int $pendaftaranId,
        ?string $ruang,
        ?int $petugas,
        string $keterangan = 'Pemakaian BHP',
    ): array {
        $mutasi = [];

        foreach ($kebutuhan as $kode => $qty) {
            if ($qty <= 0) {
                continue;
            }

            $mutasi = [
                ...$mutasi,
                ...$this->keluarkanSatu(
                    (string) $kode,
                    (float) $qty,
                    $pendaftaranId,
                    $ruang,
                    $petugas,
                    $keterangan,
                ),
            ];
        }

        return $mutasi;
    }

    /**
     * @return list<MutasiStok>
     */
    private function keluarkanSatu(
        string $kode,
        float $qty,
        ?int $pendaftaranId,
        ?string $ruang,
        ?int $petugas,
        string $keterangan,
    ): array {
        return DB::transaction(function () use ($kode, $qty, $pendaftaranId, $ruang, $petugas, $keterangan): array {
            $barang = GudangBarang::where('kode', $kode)->first();

            if ($barang === null) {
                throw StokApotekTidakCukupException::untuk($kode, $qty, 0.0);
            }

            // FEFO: batch berlaku terdekat lebih dulu. Null masa berlaku ditaruh di akhir.
            $batch = GudangStok::query()
                ->where('gudang_barang_id', $barang->id)
                ->where('stok', '>', 0)
                ->when($ruang !== null, fn ($q) => $q->where('ruang', $ruang))
                ->orderByRaw('masa_berlaku IS NULL, masa_berlaku ASC')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $sisa = $qty;
            $mutasi = [];

            foreach ($batch as $baris) {
                if ($sisa <= 0) {
                    break;
                }

                $tersedia = (float) $baris->stok;
                $diambil = min($tersedia, $sisa);

                if ($diambil <= 0) {
                    continue;
                }

                $terperbarui = DB::table('gudang_stoks')
                    ->where('id', $baris->id)
                    ->where('stok', '>=', $diambil)
                    ->update([
                        'stok' => DB::raw('stok - '.$diambil),
                        'updated_at' => now(),
                    ]);

                if ($terperbarui === 0) {
                    continue;
                }

                $mutasi[] = MutasiStok::create([
                    'gudang_stok_id' => $baris->id,
                    'gudang_barang_id' => $barang->id,
                    'tipe' => 'keluar',
                    'qty' => $diambil,
                    'qty_sebelum' => $tersedia,
                    'qty_sesudah' => $tersedia - $diambil,
                    'referensi_tipe' => $pendaftaranId === null ? 'pemakaian_bhp' : 'pendaftaran',
                    'referensi_id' => $pendaftaranId,
                    'catatan' => $keterangan,
                    'user_input' => $petugas,
                ]);

                $sisa -= $diambil;
            }

            if ($sisa > 0) {
                throw StokApotekTidakCukupException::untuk($kode, $qty, $qty - $sisa);
            }

            return $mutasi;
        });
    }
}
