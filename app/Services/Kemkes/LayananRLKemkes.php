<?php

namespace App\Services\Kemkes;

use Illuminate\Support\Facades\DB;

/**
 * Pembangun laporan RL SIRS dari data lokal Apps Klinik.
 *
 * Katalog resmi diambil dari seeder RlKemkes (meniru `refrl` SIMGOS):
 * form 100104 = daftar terperinci golongan sebab penyakit. Pembangun
 * pertama: RL 4b — kunjungan rawat jalan per golongan penyakit.
 *
 * Definisi kasus baru: kunjungan pertama pasien untuk golongan yang sama
 * dalam bulan laporan (kunjungan berikutnya hanya menambah jumlah kunjungan).
 * Gender dari master pasien; yang tak dikenal masuk L? tidak — gender
 * tidak dikenal tidak dihitung sebagai kasus (tercatat pada audit kunjungan).
 *
 * Aturan pencocokan versi pertama (kejujuran terbatas):
 * - kode SOAP dinormalisasi menjadi huruf + 2 digit (A06.4 -> A06);
 * - baris katalog dengan kode tunggal (A09) dan rentang sederhana
 *   (A51-A53) diterima; rentang dengan subkode bercenteng (A06.0-3.5-9)
 *   belum dipecah — kembali ke bucket 'tidak_terpetakan'.
 */
final class LayananRLKemkes
{
    /**
     * RL 4b: kunjungan rawat jalan per daftar terperinci.
     *
     * @return array{tahun: int, bulan: int, baris: list<array{nomor_daftar: string, deskripsi: string, kasus_l: int, kasus_p: int, mengunjungi: int}>, tidak_terpetakan: int}
     */
    public function rl4b(int $tahun, int $bulan): array
    {
        $awal = sprintf('%04d-%02d-01', $tahun, $bulan);
        $akhir = date('Y-m-t 23:59:59', strtotime($awal));

        $sap = DB::table('pelayanan_soap_dokter_icds as s')
            ->join('pendaftarans as p', 'p.nomor_register', '=', 's.no_rawat')
            ->join('pasiens as ps', 'ps.id', '=', 'p.pasien_id')
            ->where('p.tanggal_kujungan', '>=', $awal)
            ->where('p.tanggal_kujungan', '<=', $akhir)
            ->where('p.final_hasil', true)
            ->whereNotNull('s.kode_icd10')
            ->orderBy('p.tanggal_kujungan')
            ->get(['s.no_rawat', 's.kode_icd10', 'p.pasien_id', 'ps.jenis_kelamin']);

        $tally = [];
        $terlihatBulan = [];

        foreach ($sap as $baris) {
            $kode = $this->normalisasi((string) $baris->kode_icd10);

            if ($kode === null) {
                continue;
            }

            $golongan = $this->golongan($kode);

            if (empty($golongan)) {
                $tally['__laplepas__'] ??= ['nomor' => '', 'deskripsi' => 'tidak terpetakan',
                    'pasien_baru' => [], 'mengunjungi' => []];

                $tally['__laplepas__']['mengunjungi'][] = $baris->no_rawat;

                continue;
            }

            foreach ($golongan as $identitas => $info) {
                $tally[$identitas] ??= [
                    'nomor' => $info['nomor'],
                    'deskripsi' => $info['deskripsi'],
                    'pasien_baru' => [], // pasien_id => gender (kunjungan pertama golongan)
                    'mengunjungi' => [],
                ];

                $kunciPasien = 'pasien:'.$baris->pasien_id;

                // Kunjungan pertama pasien dalam golongan pada bulan.
                if (! isset($tally[$identitas]['pasien_baru'][$kunciPasien])) {
                    $tally[$identitas]['pasien_baru'][$kunciPasien] = (string) ($baris->jenis_kelamin ?? '');
                }

                $tally[$identitas]['mengunjungi'][] = $baris->no_rawat;
            }
        }

        $barisKeluar = [];

        foreach ($tally as $data) {
            $barisKeluar[] = [
                'nomor_daftar' => $data['nomor'],
                'deskripsi' => $data['deskripsi'],
                'kasus_l' => count(array_filter($data['pasien_baru'], fn (string $g): bool => strtoupper($g) === 'L')),
                'kasus_p' => count(array_filter($data['pasien_baru'], fn (string $g): bool => strtoupper($g) === 'P')),
                'mengunjungi' => count(array_unique($data['mengunjungi'])),
            ];
        }

        return [
            'tahun' => $tahun,
            'bulan' => $bulan,
            'baris' => array_values($barisKeluar),
            'tidak_terpetakan' => $this->tidakTerpetakan($tally),
        ];
    }

    /**
     * RL 4a: pasien keluar rawat inap per daftar terperinci.
     *
     * Sumber: kunjungan inap = `jenis_kunjungan` mengandung 'inap' (atau
     * ber-hasil rawat inap ruangan) dan sudah final. `tanggal_pulang` dipakai
     * sebagai momen keluar.
     *
     * Kejujuran versi pertama: kolom kematian (`hidup_mati_l/p`, `jumlah_
     * pasien_keluar_mati`) diisi 0 — kematian belum ternaung di Apps (belum
     * ada domain kematian), tapi barisnya tetap masuk berkas.
     *
     * @return array{tahun: int, bulan: int, baris: list<array{nomor_daftar: string, deskripsi: string, keluar_l: int, keluar_p: int, keluar_jml: int, mati: int}>, tidak_terpetakan: int}
     */
    public function rl4a(int $tahun, int $bulan): array
    {
        $awal = sprintf('%04d-%02d-01', $tahun, $bulan);
        $akhir = date('Y-m-t 23:59:59', strtotime($awal));

        $barisInap = DB::table('pelayanan_soap_dokter_icds as s')
            ->join('pendaftarans as p', 'p.nomor_register', '=', 's.no_rawat')
            ->join('pasiens as ps', 'ps.id', '=', 'p.pasien_id')
            ->where('p.tanggal_pulang', '>=', $awal)
            ->where('p.tanggal_pulang', '<=', $akhir)
            ->where('p.final_hasil', true)
            ->whereNotNull('s.kode_icd10')
            ->where(fn ($q) => $q
                ->where('p.jenis_kunjungan', 'like', '%inap%')
                ->orWhere('p.jenis_kunjungan', 'like', '%rawat inap%'))
            ->orderBy('p.tanggal_pulang')
            ->get(['s.no_rawat', 's.kode_icd10', 'p.pasien_id', 'ps.jenis_kelamin']);

        $tagih = [];
        $terlihat = [];

        foreach ($barisInap as $baris) {
            $kode = $this->normalisasi((string) $baris->kode_icd10);

            if ($kode === null) {
                continue;
            }

            $golongan = $this->golongan($kode);

            if (empty($golongan)) {
                $tagih['__laplepas__'] ??= ['nomor' => '', 'deskripsi' => 'tidak terpetakan',
                    'keluar_l' => 0, 'keluar_p' => 0, 'mengunjungi' => []];
                $tagih['__laplepas__']['mengunjungi'][] = $baris->no_rawat;

                continue;
            }

            foreach ($golongan as $identitas => $info) {
                $tagih[$identitas] ??= [
                    'nomor' => $info['nomor'],
                    'deskripsi' => $info['deskripsi'],
                    'pasien_baru' => [],
                    'mengunjungi' => [],
                ];

                $kunciPasien = 'pasien:'.$baris->pasien_id;

                if (! isset($tagih[$identitas]['pasien_baru'][$kunciPasien])) {
                    $tagih[$identitas]['pasien_baru'][$kunciPasien] = (string) ($baris->jenis_kelamin ?? '');
                }

                $tagih[$identitas]['mengunjungi'][] = $baris->no_rawat;
            }
        }

        $barisKeluar = [];

        foreach ($tagih as $data) {
            $barisKeluar[] = [
                'nomor_daftar' => $data['nomor'],
                'deskripsi' => $data['deskripsi'],
                'keluar_l' => count(array_filter($data['pasien_baru'], fn (string $g): bool => strtoupper($g) === 'L')),
                'keluar_p' => count(array_filter($data['pasien_baru'], fn (string $g): bool => strtoupper($g) === 'P')),
                'keluar_jml' => count(array_unique($data['mengunjungi'])),
                'mati' => 0, // domain kematian belum yang seluruhnya.
            ];
        }

        return [
            'tahun' => $tahun,
            'bulan' => $bulan,
            'baris' => array_values($barisKeluar),
            'tidak_terpetakan' => $this->tidakTerpetakan($tagih),
        ];
    }

    /**
     * Jumlah kunjungan yang tidak masuk mana-mana golongan.
     *
     * @param  array<string, array<string, mixed>>  $tally
     */
    private function tidakTerpetakan(array $tally): int
    {
        $tidak = $tally['__laplepas__']['mengunjungi'] ?? [];

        return count(array_unique($tidak));
    }

    /**
     * Normalisasi kode ICD: huruf + 2 digit, tanpa titik/subkode.
     */
    private function normalisasi(string $mentah): ?string
    {
        $kode = strtoupper(trim($mentah));

        if ($kode === '') {
            return null;
        }

        // A06.4 -> A06; A09 -> A09
        preg_match('/^([A-Z]\d{1,2})/', $kode, $match);

        return $match[1] ?? null;
    }

    /**
     * daftar golongan yang cocok; pasangan bahkan bisa lebih dari satu
     * bila baris katalog memuat rentang sederhana.
     *
     * @return array<string, array{nomor: string, deskripsi: string}>
     */
    private function golongan(string $kodeTerpendek): array
    {
        $baris = DB::table('rl_golongan_penyakits')
            ->where('form', '100104')
            ->orderBy('urut')
            ->get(['id', 'urut', 'deskripsi', 'kode_hirarki', 'kode_icd']);

        $hasil = [];

        foreach ($baris as $data) {
            $jangkauan = $this->jangkauanKodeIcd((string) ($data->kode_icd ?? ''));

            if ($jangkauan === null || ! in_array($kodeTerpendek, $jangkauan, true)) {
                continue;
            }

            $hasil['row'.$data->id] = [
                'nomor' => (string) $data->kode_hirarki,
                'deskripsi' => (string) $data->deskripsi,
            ];
        }

        return $hasil;
    }

    /**
     * @return list<string>|null
     */
    private function jangkauanKodeIcd(string $teks): ?array
    {
        $teks = str_replace('–', '-', strtoupper(trim($teks)));

        if ($teks === '') {
            return null;
        }

        $hasil = [];

        foreach (preg_split('/[\s,]+/', $teks) ?: [] as $potong) {
            // Pola tunggal: A09 atau A06.4
            if (preg_match('/^[A-Z]\d{2}$/', $potong) === 1) {
                $hasil[] = $potong;

                continue;
            }

            // Rentang sederhana tanpa subkode: A51-A53
            if (preg_match('/^([A-Z]\d{2})-([A-Z]\d{2})$/', $potong, $m) === 1) {
                $awal = (int) substr($m[1], 1);
                $akhir = (int) substr($m[2], 1);
                $huruf = $m[1][0];

                if ($huruf !== $m[2][0] || $awal > $akhir) {
                    return null; // tidak didukung: serahkan ke tidak_terpetakan
                }

                for ($i = $awal; $i <= $akhir; $i++) {
                    $hasil[] = $huruf.str_pad((string) $i, 2, '0', STR_PAD_LEFT);
                }

                continue;
            }

            // Pola dengan subkode (A06.0-3.5-9) belum didukung versi pertama.
            return null;
        }

        return $hasil;
    }
}
