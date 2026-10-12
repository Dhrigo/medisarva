<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DataMasterMedisSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Instruksi Obat
        DB::table('instruksi_obats')->insert([
            ['nama' => 'm.f. pulv.'],
            ['nama' => 'm.f. caps.'],
            ['nama' => 'm.f. ung.'],
            ['nama' => 'm.f. sol.'],
            ['nama' => 'm.f. mixt.'],
            ['nama' => 'm.f. pil.'],
            ['nama' => 'm.f. susp.'],
            ['nama' => 'm.f. gtt.'],
            ['nama' => 'm.f. supp.'],
            ['nama' => 'm.f. inj.'],
            ['nama' => 'm.f. emul.'],
            ['nama' => 'm.f. linim.'],
            ['nama' => 'm.f. lot.'],
            ['nama' => 'm.f. aer.'],
            ['nama' => 'm.f. past.'],
            ['nama' => 'm.f. troch.'],
            ['nama' => 'm.f. garg.'],
            ['nama' => 'm.f. coll.'],
            ['nama' => 'ad'],
        ]);

        // Nama Makanan
        DB::table('makanans')->insert([
            ['nama' => 'BUBUR'],
            ['nama' => 'BUAH BUAHAN'],
            ['nama' => 'SAYUR SAYURAN'],
            ['nama' => 'DAGING'],
            ['nama' => 'IKAN'],
            ['nama' => 'TELUR'],
            ['nama' => 'TAHU TEMPE'],
            ['nama' => 'SUSU'],
            ['nama' => 'ROTI'],
            ['nama' => 'MIE'],
            ['nama' => 'NASI'],
            ['nama' => 'KENTANG'],
            ['nama' => 'SINGKONG'],
            ['nama' => 'UBI'],
            ['nama' => 'JAGUNG'],
            ['nama' => 'KACANG KACANGAN'],
            ['nama' => 'BIJI BIJIAN'],
            ['nama' => 'MINYAK'],
            ['nama' => 'GULA'],
            ['nama' => 'GARAM'],
            ['nama' => 'BUMBU BUMBU'],
            ['nama' => 'MINUMAN'],
            ['nama' => 'Buah Buahan'],
            ['nama' => 'Sayuran'],
        ]);

        // Penggunaan Obat
        DB::table('penggunaan_obats')->insert([
            ['nama' => 'SETELAH MAKAN'],
            ['nama' => 'SEBELUM MAKAN'],
            ['nama' => 'BERSAMA MAKAN'],
            ['nama' => 'SESUDAH MAKAN'],
            ['nama' => 'PADA SAAT MAKAN'],
            ['nama' => 'JAUH DARI MAKAN'],
            ['nama' => 'KETIKA PERUT KOSONG'],
            ['nama' => 'KETIKA PERUT PENUH'],
            ['nama' => 'PAGI HARI'],
            ['nama' => 'SIANG HARI'],
            ['nama' => 'SORE HARI'],
            ['nama' => 'MALAM HARI'],
            ['nama' => 'SEBELUM TIDUR'],
            ['nama' => 'SESUDAH BANGUN TIDUR'],
            ['nama' => 'JIKA DIPERLUKAN'],
            ['nama' => 'SESUAI KEBUTUHAN'],
            ['nama' => 'RUTIN'],
            ['nama' => 'SESUAI PETUNJUK DOKTER'],
            ['nama' => 'JIKA SAKIT'],
            ['nama' => 'UNTUK MENCEGAH'],
            ['nama' => 'UNTUK PENGOBATAN'],
            ['nama' => 'UNTUK PEMULIHAN'],
            ['nama' => 'UNTUK KESEHATAN'],
            ['nama' => 'UNTUK KEBUGARAN'],
            ['nama' => 'UNTUK KONTROL'],
            ['nama' => 'UNTUK BOOSTER'],
            ['nama' => 'UNTUK SUPPLEMENT'],
            ['nama' => 'UNTUK VITAMIN'],
            ['nama' => 'UNTUK MINERAL'],
            ['nama' => 'UNTUK NUTRISI'],
            ['nama' => 'UNTUK ENERGI'],
            ['nama' => 'UNTUK DAYA TAHAN'],
            ['nama' => 'UNTUK IMUNITAS'],

        ]);

        // HTT Pemeriksaan - Clear existing data first
        DB::table('htt_pemeriksaans')->truncate();
        DB::table('htt_pemeriksaans')->insert([
            ['id' => 1, 'nama_pemeriksaan' => 'Kepala (Head)'],
            ['id' => 2, 'nama_pemeriksaan' => 'Leher (Neck)'],
            ['id' => 3, 'nama_pemeriksaan' => 'Dada (Thorax)'],
            ['id' => 4, 'nama_pemeriksaan' => 'Abdomen'],
            ['id' => 5, 'nama_pemeriksaan' => 'Pinggang (Waist)'],
            ['id' => 6, 'nama_pemeriksaan' => 'Genital & Perineum'],
            ['id' => 7, 'nama_pemeriksaan' => 'Ekstremitas Atas'],
            ['id' => 8, 'nama_pemeriksaan' => 'Ekstremitas Bawah'],
            ['id' => 9, 'nama_pemeriksaan' => 'Punggung & Tulang Belakang'],
            ['id' => 10, 'nama_pemeriksaan' => 'Kulit (Integumen)'],
            ['id' => 11, 'nama_pemeriksaan' => 'Lainnya'],
        ]);

        // HTT Subpemeriksaan - Clear existing data first
        DB::table('htt_subpemeriksaans')->truncate();
        DB::table('htt_subpemeriksaans')->insert([
            // Kepala (Head) - ID 1
            ['nama' => 'Tulang Tengkorak', 'id_htt_pemeriksaan' => 1],
            ['nama' => 'Kulit Kepala & Rambut', 'id_htt_pemeriksaan' => 1],
            ['nama' => 'Mata (Oftalmologi)', 'id_htt_pemeriksaan' => 1],
            ['nama' => 'Telinga (Otorinolaringologi)', 'id_htt_pemeriksaan' => 1],
            ['nama' => 'Hidung & Sinus', 'id_htt_pemeriksaan' => 1],
            ['nama' => 'Mulut & Tenggorokan', 'id_htt_pemeriksaan' => 1],

            // Leher (Neck) - ID 2
            ['nama' => 'Kelenjar Getah Bening Leher', 'id_htt_pemeriksaan' => 2],
            ['nama' => 'Kelenjar Tiroid', 'id_htt_pemeriksaan' => 2],
            ['nama' => 'Trakea', 'id_htt_pemeriksaan' => 2],
            ['nama' => 'Pembuluh Darah Leher', 'id_htt_pemeriksaan' => 2],
            ['nama' => 'Otot Leher & Struktur Muskuloskeletal', 'id_htt_pemeriksaan' => 2],
            ['nama' => 'Pemeriksaan Integumen Dan Kuku', 'id_htt_pemeriksaan' => 2],

            // Dada (Thorax) - ID 3
            ['nama' => 'Dinding Dada & Tulang Rusuk', 'id_htt_pemeriksaan' => 3],
            ['nama' => 'Paru-paru & Pleura', 'id_htt_pemeriksaan' => 3],
            ['nama' => 'Jantung & Pembuluh Darah Besar', 'id_htt_pemeriksaan' => 3],
            ['nama' => 'Payudara (Breast)', 'id_htt_pemeriksaan' => 3],
            ['nama' => 'Ketiak (Axilla)', 'id_htt_pemeriksaan' => 3],

            // Abdomen - ID 4
            ['nama' => 'Hati (Liver)', 'id_htt_pemeriksaan' => 4],
            ['nama' => 'Limpa (Spleen)', 'id_htt_pemeriksaan' => 4],
            ['nama' => 'Lambung (Stomach)', 'id_htt_pemeriksaan' => 4],
            ['nama' => 'Usus (Intestine)', 'id_htt_pemeriksaan' => 4],
            ['nama' => 'Ginjal (Kidney)', 'id_htt_pemeriksaan' => 4],
            ['nama' => 'Pankreas (Pancreas)', 'id_htt_pemeriksaan' => 4],

            // Pinggang (Waist) - ID 5
            ['nama' => 'Inspeksi Umum', 'id_htt_pemeriksaan' => 5],

            // Genital & Perineum - ID 6
            ['nama' => 'Sistem Reproduksi Eksternal', 'id_htt_pemeriksaan' => 6],
            ['nama' => 'Sistem Reproduksi Internal', 'id_htt_pemeriksaan' => 6],
            ['nama' => 'Saluran Kemih Bawah', 'id_htt_pemeriksaan' => 6],
            ['nama' => 'Anus & Rektum', 'id_htt_pemeriksaan' => 6],

            // Ekstremitas Atas - ID 7
            ['nama' => 'Bahu', 'id_htt_pemeriksaan' => 7],
            ['nama' => 'Siku', 'id_htt_pemeriksaan' => 7],
            ['nama' => 'Pergelangan Tangan', 'id_htt_pemeriksaan' => 7],
            ['nama' => 'Jari', 'id_htt_pemeriksaan' => 7],
            ['nama' => 'Kuku', 'id_htt_pemeriksaan' => 7],

            // Ekstremitas Bawah - ID 8
            ['nama' => 'Panggul', 'id_htt_pemeriksaan' => 8],
            ['nama' => 'Lutut', 'id_htt_pemeriksaan' => 8],
            ['nama' => 'Pergelangan Kaki', 'id_htt_pemeriksaan' => 8],
            ['nama' => 'Jari', 'id_htt_pemeriksaan' => 8],
            ['nama' => 'Kuku', 'id_htt_pemeriksaan' => 8],

            // Punggung & Tulang Belakang - ID 9
            ['nama' => 'Tulang Belakang', 'id_htt_pemeriksaan' => 9],
            ['nama' => 'Otot Paraspinal & Ligamen', 'id_htt_pemeriksaan' => 9],
            ['nama' => 'Sumsum Tulang Belakang & Saraf Spinal', 'id_htt_pemeriksaan' => 9],

            // Kulit (Integumen) - ID 10
            ['nama' => 'Inspeksi Umum', 'id_htt_pemeriksaan' => 10],

            // Lainnya - ID 11
            ['nama' => 'Lainnya', 'id_htt_pemeriksaan' => 11],
        ]);

    }
}
