<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Pelayanan (rekonsiliasi obat, skala penilaian) tidak dapat diproses.
 */
final class PelayananException extends RuntimeException
{
    public static function jenisSkalaTidakDikenal(string $jenis): self
    {
        return new self("Jenis skala '{$jenis}' tidak dikenal.");
    }

    public static function rekonsiliasiBelumLengkap(): self
    {
        return new self('Rekonsiliasi obat belum lengkap: ketiga titik (admisi, discharge, transfer) wajib terisi sebelum discharge final.');
    }

    public static function titikSudahAda(): self
    {
        return new self('Rekonsiliasi pada titik ini sudah ada; ubah yang ada, jangan tambah duplikat.');
    }

    public static function komponenTidakValid(string $komponen): self
    {
        return new self("Komponen skala '{$komponen}' tidak dikenali oleh aturan skor.");
    }
}
