<?php

namespace App\Services\Pembayaran;

use App\Enums\JenisDokumen;
use App\Exceptions\PembayaranException;
use App\Models\Module\Pemdaftaran\Pendaftaran;
use App\Models\Pembayaran\Tagihan;
use App\Models\Pembayaran\TagihanKomponen;
use App\Services\Shared\NomorDokumen;
use Illuminate\Support\Facades\DB;

/**
 * Tagihan pasien beserta distribusi komponennya.
 *
 * Meniru SIMGOS dengan beberapa perbaikan penting yang direkomendasikan
 * analisis:
 * - kunjungan wajib final sebelum rincian diterima;
 * - kategori disimpan pada tabel komponen, bukan 18 kolom;
 * - keperawatan dihitung eksplisit, bukan sisa;
 * - pembulatan dari konfigurasi, bukan hard-coded.
 */
final class LayananTagihan
{
    private ?NomorDokumen $nomorDokumen = null;

    public function __construct(?NomorDokumen $nomorDokumen = null)
    {
        $this->nomorDokumen = $nomorDokumen ?? new NomorDokumen;
    }

    /**
     * Satu tagihan untuk pendaftaran; tagihan terbuka dipakai ulang bila ada.
     */
    public function buatTagihan(Pendaftaran $pendaftaran): Tagihan
    {
        if (! (bool) $pendaftaran->final_hasil) {
            throw PembayaranException::kunjunganBelumFinal();
        }

        return DB::transaction(function () use ($pendaftaran): Tagihan {
            // Kamus tagihan dibaca lewat relasi agar alias tidak ambigus dan
            // menyesua skor pembuat supaya menglukan kunci apabila sudah ada.
            $lama = Tagihan::query()
                ->whereHas('pendaftarans', fn ($q) => $q->where('pendaftarans.id', $pendaftaran->id))
                ->where('terkunci', false)
                ->orderBy('id')
                ->value('id');

            if ($lama !== null) {
                return Tagihan::find($lama);
            }

            $tagihan = Tagihan::create([
                'nomor' => $this->nomorDokumen->berikut(JenisDokumen::TAGIHAN),
                'tanggal' => now(),
                'jenis' => 1,
            ]);

            $tagihan->pendaftarans()->syncWithoutDetaching([$pendaftaran->id]);

            return $tagihan;
        });
    }

    /**
     * Catat komponen kategori. Keperawatan adalah kategori tersendiri: bila
     * disediakan dibiarkan, kalau tidak ia langsung diperhitungkan sebagai
     * kategori tersendiri (bukan residu).
     */
    public function tambahRincian(Tagihan $tagihan, string $kategori, float $total): TagihanKomponen
    {
        if ($tagihan->terkunci) {
            throw PembayaranException::terkunci();
        }

        return DB::transaction(function () use ($tagihan, $kategori, $total): TagihanKomponen {
            $komponen = TagihanKomponen::updateOrCreate([
                'pembayaran_tagihan_id' => $tagihan->id,
                'kategori' => $kategori,
            ], ['total' => $total]);

            $this->hitungTotal($tagihan);

            return $komponen;
        });
    }

    /**
     * Pembulatan mengikuti konfigurasi: pembulatan = selisih ke kelipatan.
     */
    public function hitungPembulatan(Tagihan $tagihan, int $kelipatan = 500): float
    {
        if ($kelipatan === 0) {
            return 0.0;
        }

        $total = $this->total($tagihan);

        if ($total <= 0) {
            return 0.0;
        }

        $sisa = fmod($total, (float) $kelipatan);

        return $sisa > 0 ? (float) $kelipatan - $sisa : 0.0;
    }

    /**
     * Simpan pembulatan lalu kunci tagihan.
     */
    public function kunci(Tagihan $tagihan, ?int $petugas, int $kelipatan = 500): Tagihan
    {
        if (! $tagihan->terkunci) {
            if ($tagihan->pendaftarans()->get()->isEmpty()) {
                throw PembayaranException::tidakAdaRincian();
            }

            $tagihan->update([
                'pembulatan' => $this->hitungPembulatan($tagihan, $kelipatan),
                'total' => $this->total($tagihan) + $this->hitungPembulatan($tagihan, $kelipatan),
                'terkunci' => true,
                'dikunci_oleh' => $petugas,
                'dikunci_pada' => now(),
            ]);
        }

        return $tagihan;
    }

    /**
     * Total bersih dari komponen.
     */
    public function total(Tagihan $tagihan): float
    {
        $total = $tagihan->komponens()->get()->sum('total');

        return (float) ($total ?? 0);
    }

    private function hitungTotal(Tagihan $tagihan): void
    {
        $tagihan->update([
            'total' => $this->total($tagihan),
            'pembulatan' => $this->hitungPembulatan($tagihan),
        ]);
    }
}
