<?php

namespace Database\Seeders;

use App\Models\Lab\LabParameter;
use App\Models\Lab\LabRentangRujukan;
use Illuminate\Database\Seeder;

/**
 * Master laboratorium bertumpu pada LOINC, identitas global yang dipakai
 * Satu Sehat untuk Observation dan DiagnosticReport.
 *
 * Batasan penting: LOINC menerbitkan identitas parameter, satuan, dan metode,
 * tetapi TIDAK menerbitkan rentang rujukan. Rentang bergantung pada metode alat
 * dan populasi setiap laboratorium (Tietz, pedoman nasional, atau rentang
 * internal yang divalidasi sendiri). Karena itu angka di bawah ini dimasukkan
 * sebagai titik awal dan SELURUHNYA ditandai belum terverifikasi.
 *
 * Selama belum ditandai terverifikasi, rentang ini tidak dipakai menilai hasil.
 * Parameter juga tetap harus ditelaah untuk metode dan satuan sebelum dipakai,
 * karena LOINC membedakan satuan dan matriks.
 */
class LabParameterSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->parameter() as $data) {
            $parameter = LabParameter::updateOrCreate(
                ['kode' => $data['kode']],
                [
                    'nama' => $data['nama'],
                    'satuan' => $data['satuan'],
                    'loinc' => $data['loinc'],
                    'numerik' => $data['numerik'],
                    'aktif' => true,
                    'urutan' => $data['urutan'] ?? 99,
                    'metode' => $data['metode'] ?? null,
                ],
            );

            foreach ($data['rentang'] as $rentang) {
                LabRentangRujukan::updateOrCreate(
                    [
                        'lab_parameter_id' => $parameter->id,
                        'jenis_kelamin' => $rentang['jenis_kelamin'] ?? null,
                        'usia_min_bulan' => $rentang['usia_min'] ?? null,
                        'usia_max_bulan' => null,
                    ],
                    [
                        'nilai_min' => $rentang['min'] ?? null,
                        'nilai_max' => $rentang['max'] ?? null,
                        'nilai_min_kritis' => $rentang['kritis_min'] ?? null,
                        'nilai_max_kritis' => $rentang['kritis_maks'] ?? null,
                        'catatan' => $rentang['sumber'] ?? 'LOINC; rentang awal, wajib dinilai sebelum digunakan.',
                        'aktif' => true,
                        // Sengaja false: angka awal harus ditelaah kepala laboratorium.
                        'terverifikasi' => false,
                    ],
                );
            }
        }
    }

    /**
     * Parameter umum di Indonesia beserta kode LOINC-nya.
     *
     * `kritis_*` hanya diisi bila nilai ambang klinisnya jelas tidak bergantung
     * metode alat, sebab ambang kritis alat tertentu berbeda jauh dari ambang
     * yang sama-sama lazim di alat lain.
     *
     * @return list<array<string, mixed>>
     */
    private function parameter(): array
    {
        return [
            $this->satu('HB', 'Hemoglobin', 'g/dL', '718-7', [
                ['min' => 13, 'max' => 17, 'kritis_min' => 7, 'kritis_maks' => 20, 'jenis_kelamin' => 'L'],
                ['min' => 12, 'max' => 16, 'kritis_min' => 7, 'kritis_maks' => 20, 'jenis_kelamin' => 'P'],
            ]),

            $this->satu('HCT', 'Hematokrit', '%', '4544-3', [
                ['min' => 40, 'max' => 54, 'jenis_kelamin' => 'L'],
                ['min' => 35, 'max' => 50, 'jenis_kelamin' => 'P'],
            ]),

            $this->satu('LEUKOSIT', 'Jumlah Leukosit', '10^3/uL', '6690-2', [
                ['min' => 4.0, 'max' => 10.0],
            ]),

            $this->satu('TROMBOSIT', 'Jumlah Trombosit', '10^3/uL', '777-3', [
                ['min' => 150, 'max' => 400],
            ]),

            $this->satu('GLUKOSA_PUASA', 'Glukosa Darah Puasa', 'mg/dL', '1558-6', [
                ['min' => 70, 'max' => 99, 'kritis_min' => 50, 'kritis_maks' => 400],
                ['min' => 70, 'max' => 140, 'usia_min' => 0, 'usia_max' => 216, 'kritis_min' => 50, 'kritis_maks' => 400],
            ]),

            $this->satu('GLUKOSA_2JPP', 'Glukosa Darah 2 Jam Post Prandial', 'mg/dL', '1521-4', [
                ['min' => 70, 'max' => 140, 'kritis_min' => 50, 'kritis_maks' => 400],
            ]),

            $this->satu('HBA1C', 'Hemoglobin A1c', '%', '4548-4', [
                ['min' => 4.0, 'max' => 5.6],
            ]),

            $this->satu('UREUM', 'Ureum', 'mg/dL', '3094-0', [
                ['min' => 15, 'max' => 45],
            ]),

            $this->satu('KREATININ', 'Kreatinin', 'mg/dL', '2160-0', [
                ['min' => 0.7, 'max' => 1.3, 'jenis_kelamin' => 'L'],
                ['min' => 0.6, 'max' => 1.1, 'jenis_kelamin' => 'P'],
            ]),

            $this->satu('NATRIUM', 'Natrium', 'mmol/L', '2951-2', [
                ['min' => 135, 'max' => 145],
            ]),

            $this->satu('KALIUM', 'Kalium', 'mmol/L', '2823-3', [
                ['min' => 3.5, 'max' => 5.1, 'kritis_min' => 2.5, 'kritis_maks' => 6.5],
            ]),

            $this->satu('KLORIDA', 'Klorida', 'mmol/L', '2075-0', [
                ['min' => 98, 'max' => 106],
            ]),

            $this->satu('SGPT', 'Alanin Aminotransferase (ALT/SGPT)', 'U/L', '1742-6', [
                ['min' => 0, 'max' => 41],
            ]),

            $this->satu('SGOT', 'Aspartat Aminotransferase (AST/SGOT)', 'U/L', '1920-8', [
                ['min' => 0, 'max' => 40],
            ]),

            $this->satu('BILIRUBIN_TOTAL', 'Bilirubin Total', 'mg/dL', '1975-2', [
                ['min' => 0.2, 'max' => 1.2],
            ]),

            $this->satu('KOLESTEROL_TOTAL', 'Kolesterol Total', 'mg/dL', '2093-3', [
                ['min' => 0, 'max' => 200],
            ]),

            $this->satu('HDL', 'Kolesterol HDL', 'mg/dL', '2085-9', [
                ['min' => 40, 'max' => 60, 'jenis_kelamin' => 'L'],
                ['min' => 50, 'max' => 70, 'jenis_kelamin' => 'P'],
            ]),

            $this->satu('LDL', 'Kolesterol LDL', 'mg/dL', '13457-7', [
                ['min' => 0, 'max' => 100],
            ]),

            $this->satu('TRIGLISERIDA', 'Trigliserida', 'mg/dL', '2571-8', [
                ['min' => 0, 'max' => 150],
            ]),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $rentang
     * @return array<string, mixed>
     */
    private function satu(
        string $kode,
        string $nama,
        string $satuan,
        string $loinc,
        array $rentang,
    ): array {
        return [
            'kode' => $kode,
            'nama' => $nama,
            'satuan' => $satuan,
            'loinc' => $loinc,
            'numerik' => true,
            'urutan' => 99,
            'metode' => null,
            'rentang' => $rentang,
        ];
    }
}
