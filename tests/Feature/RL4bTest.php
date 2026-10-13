<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Module\Pasien\Pasien;
use App\Models\Module\Pemdaftaran\Pendaftaran;
use App\Services\Kemkes\LayananRLKemkes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Uji pembangun RL 4b (kunjungan rawat jalan per golongan penyakit).
 *
 * Katalog uji disiapkan sendiri (bukan seeder 1.101 baris) supaya cepat:
 * A09 tunggal, A51-A53 rentang sederhana, dan satu baris tidak tersentuh.
 * SOAP ICD berpusat pada tabel `pelayanan_soap_dokter_icds`.
 */
final class RL4bTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        DB::table('rl_golongan_penyakits')->insert([
            ['form' => '100104', 'id_jenis' => 1, 'urut' => 6, 'deskripsi' => 'Diare & gastroenteritis', 'kode' => '005', 'kode_hirarki' => '005', 'kode_icd' => 'A09'],
            ['form' => '100104', 'id_jenis' => 1, 'urut' => 31, 'deskripsi' => 'Sifilis lainnya', 'kode' => '020', 'kode_hirarki' => '020', 'kode_icd' => 'A52-A53'],
        ]);
    }

    /**
     * Katalog const-hooked hanya untuk uji parser.
     */
    private function katalogPenuh(): void
    {
        DB::table('rl_golongan_penyakits')->insert([
            // En-dash + rantai subkode resmi. A06.4 sendiri menjadi baris 004.0.
            ['form' => '100104', 'id_jenis' => 1, 'urut' => 4, 'deskripsi' => 'Abses hati amuba', 'kode' => '004.0', 'kode_hirarki' => '004.0', 'kode_icd' => 'A06.4'],
            ['form' => '100104', 'id_jenis' => 1, 'urut' => 5, 'deskripsi' => 'Amebiasis lainnya', 'kode' => '004.9', 'kode_hirarki' => '004.9', 'kode_icd' => 'A06.0–3.5-9'],
            // Rentang dasar tanpa padat.
            ['form' => '100104', 'id_jenis' => 1, 'urut' => 11, 'deskripsi' => 'Baris rentang D3-D48', 'kode' => '002.0', 'kode_hirarki' => '002.0', 'kode_icd' => 'D3-D48'],
            // Gabungan titik-koma.
            ['form' => '100104', 'id_jenis' => 1, 'urut' => 7, 'deskripsi' => 'Penyakit infeksi usus lainnya', 'kode' => '006', 'kode_hirarki' => '006', 'kode_icd' => 'A02. A04-A05. A07-A08'],
            // Rantai ber-huruf + segmen tanpa huruf yang diwarisi.
            ['form' => '100104', 'id_jenis' => 1, 'urut' => 27, 'deskripsi' => 'Penyakit bakteri lainnya', 'kode' => '018.9', 'kode_hirarki' => '018.9', 'kode_icd' => 'A21.24-28. A31-32, 38-42-49'],
            // Baris cacat resmi (token "C3").
            ['form' => '100104', 'id_jenis' => 1, 'urut' => 100, 'deskripsi' => 'Neoplasma napas lainnya', 'kode' => '068.9', 'kode_hirarki' => '068.9', 'kode_icd' => 'C30.C3. C37-C38.0 C39'],
        ]);

        fwrite(STDERR, 'CATALOG-URUT: '.var_export(DB::table('rl_golongan_penyakits')->orderBy('urut')->pluck('urut')->all(), true).PHP_EOL);
    }

    private function kunjungan(string $noRawat, bool $final = true): Pendaftaran
    {
        $pasien = Pasien::create([
            'uuid' => (string) Str::uuid(),
            'no_rm' => 'RM-'.Str::upper(Str::random(8)),
            'nama' => 'RL Pasien',
            'kewarganegaraan' => 'WNI',
        ]);

        return Pendaftaran::create([
            'pasien_id' => $pasien->id,
            'nomor_rm' => $pasien->no_rm,
            'nomor_register' => $noRawat,
            'tanggal_kujungan' => now()->setDay(5)->toDateTimeString(),
            'poli_id' => 1,
            'dokter_id' => 1,
            'Penjamin' => '-',
            'final_hasil' => $final,
        ]);
    }

    private function icd(string $noRawat, string $kode): void
    {
        DB::table('pelayanan_soap_dokter_icds')->insert([
            'user_input' => 1,
            'nomor_rm' => 'RM-X',
            'nama' => 'Pasien',
            'no_rawat' => $noRawat,
            'seks' => 'L',
            'penjamin' => '-',
            'tanggal_lahir' => '1990-01-01',
            'nama_icd10' => 'Nama '.$kode,
            'kode_icd10' => $kode,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_kunjungan_masuk_golongan_tunggal_dan_rentang(): void
    {
        $this->kunjungan('REG-A');
        $this->kunjungan('REG-Ditda');
        $this->kunjungan('REG-B');
        $this->icd('REG-A', 'A09');
        $this->icd('REG-Ditda', 'A09.1'); // dinormalisasi ke A09.
        $this->icd('REG-B', 'A52');

        $lap = (new LayananRLKemkes)->rl4b((int) now()->format('Y'), (int) now()->format('m'));

        $A09 = collect($lap['baris'])->firstWhere('nomor_daftar', '005');
        $A5x = collect($lap['baris'])->firstWhere('nomor_daftar', '020');

        $this->assertSame(2, $A09['mengunjungi']);
        $this->assertSame(1, $A5x['mengunjungi']);
        $this->assertSame(0, $lap['tidak_terpetakan']);
    }

    public function test_kode_tidak_peta_masuk_tidak_terpetakan(): void
    {
        $this->kunjungan('REG-Z');
        $this->icd('REG-Z', 'Z99');

        $lap = (new LayananRLKemkes)->rl4b((int) now()->format('Y'), (int) now()->format('m'));

        $this->assertSame(1, $lap['tidak_terpetakan']);
        $this->assertSame(1, collect($lap['baris'])->sum('mengunjungi'), 'Kunjungan tak-terpetakan muncul sebagai baris tersendiri.');
    }

    public function test_kasus_baru_dihitung_kunjungan_pertama_per_pasien(): void
    {
        // Satu pasien datang dua kali (L): kasus baru = 1, kunjungan = 2.
        $pasienL = Pasien::create([
            'uuid' => (string) Str::uuid(),
            'no_rm' => 'RM-'.Str::upper(Str::random(8)),
            'nama' => 'Pria RL',
            'kewarganegaraan' => 'WNI',
            'jenis_kelamin' => 'L',
        ]);

        foreach (['REG-L1', 'REG-L2'] as $no) {
            Pendaftaran::create([
                'pasien_id' => $pasienL->id,
                'nomor_rm' => $pasienL->no_rm,
                'nomor_register' => $no,
                'tanggal_kujungan' => now()->setDay(3)->toDateTimeString(),
                'poli_id' => 1,
                'dokter_id' => 1,
                'Penjamin' => '-',
                'final_hasil' => true,
            ]);
            $this->icd($no, 'A09');
        }

        // Pasien lain (P) satu kali.
        $pasienP = Pasien::create([
            'uuid' => (string) Str::uuid(),
            'no_rm' => 'RM-'.Str::upper(Str::random(8)),
            'nama' => 'Wanita RL',
            'kewarganegaraan' => 'WNI',
            'jenis_kelamin' => 'P',
        ]);

        Pendaftaran::create([
            'pasien_id' => $pasienP->id,
            'nomor_rm' => $pasienP->no_rm,
            'nomor_register' => 'REG-P1',
            'tanggal_kujungan' => now()->setDay(7)->toDateTimeString(),
            'poli_id' => 1,
            'dokter_id' => 1,
            'Penjamin' => '-',
            'final_hasil' => true,
        ]);
        $this->icd('REG-P1', 'A09');

        $lap = (new LayananRLKemkes)->rl4b((int) now()->format('Y'), (int) now()->format('m'));
        $barisA09 = collect($lap['baris'])->firstWhere('nomor_daftar', '005');

        $this->assertSame(1, $barisA09['kasus_l']);
        $this->assertSame(1, $barisA09['kasus_p']);
        $this->assertSame(3, $barisA09['mengunjungi']);
    }

    public function test_rl4a_hanya_menghitung_kunjungan_inap_final(): void
    {
        // Dua kunjungan inap dengan tanggal pulang bulan ini (L & P), plus
        // satu rawat jalan yang tidak boleh terbilang di RL 4a.
        foreach ([
            ['nomor' => 'REG-IN1', 'jenis' => 'rawat inap', 'gender' => 'L'],
            ['nomor' => 'REG-IN2', 'jenis' => 'rawat inap', 'gender' => 'P'],
        ] as $dua) {
            $pasien = Pasien::create([
                'uuid' => (string) Str::uuid(),
                'no_rm' => 'RM-'.Str::upper(Str::random(8)),
                'nama' => 'Inap '.$dua['nomor'],
                'kewarganegaraan' => 'WNI',
                'jenis_kelamin' => $dua['gender'],
            ]);

            Pendaftaran::create([
                'pasien_id' => $pasien->id,
                'nomor_rm' => $pasien->no_rm,
                'nomor_register' => $dua['nomor'],
                'tanggal_kujungan' => now()->setDay(3)->toDateTimeString(),
                'tanggal_pulang' => now()->setDay(6)->toDateTimeString(),
                'jenis_kunjungan' => $dua['jenis'],
                'poli_id' => 1,
                'dokter_id' => 1,
                'Penjamin' => '-',
                'final_hasil' => true,
            ]);
            $this->icd($dua['nomor'], 'A09');
        }

        $rawatJalan = $this->kunjungan('REG-RJ');
        $rawatJalan->update(['jenis_kunjungan' => 'rawat jalan', 'tanggal_pulang' => now()->setDay(8)]);
        $this->icd('REG-RJ', 'A09');

        $lap = (new LayananRLKemkes)->rl4a((int) now()->format('Y'), (int) now()->format('m'));
        $barisA09 = collect($lap['baris'])->firstWhere('nomor_daftar', '005');

        $this->assertSame(1, $barisA09['keluar_l']);
        $this->assertSame(1, $barisA09['keluar_p']);
        $this->assertSame(2, $barisA09['keluar_jml']);
        $this->assertSame(0, $barisA09['mati'], 'Dergol kematian belum siap; tetap nol.');
    }

    public function test_parser_subsode_dan_rentang_resmi(): void
    {
        $this->katalogPenuh();

        $layanan = new LayananRLKemkes;
        $tahun = (int) now()->format('Y');
        $bulan = (int) now()->format('m');

        $pasien = Pasien::create([
            'uuid' => (string) Str::uuid(),
            'no_rm' => 'RM-'.Str::upper(Str::random(8)),
            'nama' => 'Parser RL',
            'kewarganegaraan' => 'WNI',
            'jenis_kelamin' => 'L',
        ]);

        foreach ([
            ['nomor' => 'REG-P1', 'icd' => 'A06.4'],  // subkode tunggal -> baris 004.0.
            ['nomor' => 'REG-P2', 'icd' => 'A06.2'],  // masuk rentang 0-3 -> baris 004.9.
            ['nomor' => 'REG-P3', 'icd' => 'D23'],    // rentang D3-D48.
            ['nomor' => 'REG-P4', 'icd' => 'A05'],    // bagian kedua dari gabungan titik.
            ['nomor' => 'REG-P5', 'icd' => 'A40'],    // rantai inherited '38-42-49'.
            ['nomor' => 'REG-P6', 'icd' => 'C37'],    // baris cacat → tak terpetakan.
            ['nomor' => 'REG-P7', 'icd' => 'Q99'],    // tak ada baris → tak terpetakan.
        ] as $uji) {
            Pendaftaran::create([
                'pasien_id' => $pasien->id,
                'nomor_rm' => $pasien->no_rm,
                'nomor_register' => $uji['nomor'],
                'tanggal_kujungan' => now()->setDay(4)->toDateTimeString(),
                'poli_id' => 1,
                'dokter_id' => 1,
                'Penjamin' => '-',
                'final_hasil' => true,
            ]);
            $this->icd($uji['nomor'], $uji['icd']);
        }

        $lap = $layanan->rl4b($tahun, $bulan);

        $cari = fn (string $nomor) => collect($lap['baris'])->firstWhere('nomor_daftar', $nomor);

        $this->assertSame(1, $cari('004.0')['mengunjungi'], 'A06.4 memuat baris tunggalnya.');
        $this->assertSame(1, $cari('004.9')['mengunjungi'], 'A06.2 masuk rentang 0-3.');
        $this->assertSame(1, $cari('002.0')['mengunjungi'], 'D23 masuk D03-D48.');
        $this->assertSame(1, $cari('006')['mengunjungi'], 'A05 bagian kedua gabungan titik.');
        $this->assertSame(1, $cari('018.9')['mengunjungi'], 'A40 masuk rantai 38-42-49 diwarisi A.');
        $this->assertSame(2, $lap['tidak_terpetakan'], 'C37 (baris cacat) + Q99 (tak ada baris).');
    }

    public function test_kunjungan_bulan_lain_diluar_laporan(): void
    {
        $pasien = Pasien::create([
            'uuid' => (string) Str::uuid(),
            'no_rm' => 'RM-'.Str::upper(Str::random(8)),
            'nama' => 'Bulan lain',
            'kewarganegaraan' => 'WNI',
        ]);

        Pendaftaran::create([
            'pasien_id' => $pasien->id,
            'nomor_rm' => $pasien->no_rm,
            'nomor_register' => 'REG-LAIN',
            'tanggal_kujungan' => now()->subMonth()->toDateTimeString(),
            'poli_id' => 1,
            'dokter_id' => 1,
            'Penjamin' => '-',
            'final_hasil' => true,
        ]);
        $this->icd('REG-LAIN', 'A09');

        $lap = (new LayananRLKemkes)->rl4b((int) now()->format('Y'), (int) now()->format('m'));

        $this->assertSame(0, collect($lap['baris'])->sum('mengunjungi'));
    }
}
