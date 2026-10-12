<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Tenaga medis tidak memenuhi syarat lisensi.
 */
final class SdmException extends RuntimeException
{
    public static function strTidakAktif(string $nama): self
    {
        return new self("Dokter {$nama} tidak memiliki STR aktif; tidak dapat melayani kunjungan.");
    }
}
