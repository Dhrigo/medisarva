<?php

namespace App\Services\Bpjs;

use App\Models\Bpjs\Klaim;
use Illuminate\Support\Facades\DB;

/**
 * Klaim JKN dari respons Monitoring BPJS.
 *
 * SIMGOS memasukkan hasil klaim hanya dari respon monitoring, dengan status 1
 * proses verifikasi, 2 pending, 3 klaim. Apps Klinik menirunya dan menambah
 * warga pembuat: petugas yang menyimpan.
 */
final class LayananKlaim
{
    /**
     * Simpan / perbarui petugas mengajukan SSE PS klaim.
     */
    public function simpanDariMonitoring(array $data, ?int $oleh = null): Klaim
    {
        $sep = trim((string) ($data['no_sep'] ?? ''));

        if ($sep === '') {
            throw new \InvalidArgumentException('Nomor SEP wajib diisi.');
        }

        return DB::transaction(function () use ($data, $sep, $oleh): Klaim {
            $klaim = Klaim::updateOrCreate(
                ['no_sep' => $sep],
                [
                    'no_fpk' => $data['no_fpk'] ?? null,
                    'no_kartu' => $data['no_kartu'] ?? null,
                    'nama_peserta' => $data['nama_peserta'] ?? null,
                    'no_rm' => $data['no_rm'] ?? null,
                    'kelas_rawat' => $data['kelas_rawat'] ?? null,
                    'poli' => $data['poli'] ?? null,
                    'tgl_sep' => $data['tgl_sep'] ?? null,
                    'tgl_pulang' => $data['tgl_pulang'] ?? null,
                    'jenis_pelayanan' => $data['jenis_pelayanan'] ?? null,
                    'inacbg_kode' => $data['inacbg_kode'] ?? null,
                    'inacbg_nama' => $data['inacbg_nama'] ?? null,
                    'biaya_pengajuan' => (float) ($data['biaya_pengajuan'] ?? 0),
                    'biaya_setujui' => (float) ($data['biaya_setujui'] ?? 0),
                    'biaya_tarif_grouper' => (float) ($data['biaya_tarif_grouper'] ?? 0),
                    'biaya_tarif_rs' => (float) ($data['biaya_tarif_rs'] ?? 0),
                    'biaya_topup' => (float) ($data['biaya_topup'] ?? 0),
                    'status' => (int) in_array((int) ($data['status'] ?? 1), [1, 2, 3], true) ? (int) $data['status'] : 1,
                    'oleh' => $oleh,
                ],
            );

            return $klaim->fresh();
        });
    }

    /**
     * Rekap selisih seluruh klaim untuk laporan utang yang seharusnya jadi dana.
     */
    public function rekap(): array
    {
        $baris = Klaim::query()->selectRaw('
            count(*) as jumlah,
            sum(biaya_pengajuan) as pengajuan,
            sum(biaya_setujui) as setuju,
            sum(biaya_tarif_grouper) as grouper,
            sum(biaya_tarif_rs) as tarif_rs,
            sum(biaya_topup) as topup
        ')->first();

        return [
            'jumlah' => (int) $baris->jumlah,
            'pengajuan' => (float) $baris->pengajuan,
            'setuju' => (float) $baris->setuju,
            'grouper' => (float) $baris->grouper,
            'tarif_rs' => (float) $baris->tarif_rs,
            'topup' => (float) $baris->topup,
            'selisih_setujui' => round((float) $baris->setuju - (float) $baris->pengajuan, 2),
        ];
    }
}
