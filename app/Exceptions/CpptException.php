<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Entri CPPT tidak dapat diproses.
 */
final class CpptException extends RuntimeException
{
    public static function sudahFinal(): self
    {
        return new self('Entri sudah final dan tidak dapat difinalkan ulang.');
    }

    public static function kosong(): self
    {
        return new self('Entri CPPT tidak boleh kosong. Isi minimal satu bagian SOAP.');
    }

    public static function terkunci(): self
    {
        return new self(
            'Entri sudah final dan terkunci. Koreksi ditulis sebagai entri baru yang merujuk entri ini.'
        );
    }

    public static function belumFinal(): self
    {
        return new self('Entri belum final sehingga tidak dapat diverifikasi atau dikoreksi.');
    }

    public static function sudahDiverifikasi(): self
    {
        return new self('Entri sudah diverifikasi dan tidak dapat diverifikasi ulang.');
    }

    public static function bukanDpjp(): self
    {
        return new self('Verifikasi CPPT hanya dapat dilakukan oleh DPJP terkait.');
    }
}
