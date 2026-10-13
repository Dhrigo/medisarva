<?php

namespace App\Services\Kemkes;

use App\Models\Lab\LabHasil;
use App\Models\Module\Pasien\Pasien;
use App\Models\Module\Pemdaftaran\Pendaftaran;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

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

        // Identifier fasilitas (RM) wajib di IHS produksi; sandbox Satu Sehat
        // menolaknya — saklar tanpa_rm melepas identifier tersebut khusus uji.
        if (! config('services.satu_sehat.tanpa_rm', false) || config('app.env') === 'production') {
            $identifier[] = [
                'system' => self::SISTEM_RM,
                'value' => (string) $pasien->no_rm,
                'use' => 'official',
            ];
        }

        $telepon = trim((string) ($pasien->telepon ?? ''));
        $alamat = $this->alamatLengkap($pasien);

        $payload = [
            'resourceType' => 'Patient',
            'identifier' => $identifier,
            'active' => true,
            'name' => [
                [
                    'use' => 'official',
                    'text' => (string) $pasien->nama,
                ],
            ],
        ];

        // Profil Satu Sehat menuntut elemen wajib ini tersedia bila datanya ada,
        // belakangan validator 400 menolak payload tanpa gender/birthDate.
        $kelamin = strtoupper((string) ($pasien->jenis_kelamin ?: $pasien->seks ?? ''));
        if (in_array($kelamin, ['L', '1', 'MALE', 'LELAKI'], true)) {
            $payload['gender'] = 'male';
        } elseif (in_array($kelamin, ['P', '2', 'FEMALE', 'PEREMPUAN'], true)) {
            $payload['gender'] = 'female';
        }

        if ($telepon !== '') {
            $payload['telecom'] = [
                ['system' => 'phone', 'value' => $telepon, 'use' => 'mobile'],
            ];
        }

        if ($pasien->tanggal_lahir !== null) {
            $payload['birthDate'] = $pasien->tanggal_lahir instanceof \DateTimeInterface
                ? $pasien->tanggal_lahir->format('Y-m-d')
                : (string) $pasien->tanggal_lahir;
        }

        if ($alamat !== []) {
            $payload['address'] = $alamat;
        }

        // Validator IHS menuntut multipleBirthBoolean tersedia — contoh resmi
        // Satu Sehat memakai true sebagai nilai bawaan.
        $payload['multipleBirthBoolean'] = true;

        // Managing organization wajib bagi sinkronisasi IHS.
        $orgId = (string) config('services.satu_sehat.org_id', '');
        if ($orgId !== '') {
            $payload['managingOrganization'] = ['reference' => 'Organization/'.$orgId];
        }

        return $payload;
    }

    /**
     * Address FHIR lengkap: baris alamat + nama prov/kab/kec/desa dibaca dari
     * tabel Laravolt via kode. Bentuk mengikuti contoh payload resmi Satu Sehat
     * (line array + extension kabupaten/kecamatan/desa).
     *
     * @return list<array<string, mixed>>
     */
    private function alamatLengkap(Pasien $pasien): array
    {
        // Tidak ada alamat sama sekali → jangan kicau; address sah dikosongkan.
        $punya = trim((string) ($pasien->alamat ?? '')) !== ''
            || trim((string) ($pasien->rt ?? '')) !== ''
            || trim((string) ($pasien->rw ?? '')) !== ''
            || trim((string) ($pasien->kode_pos ?? '')) !== '';

        if (! $punya) {
            return [];
        }

        $baris = trim(implode(' ', array_filter([
            (string) ($pasien->alamat ?? '') !== '' ? (string) $pasien->alamat : 'Alamat tanpa jalan',
            trim((string) ($pasien->rt ?? '')) !== '' ? 'RT '.$pasien->rt : '',
            trim((string) ($pasien->rw ?? '')) !== '' ? 'RW '.$pasien->rw : '',
        ], fn (string $s): bool => $s !== '')));

        // Tabel wilayah milik laravolt/indonesia versi ini: indonesia_* (
        // provinces/cities/districts/villages).
        $provinsi = Schema::hasTable('indonesia_provinces') && (string) ($pasien->provinsi_kode ?? '') !== ''
            ? DB::table('indonesia_provinces')->where('code', (string) $pasien->provinsi_kode)->value('name') : null;
        $kabupaten = Schema::hasTable('indonesia_cities') && (string) ($pasien->kabupaten_kode ?? '') !== ''
            ? DB::table('indonesia_cities')->where('code', (string) $pasien->kabupaten_kode)->value('name') : null;
        $kecamatan = Schema::hasTable('indonesia_districts') && (string) ($pasien->kecamatan_kode ?? '') !== ''
            ? DB::table('indonesia_districts')->where('code', (string) $pasien->kecamatan_kode)->value('name') : null;
        $desa = Schema::hasTable('indonesia_villages') && (string) ($pasien->desa_kode ?? '') !== ''
            ? DB::table('indonesia_villages')->where('code', (string) $pasien->desa_kode)->value('name') : null;

        // administrativeCode = tautan wilayah resmi Satu Sehat: nested extension
        // province/city/district/village memakai nilai KODE, bukan nama.
        $subKode = [];
        foreach ([
            ['province', (string) ($pasien->provinsi_kode ?? '')],
            ['city', (string) ($pasien->kabupaten_kode ?? '')],
            ['district', (string) ($pasien->kecamatan_kode ?? '')],
            ['village', (string) ($pasien->desa_kode ?? '')],
        ] as [$url, $nilai]) {
            if ($nilai !== '') {
                $subKode[] = ['url' => $url, 'valueCode' => $nilai];
            }
        }

        $address = [
            'use' => 'home',
            'line' => array_values(array_filter([$baris])),
            'postalCode' => (string) ($pasien->kode_pos ?? ''),
            'country' => 'ID',
        ];

        if ($subKode !== []) {
            $address['extension'] = [
                [
                    'url' => 'https://fhir.kemkes.go.id/r4/StructureDefinition/administrativeCode',
                    'extension' => $subKode,
                ],
            ];
        }

        return [$address];
    }

    /**
     * Payload Encounter untuk kunjungan final.
     *
     * `PATIENT-REF:<kunci>` menggantikan ref pasien bila belum mencapai
     * identitas yang tersambung.
     *
     * @return array<string, mixed>
     */
    /**
     * Payload Encounter untuk kunjungan final.
     *
     * `PATIENT-REF:<kunci>` menggantikan ref pasien bila belum mencapai
     * identitas yang tersambung.
     *
     * Praktisi & lokasi ikut hanya bila IHS-nya sudah tersedia (validator
     * sandbox keduanya wajib ada).
     */
    public function kunjungan(
        Pendaftaran $pendaftaran,
        ?string $patientRefId,
        ?string $practitionerRefId = null,
        ?string $locationRefId = null,
    ): array {
        $kunciPasien = 'pasien:'.$pendaftaran->pasien_id;

        $mulai = $pendaftaran->tanggal_kujungan instanceof \DateTimeInterface
            ? Carbon::instance($pendaftaran->tanggal_kujungan)
            : Carbon::parse((string) $pendaftaran->tanggal_kujungan);

        $payload = [
            'resourceType' => 'Encounter',
            'meta' => [
                // Profil resmi Satu Sehat — tanpa ini validator menolak.
                'profile' => ['https://fhir.kemkes.go.id/r4/StructureDefinition/Encounter'],
            ],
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
            // Wajib format ISO8601 dengan zona; sandbox menolak "Y-m-d H:i:s".
            'period' => [
                'start' => $mulai->setTimezone('Asia/Jakarta')->format(\DateTimeInterface::ATOM),
            ],
        ];

        if ($practitionerRefId !== null) {
            $payload['participant'] = [
                [
                    'individual' => [
                        'reference' => 'Practitioner/'.$practitionerRefId,
                    ],
                ],
            ];
        }

        if ($locationRefId !== null) {
            $payload['location'] = [
                ['location' => ['reference' => 'Location/'.$locationRefId]],
            ];
        }

        $orgId = (string) config('services.satu_sehat.org_id', '');
        if ($orgId !== '') {
            $payload['serviceProvider'] = ['reference' => 'Organization/'.$orgId];
        }

        return $payload;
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
