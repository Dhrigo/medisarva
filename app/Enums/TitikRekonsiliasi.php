<?php

namespace App\Enums;

/**
 * Tiga titik rekonsiliasi obat.
 *
 * RENCANA-IMPLEMENTASI temuan #15: rekonsiliasi obat 3 titik wajib ditiru dari
 * SIMGOS (admisi, discharge, transfer). Kolom `titik` mengikuti istilah ini
 * sehingga aturan tidak dapat menyebar pada nama kolom.
 */
enum TitikRekonsiliasi: string
{
    case ADMISI = 'admisi';

    /** Perencanaan saat pasien akan pulang (discharge). */
    case DISCHARGE = 'discharge';

    /** Alih-rutin pasien antar satuan/unit ruang. */
    case TRANSFER = 'transfer';

    public function label(): string
    {
        return match ($this) {
            self::ADMISI => 'Admisi',
            self::DISCHARGE => 'Discharge',
            self::TRANSFER => 'Transfer',
        };
    }
}
