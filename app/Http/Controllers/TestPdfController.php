<?php

namespace App\Http\Controllers;

use Barryvdh\DomPDF\Facade\Pdf;

class TestPdfController extends Controller
{
    /**
     * Generate single page rujukan PDF
     */
    public function rujukanSingle()
    {
        $data = [
            'no_rujukan' => '0221B153112SYQ00440',
            'fktp' => 'KLINIK OMEGA KRONJO(02218153)',
            'kabupaten_kota' => 'KAB. TANGERANG(0221)',
            'kedeputian_wilayah' => 'KEDEPUTIAN WILAYAH IV',
            'kantor_cabang' => 'TIGARAKSA',
            'subspesialis' => 'JANTUNG DAN PEMBULUH DARAH',
            'lokasi' => 'METRO HOSPITALS CIKUPA',
            'nama_pasien' => 'SUSI SUYANTI',
            'tanggal_lahir' => '1990-02-05',
            'no_bpjs' => '0001770409631',
            'diagnosa' => (object) [
                'nama_icd10' => 'Dilated cardiomyopathy',
                'kode_icd10' => 'I42.0',
            ],
            'status' => '3',
            'jenis_kelamin' => 'P',
            'telah_diberikan' => '',
            'catatan' => '',
            'tanggal_rujukan' => now()->format('Y-m-d'),
            'tanggal_kunjungan' => '2025-11-18',
            'jadwal_praktek' => 'Selasa : 10.00 - 13.00, 12.30 - 15.30',
            'berlaku_sampai' => '2026-02-14',
            'dokter_pengirim' => 'SISKA MAYASARI',
        ];

        $pdf = PDF::loadView('pdf.rujukan_single', $data);
        $pdf->setPaper('A4', 'landscape');

        return $pdf->stream('surat_rujukan_fktp_single.pdf');
    }

    /**
     * Generate full rujukan PDF (with rujukan balik section)
     */
    public function rujukanFull()
    {
        $data = [
            'no_rujukan' => '0221B153112SYQ00440',
            'fktp' => 'KLINIK OMEGA KRONJO(02218153)',
            'kabupaten_kota' => 'KAB. TANGERANG(0221)',
            'kedeputian_wilayah' => 'KEDEPUTIAN WILAYAH IV',
            'kantor_cabang' => 'TIGARAKSA',
            'subspesialis' => 'JANTUNG DAN PEMBULUH DARAH',
            'lokasi' => 'METRO HOSPITALS CIKUPA',
            'nama_pasien' => 'SUSI SUYANTI',
            'tanggal_lahir' => '1990-02-05',
            'no_bpjs' => '0001770409631',
            'diagnosa' => (object) [
                'nama_icd10' => 'Dilated cardiomyopathy',
                'kode_icd10' => 'I42.0',
            ],
            'status' => '3',
            'jenis_kelamin' => 'P',
            'telah_diberikan' => '',
            'catatan' => '',
            'tanggal_rujukan' => now()->format('Y-m-d'),
            'tanggal_kunjungan' => '2025-11-18',
            'jadwal_praktek' => 'Selasa : 10.00 - 13.00, 12.30 - 15.30',
            'berlaku_sampai' => '2026-02-14',
            'dokter_pengirim' => 'SISKA MAYASARI',
        ];

        $pdf = PDF::loadView('pdf.rujukan_full', $data);
        $pdf->setPaper('A4', 'portrait');

        return $pdf->stream('surat_rujukan_fktp_full.pdf');
    }
}
