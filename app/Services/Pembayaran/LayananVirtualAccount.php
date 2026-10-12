<?php

namespace App\Services\Pembayaran;

use App\Enums\JenisDokumen;
use App\Enums\StatusVirtualAccount;
use App\Exceptions\PembayaranException;
use App\Models\Pembayaran\Tagihan;
use App\Models\Pembayaran\VirtualAccount;
use App\Services\Shared\NomorDokumen;
use Illuminate\Support\Facades\DB;

/**
 * Virtual account tagihan (N-50.6).
 *
 * SIMGOS menyiapkan tabel VA tanpa integrasi bank (grep nol di seluruh kode).
 * Apps Klinik memakai struktur yang sama dengan aturan yang ditegakkan server:
 * hanya VA terbit dapat dibayar, nominal wajib cocok persis, dan VA
 * kedaluwarsa tidak menerima pembayaran.
 */
final class LayananVirtualAccount
{
    public function __construct(private NomorDokumen $nomorDokumen) {}

    public function terbit(Tagihan $tagihan, string $akun, ?string $subAkun = null, ?string $bank = null, ?\DateTimeInterface $berakhirPada = null, ?float $nominal = null): VirtualAccount
    {
        return DB::transaction(function () use ($tagihan, $akun, $subAkun, $bank, $berakhirPada, $nominal): VirtualAccount {
            $pembayaranVa = $nominal ?? (float) $tagihan->komponens()->sum('total');

            if ($pembayaranVa <= 0) {
                throw PembayaranException::nominalTidakValid();
            }

            return VirtualAccount::create([
                'nomor' => $this->nomorDokumen->berikut(JenisDokumen::VIRTUAL_ACCOUNT),
                'pembayaran_tagihan_id' => $tagihan->id,
                'pasien_id' => $tagihan->pendaftarans()->first()?->pasien_id,
                'akun' => $akun,
                'sub_akun' => $subAkun,
                'nominal' => $pembayaranVa,
                'bank' => $bank,
                'status' => StatusVirtualAccount::TERBIT,
                'berakhir_pada' => $berakhirPada,
            ]);
        });
    }

    public function tandaiTerbayar(VirtualAccount $va, ?float $nominal = null): VirtualAccount
    {
        return DB::transaction(function () use ($va, $nominal): VirtualAccount {
            if ($va->status !== StatusVirtualAccount::TERBIT) {
                throw PembayaranException::virtualAccountTidakTerbit();
            }

            if ($va->berakhir_pada !== null && $va->berakhir_pada->isPast()) {
                throw PembayaranException::virtualAccountTidakTerbit();
            }

            $dibayar = $nominal ?? (float) $va->nominal;

            if (abs($dibayar - (float) $va->nominal) > 0.001) {
                throw PembayaranException::virtualAccountNominalTidakCocok();
            }

            $va->update([
                'status' => StatusVirtualAccount::DIBAYAR,
                'dibayar_pada' => now(),
                'dibayar_nominal' => $dibayar,
            ]);

            return $va;
        });
    }

    public function kadaluwarsakan(VirtualAccount $va): VirtualAccount
    {
        if ($va->status !== StatusVirtualAccount::TERBIT) {
            throw PembayaranException::virtualAccountTidakTerbit();
        }

        $va->update(['status' => StatusVirtualAccount::KEDALUWARSA]);

        return $va;
    }

    public function batalkan(VirtualAccount $va): VirtualAccount
    {
        if ($va->status !== StatusVirtualAccount::TERBIT) {
            throw PembayaranException::virtualAccountTidakTerbit();
        }

        $va->update(['status' => StatusVirtualAccount::BATAL]);

        return $va;
    }
}
