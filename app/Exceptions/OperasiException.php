<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Operasi bedah tidak dapat diproses.
 */
final class OperasiException extends RuntimeException
{
    public static function statusTidakLolos(string $status): self
    {
        return new self("Operasi berstatus '{$status}' tidak dapat diproses lebih lanjut.");
    }

    public static function waktuSelesaiLebihAwal(): self
    {
        return new self('Waktu selesai tidak boleh lebih awal dari waktu mulai.');
    }

    public static function implanTidakLengkap(): self
    {
        return new self('Operasi memakai implan, tetapi jenis, nama, atau nomor seri implan belum terisi.');
    }

    public static function laporanWajib(): self
    {
        return new self('Laporan operasi wajib diisi sebelum operasi diselesaikan.');
    }

    public static function alasanWajib(): self
    {
        return new self('Alasan pembatalan operasi wajib diisi.');
    }
}
