<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Stok tidak cukup untuk memenuhi permintaan Surrender.
 *
 * Menyimpan nilai yang diminta dan yang tersedia agar pesan dapat menyebut
 * keduanya, bukan sekadar "gagal".
 */
final class StokApotekTidakCukupException extends RuntimeException
{
    private function __construct(
        string $pesan,
        public readonly string $kodeBarang,
        public readonly float $diminta,
        public readonly float $tersedia,
    ) {
        parent::__construct($pesan);
    }

    public static function untuk(string $kodeBarang, float $diminta, float $tersedia): self
    {
        $tersedia = max($tersedia, 0.0);

        return new self(
            sprintf(
                'Stok %s tidak cukup. Diminta %s, tersedia %s.',
                $kodeBarang,
                self::format($diminta),
                self::format($tersedia),
            ),
            $kodeBarang,
            $diminta,
            $tersedia,
        );
    }

    private static function format(float $nilai): string
    {
        $teks = number_format($nilai, 4, '.', '');

        return str_contains($teks, '.') ? rtrim(rtrim($teks, '0'), '.') : $teks;
    }
}
