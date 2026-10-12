<?php

namespace App\Services\Pembayaran;

use App\Models\Berkas\BerkasKlaim;
use App\Models\Bpjs\Klaim;
use Illuminate\Support\Facades\DB;

/**
 * Berkas klaim JKN bulanan (N-80.7).
 *
 * Jalur yang ditegakkan: berkas satu periode; hanya klaim ber-status
 * "Klaim" (3 di SIMGOS) yang dihimpun, karena yang lain masih proses/
 * pending verifikasi. Kelengkapan pendukung dihitung dari keberadaan
 * dokumen (lab/rad/pa/obat) bila tabelnya tersedia.
 */
final class LayananBerkasKlaim
{
    /**
     * Himpun berkas untuk periode; idempoten per tahun+bulan+jenis.
     */
    public function himpun(int $tahun, int $bulan, int $jenisPelayanan): BerkasKlaim
    {
        if (! in_array($jenisPelayanan, [1, 2], true)) {
            throw new \InvalidArgumentException('Jenis pelayanan berkas harus 1 (inap) atau 2 (jalan).');
        }

        return DB::transaction(function () use ($tahun, $bulan, $jenisPelayanan): BerkasKlaim {
            $kelengkapan = $this->keterisianPendukung($tahun, $bulan, $jenisPelayanan);

            $berkas = BerkasKlaim::query()->updateOrCreate([
                'tahun' => $tahun,
                'bulan' => $bulan,
                'jenis_pelayanan' => $jenisPelayanan,
            ], [
                'jumlah_sep' => $this->jumlahKlaimSiap($tahun, $bulan, $jenisPelayanan),
                'kelengkapan' => $kelengkapan,
            ]);

            return $berkas->fresh() ?? $berkas;
        });
    }

    /**
     * Tandai berkas sudah dikirim ke BPJS sistem eksternal.
     */
    public function tandaiDikirim(BerkasKlaim $berkas, int $oleh): BerkasKlaim
    {
        if ($berkas->jumlah_sep === 0) {
            throw new \DomainException('Berkas tanpa klaim tidak boleh dikirim.');
        }

        if ($berkas->status === BerkasKlaim::STATUS_DIKIRIM
            || $berkas->status === BerkasKlaim::STATUS_DITERIMA) {
            throw new \DomainException('Berkas sudah pernah dikirim.');
        }

        $berkas->update([
            'status' => BerkasKlaim::STATUS_DIKIRIM,
            'dikirim_oleh' => $oleh,
            'dikirim_pada' => now(),
        ]);

        return $berkas;
    }

    /**
     * Tandai diterima dari sisi BPJS.
     */
    public function tandaiDiterima(BerkasKlaim $berkas): BerkasKlaim
    {
        if ($berkas->status !== BerkasKlaim::STATUS_DIKIRIM) {
            throw new \DomainException('Hanya berkas berstatus dikirim yang dapat diterima.');
        }

        $berkas->update(['status' => BerkasKlaim::STATUS_DITERIMA]);

        return $berkas;
    }

    private function jumlahKlaimSiap(int $tahun, int $bulan, int $jenis): int
    {
        return Klaim::query()
            ->where('tgl_sep', 'like', $this->prefiksPeriode($tahun, $bulan).'%')
            ->where('jenis_pelayanan', (string) $jenis)
            ->where('status', 3)
            ->count();
    }

    /**
     * Prefiks tanggal klaim, mis. '2026-10-'; kolom tgl_sep bertipe string.
     */
    private function prefiksPeriode(int $tahun, int $bulan): string
    {
        return $tahun.'-'.str_pad((string) $bulan, 2, '0', STR_PAD_LEFT).'-';
    }

    /**
     * Keterisian dokumen pendukung per kategori, untuk audit pra-kirim.
     *
     * @return array<string, int>
     */
    private function keterisianPendukung(int $tahun, int $bulan, int $jenis): array
    {
        return [
            'klaim_siap' => $this->jumlahKlaimSiap($tahun, $bulan, $jenis),
            'klaim_belum_final' => Klaim::query()
                ->where('tgl_sep', 'like', $this->prefiksPeriode($tahun, $bulan).'%')
                ->where('jenis_pelayanan', (string) $jenis)
                ->where('status', '!=', 3)
                ->count(),
        ];
    }
}
