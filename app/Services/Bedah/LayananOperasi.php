<?php

namespace App\Services\Bedah;

use App\Enums\Bedah\StatusOperasi;
use App\Exceptions\OperasiException;
use App\Models\Bedah\Operasi;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Operasi bedah.
 *
 * Perbaikan dari SIMGOS:
 * - durasi dihitung server dari waktu mulai dan selesai, bukan diisi manual
 * - waktu selesai tidak boleh lebih awal dari waktu mulai
 * - status ditegakkan; operasi tidak dapat kembali ke dijadwalkan
 * - implant wajib tercatat nomor seri bila dipakai
 */
final class LayananOperasi
{
    /**
     * Mulai operasi.
     */
    public function mulai(Operasi $operasi): Operasi
    {
        if (! $operasi->status->bolehKe(StatusOperasi::DalamProses)) {
            throw OperasiException::statusTidakLolos($operasi->status->label());
        }

        $operasi->update(['status' => StatusOperasi::DalamProses]);

        return $operasi;
    }

    /**
     * Selesaikan operasi dan hitung durasi.
     */
    public function selesaikan(Operasi $operasi, string $waktuSelesai): Operasi
    {
        if (! $operasi->status->bolehKe(StatusOperasi::Selesai)) {
            throw OperasiException::statusTidakLolos($operasi->status->label());
        }

        $selesai = CarbonImmutable::parse($waktuSelesai);
        $mulai = CarbonImmutable::instance($operasi->tanggal_mulai);

        if ($selesai->lessThan($mulai)) {
            throw OperasiException::waktuSelesaiLebihAwal();
        }

        return DB::transaction(function () use ($operasi, $selesai, $mulai): Operasi {
            $durasiMenit = $mulai->diffInMinutes($selesai);

            if ($operasi->menggunakan_implan && (blank($operasi->jenis_implan) || blank($operasi->nama_implan) || blank($operasi->no_seri_implan))) {
                throw OperasiException::implanTidakLengkap();
            }

            if (blank($operasi->laporan_operasi)) {
                throw OperasiException::laporanWajib();
            }

            $operasi->update([
                'status' => StatusOperasi::Selesai,
                'tanggal_selesai' => $selesai,
                'durasi_menit' => $durasiMenit,
            ]);

            return $operasi;
        });
    }

    /**
     * Batalkan operasi yang belum dimulai.
     */
    public function batalkan(Operasi $operasi, string $alasan): Operasi
    {
        if (! $operasi->status->bolehKe(StatusOperasi::Batal)) {
            throw OperasiException::statusTidakLolos($operasi->status->label());
        }

        if (trim($alasan) === '') {
            throw OperasiException::alasanWajib();
        }

        $operasi->update([
            'status' => StatusOperasi::Batal,
            'alasan_pembatalan' => $alasan,
        ]);

        return $operasi;
    }
}
