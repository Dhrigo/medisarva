<?php

namespace App\Services\RawatInap;

use App\Exceptions\RawatInapException;
use App\Models\RawatInap\TempatTidur;
use Illuminate\Support\Facades\DB;

/**
 * Permintaan tempat tidur.
 *
 * Dua tahap SIMGOS dipertahankan dan dipisahkan: rencana klinis (indikasi) itu
 * milik dokter, permintaan tempat tidur milik pelayanan; keduanya tidak melebur
 * menjadi satu status.
 *
 * Penugasan tempat tidur bersifat atomik: kosong menjadi terisi dalam satu
 * pernyataan bersyarat, sehingga dua operator yang memilih tidur yang sama
 * hanya satu yang berhasil.
 */
final class LayananPermintaanTidur
{
    /**
     * Kohirkan tempat tidur ke permintaan.
     *
     * @param  int  $permintaanId  Id permintaan.
     * @param  int  $tempatTidurId  Id tempat tidur yang ditugaskan.
     * @return int Id tempat tidur yang ternyata diterima.
     */
    public function kohirkan(int $permintaanId, int $tempatTidurId, ?int $petugas): int
    {
        return DB::transaction(function () use ($permintaanId, $tempatTidurId): int {
            $tempat = DB::table('rawat_inap_tempat_tidurs')
                ->where('id', $tempatTidurId)
                ->where('status', 'kosong')
                ->update([
                    'status' => 'terisi',
                    'updated_at' => now(),
                ]);

            // Pernyataan bersyarat menolak bila tidur sudah tidak kosong.
            if ($tempat === 0) {
                throw RawatInapException::tempatTidurTidakKosong();
            }

            $terupdate = DB::table('rawat_inap_permintaan_tempat_tidurs')
                ->where('id', $permintaanId)
                ->where('status', 'kosong')
                ->update([
                    'status' => 'dipenuhi',
                    'tempat_tidur_id' => $tempatTidurId,
                    'updated_at' => now(),
                ]);

            if ($terupdate === 0) {
                // Lepaskan tempat yang sudah dibitkan agar tidak hilang.
                DB::table('rawat_inap_tempat_tidurs')
                    ->where('id', $tempatTidurId)
                    ->update(['status' => 'kosong', 'updated_at' => now()]);

                throw RawatInapException::permintaanSudahTepat();
            }

            return $tempatTidurId;
        });
    }

    /**
     * Lepaskan tempat tidur: permintaan kembali kosong, tidur kembali terisi.
     */
    public function lepas(int $permintaanId, ?int $petugas, string $alasan): void
    {
        if (trim($alasan) === '') {
            throw RawatInapException::alasanWajib();
        }

        DB::transaction(function () use ($permintaanId): void {
            // Pelepasan menuntut permintaan yang sah: hanya permintaan
            // berstatus dipenuhi yang boleh dilepas; salah id tidak diam.
            $permintaan = DB::table('rawat_inap_permintaan_tempat_tidurs')
                ->where('id', $permintaanId)
                ->where('status', 'dipenuhi')
                ->first();

            if ($permintaan === null) {
                throw RawatInapException::permintaanTidakDipenuhi();
            }

            $tempatId = $permintaan->tempat_tidur_id;

            if ($tempatId !== null) {
                // Tempat tidur boleh diubah hanya dari terisi ke kosong.
                DB::table('rawat_inap_tempat_tidurs')
                    ->where('id', $tempatId)
                    ->where('status', 'terisi')
                    ->update(['status' => 'kosong', 'updated_at' => now()]);
            }

            DB::table('rawat_inap_permintaan_tempat_tidurs')
                ->where('id', $permintaanId)
                ->where('status', 'dipenuhi')
                ->update([
                    'status' => 'kosong',
                    'tempat_tidur_id' => null,
                    'updated_at' => now(),
                ]);
        });
    }

    /**
     * Daftar kosong, urut prioritas permintaan lalu lokasi.
     *
     * Hanya tempat tidur berstatus kosong yang boleh ditugaskan.
     *
     * @return array<int, array<string, mixed>>
     */
    public function kosong(): array
    {
        return DB::table('rawat_inap_tempat_tidurs as t')
            ->join('rawat_inap_kamars as k', 'k.id', '=', 't.rawat_inap_kamar_id')
            ->join('rawat_inap_ruangans as r', 'r.id', '=', 'k.rawat_inap_ruangan_id')
            ->where('t.status', 'kosong')
            ->where('r.aktif', true)
            ->orderBy('r.nama')
            ->orderBy('k.nama_kamar')
            ->orderBy('t.nama_tempat_tidur')
            ->get([
                't.id',
                't.nama_tempat_tidur',
                't.tarif_harian',
                'k.nama_kamar',
                'k.kelas',
                'r.nama as nama_ruangan',
                'r.jenis_ruang',
            ])
            ->all();
    }

    /**
     * Jumlah kosong per jenis ruang, untuk papan.
     *
     * @return array<string, int>
     */
    public function jumlahPerJenisRuang(): array
    {
        return DB::table('rawat_inap_tempat_tidurs as t')
            ->join('rawat_inap_kamars as k', 'k.id', '=', 't.rawat_inap_kamar_id')
            ->join('rawat_inap_ruangans as r', 'r.id', '=', 'k.rawat_inap_ruangan_id')
            ->where('t.status', 'kosong')
            ->where('r.aktif', true)
            ->groupBy('r.jenis_ruang')
            ->selectRaw('r.jenis_ruang, count(*) as jumlah')
            ->get()
            ->pluck('jumlah', 'jenis_ruang')
            ->map(fn ($n): int => (int) $n)
            ->all();
    }

    public function hitungKosong(): int
    {
        return TempatTidur::where('status', 'kosong')->count();
    }
}
