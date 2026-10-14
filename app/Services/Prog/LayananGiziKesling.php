<?php

namespace App\Services\Prog;

use App\Models\Prog\GiziAcuan;
use App\Models\Prog\GiziPenimbangan;
use App\Models\Prog\KeslingPemeriksaan;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Penimbangan balita posyandu, acuan tumbuh median, dan
 * pencatatan pemeriksaan kesehatan lingkungan.
 *
 * Aturan yang ditegakkan:
 * - status gizi dihitung server dari rasio terhadap median acuan
 *   sesuai jenis kelamin, bukan dari input pengguna;
 * - acuan bulan terdekat dipakai bila bulan pas tidak tersedia;
 * - kategori: rasio >= 0.9 normal, 0.8-0.9 kurang, < 0.8 buruk.
 */
final class LayananGiziKesling
{
    public const NORMAL = 'normal';

    public const KURANG = 'kurang';

    public const BURUK = 'buruk';

    /**
     * Mencatat penimbangan balita sekaligus mengisi status gizi
     * dari rasio BB/TB terhadap median acuan.
     *
     * @param  array<string, mixed>  $data
     */
    public function timbang(array $data): GiziPenimbangan
    {
        return DB::transaction(function () use ($data): GiziPenimbangan {
            $umur = (int) ($data['umur_bulan'] ?? 0);
            $jk = strtoupper((string) ($data['jk'] ?? 'L'));
            $bb = (float) ($data['bb'] ?? 0);
            $tb = isset($data['tb']) && $data['tb'] !== null && $data['tb'] !== ''
                ? (float) $data['tb']
                : null;

            if ($bb <= 0) {
                throw new RuntimeException('Berat badan penimbangan harus lebih dari nol.');
            }

            $acuan = GiziAcuan::query()->where('bulan', $umur)->first()
                ?? GiziAcuan::query()->orderByRaw('ABS(bulan - ?)', [$umur])->first();

            if ($acuan === null) {
                throw new RuntimeException('Acuan gizi belum tersedia untuk umur tersebut.');
            }

            $bbMedian = $jk === 'P' ? (float) $acuan->bb_median_p : (float) $acuan->bb_median_l;
            $tbMedian = $jk === 'P' ? (float) $acuan->tb_median_p : (float) $acuan->tb_median_l;

            $rasioBb = $bbMedian > 0 ? $bb / $bbMedian : 0;
            $statusBbU = self::kategori($rasioBb);

            $statusTbU = null;
            $statusBbTb = $statusBbU;

            if ($tb !== null && $tb > 0) {
                $rasioTb = $tbMedian > 0 ? $tb / $tbMedian : 0;
                $statusTbU = self::kategori($rasioTb);
                $statusBbTb = self::kategori(min($rasioBb, $rasioTb));
            }

            return GiziPenimbangan::create([
                'pasien_id' => $data['pasien_id'],
                'tanggal' => $data['tanggal'],
                'umur_bulan' => $umur,
                'jk' => $jk,
                'bb' => $bb,
                'tb' => $tb,
                'status_bb_u' => $statusBbU,
                'status_tb_u' => $statusTbU,
                'status_bb_tb' => $statusBbTb,
                'petugas' => $data['petugas'] ?? null,
            ]);
        });
    }

    /**
     * Kategori status gizi dari rasio terhadap median acuan.
     */
    public static function kategori(float $rasio): string
    {
        if ($rasio >= 0.9) {
            return self::NORMAL;
        }

        if ($rasio >= 0.8) {
            return self::KURANG;
        }

        return self::BURUK;
    }

    /**
     * Menyimpan atau memperbarui acuan median untuk satu bulan usia.
     *
     * @param  array<string, mixed>  $data
     */
    public function kelolaAcuan(array $data): GiziAcuan
    {
        return DB::transaction(function () use ($data): GiziAcuan {
            return GiziAcuan::updateOrCreate(
                ['bulan' => (int) $data['bulan']],
                [
                    'bb_median_l' => (float) $data['bb_median_l'],
                    'bb_median_p' => (float) $data['bb_median_p'],
                    'tb_median_l' => (float) $data['tb_median_l'],
                    'tb_median_p' => (float) $data['tb_median_p'],
                ],
            );
        });
    }

    /**
     * Mencatat pemeriksaan kesehatan lingkungan.
     *
     * @param  array<string, mixed>  $data
     */
    public function catatKesling(array $data): KeslingPemeriksaan
    {
        return DB::transaction(function () use ($data): KeslingPemeriksaan {
            return KeslingPemeriksaan::create([
                'jenis' => $data['jenis'],
                'lokasi' => $data['lokasi'],
                'tanggal' => $data['tanggal'],
                'hasil' => $data['hasil'],
                'tindak_lanjut' => $data['tindak_lanjut'] ?? null,
                'petugas' => $data['petugas'] ?? null,
            ]);
        });
    }
}
