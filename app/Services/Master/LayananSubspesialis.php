<?php

namespace App\Services\Master;

use App\Models\Module\Master\Data\Medis\Subspesialis;
use App\Models\Module\SDM\Dokter;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Pemasangan dokter ke subspesialis (pivot dokter_subspesialis).
 *
 * Aturan yang ditegakkan:
 * - dokter dan subspesialis wajib ada, jika tidak RuntimeException;
 * - pasangan dokter + subspesialis bersifat unik (idempoten);
 * - satu dokter hanya boleh punya satu penanda utama dalam satu waktu.
 */
final class LayananSubspesialis
{
    /**
     * Memasang dokter ke subspesialis; baris lama diperbarui, bukan diduplikasi.
     *
     * @return array{dokter_id: int, subspesialis_id: int, utama: bool}
     */
    public function pasang(int $dokterId, int $subspesialisId, bool $utama = false): array
    {
        return DB::transaction(function () use ($dokterId, $subspesialisId, $utama): array {
            if (! Dokter::query()->whereKey($dokterId)->exists()) {
                throw new RuntimeException('Dokter tidak ditemukan.');
            }

            if (! Subspesialis::query()->whereKey($subspesialisId)->exists()) {
                throw new RuntimeException('Subspesialis tidak ditemukan.');
            }

            if ($utama) {
                DB::table('dokter_subspesialis')
                    ->where('dokter_id', $dokterId)
                    ->update(['utama' => false, 'updated_at' => now()]);
            }

            $baris = DB::table('dokter_subspesialis')
                ->where('dokter_id', $dokterId)
                ->where('subspesialis_id', $subspesialisId)
                ->first();

            if ($baris === null) {
                DB::table('dokter_subspesialis')->insert([
                    'dokter_id' => $dokterId,
                    'subspesialis_id' => $subspesialisId,
                    'utama' => $utama,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } else {
                DB::table('dokter_subspesialis')
                    ->where('dokter_id', $dokterId)
                    ->where('subspesialis_id', $subspesialisId)
                    ->update(['utama' => $utama, 'updated_at' => now()]);
            }

            return ['dokter_id' => $dokterId, 'subspesialis_id' => $subspesialisId, 'utama' => $utama];
        });
    }

    /**
     * Melepas dokter dari subspesialis; idempoten tanpa galat bila tidak ada.
     */
    public function lepas(int $dokterId, int $subspesialisId): void
    {
        DB::table('dokter_subspesialis')
            ->where('dokter_id', $dokterId)
            ->where('subspesialis_id', $subspesialisId)
            ->delete();
    }

    /**
     * Daftar dokter pada satu subspesialis beserta penanda utama.
     *
     * @return Collection<int, Dokter>
     */
    public function daftarDokter(int $subspesialisId): Collection
    {
        return Dokter::query()
            ->join('dokter_subspesialis', 'dokter_subspesialis.dokter_id', '=', 'dokters.id')
            ->where('dokter_subspesialis.subspesialis_id', $subspesialisId)
            ->orderBy('dokters.nama')
            ->select('dokters.*', 'dokter_subspesialis.utama as utama')
            ->get();
    }
}
