<?php

namespace Database\Seeders;

use App\Models\Module\Master\Data\Umum\MonitorLoket;
use Illuminate\Database\Seeder;

class LoketSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Monitor Lokets setup
        // ...

        // Ensure Master Lokets exist and match the naming convention
        // Pendaftaran 1-4
        $masterLokets = [
            ['nama' => '1', 'poli_id' => 1],
            ['nama' => '2', 'poli_id' => 1],
            ['nama' => '3', 'poli_id' => 1],
            ['nama' => '4', 'poli_id' => 16],
        ];

        foreach ($masterLokets as $ml) {
            \App\Models\Module\Master\Data\Umum\Loket::updateOrCreate(
                ['nama' => $ml['nama']],
                ['poli_id' => $ml['poli_id']]
            );
        }

        // Loket Pendaftaran (4 Loket)
        $pendaftaranLokets = [
            // Loket 1, 2, 3 -> Polin Umum (Example Poli ID 1)
            ['nama' => '1', 'poli_id' => 1, 'urutan' => 1],
            ['nama' => '2', 'poli_id' => 1, 'urutan' => 2],
            ['nama' => '3', 'poli_id' => 1, 'urutan' => 3],
            // Loket 4 -> Poli KIA (Example Poli ID 16)
            ['nama' => '4', 'poli_id' => 16, 'urutan' => 4],
        ];

        foreach ($pendaftaranLokets as $loket) {
            MonitorLoket::updateOrCreate(
                ['nama' => $loket['nama'], 'kategori' => 'pendaftaran'],
                [
                    'poli_id' => $loket['poli_id'],
                    'is_active' => true,
                    'urutan' => $loket['urutan'],
                ]
            );
        }

        // Perawat Monitor Lokets (4 Loket)
        for ($i = 1; $i <= 4; $i++) {
            MonitorLoket::updateOrCreate(
                ['nama' => 'Loket '.$i, 'kategori' => 'perawat'],
                [
                    'poli_id' => null,
                    'is_active' => true,
                    'urutan' => $i,
                ]
            );
        }

        // Dokter Monitor Lokets (4 Loket)
        // Loket 1, 2, 3 -> Umum, Loket 4 -> KIA
        $dokterLokets = [
            ['nama' => 'Loket 1', 'poli_id' => 1, 'urutan' => 1],
            ['nama' => 'Loket 2', 'poli_id' => 1, 'urutan' => 2],
            ['nama' => 'Loket 3', 'poli_id' => 1, 'urutan' => 3],
            ['nama' => 'Loket 4', 'poli_id' => 16, 'urutan' => 4],
        ];

        foreach ($dokterLokets as $loket) {
            MonitorLoket::updateOrCreate(
                ['nama' => $loket['nama'], 'kategori' => 'dokter'],
                [
                    'poli_id' => $loket['poli_id'],
                    'is_active' => true,
                    'urutan' => $loket['urutan'],
                ]
            );
        }
    }
}
