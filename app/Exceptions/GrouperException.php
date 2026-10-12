<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Hasil grouping INA-CBG tidak dapat diproses.
 */
final class GrouperException extends RuntimeException
{
    public static function tagihanHarusTerkunci(): self
    {
        return new self('Tagihan harus terkunci sebelum grouping; rincian harus sudah ditetapkan.');
    }

    public static function kodeTidakAda(string $kode, string $regional, int $kelas, int $jenis): self
    {
        return new self(
            "Tarif INA-CBG {$kode} (regional {$regional}, kelas {$kelas}, jenis {$jenis}) tidak ditemukan pada katalog.",
        );
    }

    public static function kelasTidakValid(): self
    {
        return new self('Kelas rawat harus 1, 2, atau 3.');
    }

    public static function jenisTidakValid(): self
    {
        return new self('Jenis pelayanan harus 1 (rawat inap) atau 2 (rawat jalan).');
    }

    public static function komponenKosong(): self
    {
        return new self('Tagihan tanpa komponen tidak dapat di-grouping.');
    }

    public static function tanpaKunjungan(): self
    {
        return new self('Tagihan tanpa pendaftaran tidak dapat di-grouping.');
    }
}
