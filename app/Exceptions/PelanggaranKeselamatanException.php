<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Episode tidak boleh ditutup karena melanggar aturan keselamatan obat.
 *
 * Berbeda dari galat validasi biasa, galat ini berisi daftar aturan yang
 * dilanggar agar petugas dapat memperbaiki data, bukan sekadar mencoba lagi.
 */
final class PelanggaranKeselamatanException extends RuntimeException
{
    /**
     * @param  list<string>  $pelanggaran
     */
    private function __construct(string $pesan, public readonly array $pelanggaran)
    {
        parent::__construct($pesan);
    }

    /**
     * @param  list<string>  $pelanggaran
     */
    public static function dariTemuan(array $pelanggaran): self
    {
        return new self(
            'Finalisasi ditolak karena '.count($pelanggaran).' pelanggaran keselamatan: '
            .implode('; ', $pelanggaran).'.',
            $pelanggaran,
        );
    }

    public static function tidakBolehDilewati(string $namaAturan): self
    {
        return new self("Aturan '{$namaAturan}' tidak dapat dilewati.", []);
    }

    public static function bypassTidakValid(int $indeks): self
    {
        return new self(
            "Indeks bypass {$indeks} tidak menunjuk temuan yang sedang diperiksa.",
            [],
        );
    }

    public static function alasanKosong(): self
    {
        return new self('Bypass aturan keselamatan wajib disertai alasan tertulis.', []);
    }

    public static function statusTidakLolos(string $status): self
    {
        return new self("Resep berstatus '{$status}' tidak dapat diproses lebih lanjut.", []);
    }

    public static function resepKosong(): self
    {
        return new self('Resep tanpa item tidak dapat diverifikasi.', []);
    }

    public static function sudahFinal(): self
    {
        return new self('Kunjungan sudah difinalkan.', []);
    }

    public static function belumFinal(): self
    {
        return new self('Kunjungan belum difinalkan.', []);
    }

    public static function tingkatTidakDidukung(string $tingkat): self
    {
        return new self(
            "Tingkat '{$tingkat}' tidak didukung temuan yang ada. Periksa kembali tanda vital.",
            [],
        );
    }

    public static function komponenTidakSah(string $komponen, int $nilai, int $minimal, int $maksimal): self
    {
        return new self(
            "Nilai {$komponen} {$nilai} di luar batas {$minimal} sampai {$maksimal}.",
            [],
        );
    }

    public static function skorTidakSah(string $nama, int $nilai, int $minimal, int $maksimal): self
    {
        return new self(
            "Skor {$nama} {$nilai} di luar batas {$minimal} sampai {$maksimal}.",
            [],
        );
    }
}
