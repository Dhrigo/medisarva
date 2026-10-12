<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Tagihan tidak dapat dipemproses.
 */
final class PembayaranException extends RuntimeException
{
    public static function kunjunganBelumFinal(): self
    {
        return new self('Ada kunjungan yang belum difinal. Tagihan tidak dapat dibuat sebelum kunjungan selesai.');
    }

    public static function terkunci(): self
    {
        return new self('Tagihan sudah dikunci. Rincian tidak dapat diubah.');
    }

    public static function tidakAdaRincian(): self
    {
        return new self('Tagihan tanpa rincian tidak dapat dikunci.');
    }

    public static function piutangTidakTerbuka(): self
    {
        return new self('Piutang sudah selesai atau batal; tidak menerima angsuran baru.');
    }

    public static function nominalTidakValid(): self
    {
        return new self('Nominal harus lebih besar dari nol.');
    }

    public static function angsuranMelebihiSisa(): self
    {
        return new self('Angsuran melebihi sisa piutang.');
    }

    public static function depositSaldoTidakMencukupi(): self
    {
        return new self('Saldo deposit pasien tidak mencukupi untuk penarikan.');
    }

    public static function diskonMelebihiTagihan(): self
    {
        return new self('Total diskon melebihi nilai tagihan.');
    }

    public static function virtualAccountTidakTerbit(): self
    {
        return new self('Virtual account sudah tidak terbit; statusnya tidak dapat diubah.');
    }

    public static function virtualAccountNominalTidakCocok(): self
    {
        return new self('Nominal bayar tidak sesuai nominal virtual account.');
    }
}
