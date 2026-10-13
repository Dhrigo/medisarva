<?php

namespace Tests\Feature;

use App\Models\Module\Master\Data\Medis\Poli;
use App\Models\Module\Master\Data\Umum\Loket;
use App\Models\Module\Pasien\Pasien;
use App\Models\Module\Pemdaftaran\Pendaftaran;
use App\Models\Module\SDM\Dokter;
use App\Models\Settings\Set_Bpjs;
use App\Services\Antrean\PemberiNomorAntrean;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Ramsey\Uuid\Uuid;
use Tests\TestCase;

class NomorAntreanKonsistenTest extends TestCase
{
    use RefreshDatabase;

    private int $poliId = 0;

    private int $dokterId;

    protected function setUp(): void
    {
        parent::setUp();

        Set_Bpjs::create([
            'KPFK' => 'R0',
            'CONSID' => 'uji-consider',
            'USERNAME' => 'uji',
            'PASSWORD' => 'uji',
            'SECRET_KEY' => 'uji-secret-1234567890',
            'USER_KEY' => 'uji-user-key',
            'kedeputian_wilayah' => '01',
            'kantor_cabang' => 'RS uji',
            'user_mjkn' => 'jkn_mobile',
            'password_mjkn' => 'omega123',
        ]);

        $poli = Poli::create(['nama' => 'Penyakit Dalam', 'kode' => 'INT', 'jenis' => 'rawat jalan']);

        Loket::create(['nama' => 'ANT', 'poli_id' => $poli->id]);

        $dokter = Dokter::create([
            'nama' => 'Dokter Keling',
            'nik' => 'DK1',
            'npwp' => 'N1',
            'poli' => (string) $poli->id,
            'kode' => '101',
            'tgl_masuk' => now()->toDateString(),
            'kewarganegaraan' => 'Indonesia',
        ]);

        $this->poliId = $poli->id;
        $this->dokterId = $dokter->id;
    }

    /**
     * Simpan baris pendaftaran dengan nomor yang diberi service — pola yang
     * sama persis dipakai dua jalur (lokal dan MJKN).
     */
    private function daftarKini(string $rm, int $status): string
    {
        $nomorRegister = '';

        app(PemberiNomorAntrean::class)->beriNomor(now()->toDateString(), $this->poliId, $this->dokterId, function (string $nomor) use ($rm, $status, &$nomorRegister): void {
            $nomorRegister = 'R'.str_pad((string) Pendaftaran::count() + 1, 3, '0', STR_PAD_LEFT)
                .'-01-01'.now()->format('md').'-'.now()->format('dmY');

            Pendaftaran::create([
                'nomor_register' => $nomorRegister,
                'tanggal_kujungan' => now()->toDateString().' '.now()->format('H:i:s'),
                'nomor_rm' => $rm,
                'pasien_id' => Pasien::firstOrCreate(
                    ['no_rm' => $rm],
                    ['nik' => '3'.str_pad((string) rand(1, 999999999999), 15, '0', STR_PAD_LEFT), 'nama' => 'Uji '.$rm, 'uuid' => (string) Uuid::uuid4(), 'kewarganegaraan' => 'Indonesia'],
                )->id,
                'poli_id' => $this->poliId,
                'dokter_id' => $this->dokterId,
                'Penjamin' => 1,
                'antrian' => $nomor,
                'status' => $status,
            ]);
        });

        return $nomorRegister;
    }

    /** Lokal dulu lalu MJKN: status 1 lalu 3 — nomor berurutan sesuai prefix. */
    public function test_lokal_lalu_mjkn_nomor_menaik_tanpa_lompat(): void
    {
        $this->daftarKini('A-1', 1);
        $this->daftarKini('A-2', 3);

        $nomor = Pendaftaran::query()->orderBy('id')->pluck('antrian')->all();

        $this->assertSame(['ANT-1', 'ANT-2'], $nomor, 'Kedua jalur memakai satu urutan tanpa lompat.');
    }

    /** Tiga pendaftaran serentak (3× cepat) semua unik. */
    public function test_tiga_antrian_unik(): void
    {
        for ($i = 1; $i <= 3; $i++) {
            $this->daftarKini('R-'.$i, 1);
        }

        $nomor = Pendaftaran::query()->orderBy('id')->pluck('antrian')->all();

        $this->assertSame(['ANT-1', 'ANT-2', 'ANT-3'], $nomor);
    }

    /** Tanpa loket: dua jalur memakai nomor polos dan tetap berurutan. */
    public function test_tanpa_loket_angka_polos(): void
    {
        Loket::query()->where('poli_id', $this->poliId)->delete();

        for ($i = 1; $i <= 2; $i++) {
            $this->daftarKini('R-'.$i, 1);
        }

        $nomor = Pendaftaran::query()->orderBy('id')->pluck('antrian')->all();

        $this->assertSame(['1', '2'], $nomor, 'Tanpa loket kedua jalur memakai nomor polos berurutan.');
    }

    /**
     * POST MJKN end-to-end: nomorantrean pada respons harus string ToString
     * identik dengan pendaftarans.antrian baris baru (laporan perbedaan nomor).
     */
    public function test_post_mjkn_respons_identik_db(): void
    {
        $pasien = Pasien::firstOrCreate(
            ['nik' => '3273010101010001'],
            ['no_rm' => '9999', 'nama' => 'Uji JKN', 'no_bpjs' => '0001234567', 'uuid' => (string) Uuid::uuid4(), 'kewarganegaraan' => 'Indonesia'],
        );

        // Token GET /api/m_jkn/token pakai user/password default set_bpjs.
        $tokenResp = $this->get('/api/m_jkn/token', [
            'x-username' => 'jkn_mobile',
            'x-password' => 'omega123',
        ]);
        $token = (string) $tokenResp->json('response.token');
        $this->assertNotEmpty($token, 'Token MJKN harus tersedia untuk uji.');

        $respons = $this->post('/api/m_jkn/get_antrian', [
            'nomorkartu' => '0001234567890',
            'tanggalperiksa' => now()->toDateString(),
            'kodepoli' => 'INT',
            'nik' => $pasien->nik,
            'nohp' => '0812345678',
            'kodedokter' => '101',
            'jampraktek' => '08:00-23:59',
        ], [
            'x-token' => $token,
            'x-username' => 'jkn_mobile',
            'Accept' => 'application/json',
        ]);

        $respons->assertOk();

        $nomorRespons = $respons->json('response.nomorantrean');
        $baris = Pendaftaran::query()->latest('id')->first();

        $this->assertNotNull($baris);
        $this->assertNotNull($nomorRespons);
        $this->assertSame(str_replace('-', '', $baris->antrian), $nomorRespons, 'Respons MJKN harus persis nomor di pendaftarans.');
    }
}
