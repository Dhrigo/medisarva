<?php

namespace App\Services\Shared;

use App\Enums\JenisDokumen;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Pembuat nomor dokumen terpusat (N-20.0 generator SIMGOS).
 *
 * SIMGOS menyebarkan generator nomor per modul dengan pola berbeda-beda.
 * Apps Klinik menyatukannya: satu penghitung per jenis per tanggal, dibaca
 * dengan kunci baris supaya aman dari dua petugas menabrak nomor ganda.
 */
final class NomorDokumen
{
    /**
     * Nomor berbentuk `ymd-0001` seperti pola tagihan SIMGOS.
     */
    public function berikut(JenisDokumen $jenis, ?\DateTimeInterface $tanggal = null, int $pad = 4): string
    {
        $tanggal ??= now();
        $tgl = $tanggal->format('Y-m-d');

        return DB::transaction(function () use ($jenis, $tgl, $tanggal, $pad): string {
            // Kunci baris penghitung; bila masih kosong, buat (biar siapa
            // yang kalah lomba sangkut menunggu lalu menaikinya).
            $baris = DB::table('nomor_dokumens')
                ->where('jenis', $jenis->value)
                ->where('tanggal', $tgl)
                ->lockForUpdate()
                ->first();

            if ($baris === null) {
                try {
                    DB::table('nomor_dokumens')->insert([
                        'jenis' => $jenis->value,
                        'tanggal' => $tgl,
                        'urut' => 0,
                    ]);
                } catch (UniqueConstraintViolationException) {
                    // Petugas lain baru saja membuat baris yang sama.
                }

                $baris = DB::table('nomor_dokumens')
                    ->where('jenis', $jenis->value)
                    ->where('tanggal', $tgl)
                    ->lockForUpdate()
                    ->first();
            }

            $urut = ((int) ($baris->urut ?? 0)) + 1;

            DB::table('nomor_dokumens')
                ->where('jenis', $jenis->value)
                ->where('tanggal', $tgl)
                ->update(['urut' => $urut]);

            return $tanggal->format('ymd').'-'.str_pad((string) $urut, $pad, '0', STR_PAD_LEFT);
        });
    }
}
