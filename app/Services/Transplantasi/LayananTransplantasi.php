<?php

namespace App\Services\Transplantasi;

use App\Models\Transplantasi\AntrianTransplantasi;
use Illuminate\Support\Facades\DB;

/**
 * Pendaftaran dan pencocokan antrean transplantasi organ.
 *
 * Pencocokan memakai FIFO: prioritas tertinggi lebih dulu, lalu tanggal
 * daftar terawal, pada organ dan golongan darah yang sama.
 */
final class LayananTransplantasi
{
    /**
     * Mendaftarkan pasien ke antrean organ.
     *
     * @param  array<string, mixed>  $data
     */
    public function daftar(array $data): AntrianTransplantasi
    {
        return DB::transaction(function () use ($data): AntrianTransplantasi {
            return AntrianTransplantasi::create([
                'pasien_id' => $data['pasien_id'],
                'organ' => $data['organ'],
                'gol_darah' => $data['gol_darah'] ?? null,
                'tanggal_daftar' => $data['tanggal_daftar'],
                'status' => $data['status'] ?? 'menunggu',
                'prioritas' => $data['prioritas'] ?? 0,
            ]);
        });
    }

    /**
     * Mengambil antrean menunggu yang paling berhak atas organ dan golongan darah.
     */
    public function cocokkan(string $organ, ?string $golDarah): ?AntrianTransplantasi
    {
        return DB::transaction(function () use ($organ, $golDarah): ?AntrianTransplantasi {
            $kandidat = AntrianTransplantasi::query()
                ->where('organ', $organ)
                ->where('status', 'menunggu')
                ->when(
                    $golDarah === null,
                    fn ($query) => $query->whereNull('gol_darah'),
                    fn ($query) => $query->where('gol_darah', $golDarah),
                )
                ->orderByDesc('prioritas')
                ->orderBy('tanggal_daftar')
                ->first();

            if ($kandidat === null) {
                return null;
            }

            $kandidat->update(['status' => 'cocok']);

            return $kandidat->refresh();
        });
    }
}
