<?php

namespace Database\Seeders;

use App\Models\Module\Master\Data\Medis\Poli;
use App\Models\Module\Master\Data\Umum\Loket;
use App\Models\Module\SDM\Dokter;
use App\Models\Module\SDM\DokterJadwal;
use Illuminate\Database\Seeder;

/**
 * Data awal poliklinik, loket, dokter, dan jadwal — menyertakan konteks
 * uji MJKN (poli INT + dokter 101) dan beberapa layanan dasar supaya demo
 * baru langsung terpakai tanpa harus mengisi data master.
 */
class ModulMedisSeeder extends Seeder
{
    /**
     * Daftar poli + journal kode + loket.
     *
     * @var list<array{0: string, 1: string, 2: string}>
     */
    private const POLI = [
        ['Umum', 'UMUM', 'rawat jalan'],
        ['Penyakit Dalam', 'INT', 'rawat jalan'],
        ['Anak', 'ANAK', 'rawat jalan'],
        ['Gigi', 'GIGI', 'rawat jalan'],
        ['Bidan', 'KIA', 'rawat jalan'],
        ['Laboratorium', 'LAB', 'penunjang'],
        ['Radiologi', 'RAD', 'penunjang'],
    ];

    /**
     * Dokter: kode MJKN numerik (kodedokter adalah angka menurut standar BPJS).
     *
     * @var list<array{0: string, 1: string, 2: string}>
     */
    private const DOKTER = [
        ['dr. Demo Umum', '101', 'Umum'],
        ['dr. Demo Dalam', '102', 'Penyakit Dalam'],
        ['dr. Demo Anak', '103', 'Anak'],
    ];

    public function run(): void
    {
        $poliId = [];

        foreach (self::POLI as [$nama, $kode, $jenis]) {
            $poliId[$nama] = Poli::firstOrCreate(
                ['kode' => $kode],
                ['nama' => $nama, 'jenis' => $jenis],
            )->id;

            // Loket 1 loket per poli; prefix antrian = nama loket.
            Loket::firstOrCreate(
                ['nama' => substr($nama, 0, 3), 'poli_id' => $poliId[$nama]],
            );
        }

        foreach (self::DOKTER as [$nama, $kode, $poliNama]) {
            $dokter = Dokter::firstOrCreate(
                ['kode' => $kode],
                [
                    'nama' => $nama,
                    'nik' => 'NK'.$kode,
                    'npwp' => 'NP'.$kode,
                    'poli' => (string) $poliId[$poliNama],
                    'tgl_masuk' => now()->subMonths(6)->toDateString(),
                    'kewarganegaraan' => 'Indonesia',
                ],
            );

            if (\Schema::hasTable('dokter_jadwals')) {
                foreach (range(1, 6) as $hari) {
                    DokterJadwal::firstOrCreate([
                        'dokter_id' => $dokter->id,
                        'hari' => (string) $hari,
                    ], [
                        'jam_mulai' => '08:00:00',
                        'jam_selesai' => '21:00:00',
                        'kuota' => 60,
                        'aktif' => true,
                    ]);
                }
            }
        }
    }
}
