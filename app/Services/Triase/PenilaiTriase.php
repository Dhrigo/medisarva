<?php

namespace App\Services\Triase;

use App\Exceptions\PelanggaranKeselamatanException;

/**
 * Penilaian tingkat triase dewasa di server.
 *
 * SIMGOS tidak menghitung tingkat triase di server; tingkat dibawa oleh JSON
 * dan warna dihitung frontend. Petugas bisa mengisi tingkat tinggi tanpa basis
 * apa pun tanpa ada peringatan dari server.
 *
 * Apps Klinik menegakkan aturan: tingkat yang dipilih harus didukung minimal
 * satu kriteria blok itu. Kriteria diambil persis dari kunci JSON yang
 * dibedah prosedur `CetakTriageDewasa`.
 */
final class PenilaiTriase
{
    /**
     * Kriteria per tingkat, persis dari kunci JSON SIMGOS.
     *
     * @return array<string, array<string, list<string>>>
     */
    public function kriteria(): array
    {
        return [
            'resusitasi' => [
                'sirkulasi' => ['nadi tidak teraba'],
                'pernapasan' => ['henti napas', 'gasping', 'frek napas di bawah 12 per menit', 'frek napas di atas 40 per menit', 'napas tidak adekuat'],
                'jalan_napas' => ['sumbatan total'],
            ],
            'emergency' => [
                'sirkulasi' => ['pucat', 'sianotik', 'nadi sangat lemah', 'tekanan darah sistolik di bawah 80 mmhg', 'tekanan darah sistolik di atas 180 mmhg', 'frek nadi di bawah 50 per menit', 'frek nadi di atas 150 per menit', 'irama nadi tidak teratur'],
                'pernapasan' => ['ronchi', 'gurgling', 'wheezing', 'distres napas', 'frek napas 24 sampai 31 per menit', 'saturasi oksigen di bawah 90 persen'],
                'jalan_napas' => ['sumbatan parsial', 'gurgling'],
            ],
            'urgent' => [
                'sirkulasi' => ['nadi lemah', 'irama nadi tidak teratur', 'frek nadi 50 sampai 59 per menit', 'frek nadi 101 sampai 150 per menit', 'tekanan darah sistolik 80 sampai 100 mmhg', 'tekanan darah sistolik 150 sampai 180 mmhg'],
                'pernapasan' => ['retraksi', 'cuping hidung', 'frek napas 24 sampai 31 per menit', 'saturasi oksigen di atas 95 persen'],
                'jalan_napas' => ['corpus alienum'],
            ],
            'less_urgent' => [
                'sirkulasi' => ['nadi kuat', 'irama teratur', 'frek nadi 60 sampai 100 per menit', 'tekanan darah sistolik 100 sampai 150 mmhg'],
                'pernapasan' => ['frek napas 21 sampai 23 per menit', 'saturasi oksigen di atas 95 persen'],
            ],
            'non_urgent' => [
                'sirkulasi' => ['nadi kuat', 'frek nadi 60 sampai 100 per menit', 'tekanan darah sistolik 100 sampai 150 mmhg'],
                'pernapasan' => ['frek napas 12 sampai 20 per menit', 'saturasi oksigen di atas 95 persen'],
            ],
        ];
    }

    /**
     * Nilai yang diketik oleh petugas, sudah dibersihkan.
     *
     * @param  array{sistolik?: ?int, diastolik?: ?int, frek_nafas?: ?int, frek_nadi?: ?int, suhu?: ?float, skala_nyeri?: ?int, saturasi?: ?int}  $tanda
     * @return list<string>
     */
    public function temuanDariTanda(array $tanda): array
    {
        $temuan = [];

        $sistolik = $tanda['sistolik'] ?? null;
        $frekNafas = $tanda['frek_nafas'] ?? null;
        $frekNadi = $tanda['frek_nadi'] ?? null;
        $saturasi = $tanda['saturasi'] ?? null;

        if ($sistolik !== null) {
            if ($sistolik < 80) {
                $temuan[] = 'tekanan darah sistolik di bawah 80 mmhg';
            } elseif ($sistolik > 180) {
                $temuan[] = 'tekanan darah sistolik di atas 180 mmhg';
            }
        }

        if ($frekNafas !== null) {
            if ($frekNafas < 12) {
                $temuan[] = 'frek napas di bawah 12 per menit';
            } elseif ($frekNafas > 40) {
                $temuan[] = 'frek napas di atas 40 per menit';
            } elseif ($frekNafas >= 24 && $frekNafas <= 31) {
                $temuan[] = 'frek napas 24 sampai 31 per menit';
            } elseif ($frekNafas >= 21 && $frekNafas <= 23) {
                $temuan[] = 'frek napas 21 sampai 23 per menit';
            }
        }

        if ($frekNadi !== null) {
            if ($frekNadi < 50) {
                $temuan[] = 'frek nadi di bawah 50 per menit';
            } elseif ($frekNadi > 150) {
                $temuan[] = 'frek nadi di atas 150 per menit';
            } elseif ($frekNadi >= 50 && $frekNadi <= 59) {
                $temuan[] = 'frek nadi 50 sampai 59 per menit';
            }
        }

        if ($saturasi !== null && $saturasi < 90) {
            $temuan[] = 'saturasi oksigen di bawah 90 persen';
        }

        return $temuan;
    }

    /**
     * Tingkat terendah yang masih didukung kriteria.
     *
     * Bila petugas menandai tingkat tinggi tanpa kriteria apa pun, server
     * menolaknya alih-alih menyimpan diam-diam.
     */
    public function tingkatTersarankan(array $tanda): ?string
    {
        $temuan = $this->temuanDariTanda($tanda);

        if ($temuan === []) {
            return null;
        }

        $urutan = ['resusitasi', 'emergency', 'urgent', 'less_urgent', 'non_urgent'];

        foreach ($urutan as $tingkat) {
            foreach ($this->kriteria()[$tingkat] ?? [] as $daftar) {
                if (array_intersect($temuan, $daftar) !== []) {
                    return $tingkat;
                }
            }
        }

        return null;
    }

    /**
     * Pastikan tingkat yang dipilih didukung kriteria.
     *
     * @throws PelanggaranKeselamatanException
     */
    public function pastikanSesuai(array $tanda, string $tingkat): void
    {
        // Menandai tingkat resusitasi atau emergency tanpa temuan apa pun berarti
        // menaikkan prioritas tanpa dasar; server menolaknya alih-alih
        // menyimpan diam-diam.
        $temuan = $this->temuanDariTanda($tanda);

        if ($temuan === []) {
            $palingRingan = in_array($tingkat, ['less_urgent', 'non_urgent', 'doa'], true);

            if (! $palingRingan) {
                throw PelanggaranKeselamatanException::tingkatTidakDidukung($tingkat);
            }

            return;
        }

        $kriteria = $this->kriteria()[$tingkat] ?? [];

        $didukung = false;

        foreach ($kriteria as $daftar) {
            if (array_intersect($temuan, $daftar) !== []) {
                $didukung = true;
                break;
            }
        }

        if (! $didukung) {
            throw PelanggaranKeselamatanException::tingkatTidakDidukung($tingkat);
        }
    }
}
