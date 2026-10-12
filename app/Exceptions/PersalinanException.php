<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Persalinan tidak dapat diproses.
 */
final class PersalinanException extends RuntimeException
{
    public static function persalinanTidakAda(): self
    {
        return new self('Persalinan tidak ditemukan.');
    }

    public static function caraTidakValid(): self
    {
        return new self('Cara persalinan belum tercatat atau tidak dikenal sistem.');
    }

    public static function umurGestasiTidakTepat(): self
    {
        return new self('Umur gestasi berada di luar batas wajar 20 sampai 42 minggu.');
    }

    public static function dataBayiWajib(): self
    {
        return new self('Nama dan jenis kelamin bayi wajib diisi.');
    }
}
