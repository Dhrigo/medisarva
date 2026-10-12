<?php

namespace App\Enums\Gudang;

/**
 * Status stock opname.
 *
 * SIMGOS memakai ENUM MySQL asli di satu tempat saja, padahal ini benar untuk
 * state machine. Apps Klinik memakai enum bahasa, dan menegakkan transisi:
 * final tidak dapat berubah lagi karena mutasi sudah dibuat.
 */
enum StatusOpname: string
{
    case Batal = 'batal';
    case Proses = 'proses';
    case Final = 'final';

    public function label(): string
    {
        return match ($this) {
            self::Batal => 'Batal',
            self::Proses => 'Proses',
            self::Final => 'Final',
        };
    }

    /**
     * Bila final, selisih menjadi penyesuaian stok dan dibuat mutasinya.
     */
    public function sudahFinal(): bool
    {
        return $this === self::Final;
    }
}
