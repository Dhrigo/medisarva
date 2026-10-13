<?php

namespace App\Services\Tarif;

/**
 * Hasil resolusi harga tindakan: nilai harga + jejak sumber + bukti SK.
 */
final class HargaTarif
{
    public function __construct(
        public readonly float $harga,
        public readonly string $sumber,
        public readonly ?string $nomorSk,
        public readonly ?string $tanggalSk,
    ) {}
}
