<?php

namespace App\Services\Lis;

use App\Models\Lis\HasilMasuk;
use App\Models\Lis\VendorLis;
use Illuminate\Support\Facades\DB;

/**
 * Pemetaan hasil LIS ke kode HIS.
 *
 * Analisis node-90 mencatat vendor memakai format nilai rujukan berbeda
 * (Winacom 'HL ~ AHL', Novanet 'nilai_normal', Vanslab 'reference_value').
 * Apps Klinik menormalkan nama kolom saat masuk, jadi pemetaan tetap satu
 * bentuk untuk semua vendor.
 */
final class PetakanHasilLis
{
    /**
     * CIDR: satu instil vendor aktif.
     */
    public function vendorAktif(): ?VendorLis
    {
        return VendorLis::where('aktif', true)->first() ?? null;
    }

    /**
     * Simpan hasil masuk dan tandai berhasil bila mapping terpenuhi.
     */
    public function masukkan(
        string $namaVendor,
        array $data,
        ?int $petugas,
    ): HasilMasuk {
        return DB::transaction(function () use ($namaVendor, $data, $petugas): HasilMasuk {
            $vendor = VendorLis::where('nama', $namaVendor)->first();

            if ($vendor === null || ! $vendor->aktif) {
                throw new \RuntimeException('Vendor '.$namaVendor.' tidak tersedia atau tidak aktif.');
            }

            $kodeVendor = (string) ($data['kode_test_vendor'] ?? '');
            $kodeHis = (string) ($data['kode_test_his'] ?? '');

            $berhasil = $kodeVendor !== '' && $kodeHis !== '' && strcasecmp($kodeVendor, $kodeHis) === 0;

            return HasilMasuk::create([
                'lis_vendor_id' => $vendor->id,
                'no_sep' => $data['no_sep'] ?? null,
                'no_rm' => $data['no_rm'] ?? null,
                'kode_test_vendor' => $kodeVendor ?: null,
                'kode_test_his' => $kodeHis ?: null,
                'nilai_mentah' => $data['nilai_mentah'] ?? null,
                'nilai_tererminologi_kode' => $data['nilai_terminologi_kode'] ?? null,
                'berhasil_dipetakan' => $berhasil,
                'pesan_petakan' => $berhasil
                    ? null
                    : 'Kode vendor dan kode HIS belum sama; cek mapping.',
                'user_input' => $petugas,
            ]);
        });
    }
}
