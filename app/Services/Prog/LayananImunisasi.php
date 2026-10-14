<?php

namespace App\Services\Prog;

use App\Models\Prog\ImunisasiJadwal;
use App\Models\Prog\ImunisasiRiwayat;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Pencatatan imunisasi mengacu jadwal IDAI 2024.
 *
 * Aturan yang ditegakkan:
 * - satu dosis (pasien + vaksin + dosis_ke) hanya tercatat sekali;
 * - status anak dihitung dari usia bulan terhadap usia minimal jadwal;
 * - seluruh tulis dibungkus transaksi basis data.
 */
final class LayananImunisasi
{
    /**
     * Menambah baris jadwal imunisasi.
     *
     * @param  array<string, mixed>  $data
     */
    public function tambahJadwal(array $data): ImunisasiJadwal
    {
        return DB::transaction(function () use ($data): ImunisasiJadwal {
            return ImunisasiJadwal::create($data);
        });
    }

    /**
     * Mencatat riwayat pemberian; menolak dosis duplikat.
     *
     * @param  array<string, mixed>  $data
     */
    public function catatRiwayat(array $data): ImunisasiRiwayat
    {
        return DB::transaction(function () use ($data): ImunisasiRiwayat {
            $pasienId = (int) ($data['pasien_id'] ?? 0);
            $vaksin = (string) ($data['vaksin'] ?? '');
            $dosisKe = (int) ($data['dosis_ke'] ?? 1);

            $duplikat = ImunisasiRiwayat::query()
                ->where('pasien_id', $pasienId)
                ->where('vaksin', $vaksin)
                ->where('dosis_ke', $dosisKe)
                ->exists();

            if ($duplikat) {
                throw new RuntimeException('Dosis vaksin ini sudah tercatat untuk pasien tersebut.');
            }

            return ImunisasiRiwayat::create([
                'pasien_id' => $pasienId,
                'jadwal_id' => $data['jadwal_id'] ?? null,
                'vaksin' => $vaksin,
                'dosis_ke' => $dosisKe,
                'tanggal' => $data['tanggal'],
                'usia_bulan' => $data['usia_bulan'] ?? null,
                'merk' => $data['merk'] ?? null,
                'no_batch' => $data['no_batch'] ?? null,
                'tempat' => $data['tempat'] ?? null,
                'petugas' => $data['petugas'] ?? null,
                'reaksi' => $data['reaksi'] ?? null,
            ]);
        });
    }

    /**
     * Status imunisasi anak per jadwal: sudah bila ada riwayat, belum bila
     * usia di bawah usia minimal, terlambat bila lewat toleransi 1 bulan.
     *
     * @return list<array{vaksin: string, dosis_ke: int, status: string}>
     */
    public function statusAnak(int $pasienId, mixed $tanggalLahir, mixed $sampaiTanggal = null): array
    {
        $lahir = $tanggalLahir instanceof Carbon ? $tanggalLahir : Carbon::parse((string) $tanggalLahir);
        $sampai = $sampaiTanggal === null
            ? Carbon::now()
            : ($sampaiTanggal instanceof Carbon ? $sampaiTanggal : Carbon::parse((string) $sampaiTanggal));

        $usiaBulan = $lahir->greaterThan($sampai) ? 0 : (int) $lahir->diffInMonths($sampai);

        $jadwals = ImunisasiJadwal::query()
            ->orderBy('usia_bulan_min')
            ->orderBy('vaksin')
            ->orderBy('dosis_ke')
            ->get();

        $sudah = ImunisasiRiwayat::query()
            ->where('pasien_id', $pasienId)
            ->get(['vaksin', 'dosis_ke'])
            ->map(fn ($baris): string => $baris->vaksin.'#'.((int) $baris->dosis_ke))
            ->flip();

        $hasil = [];

        foreach ($jadwals as $jadwal) {
            $kunci = $jadwal->vaksin.'#'.((int) $jadwal->dosis_ke);

            if ($sudah->has($kunci)) {
                $status = 'sudah';
            } elseif ($usiaBulan < (int) $jadwal->usia_bulan_min) {
                $status = 'belum';
            } elseif ($usiaBulan > ((int) $jadwal->usia_bulan_min + 1)) {
                $status = 'terlambat';
            } else {
                $status = 'belum';
            }

            $hasil[] = [
                'vaksin' => $jadwal->vaksin,
                'dosis_ke' => (int) $jadwal->dosis_ke,
                'status' => $status,
            ];
        }

        return $hasil;
    }
}
