<?php

namespace App\Services\Pembayaran;

use App\Enums\JenisDokumen;
use App\Enums\StatusPiutang;
use App\Exceptions\PembayaranException;
use App\Models\Module\Pasien\Pasien;
use App\Models\Pembayaran\Piutang;
use App\Models\Pembayaran\PiutangAngsuran;
use App\Models\Pembayaran\Tagihan;
use App\Services\Shared\NomorDokumen;
use Illuminate\Support\Facades\DB;

/**
 * Piutang pasien atau perusahaan beserta angsurannya (N-50.5 SIMGOS).
 *
 * Aturan yang ditegakkan: hanya piutang terbuka menerima angsuran, angsuran
 * tidak boleh melebihi sisa, lunas otomatis tidak menjadi status selesai,
 * dan piutang yang sudah menerima angsuran tidak dapat dibatalkan (uang
 * sudah masuk kas).
 */
final class LayananPiutang
{
    public function __construct(private NomorDokumen $nomorDokumen) {}

    public function buat(Pasien $pasien, ?Tagihan $tagihan, float $total, ?string $keterangan = null, ?int $petugas = null): Piutang
    {
        if ($total <= 0) {
            throw PembayaranException::nominalTidakValid();
        }

        return DB::transaction(function () use ($pasien, $tagihan, $total, $keterangan, $petugas): Piutang {
            $piutang = Piutang::create([
                'nomor' => $this->nomorDokumen->berikut(JenisDokumen::PIUTANG),
                'pasien_id' => $pasien->id,
                'pembayaran_tagihan_id' => $tagihan?->id,
                'total' => $total,
                'terbayar' => 0.0,
                'status' => StatusPiutang::TERBUKA,
                'tanggal' => now(),
                'keterangan' => $keterangan,
                'buat_oleh' => $petugas,
            ]);

            return $piutang;
        });
    }

    public function angsur(Piutang $piutang, float $nominal, ?int $petugas = null): PiutangAngsuran
    {
        if ($nominal <= 0) {
            throw PembayaranException::nominalTidakValid();
        }

        if ($piutang->status !== StatusPiutang::TERBUKA) {
            throw PembayaranException::piutangTidakTerbuka();
        }

        return DB::transaction(function () use ($piutang, $nominal, $petugas): PiutangAngsuran {
            $terkunci = Piutang::query()
                ->whereKey($piutang->id)
                ->lockForUpdate()
                ->firstOrFail();

            $urutanBerikut = (int) ($terkunci->angsurans()->max('urutan') ?? 0) + 1;

            $angsuran = PiutangAngsuran::create([
                'pembayaran_piutang_id' => $terkunci->id,
                'urutan' => $urutanBerikut,
                'nominal' => $nominal,
                'tanggal' => now(),
                'petugas' => $petugas,
            ]);

            $terbayar = (float) $terkunci->terbayar + $nominal;

            if ($terbayar > (float) $terkunci->total) {
                throw PembayaranException::angsuranMelebihiSisa();
            }

            $terkunci->update([
                'terbayar' => $terbayar,
                'status' => $terbayar >= (float) $terkunci->total
                    ? StatusPiutang::SELESAI
                    : StatusPiutang::TERBUKA,
            ]);

            return $angsuran;
        });
    }

    public function batalkan(Piutang $piutang): Piutang
    {
        if ($piutang->status !== StatusPiutang::TERBUKA) {
            throw PembayaranException::piutangTidakTerbuka();
        }

        if ($piutang->angsurans()->exists()) {
            throw new PembayaranException('Piutang yang sudah menerima angsuran tidak dapat dibatalkan.');
        }

        $piutang->update(['status' => StatusPiutang::BATAL]);

        return $piutang;
    }

    /**
     * Angsur piutang menggunakan saldo deposit pasien.
     *
     * PENYAMBUNG kasir: satu transaksi mencatat tarik deposit (referensi
     * nomor piutang) dan angsuran piutang — bila salah satu gagal, kedua
     * catatan dibatalkan bersama.
     */
    public function angsurDenganDeposit(Piutang $piutang, Pasien $pasien, float $nominal, LayananDeposit $deposit, ?int $petugas = null): PiutangAngsuran
    {
        return DB::transaction(function () use ($piutang, $pasien, $nominal, $deposit, $petugas): PiutangAngsuran {
            $deposit->tarik($pasien, $nominal, 'ANGSURAN-PIUTANG:'.$piutang->nomor, $petugas);

            return $this->angsur($piutang, $nominal, $petugas);
        });
    }
}
