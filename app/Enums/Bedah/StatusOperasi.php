<?php

namespace App\Enums\Bedah;

/**
 * Siklus hidup operasi.
 *
 * SIMGOS tidak punya state machine (CRUD murni), sehingga status operasi tidak
 * ditegakkan. Apps Klinik menegakkan bahwa operasi tidak dapat kembali ke
 * dijadwalkan setelah dimulai.
 */
enum StatusOperasi: string
{
    case Dijadwalkan = 'dijadwalkan';
    case DalamProses = 'dalam_proses';
    case Selesai = 'selesai';
    case Batal = 'batal';

    public function bolehKe(self $tujuan): bool
    {
        return match ($this) {
            self::Dijadwalkan => in_array($tujuan, [self::DalamProses, self::Batal], true),
            self::DalamProses => $tujuan === self::Selesai,
            self::Selesai, self::Batal => false,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Dijadwalkan => 'Dijadwalkan',
            self::DalamProses => 'Dalam Proses',
            self::Selesai => 'Selesai',
            self::Batal => 'Batal',
        };
    }
}
