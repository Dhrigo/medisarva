<?php

namespace App\Services\Pembayaran;

use App\Enums\JenisDokumen;
use App\Exceptions\PembayaranException;
use App\Models\Module\Pasien\Pasien;
use App\Models\Pembayaran\Deposit;
use App\Models\Pembayaran\Tagihan;
use App\Services\Shared\NomorDokumen;
use Illuminate\Support\Facades\DB;

/**
 * Deposit pasien (N-50.4 SIMGOS).
 *
 * Saldo dipindai dari seluruh kartu deposit (setor dikurangi tarik), bukan
 * berasal dari kolom saldo terakhir, sehingga kas tidak boleh melenceng bila
 * ada pembetulan. Saldo tidak boleh negatif: setiap penarikan melebihi total
 * setor ditolak.
 */
final class LayananDeposit
{
    public function __construct(private NomorDokumen $nomorDokumen) {}

    public function setor(Pasien $pasien, float $nominal, ?string $referensi = null, ?int $petugas = null): Deposit
    {
        if ($nominal <= 0) {
            throw PembayaranException::nominalTidakValid();
        }

        return DB::transaction(function () use ($pasien, $nominal, $referensi, $petugas): Deposit {
            $saldo = $this->saldo($pasien);

            return Deposit::create([
                'nomor' => $this->nomorDokumen->berikut(JenisDokumen::DEPOSIT),
                'pasien_id' => $pasien->id,
                'jenis' => 'setor',
                'nominal' => $nominal,
                'saldo' => $saldo + $nominal,
                'tanggal' => now(),
                'referensi' => $referensi,
                'petugas' => $petugas,
            ]);
        });
    }

    public function tarik(Pasien $pasien, float $nominal, ?string $referensi = null, ?int $petugas = null): Deposit
    {
        if ($nominal <= 0) {
            throw PembayaranException::nominalTidakValid();
        }

        return DB::transaction(function () use ($pasien, $nominal, $referensi, $petugas): Deposit {
            // Kunci baris deposit pasien supaya dua penarikan serentak tidak
            // saling mengalahkan.
            DB::table('pembayaran_deposits')
                ->where('pasien_id', $pasien->id)
                ->lockForUpdate()
                ->get();

            $saldo = $this->saldo($pasien);

            if ($nominal > $saldo) {
                throw PembayaranException::depositSaldoTidakMencukupi();
            }

            return Deposit::create([
                'nomor' => $this->nomorDokumen->berikut(JenisDokumen::DEPOSIT),
                'pasien_id' => $pasien->id,
                'jenis' => 'tarik',
                'nominal' => $nominal,
                'saldo' => $saldo - $nominal,
                'tanggal' => now(),
                'referensi' => $referensi,
                'petugas' => $petugas,
            ]);
        });
    }

    public function saldo(Pasien $pasien): float
    {
        $pos = (float) Deposit::query()->where('pasien_id', $pasien->id)->where('jenis', 'setor')->sum('nominal');
        $neg = (float) Deposit::query()->where('pasien_id', $pasien->id)->where('jenis', 'tarik')->sum('nominal');

        return $pos - $neg;
    }

    /**
     * Membayar tagihan dengan saldo deposit pasien.
     *
     * PENYAMBUNG kasir: mencatat tarik dengan referensi nomor tagihan supaya
     * mutasi uang dan pembayaran menjadi satu transaksi — saldo tidak boleh
     * jatuh negatif dan pembayaran tidak boleh melebihi nilai tagihan.
     */
    public function bayarTagihan(Pasien $pasien, Tagihan $tagihan, float $nominal, ?int $petugas = null): Deposit
    {
        if ($nominal <= 0) {
            throw PembayaranException::nominalTidakValid();
        }

        $totalTagihan = (float) $tagihan->komponens()->sum('total');

        if ($nominal > $totalTagihan) {
            throw new PembayaranException('Pembayaran deposit melebihi nilai tagihan.');
        }

        return $this->tarik($pasien, $nominal, 'BAYAR:'.$tagihan->nomor, $petugas);
    }
}
