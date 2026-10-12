<?php

namespace App\Enums;

/**
 * Status virtual account pengeluaran tagihan.
 *
 * SIMGOS menyiapkan tabel `penerbitan_virtual_account` tanpa integrasi bank
 * sama sekali; Apps Klinik menegakkan aturan statusnya di server sehingga
 * integrasi bank dapat disambung tanpa menjahit ulang.
 */
enum StatusVirtualAccount: string
{
    case TERBIT = 'terbit';

    case DIBAYAR = 'dibayar';

    case KEDALUWARSA = 'kedaluwarsa';

    case BATAL = 'batal';

    public function label(): string
    {
        return match ($this) {
            self::TERBIT => 'Terbit',
            self::DIBAYAR => 'Dibayar',
            self::KEDALUWARSA => 'Kedaluwarsa',
            self::BATAL => 'Batal',
        };
    }
}
