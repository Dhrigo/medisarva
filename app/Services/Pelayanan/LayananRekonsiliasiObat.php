<?php

namespace App\Services\Pelayanan;

use App\Enums\TitikRekonsiliasi;
use App\Exceptions\PelayananException;
use App\Models\Module\Pemdaftaran\Pendaftaran;
use App\Models\Pelayanan\RekonsiliasiObat;
use Illuminate\Support\Facades\DB;

/**
 * Rekonsiliasi obat tiga titik (temuan #15 RENCANA-IMPLEMENTASI).
 *
 * SIMGOS menyediakan endpoint rekonsiliasi pada admisi, discharge, dan
 * transfer; Apps Klinik mewajibkan ketiganya sebelum discharge final
 * kunjungan rawat inap. Satu baris per kunjungan per titik.
 *
 * @param  list<array{name: string, dosis: string, rute: string, frekuensi: string, berlanjut: bool}>  $daftar
 */
final class LayananRekonsiliasiObat
{
    public function catat(Pendaftaran $pendaftaran, TitikRekonsiliasi $titik, array $daftar, ?string $catatan = null, ?int $dibuatOleh = null): RekonsiliasiObat
    {
        if ($daftar === []) {
            throw new PelayananException('Daftar obat rekonsiliasi tidak boleh kosong.');
        }

        foreach ($daftar as $baris) {
            if (! isset($baris['name'], $baris['dosis'], $baris['rute'])) {
                throw new PelayananException('Setiap baris obat wajib memiliki nama, dosis, dan rute.');
            }
        }

        return DB::transaction(function () use ($pendaftaran, $titik, $daftar, $catatan, $dibuatOleh): RekonsiliasiObat {
            $update = RekonsiliasiObat::updateOrCreate([
                'pendaftaran_id' => $pendaftaran->id,
                'titik' => $titik->value,
            ], [
                'daftar' => $daftar,
                'catatan' => $catatan,
                'dibuat_oleh' => $dibuatOleh,
            ]);

            return $update;
        });
    }

    /**
     * Gerbang sebelum discharge final: ketiga titik wajib terisi.
     *
     * @param  list<TitikRekonsiliasi>  $wajib
     */
    public function periksaKelengkapan(Pendaftaran $pendaftaran, ?array $wajib = null): void
    {
        $wajib ??= [TitikRekonsiliasi::ADMISI, TitikRekonsiliasi::DISCHARGE, TitikRekonsiliasi::TRANSFER];

        $ada = RekonsiliasiObat::query()
            ->where('pendaftaran_id', $pendaftaran->id)
            ->pluck('titik')
            ->all();

        $adaLayak = array_map(static fn (TitikRekonsiliasi $t): string => $t->value, $ada);

        foreach ($wajib as $titik) {
            if (! in_array($titik->value, $adaLayak, true)) {
                throw PelayananException::rekonsiliasiBelumLengkap();
            }
        }
    }
}
