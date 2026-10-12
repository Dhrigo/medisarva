<?php

namespace App\Enums\RawatInap;

/**
 * Status tempat tidur.
 */
enum StatusTempatTidur: string
{
    case Kosong = 'kosong';
    case Terisi = 'terisi';
    case Perbaikan = 'perbaikan';

    public function label(): string
    {
        return match ($this) {
            self::Kosong => 'Kosong',
            self::Terisi => 'Terisi',
            self::Perbaikan => 'Perbaikan',
        };
    }

    public function dapatDiisi(): bool
    {
        return $this === self::Kosong;
    }
}
