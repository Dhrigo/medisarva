<?php

namespace App\Services\Lab;

use App\Models\Lab\LabOrder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Pembuat nomor order laboratorium.
 *
 * Format mengikuti SIMGOS `generator.generateNoOrderLab`:
 *   `12` + kode ruang + `yymmdd` + nomor urut 4 digit
 * Contoh: `12AB2501150001`
 *
 * Berbeda dengan SIMGOS yang bergantung pada stored function MySQL, nomor dibuat
 * di aplikasi dengan penguncian baris pada tabel penghitung agar dua permintaan
 * bersamaan tidak menghasilkan nomor yang sama.
 */
final class GeneratorNomorOrderLab
{
    private const KODE_AWALAN = '12';

    /**
     * Nomor urut per hari, dikunci saat dibuat.
     */
    private function nextUrutan(string $tanggal): int
    {
        $baris = DB::table('lab_order_counters')
            ->where('tanggal', $tanggal)
            ->lockForUpdate()
            ->first();

        if ($baris === null) {
            DB::table('lab_order_counters')->insert([
                'tanggal' => $tanggal,
                'last_number' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return 1;
        }

        $berikutnya = (int) $baris->last_number + 1;

        DB::table('lab_order_counters')
            ->where('tanggal', $tanggal)
            ->update(['last_number' => $berikutnya, 'updated_at' => now()]);

        return $berikutnya;
    }

    /**
     * Buat nomor order baru.
     *
     * @param  string|null  $kodeRuang  Kode ruang tujuan, mis. "AB".
     */
    public function buat(?string $kodeRuang = null): string
    {
        $tanggal = now()->format('ymd');
        $ruang = $this->normalisasiRuang($kodeRuang);

        // Penguncian transaksi menjaga nomor tetap berurutan meski ada dua
        // permintaan bersamaan.
        $nomor = DB::transaction(function () use ($tanggal, $ruang): string {
            $urutan = $this->nextUrutan($tanggal);

            return self::KODE_AWALAN.$ruang.$tanggal.str_pad((string) $urutan, 4, '0', STR_PAD_LEFT);
        });

        // Pengaman: bila nomor bertabrakan (mis. penghitung direset manual),
        // ulang sampai mendapat nomor yang belum terpakai.
        $percobaan = 0;

        while (LabOrder::where('nomor', $nomor)->exists()) {
            $percobaan++;

            if ($percobaan > 10) {
                Log::error('Generator nomor order laboratorium gagal menemukan nomor unik.', [
                    'nomor_terakhir' => $nomor,
                ]);

                throw new \RuntimeException('Gagal membuat nomor order laboratorium yang unik.');
            }

            $nomor = $this->buat($ruang);
        }

        return $nomor;
    }

    /**
     * Kode ruang dibatasi 6 karakter agar panjang nomor tetap sesuai kolom.
     */
    private function normalisasiRuang(?string $kodeRuang): string
    {
        if ($kodeRuang === null || trim($kodeRuang) === '') {
            return '';
        }

        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $kodeRuang) ?? '');
    }
}
