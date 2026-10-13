<?php

namespace App\Console\Commands;

use App\Services\Bridging\PemantauKesehatan;
use Illuminate\Console\Command;

/**
 * Watcher kesehatan bridging (pola Omega http_bridging_watcher).
 *
 * Dijadwalkan per jam: menyentuh tiap endpoint terkonfigurasi dengan satu
 * GET ringan lalu menyimpan hasilnya. Halaman Jejak Bridging membaca status
 * terakhir sehingga petugas langsung tahu sistem mana yang Jewelry down
 * sebelum antrean menumpuk gagal.
 */
final class BridgingCekKesehatan extends Command
{
    protected $signature = 'bridging:cek-kesehatan';

    protected $description = 'Periksa konektivitas tiap sistem bridging dan simpan hasilnya';

    public function handle(PemantauKesehatan $pemantau): int
    {
        $hasil = $pemantau->periksaSemua();

        $this->table(
            ['Sistem', 'Status', 'HTTP', 'Latensi', 'Pesan'],
            collect($hasil)->map(fn (array $h) => [
                $h['sistem'],
                $h['status'],
                $h['kode_http'] ?? '-',
                $h['latency_ms'] !== null ? $h['latency_ms'].' ms' : '-',
                $h['pesan'] ?? '-',
            ])->all(),
        );

        $terputus = collect($hasil)->where('status', 'terputus')->count();

        if ($terputus > 0) {
            $this->warn("$terputus sistem terputus — periksa koneksi/URL sebelum antrean menumpuk.");

            return self::FAILURE;
        }

        $this->info('Pemeriksaan selesai — tidak ada sistem terputus.');

        return self::SUCCESS;
    }
}
