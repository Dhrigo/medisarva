<?php

namespace App\Services\Prog;

use App\Models\Prog\StpLaporan;
use App\Models\Prog\StpPenyakit;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Pelaporan mingguan STP/SKDR dengan penanda KLB otomatis.
 *
 * Aturan yang ditegakkan:
 * - minggu epidemiologi wajib 1-53;
 * - klb otomatis true bila konfirmasi >= klb_ambang penyakit;
 * - satu baris per (penyakit, tahun, minggu) via updateOrCreate.
 */
final class LayananSurveilans
{
    /**
     * Catat laporan mingguan; idempoten per kunci unik.
     *
     * @param  array<string, mixed>  $data
     */
    public function laporMingguan(array $data): StpLaporan
    {
        return DB::transaction(function () use ($data): StpLaporan {
            $minggu = (int) ($data['minggu_ke'] ?? 0);

            if ($minggu < 1 || $minggu > 53) {
                throw new RuntimeException('Minggu epidemiologi harus di antara 1-53.');
            }

            $penyakit = StpPenyakit::query()->findOrFail((int) ($data['penyakit_id'] ?? 0));
            $konfirmasi = (int) ($data['konfirmasi'] ?? 0);
            $suspek = (int) ($data['suspek'] ?? 0);

            if ($suspek < 0 || $konfirmasi < 0) {
                throw new RuntimeException('Jumlah suspek/konfirmasi tidak boleh negatif.');
            }

            $klb = $konfirmasi >= (int) $penyakit->klb_ambang;

            return StpLaporan::query()->updateOrCreate(
                [
                    'penyakit_id' => $penyakit->id,
                    'tahun' => (int) ($data['tahun'] ?? 0),
                    'minggu_ke' => $minggu,
                ],
                [
                    'suspek' => $suspek,
                    'konfirmasi' => $konfirmasi,
                    'klb' => $klb,
                ],
            )->fresh();
        });
    }

    /**
     * Semua laporan bertanda KLB pada tahun + minggu tertentu.
     *
     * @return Collection<int, StpLaporan>
     */
    public function daftarAlert(int $tahun, int $minggu): Collection
    {
        return StpLaporan::query()
            ->with('penyakit')
            ->where('tahun', $tahun)
            ->where('minggu_ke', $minggu)
            ->where('klb', true)
            ->latest('id')
            ->get();
    }
}
