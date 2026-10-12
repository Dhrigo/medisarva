<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Impor katalog tarif INA-CBG dari berkas CSV resmi.
 *
 * Prasyarat C9 adalah katalog 119.262 baris yang tidak boleh dikarang sistem.
 * Perintah ini menerima berkas CSV dari BPJS/Kemenkes dan memuatkannya tanpa
 * mengorbankan baris yang sudah ada.
 *
 * Kolom CSV (mengikuti kolom SIMGOS):
 *   INACBG, REGIONAL, KODE_TARIFF, KELAS_RAWAT, JENIS_PELAYANAN,
 *   TARIFF_ORIGINAL, TARIFF
 */
class ImportCatalogInacbg extends Command
{
    protected $signature = 'inacbg:import-katalog
        {berkas : Lokasi berkas CSV katalog}
        {--beri-sisa : Buang baris lama sebelum memuat baru}
        {--banci=500}';

    protected $description = 'Muat katalog tarif INA-CBG dari berkas CSV resmi BPJS/Kemenkes';

    public function handle(): int
    {
        $berkas = (string) $this->argument('berkas');

        if (! is_readable($berkas)) {
            $this->error("Berkas '{$berkas}' tidak dapat dibaca.");

            return self::FAILURE;
        }

        $handle = fopen($berkas, 'rb');

        if ($handle === false) {
            $this->error('Gagal membuka berkas.');

            return self::FAILURE;
        }

        $batchSize = max(100, (int) $this->option('banci'));
        $baris = 0;
        $dilewati = 0;
        $muat = [];

        if ((bool) $this->option('beri-sisa')) {
            DB::table('inacbg_tarifs')->truncate();
            $this->line('Tabel lama dibuang (opsi --beri-sisa).');
        }

        DB::transaction(function () use ($handle, &$baris, &$dilewati, &$muat, $batchSize): void {
            // Baris pertama: header.
            $header = fgetcsv($handle);
            $kolomHarapan = ['INACBG', 'REGIONAL', 'KODE_TARIFF', 'KELAS_RAWAT', 'JENIS_PELAYANAN', 'TARIFF_ORIGINAL', 'TARIFF'];
            $header = array_map(fn ($x) => strtoupper(trim((string) $x)), $header);

            if ($header !== $kolomHarapan) {
                $this->error('Baris header tidak cocok. Harapan: '.implode(', ', $kolomHarapan));

                return;
            }

            while (($row = fgetcsv($handle)) !== false) {
                $baris++;

                if (count($row) < 7) {
                    $dilewati++;

                    continue;
                }

                $kode = trim($row[0]);
                $tarif = (float) trim($row[6]);

                if ($kode === '' || $tarif <= 0) {
                    $dilewati++;

                    continue;
                }

                $muat[] = [
                    'inacbg' => $kode,
                    'regional' => trim($row[1]),
                    'kode_tarif' => trim($row[2]) ?: null,
                    'kelas_rawat' => (int) (trim($row[3]) ?: 0),
                    'jenis_pelayanan' => (int) (trim($row[4]) ?: 0),
                    'tarif_original' => trim($row[5]) === '' ? null : (float) $row[5],
                    'tarif' => $tarif,
                ];

                if (count($muat) >= $batchSize) {
                    DB::table('inacbg_tarifs')->insert($muat);
                    $muat = [];
                }
            }

            if ($muat !== []) {
                DB::table('inacbg_tarifs')->insert($muat);
                $muat = [];
            }
        });

        fclose($handle);

        $total = DB::table('inacbg_tarifs')->count();

        $this->info('Selesai.');
        $this->line("Total baris dibaca : {$baris}");
        $this->line("Total dilewati     : {$dilewati}");
        $this->line("Baris tersimpan    : {$total}");

        return self::SUCCESS;
    }
}
