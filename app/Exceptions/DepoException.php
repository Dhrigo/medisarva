<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Depo farmasi tidak dapat diproses.
 */
final class DepoException extends RuntimeException
{
    public static function qtyTidakValid(): self
    {
        return new self('Jumlah harus lebih dari nol.');
    }

    public static function stokTidakDitemukan(string $kodeBarang): self
    {
        return new self("Barang {$kodeBarang} belum tercatat pada depo ini.");
    }

    public static function stokKurang(float $tersedia): self
    {
        return new self(sprintf('Stok tidak mencukupi. Sisa tersedia: %s.', rtrim(rtrim(number_format($tersedia, 2, ',', '.'), '0'), ',')));
    }
}
