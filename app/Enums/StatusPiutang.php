<?php

namespace App\Enums;

/**
 * Status piutang pasien atau perusahaan.
 *
 * Meniru pencairan SIMGOS tetapi dengan aturan tegas: angsuran yang melampaui
 * sisa ditolak, dan piutang lunas otomatis menjadi `selesai`.
 */
enum StatusPiutang: string
{
    /** Piutang masih memiliki sisa yang harus dicairkan. */
    case TERBUKA = 'terbuka';

    /** Seluruh nilai sudah terbayar. */
    case SELESAI = 'selesai';

    /** Piutang dibatalkan oleh keuangan dengan alasan. */
    case BATAL = 'batal';

    public function label(): string
    {
        return match ($this) {
            self::TERBUKA => 'Terbuka',
            self::SELESAI => 'Selesai',
            self::BATAL => 'Batal',
        };
    }
}
