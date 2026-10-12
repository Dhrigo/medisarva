<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DataMasterUmumSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Agama
        DB::table('agamas')->insert([
            ['nama' => 'Islam'],
            ['nama' => 'Kristen protestan'],
            ['nama' => 'Kristen Katolik'],
            ['nama' => 'Hindu'],
            ['nama' => 'Buddha'],
            ['nama' => 'Konghucu'],
            ['nama' => 'Lainnya/tidak diketahui'],
        ]);

        // Bahasa
        DB::table('bahasas')->insert([
            ['nama' => 'Indonesia'],
            ['nama' => 'Inggris'],
            ['nama' => 'Mandarin'],
            ['nama' => 'Lainnya'],
        ]);

        // Bangsa
        DB::table('bangsas')->insert([
            ['nama' => 'Indonesia'],
            ['nama' => 'Asing'],
        ]);

        // Bank
        DB::table('banks')->insert([
            ['nama' => 'Bank Central Asia (BCA)'],
            ['nama' => 'Bank Mandiri'],
            ['nama' => 'Bank Rakyat Indonesia (BRI)'],
            ['nama' => 'Bank Negara Indonesia (BNI)'],
            ['nama' => 'Bank Syariah Indonesia (BSI)'],
            ['nama' => 'Bank CIMB Niaga'],
            ['nama' => 'Bank Danamon'],
            ['nama' => 'Bank Permata'],
            ['nama' => 'Bank Panin'],
            ['nama' => 'Bank BTN (Tabungan Negara)'],
            ['nama' => 'Bank Mega'],
            ['nama' => 'Bank OCBC NISP'],
            ['nama' => 'Bank UOB Indonesia'],
            ['nama' => 'Bank Commonwealth'],
            ['nama' => 'Bank Maybank Indonesia'],
            ['nama' => 'Bank SMBC (Jenius)'],
            ['nama' => 'Bank Sinarmas'],
            ['nama' => 'Bank Bukopin'],
            ['nama' => 'Bank Jago'],
            ['nama' => 'Bank DKI (Jakarta)'],
            ['nama' => 'Bank Jabar Banten (BJB)'],
            ['nama' => 'Bank Jateng (Jawa Tengah)'],
            ['nama' => 'Bank Jatim (Jawa Timur)'],
            ['nama' => 'Bank BPD DIY (Yogyakarta)'],
            ['nama' => 'Bank Sumut'],
            ['nama' => 'Bank Nagari (Sumbar)'],
            ['nama' => '-'],
        ]);

        // Golongan Darah
        DB::table('goldars')->insert([
            ['nama' => 'A', 'rhesus' => '-'],
            ['nama' => 'A', 'rhesus' => '+'],
            ['nama' => 'A', 'rhesus' => ''],
            ['nama' => 'B', 'rhesus' => '-'],
            ['nama' => 'B', 'rhesus' => '+'],
            ['nama' => 'B', 'rhesus' => ''],
            ['nama' => 'AB', 'rhesus' => '+'],
            ['nama' => 'AB', 'rhesus' => '-'],
            ['nama' => 'AB', 'rhesus' => ''],
            ['nama' => 'O', 'rhesus' => '+'],
            ['nama' => 'O', 'rhesus' => '-'],
            ['nama' => 'O', 'rhesus' => ''],
            ['nama' => '-', 'rhesus' => '-'],
        ]);

        // Jenis Kelamin
        DB::table('kelamins')->insert([
            ['nama' => 'Laki-laki'],
            ['nama' => 'Perempuan'],
            ['nama' => 'Tidak diketahui'],
        ]);

        // Loket
        DB::table('lokets')->insert([
            ['nama' => 'A', 'poli_id' => '1'],
            ['nama' => 'B', 'poli_id' => '15'],
            ['nama' => 'C', 'poli_id' => '16'],
        ]);

        // Pekerjaan
        DB::table('pekerjaans')->insert([
            ['name' => 'Pegawai negeri (pns)'],
            ['name' => 'Tni/polri'],
            ['name' => 'Pegawai swasta'],
            ['name' => 'Wiraswasta/usahawan'],
            ['name' => 'Buruh/karyawan lepas'],
            ['name' => 'Petani/perkebunan'],
            ['name' => 'Nelayan'],
            ['name' => 'Pelajar/mahasiswa'],
            ['name' => 'Ibu rumah tangga'],
            ['name' => 'Pensiunan'],
            ['name' => 'Tenaga kesehatan/medis'],
            ['name' => 'Guru/dosen'],
            ['name' => 'Sopir/ojek/transportasi'],
            ['name' => 'Pekerja konstruksi'],
            ['name' => 'Teknisi/operator'],
            ['name' => 'Pedagang/umkm'],
            ['name' => 'Pekerja pabrik'],
            ['name' => 'Asisten rumah tangga'],
            ['name' => 'Tidak bekerja'],
            ['name' => 'Lainnya'],
        ]);

        // Pendidikan
        DB::table('pendidikans')->insert([
            ['nama' => 'Tidak Sekolah', 'singkatan' => 'TS', 'level' => '0'],
            ['nama' => 'Taman Kanak-Kanak', 'singkatan' => 'TK', 'level' => '1'],
            ['nama' => 'Sekolah Dasar', 'singkatan' => 'SD', 'level' => '2'],
            ['nama' => 'Sekolah Menegah Pertama', 'singkatan' => 'SMP', 'level' => '3'],
            ['nama' => 'Sekolah Menegah Atas', 'singkatan' => 'SMA', 'level' => '4'],
            ['nama' => 'Diploma', 'singkatan' => 'D1 - 3', 'level' => '5'],
            ['nama' => 'Sarjana', 'singkatan' => 'S1', 'level' => '6'],
            ['nama' => 'Magister', 'singkatan' => 'S2', 'level' => '7'],
            ['nama' => 'Doktor', 'singkatan' => 'S3', 'level' => '8'],
        ]);

        // Penjamin
        DB::table('penjamins')->insert([
            ['nama' => 'BPJS'],
            ['nama' => 'UMUM'],
            ['nama' => 'ASURANSI'],
        ]);

        // Status Pernikahan
        DB::table('pernikahans')->insert([
            ['nama' => 'Belum Menikah'],
            ['nama' => 'Menikah'],
            ['nama' => 'Cerai Hidup'],
            ['nama' => 'Cerai Mati'],
            ['nama' => 'Duda'],
            ['nama' => 'Janda'],
        ]);

        // Suku
        DB::table('sukus')->insert([
            ['nama' => 'Sunda'],
            ['nama' => 'Jawa'],
            ['nama' => 'Batak'],
            ['nama' => 'Ambon'],
            ['nama' => 'Melayu'],
            ['nama' => 'Betawi'],
            ['nama' => 'Minangkabau'],
            ['nama' => 'Bugis'],
            ['nama' => 'Makassar'],
            ['nama' => 'Dayak'],
            ['nama' => 'Banjar'],
            ['nama' => 'Bali'],
            ['nama' => 'Sasak'],
            ['nama' => 'Madura'],
            ['nama' => 'Papua'],
            ['nama' => 'Ambon/maluku'],
            ['nama' => 'Toraja'],
            ['nama' => 'Nias'],
            ['nama' => 'Manado/minahasa'],
            ['nama' => 'Aceh'],
            ['nama' => 'Lainnya / campuran / tidak diketahui'],
        ]);
    }
}
