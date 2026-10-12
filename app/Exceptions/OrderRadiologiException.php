<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Order radiologi tidak dapat diproses.
 */
final class OrderRadiologiException extends RuntimeException
{
    private function __construct(string $pesan)
    {
        parent::__construct($pesan);
    }

    public static function statusTidakLolos(string $status): self
    {
        return new self("Order berstatus '{$status}' tidak dapat diproses lebih lanjut.");
    }

    public static function orderKosong(): self
    {
        return new self('Order tanpa pemeriksaan tidak dapat diverifikasi.');
    }

    public static function kehamilanBelumDiketahui(): self
    {
        return new self(
            'Status kehamilan pasien belum diketahui. Pemeriksaan radiologi tidak boleh '
            .'diverifikasi tanpa informasi ini karena menentukan pemaparan radiasi.',
        );
    }

    public static function hasilKosong(): self
    {
        return new self('Bacaan radiolog belum diisi. Order tidak dapat ditutup tanpa temuan maupun kesan.');
    }

    public static function catatanWajib(): self
    {
        return new self('Pembatalan order wajib disertai keterangan.');
    }
}
