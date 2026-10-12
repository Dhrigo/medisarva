<?php

namespace App\Enums;

/**
 * Jenis dokumen yang diberi nomor oleh pembuat nomor terpusat.
 *
 * SIMGOS menaruh penomoran per modul dengan pola berbeda-beda; Apps Klinik
 * menyatukannya ke satu tabel penghitung `nomor_dokumens` (per jenis, per hari).
 */
enum JenisDokumen: string
{
    case TAGIHAN = 'tagihan';
    case PIUTANG = 'piutang';
    case DEPOSIT = 'deposit';
    case VIRTUAL_ACCOUNT = 'virtual_account';
    case SURAT_SAKIT = 'surat_sakit';
    case SURAT_SEHAT = 'surat_sehat';
    case SURAT_KELAHIRAN = 'surat_kelahiran';
    case SURAT_OPNAME = 'surat_opname';
    case SURAT_TRANSFER = 'surat_transfer';

    /**
     * @return list<string>
     */
    public static function semuaNilai(): array
    {
        return array_map(static fn (self $jenis): string => $jenis->value, self::cases());
    }
}
