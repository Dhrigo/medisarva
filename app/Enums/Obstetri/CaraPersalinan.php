<?php

namespace App\Enums\Obstetri;

/**
 * Cara persalinan.
 *
 * Limit berdasarkan standar: spontan, forseps, vacuum, sectio caesarea,
 * dan split presentasi kembar.
 */
enum CaraPersalinan: string
{
    case Spontan = 'spontan';
    case Forseps = 'forseps';
    case Vacuum = 'vacuum';
    case SectioCaesarea = 'sectio_caesarea';

    public function label(): string
    {
        return match ($this) {
            self::Spontan => 'Spontan',
            self::Forseps => 'Forseps',
            self::Vacuum => 'Vacuum Extraction',
            self::SectioCaesarea => 'Sectio Caesarea',
        };
    }

    public static function nilai(): array
    {
        return array_column(self::cases(), 'value');
    }
}
