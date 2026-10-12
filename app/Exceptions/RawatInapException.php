<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Rawat inap tidak dapat diproses.
 */
final class RawatInapException extends RuntimeException
{
    public static function tempatTidurTidakKosong(): self
    {
        return new self('Tempat tidur sudah tidak kosong. Cari tempat lain.');
    }

    public static function permintaanSudahTepat(): self
    {
        return new self('Permintaan sudah dipenuhi dan tidak dapat diproses ulang.');
    }

    public static function alasanWajib(): self
    {
        return new self('Alasan wajib diisi.');
    }

    public static function permintaanTidakDipenuhi(): self
    {
        return new self('Permintaan tempat tidur tidak berstatus dipenuhi; tidak ada tempat tidur untuk dilepas.');
    }
}
