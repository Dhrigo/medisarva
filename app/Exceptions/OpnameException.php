<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Stok opname tidak dapat dipemproses.
 */
final class OpnameException extends RuntimeException
{
    public static function sudahFinal(): self
    {
        return new self('Opname sudah final dan tidak dapat diproses ulang.');
    }

    public static function sudahBatal(): self
    {
        return new self('Opname sudah dibatalkan.');
    }

    public static function tanpaHasil(): self
    {
        return new self('Opname tidak dapat difinalkan tanpa daftar hitung.');
    }

    public static function stokTidakAda(): self
    {
        return new self('Satu atau lebih baris stok tidak ditemukan.');
    }

    public static function alasanWajib(): self
    {
        return new self('Alasan pembatalan wajib diisi.');
    }
}
