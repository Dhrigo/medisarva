<?php

namespace App\Enums\Radiologi;

/**
 * Tingkat kegentingan pemeriksaan radiologi.
 *
 * Berbeda dari laboratorium yang hanya membedakan cito atau tidak, radiologi
 * membedakan kedalaman kegentingan karena waktu tempuhnya menentukan keputusan
 * klinis: rutin dijadwalkan, segera diprioritaskan pada antrean hari itu, dan
 * darurat mengatasi antrean lainnya.
 */
enum PrioritasRadiologi: string
{
    case Rutin = 'rutin';
    case Segera = 'segera';
    case Darurat = 'darurat';

    public function label(): string
    {
        return match ($this) {
            self::Rutin => 'Rutin',
            self::Segera => 'Segera',
            self::Darurat => 'Darurat',
        };
    }

    /**
     * Batas waktu pelayanan dalam jam, untuk pengawasan antrean.
     */
    public function batasJam(): int
    {
        return match ($this) {
            self::Rutin => 24,
            self::Segera => 4,
            self::Darurat => 1,
        };
    }

    /**
     * Nilai perbandingan: rutin paling kecil, darurat paling besar.
     */
    public function bobot(): int
    {
        return match ($this) {
            self::Rutin => 1,
            self::Segera => 2,
            self::Darurat => 3,
        };
    }

    public function lebihMendesakDari(self $lainnya): bool
    {
        return $this->bobot() > $lainnya->bobot();
    }
}
