<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Hasil laboratorium yang sudah difinalkan tidak boleh ditimpa.
 *
 * Hasil final adalah rekaman yang sudah diverifikasi dan berpotensi sudah
 * dibaca dokter atau pasien. Perubahannya harus melalui alur koreksi (amendment)
 * yang mencatat nilai lama, nilai baru, alasan, serta petugasnya, bukan lewat
 * penyimpanan ulang.
 */
final class HasilLaboratoriFinalException extends RuntimeException
{
    public static function untuk(int $hasilId): self
    {
        return new self(
            "Hasil laboratorium #{$hasilId} sudah difinalkan dan tidak dapat diubah. "
            .'Gunakan alur koreksi hasil bila nilai perlu diperbaiki.'
        );
    }
}
