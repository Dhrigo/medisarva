<?php

namespace App\Services\Gudang;

use App\Enums\Gudang\StatusOpname;
use App\Exceptions\OpnameException;
use App\Models\Gudang\GudangStokOpname;
use Illuminate\Support\Facades\DB;

/**
 * Stok opname.
 *
 * Final → selisih menjadi mutasi penyesuaian stok. Final hanya sekali;
 * batal hanya bisa pada status proses.
 */
final class LayananOpname
{
    public function buat(string $ruang, ?string $catatan, ?int $oleh): GudangStokOpname
    {
        return GudangStokOpname::create([
            'ruang' => $ruang,
            'tanggal' => now()->toDateString(),
            'status' => StatusOpname::Proses->value,
            'catatan' => $catatan,
            'oleh' => $oleh,
        ]);
    }

    /**
     * Finalkan seluruh selisih dalam satu transaksi.
     *
     * @param  list<array{gudang_stok_id: int, qty_hasil: float}>  $hasil
     */
    public function finalkan(GudangStokOpname $opname, array $hasil, ?int $petugas): GudangStokOpname
    {
        if ($opname->status === StatusOpname::Final) {
            throw OpnameException::sudahFinal();
        }

        if ($opname->status === StatusOpname::Batal) {
            throw OpnameException::sudahBatal();
        }

        if ($hasil === []) {
            throw OpnameException::tanpaHasil();
        }

        return DB::transaction(function () use ($opname, $hasil, $petugas): GudangStokOpname {
            $kerangka = [];

            foreach ($hasil as $row) {
                $stok = DB::table('gudang_stoks')
                    ->where('id', $row['gudang_stok_id'])
                    ->lockForUpdate()
                    ->first();

                if ($stok === null) {
                    throw OpnameException::stokTidakAda();
                }

                $sebelum = (float) $stok->stok;
                $hasil_ = (float) $row['qty_hasil'];
                $selisih = $hasil_ - $sebelum;

                if ($selisih === 0.0) {
                    continue;
                }

                DB::table('gudang_stoks')
                    ->where('id', $stok->id)
                    ->update(['stok' => $hasil_, 'updated_at' => now()]);

                DB::table('gudang_mutasi_stoks')->insert([
                    'gudang_stok_id' => $stok->id,
                    'gudang_barang_id' => $stok->gudang_barang_id,
                    'tipe' => 'penyesuaian',
                    'qty' => abs($selisih),
                    'qty_sebelum' => $sebelum,
                    'qty_sesudah' => $hasil_,
                    'referensi_tipe' => 'gudang_opname',
                    'referensi_id' => $opname->id,
                    'catatan' => 'Hasil opname',
                    'user_input' => $petugas,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $opname->update([
                'status' => StatusOpname::Final->value,
                'final_oleh' => $petugas,
                'final_pada' => now(),
            ]);

            return $opname;
        });
    }

    public function batalkan(GudangStokOpname $opname, string $alasan): GudangStokOpname
    {
        if ($opname->status === StatusOpname::Final) {
            throw OpnameException::sudahFinal();
        }

        if ($opname->status === StatusOpname::Batal) {
            throw OpnameException::sudahBatal();
        }

        if (trim($alasan) === '') {
            throw OpnameException::alasanWajib();
        }

        $opname->update([
            'status' => StatusOpname::Batal->value,
            'catatan' => $alasan,
        ]);

        return $opname;
    }
}
