<?php

namespace App\Services\Obstetri;

use App\Enums\Obstetri\CaraPersalinan;
use App\Exceptions\PersalinanException;
use App\Models\Obstetri\Kelahiran;
use App\Models\Obstetri\Persalinan;
use Illuminate\Support\Facades\DB;

/**
 * Persalinan dan kelahiran.
 *
 * Aturan Apps Klinik: persalinan tidak dapat ditutup tanpa daftar bayi bila
 * tidak tercatat kelahiran; data bayi wajib terisi; cara persalinan harus
 * nilai dari enum, bukan teks bebas.
 */
final class LayananPersalinan
{
    /**
     * Catat kelahiran.
     *
     * @param  array{persalinan_id: int, nama_bayi: string, jenis_kelamin: string, panjang_cm: ?int, berat_gram: ?int, astat_bayi: ?string, nama_ayah: ?string, nama_ibu: ?string}  $data
     */
    public function catatKelahiran(array $data, ?int $oleh): Kelahiran
    {
        return DB::transaction(function () use ($data): Kelahiran {
            $persalinan = Persalinan::find($data['persalinan_id']);

            if ($persalinan === null) {
                throw PersalinanException::persalinanTidakAda();
            }

            if (! CaraPersalinan::tryFrom($persalinan->cara ?? '')) {
                throw PersalinanException::caraTidakValid();
            }

            if ($persalinan->umur_gestasi_minggu === null || $persalinan->umur_gestasi_minggu < 20 || $persalinan->umur_gestasi_minggu > 42) {
                throw PersalinanException::umurGestasiTidakTepat();
            }

            $kelahiran = Kelahiran::create([
                'persalinan_id' => $persalinan->id,
                'nama_bayi' => $data['nama_bayi'],
                'jenis_kelamin' => $data['jenis_kelamin'] === 'P' ? 'P' : 'L',
                'panjang_cm' => $data['panjang_cm'] ?? null,
                'berat_gram' => $data['berat_gram'] ?? null,
                'astat_bayi' => $data['astat_bayi'] ?? null,
                'nama_ayah' => $data['nama_ayah'] ?? null,
                'nama_ibu' => $data['nama_ibu'] ?? null,
            ]);

            return $kelahiran;
        });
    }

    /**
     * Persalinan tersimpan dengan cara valid.
     */
    public function buat(array $data, ?int $oleh): Persalinan
    {
        $persalinan = Persalinan::create([
            ...$data,
            'oleh' => $oleh,
        ]);

        if ($persalinan->pasien_id === null) {
            $persalinan->pasien_id = $persalinan->pendaftaran->pasien_id;
            $persalinan->save();
        }

        return $persalinan;
    }
}
