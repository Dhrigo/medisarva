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
            if ($golongan === null) {
                $tally['__laplepas__'] ??= ['nomor' => '', 'deskripsi' => 'tidak terpetakan',
                    'pasien_baru' => [], 'mengunjungi' => []];

                $tally['__laplepas__']['mengunjungi'][] = $baris->no_rawat;

                continue;
            }

            $identitas = 'baris'.$golongan['id'];

            $tally[$identitas] ??= [
                'nomor' => $golongan['nomor'],
                'deskripsi' => $golongan['deskripsi'],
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
            if ($golongan === null) {
                $tagih['__laplepas__'] ??= ['nomor' => '', 'deskripsi' => 'tidak terpetakan',
                    'pasien_baru' => [], 'mengunjungi' => []];
                $tagih['__laplepas__']['mengunjungi'][] = $baris->no_rawat;

                continue;
            }

            $identitas = 'baris'.$golongan['id'];

            $tagih[$identitas] ??= [
                'nomor' => $golongan['nomor'],
                'deskripsi' => $golongan['deskripsi'],
                'pasien_baru' => [],
                'mengunjungi' => [],
            ];

            $kunciPasien = 'pasien:'.$baris->pasien_id;

            if (! isset($tagih[$identitas]['pasien_baru'][$kunciPasien])) {
                $tagih[$identitas]['pasien_baru'][$kunciPasien] = (string) ($baris->jenis_kelamin ?? '');
            }

            $tagih[$identitas]['mengunjungi'][] = $baris->no_rawat;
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
     * Normalisasi kode SOAP: A06.4 tetap A06.4; A064 → A06.4; A09 tetap A09.
     */
    private function normalisasi(string $mentah): ?string
    {
        $kode = strtoupper(preg_replace('/[^A-Z0-9.]/', '', $mentah) ?? '');

        if ($kode === '') {
            return null;
        }

        if (preg_match('/^([A-Z])(\d{2})(\.\d+)?$/', $kode, $m) === 1) {
            return $m[1].$m[2].($m[3] ?? '');
        }

        if (preg_match('/^([A-Z])(\d{2})(\d{1,3})$/', $kode, $m) === 1) {
            return $m[1].$m[2].'.'.$m[3];
        }

        return null;
    }

    /**
     * Baris katalog (form 100104) yang memayungi kode SOAP.
     *
     * Aturan resmi akil:
     * - baris ber-subkode (A06.0-3.5-9) hanya memuat subkode yang
     *   diterakinkan sendiri;
     * - baris berbasis-dasar (A09) melayani seluruh subkode di bawahnya
     *   (A09, A09.1, A09.9). Bila kode SOAP ber-subkode dan tidak ada
     *   baris subkode yang mengambil, baris dasar yang menangkapnya;
     * - daftar baris resmi tidak saling tumpang; bila lebih dari satu,
     *   yang urut resmi pertama yang dipakai.
     *
     * @return array{id: int, nomor: string, deskripsi: string}|null
     */
    private function golongan(string $kodeSoap): ?array
    {
        $baris = DB::table('rl_golongan_penyakits')
            ->where('form', '100104')
            ->where('id_jenis', 1)
            ->orderBy('urut')
            ->get(['id', 'urut', 'deskripsi', 'kode_hirarki', 'kode_icd']);

        file_put_contents('/tmp/opencode/rl_dbg.txt', 'GOL urut-set: '.var_export($baris->pluck('urut')->all(), true).chr(10), FILE_APPEND);

        $dasarSoap = substr($kodeSoap, 0, 3);

        foreach ($baris as $data) {
            $jangkauan = $this->jangkauanKodeIcd((string) ($data->kode_icd ?? ''));

            if ($jangkauan === null || $jangkauan['cacat']) {
                continue;
            }

            if (getenv('RL_DEBUG')) {
                file_put_contents('/tmp/opencode/rl_dbg.txt', 'DBG2 soap='.$kodeSoap.' row='.(string) $data->kode_icd.' => '.var_export($jangkauan, true).chr(10), FILE_APPEND);
            }

            // Menang: kode penuh SOAP di daftar baris, ATAU (bila SOAP
            // berbasis-dasar) dasarnya terdaftar — baris resmi pertama
            // menurut urutan yang menang.
            if (in_array($kodeSoap, $jangkauan['kode'], true)
                || in_array($dasarSoap, $jangkauan['kode'], true)) {
                return $this->kembali($data);
            }
        }

        return null;
    }

    /**
     * @param  object{ id: int|null, urut: mixed, kode_hirarki: string|null, deskripsi: string|null }  $data
     * @return array{id: int, nomor: string, deskripsi: string}
     */
    private function kembali(object $data): array
    {
        return [
            'id' => (int) $data->id,
            'nomor' => (string) $data->kode_hirarki,
            'deskripsi' => (string) $data->deskripsi,
        ];
    }

    /**
     * Parse jangkauan kode ICD resmi SIRS (kolom `kode_icd` katalog).
     *
     * Pola yang diterima dan diverifikasi dari katalog resmi:
     * - tunggal dasar:            A09
     * - rentang dasar:            A51-A53, D3-D48 (angka tidak selalu berpad 2 digit)
     * - subkode tunggal:          A06.4
     * - rantai subkode:           A06.0-3.5-9 (en-dash dinormalkan), A18.1.3-8
     * - gabungan titik/koma:      "A02. A04-A05. A07-A08", "C70, C72"
     * - angka tanpa huruf yang diwarisi huruf terakhir: "38-42-49"
     *   (dipahami ber-parameter berurutan: 38-42 lalu 42-49, tanpa duplikat).
     * Token yang tidak dikenali (mis. "C3" kanned pembuatan baris resmi)
     * membuat seluruh baris ditandai `cacat` — kesalahan data resmi tidak
     * diganjar dengan pencocokan palsu.
     *
     * @return array{kode: list<string>, punya_subkode: bool, cacat: bool}|null
     */
    private function jangkauanKodeIcd(string $teks): ?array
    {
        $teks = str_replace(['–', '—'], '-', strtoupper(trim($teks)));
        $teks = trim($teks, " \t.");

        if ($teks === '') {
            return null;
        }

        $hasil = [];
        $huruf = null;
        $punyaSubkode = false;

        foreach (preg_split('/[,\s]+/', $teks) ?: [] as $gacas) {
            $gacas = trim($gacas, " \t.");

            if ($gacas === '') {
                continue;
            }

            // Rentang dasar antar-dua kode ber-huruf: A51-A53, D3-D48.
            if (preg_match('/^([A-Z])(\d{1,2})-([A-Z])(\d{1,2})$/', $gacas, $m) === 1) {
                if ($m[1] !== $m[3] || (int) $m[2] > (int) $m[4]) {
                    if (getenv('RL_DEBUG')) {
                        file_put_contents('/tmp/opencode/rl_dbg.txt', 'JATUH-RENANG '.$teks.PHP_EOL, FILE_APPEND);
                    }

                    return ['kode' => [], 'punya_subkode' => false, 'cacat' => true];
                }

                for ($i = (int) $m[2]; $i <= (int) $m[4]; $i++) {
                    $hasil[] = $m[1].str_pad((string) $i, 2, '0', STR_PAD_LEFT);
                }

                $huruf = $m[1];

                continue;
            }

            // Dasar tunggal: A09.
            if (preg_match('/^[A-Z]\d{2}$/', $gacas) === 1) {
                $hasil[] = $gacas;
                $huruf = $gacas[0];

                continue;
            }

            // Rantai: A06.0-3.5-9 / A18.1.3-8 / A06.4 / A21.24-28.
            // Subkode boleh berlapis angka (A21.24, dll.) dan berrentang.
            if (preg_match('/^[A-Z](\d{1,2})(?:\.(\d+(?:-\d+)?))+\.$/', rtrim($gacas, '.').'.', $m) === 1
                || preg_match('/^[A-Z](\d{1,2})(?:\.\d+(?:-\d+)?)+$/', $gacas, $m) === 1) {
                $huruf = $gacas[0];
                $dasar = sprintf('%02d', (int) $m[1]);

                foreach (preg_split('/\./', ltrim((string) substr($gacas, strlen($huruf.$dasar)), '.')) ?: [] as $segmen) {
                    if (preg_match('/^(\d+)-(\d+)$/', $segmen, $sub) === 1) {
                        $lebar = strlen($sub[2]);

                        for ($c = (int) $sub[1]; $c <= (int) $sub[2]; $c++) {
                            $hasil[] = $huruf.$dasar.'.'.str_pad((string) $c, $lebar, '0', STR_PAD_LEFT);
                        }

                        continue;
                    }

                    if (preg_match('/^\d+$/', $segmen) === 1) {
                        $hasil[] = $huruf.$dasar.'.'.$segmen;

                        continue;
                    }

                    if (getenv('RL_DEBUG')) {
                        file_put_contents('/tmp/opencode/rl_dbg.txt', 'JATUH-segmen base='.$huruf.$dasar.' segmen='.$segmen.PHP_EOL, FILE_APPEND);
                    }

                    return ['kode' => [], 'punya_subkode' => false, 'cacat' => true];
                }

                $punyaSubkode = true;

                continue;
            }

            // Rentang ber-huruf KIRI saja: A31-32 (kanpa huruf di kanan).
            if (preg_match('/^([A-Z])(\d{1,2})-(\d{1,2})$/', $gacas, $m) === 1) {
                if ((int) $m[2] > (int) $m[3]) {
                    if (getenv('RL_DEBUG')) {
                        file_put_contents('/tmp/opencode/rl_dbg.txt', 'JATUH-RENANG-KIRI '.$teks.PHP_EOL, FILE_APPEND);
                    }

                    return ['kode' => [], 'punya_subkode' => false, 'cacat' => true];
                }

                for ($i = (int) $m[2]; $i <= (int) $m[3]; $i++) {
                    $hasil[] = $m[1].str_pad((string) $i, 2, '0', STR_PAD_LEFT);
                }

                $huruf = $m[1];

                continue;
            }

            // Tidak ber-huruf, diwarisi huruf terakhir: "38-42-49", "49".
            if ($huruf !== null
                && preg_match('/^(\d+(?:-\d+)+|\d+)$/', $gacas, $m) === 1) {
                $nombok = preg_split('/-/', $m[1]) ?: [$m[1]];

                for ($i = 0; $i < count($nombok); $i++) {
                    $awal = (int) $nombok[$i];
                    $akhir = $i + 1 < count($nombok) ? (int) $nombok[$i + 1] : $awal;

                    for ($c = max(0, $awal); $c <= min(99, $akhir); $c++) {
                        $kode = $huruf.str_pad((string) $c, 2, '0', STR_PAD_LEFT);

                        if (! in_array($kode, $hasil, true)) {
                            $hasil[] = $kode;
                        }
                    }
                }

                continue;
            }

            // Token asing lain: baris cacat.
            if (getenv('RL_DEBUG')) {
                file_put_contents('/tmp/opencode/rl_dbg.txt', 'JATUH-000 token='.print_r($gacas, true).' huruf='.print_r($huruf, true).PHP_EOL, FILE_APPEND);
            }

            return ['kode' => [], 'punya_subkode' => false, 'cacat' => true];
        }

        return [
            'kode' => array_values(array_unique($hasil)),
            'punya_subkode' => $punyaSubkode,
            'cacat' => false,
        ];
    }
}
