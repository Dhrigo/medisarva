<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Visite dokter tidak dapat diproses.
 */
final class VisiteException extends RuntimeException
{
    public static function sudahTerjadwal(): self
    {
        return new self('Visite dokter tersebut sudah terjadwal pada tanggal dan pendaftaran yang sama.');
    }

    public static function hanyaTerjadwalDapatDiselesaikan(): self
    {
        return new self('Hanya visite berstatus terjadwal yang dapat diselesaikan.');
    }

    public static function hanyaTerjadwalDapatDibatalkan(): self
    {
        return new self('Hanya visite berstatus terjadwal yang dapat dibatalkan.');
    }
}
