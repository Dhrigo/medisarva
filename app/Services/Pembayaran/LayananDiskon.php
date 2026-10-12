<?php

namespace App\Services\Pembayaran;

use App\Enums\JenisDiskon;
use App\Exceptions\PembayaranException;
use App\Models\Pembayaran\Diskon;
use App\Models\Pembayaran\Piutang;
use App\Models\Pembayaran\Tagihan;
use Illuminate\Support\Facades\DB;

/**
 * Diskon pada tagihan (N-50.3 SIMGOS).
 *
 * SIMGOS memisahkan diskon dokter dari diskon administrasi (getTotalDiskonDokter
 * berbeda dari getTotalDiskon). Apps Klinik menegakkan lebih jauh:
 * diskon dokter wajib menyebut dokter, diskon administrasi tidak boleh
 * mengkait dokter, dan jumlah semua diskon tidak melebihi nilai tagihan.
 */
final class LayananDiskon
{
    /**
     * Jenis diskon yang dikategorikan berasal dari dokter.
     */
    public const JENIS_DARI_DOKTER = [JenisDiskon::DOKTER];

    public function tambah(Tagihan $tagihan, JenisDiskon $jenis, float $total, string $alasan, ?int $dokterId = null, ?int $petugas = null): Diskon
    {
        if ($total <= 0) {
            throw PembayaranException::nominalTidakValid();
        }

        if ($tagihan->terkunci) {
            throw PembayaranException::terkunci();
        }

        if ($jenis === JenisDiskon::DOKTER && $dokterId === null) {
            throw new PembayaranException('Diskon dokter wajib menyebut dokter yang menyetujui.');
        }

        if ($jenis !== JenisDiskon::DOKTER && $dokterId !== null) {
            throw new PembayaranException('Diskon non-dokter tidak boleh dipasangkan dokter.');
        }

        return DB::transaction(function () use ($tagihan, $jenis, $total, $alasan, $dokterId, $petugas): Diskon {
            $semula = (float) $tagihan->komponens()->sum('total');

            if ($this->totalDiskon($tagihan) + $total > $semula) {
                throw PembayaranException::diskonMelebihiTagihan();
            }

            return Diskon::create([
                'pembayaran_tagihan_id' => $tagihan->id,
                'jenis' => $jenis,
                'dokter_id' => $dokterId,
                'total' => $total,
                'alasan' => $alasan,
                'petugas' => $petugas,
            ]);
        });
    }

    public function totalDiskon(Tagihan $tagihan): float
    {
        return (float) Diskon::query()->where('pembayaran_tagihan_id', $tagihan->id)->sum('total');
    }

    /**
     * Sisa yang wajib dicatat piutang bila pasien membayar dengan diskon.
     */
    public function nilaiNeto(Tagihan $tagihan, ?Piutang $piutang = null): float
    {
        $neto = (float) $tagihan->komponens()->sum('total') - $this->totalDiskon($tagihan);

        if ($piutang !== null) {
            $neto -= (float) $piutang->terbayar;
        }

        return max(0.0, $neto);
    }
}
