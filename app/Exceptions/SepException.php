<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * SEP tidak dapat diproses.
 */
final class SepException extends RuntimeException
{
    public static function sudahTerbit(): self
    {
        return new self('No. SEP sudah terbit dan tidak dapat diterbitkan ulang.');
    }

    public static function tidakBolehUbah(): self
    {
        return new self('SEP berstatus hapus dan tidak dapat diubah.');
    }

    public static function sudahDihapus(): self
    {
        return new self('SEP sudah dihapus.');
    }

    public static function statusBridgingTidakValid(): self
    {
        return new self('Status bridging tidak dikenal.');
    }
}
