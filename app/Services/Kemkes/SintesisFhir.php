<?php

namespace App\Services\Kemkes;

use App\Models\Lab\LabHasil;
use App\Models\Module\Pasien\Pasien;
use App\Models\Module\Pemdaftaran\Pendaftaran;

/**
 * Pembentuk payload FHIR R4 untuk Satu Sehat.
 *
 * Kelas murni: tidak menyentuh DB. Referensi antar-resource memakai
 * `PATIENT-REF:<kunci-lokal>` ketika ref_id masih belum ada — mesin antrean
 * menggantinya saat pengiriman, sehingga Patient selalu terkirim lebih dulu.
 * Sistem identifier ikut konvensi Satu Sehat (analisis N-70).
 */
final readonly class SintesisFhir
{
    public const SISTEM_NIK = 'https://fhir.kemkes.go.id/id/nik';

    public const SISTEM_RM = 'https://fhir.kemkes.go.id/id/pasien-fasilitas';

    public const SISTEM_ENCOUNTER = 'https://fhir.kemkes.go.id/id/encounter';

    public const SISTEM_LOINC = 'http://loinc.org';

    public const SISTEM_ICD10 = 'http://hl7.org/fhir/sid/icd-10';

    /**
     * Payload minimal Patient.
     *
     * @return array<string, mixed>
     */
    public function pasien(Pasien $pasien): array
    {
        $identifier = [];

        if ($pasien->nik !== null && $pasien->nik !== '') {
            $identifier[] = [
                'system' => self::SISTEM_NIK,
                'value' => (string) $pasien->nik,
                'use' => 'official',
            ];
        }

        $identifier[] = [
            'system' => self::SISTEM_RM,
            'value' => (string) $pasien->no_rm,
            'use' => 'official',
        ];

        $payload = [
            'resourceType' => 'Patient',
            'identifier' => $identifier,
            'name' => [
                [
                    'use' => 'official',
                    'text' => (string) $pasien->nama,
                ],
            ],
        ];

        if ($pasien->jenis_kelamin !== null) {
            $payload['gender'] = $pasien->jenis_kelamin === 'L' ? 'male' : 'female';
        }

        if ($pasien->tanggal_lahir !== null) {
            $payload['birthDate'] = $pasien->tanggal_lahir instanceof \DateTimeInterface
                ? $pasien->tanggal_lahir->format('Y-m-d')
                : (string) $pasien->tanggal_lahir;
        }

        return $payload;
    }

    /**
     * Payload Encounter untuk kunjungan final.
     *
     * `PATIENT-REF:<kunci>` menggantikan ref pasien bila belum mencapai
     * identitas yang tersambung.
     *
     * @return array<string, mixed>
     */
    public function kunjungan(Pendaftaran $pendaftaran, ?string $patientRefId): array
    {
        $kunciPasien = 'pasien:'.$pendaftaran->pasien_id;

        return [
            'resourceType' => 'Encounter',
            'identifier' => [
                [
                    'system' => self::SISTEM_ENCOUNTER,
                    'value' => (string) $pendaftaran->nomor_register,
                    'use' => 'official',
                ],
            ],
            'status' => $pendaftaran->final_hasil ? 'finished' : 'in-progress',
            'class' => [
                'system' => 'http://terminology.hl7.org/CodeSystem/v3-ActCode',
                'code' => 'AMB',
                'display' => 'ambulatory',
            ],
            'subject' => [
                'reference' => $patientRefId !== null
                    ? 'Patient/'.$patientRefId
                    : 'PATIENT-REF:'.$kunciPasien,
                'display' => (string) $pendaftaran->pasien->nama,
            ],
            'period' => [
                'start' => $pendaftaran->tanggal_kujungan instanceof \DateTimeInterface
                    ? $pendaftaran->tanggal_kujungan->format(\DateTimeInterface::ATOM)
                    : (string) $pendaftaran->tanggal_kujungan,
            ],
        ];
    }

    /**
     * Payload Observation untuk hasil laboratorium numerik.
     *
     * @return array<string, mixed>
     */
    public function observasiLab(LabHasil $hasil, ?string $patientRefId, ?string $encounterRefId): array
    {
        $angka = $hasil->nilai_numerik !== null ? (float) $hasil->nilai_numerik : null;

        $payload = [
            'resourceType' => 'Observation',
            'status' => 'final',
            'category' => [
                [
                    'coding' => [
                        [
                            'system' => 'http://terminology.hl7.org/CodeSystem/observation-category',
                            'code' => 'laboratory',
                        ],
                    ],
                ],
            ],
            'code' => [
                'coding' => [
                    [
                        'system' => self::SISTEM_LOINC,
                        'code' => $hasil->parameter->loinc !== null
                            ? (string) $hasil->parameter->loinc
                            : (((string) $hasil->lab_parameter_id)),
                    ],
                    'text' => (string) $hasil->parameter->nama,
                ],
            ],
            'encounter' => [
                'reference' => $encounterRefId !== null
                    ? 'Encounter/'.$encounterRefId
                    : 'ENCOUNTER-REF:kunjungan:'.($hasil->order->pendaftaran_id ?? ''),
            ],
        ];

        if ($patientRefId === null) {
            $payload['subject'] = ['reference' => 'PATIENT-REF:'.($hasil->order->pasien_id ? 'pasien:'.$hasil->order->pasien_id : '')];
        } else {
            $payload['subject'] = ['reference' => 'Patient/'.$patientRefId];
        }

        if ($angka !== null) {
            $payload['valueQuantity'] = [
                'value' => $angka,
                'unit' => (string) ($hasil->satuan ?? ''),
            ];
        } else {
            $payload['valueString'] = (string) ($hasil->nilai ?? '');
        }

        return $payload;
    }
}
