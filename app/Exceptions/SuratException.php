<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Surat medis tidak dapat diterbitkan.
 */
final class SuratException extends RuntimeException
{
    public static function sudahAda(string $label): self
    {
        return new self("Surat {$label} untuk kunjungan ini sudah ada.");
    }

    public static function detailTidakLengkap(string $kolom): self
    {
        return new self("Detail surat tidak lengkap: kolom '{$kolom}' wajib diisi.");
    }

    public static function hariTidakValid(): self
    {
        return new self('Jumlah hari sakit hanya mengizinkan bilangan bulat lebih besar dari nol.');
    }
}
