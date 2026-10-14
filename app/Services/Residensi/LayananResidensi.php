<?php

namespace App\Services\Residensi;

use App\Models\Residensi\JadwalResidensi;
use App\Models\Residensi\LogbookResidensi;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Penjadwalan residen dan verifikasi logbook.
 *
 * Satu residen tidak dijadwalkan dua kali pada unit dan tanggal yang sama;
 * logbook kegiatan disahkan oleh pembimbing.
 */
final class LayananResidensi
{
    /**
     * Menjadwalkan residen; bentrok unit+tanggal ditolak.
     *
     * @param  array<string, mixed>  $data
     */
    public function jadwalkan(array $data): JadwalResidensi
    {
        return DB::transaction(function () use ($data): JadwalResidensi {
            $bentrok = JadwalResidensi::query()
                ->where('residen_id', $data['residen_id'])
                ->whereDate('tanggal', $data['tanggal'])
                ->where('unit', $data['unit'])
                ->exists();

            if ($bentrok) {
                throw new RuntimeException('Jadwal residen bentrok pada tanggal dan unit tersebut.');
            }

            return JadwalResidensi::create([
                'residen_id' => $data['residen_id'],
                'pembimbing_id' => $data['pembimbing_id'] ?? null,
                'unit' => $data['unit'],
                'tanggal' => $data['tanggal'],
                'status' => $data['status'] ?? 'terjadwal',
            ]);
        });
    }

    /**
     * Mengesahkan logbook kegiatan oleh pembimbing.
     */
    public function verifikasiLogbook(LogbookResidensi $logbook, ?int $oleh = null): LogbookResidensi
    {
        return DB::transaction(function () use ($logbook, $oleh): LogbookResidensi {
            $logbook->update([
                'diverifikasi' => true,
                'diverifikasi_oleh' => $oleh,
            ]);

            return $logbook->refresh();
        });
    }
}
