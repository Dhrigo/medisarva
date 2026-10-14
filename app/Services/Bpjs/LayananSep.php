<?php

namespace App\Services\Bpjs;

use App\Exceptions\SepException;
use App\Models\Bpjs\Sep;
use Illuminate\Support\Facades\DB;

/**
 * Penerbitan SEP.
 *
 * Sengaja lokal: tidak memanggil bridging BPJS. Hasil kirim dicatat di
 * kolom status_bridging saja sampai transport resmi tersedia.
 */
final class LayananSep
{
    /**
     * Status bridging yang diakui.
     *
     * @var list<string>
     */
    private const STATUS_BRIDGING = ['menunggu', 'terkirim', 'sukses', 'gagal'];

    /**
     * Terbitkan SEP baru.
     *
     * @param  array<string, mixed>  $data
     */
    public function terbitkan(array $data, ?int $oleh): Sep
    {
        return DB::transaction(function () use ($data, $oleh): Sep {
            if (Sep::where('no_sep', $data['no_sep'])->exists()) {
                throw SepException::sudahTerbit();
            }

            return Sep::create(array_merge($data, [
                'status' => 'terbit',
                'dibuat_oleh' => $oleh,
            ]));
        });
    }

    /**
     * Perbarui SEP yang belum dihapus.
     *
     * @param  array<string, mixed>  $data
     */
    public function perbarui(Sep $sep, array $data): Sep
    {
        if ($sep->status === 'hapus') {
            throw SepException::tidakBolehUbah();
        }

        unset($data['status'], $data['status_bridging']);

        $sep->update($data);

        return $sep->fresh();
    }

    /**
     * Hapuskan SEP: set status menjadi hapus, bukan hapus baris.
     */
    public function hapuskan(Sep $sep): void
    {
        if ($sep->status === 'hapus') {
            throw SepException::sudahDihapus();
        }

        $sep->update(['status' => 'hapus']);
    }

    /**
     * Tandai hasil kirim bridging tanpa memanggil transport apa pun.
     */
    public function tandaiBridging(Sep $sep, string $status): Sep
    {
        if (! in_array($status, self::STATUS_BRIDGING, true)) {
            throw SepException::statusBridgingTidakValid();
        }

        $sep->update(['status_bridging' => $status]);

        return $sep->fresh();
    }
}
