<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Exceptions\CpptException;
use App\Models\Module\Pasien\Pasien;
use App\Models\Module\Pemdaftaran\Pendaftaran;
use App\Models\Pelayanan\Cppt;
use App\Services\Pelayanan\LayananCppt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Uji siklus CPPT.
 *
 * Fokus pada yang membedakan dari SIMGOS: konten final terkunci dan verifikasi
 * hanya milik DPJP. Tanpa keduanya, rekam medis dapat disunting tanpa jejak.
 */
final class CpptTest extends TestCase
{
    use RefreshDatabase;

    private LayananCppt $layanan;

    private Pendaftaran $pendaftaran;

    private int $idDpjp;

    private int $idBukanDpjp;

    protected function setUp(): void
    {
        parent::setUp();

        $this->layanan = new LayananCppt;

        // Id tidak boleh ditulis tetap: auto-increment terus naik antar test
        // walau transaksi di-rollback, sehingga id 1 bisa sudah terpakai test
        // sebelumnya.
        $this->idDpjp = (int) DB::table('dokters')->insertGetId([
            'nama' => 'DPJP Satu', 'nik' => '1', 'poli' => 1, 'npwp' => '-', 'kode' => 'DR1', 'kode_satu' => 'S1', 'tgl_masuk' => '2025-01-01', 'status_pegawaian' => 1, 'sip' => '-', 'kewarganegaraan' => 'WNI',
        ]);

        $this->idBukanDpjp = (int) DB::table('dokters')->insertGetId([
            'nama' => 'Bukan DPJP', 'nik' => '2', 'poli' => 1, 'npwp' => '-', 'kode' => 'DR2', 'kode_satu' => 'S2', 'tgl_masuk' => '2025-01-01', 'status_pegawaian' => 1, 'sip' => '-', 'kewarganegaraan' => 'WNI',
        ]);

        error_log('DOKTERS SETELAH INSERT = '.DB::table('dokters')->count());

        $pasien = Pasien::create([
            'uuid' => (string) Str::uuid(),
            'no_rm' => 'RM-'.Str::upper(Str::random(8)),
            'nama' => 'Uji Cppt',
            'kewarganegaraan' => 'WNI',
        ]);

        error_log('DOKTERS SETELAH PASIEN = '.DB::table('dokters')->count());

        $this->pendaftaran = Pendaftaran::create([
            'pasien_id' => $pasien->id,
            'nomor_rm' => $pasien->no_rm,
            'nomor_register' => 'REG-'.Str::upper(Str::random(6)),
            'tanggal_kujungan' => now()->toDateTimeString(),
            'poli_id' => 1,
            'dokter_id' => $this->idDpjp,
            'Penjamin' => '-',
        ]);
    }

    private function data(array $ubah = []): array
    {
        return array_merge([
            'pendaftaran_id' => $this->pendaftaran->id,
            'subjektif' => 'Nyeri kepala sejak 2 hari',
            'objektif' => 'Tensi 120/80, suhu 36.5',
            'asesmen' => 'Suspek migrain',
            'rencana' => 'Analgetik, observasi',
        ], $ubah);
    }

    public function test_entri_tersimpan_sebagai_draf(): void
    {
        $cppt = $this->layanan->simpan($this->data(), 5);

        $this->assertSame('draf', $cppt->status);
        $this->assertFalse($cppt->final());
        $this->assertSame($this->pendaftaran->pasien_id, $cppt->pasien_id, 'Pasien terisi otomatis.');
        $this->assertSame(5, $cppt->oleh);
    }

    public function test_draf_bisa_diubah(): void
    {
        $cppt = $this->layanan->simpan($this->data(), 5);

        $this->layanan->ubah($cppt, ['asesmen' => 'Migrain tanpa aura']);

        $this->assertSame('Migrain tanpa aura', $cppt->fresh()->asesmen);
    }

    public function test_finalkan_mengunci_konten(): void
    {
        $cppt = $this->layanan->simpan($this->data(), 5);
        $this->layanan->finalkan($cppt);

        $this->assertTrue($cppt->fresh()->final());

        // Regresi: implementasi SIMGOS membiarkan entri final tetap disunting.
        $this->expectException(CpptException::class);
        $this->expectExceptionMessage('terkunci');

        $this->layanan->ubah($cppt->fresh(), ['asesmen' => 'Diubah diam-diam']);
    }

    public function test_konten_final_tidak_berubah_setelah_upaya_ubah(): void
    {
        $cppt = $this->layanan->simpan($this->data(), 5);
        $this->layanan->finalkan($cppt);

        $asli = $cppt->fresh()->asesmen;

        try {
            $this->layanan->ubah($cppt->fresh(), ['asesmen' => 'Diubah diam-diam']);
        } catch (CpptException) {
            // sesuai harapan
        }

        $this->assertSame($asli, $cppt->fresh()->asesmen);
    }

    public function test_entri_kosong_tidak_dapat_difinalkan(): void
    {
        $cppt = $this->layanan->simpan($this->data([
            'subjektif' => null,
            'objektif' => null,
            'asesmen' => null,
            'rencana' => null,
        ]), 5);

        $this->expectException(CpptException::class);
        $this->expectExceptionMessage('kosong');

        $this->layanan->finalkan($cppt);
    }

    public function test_verifikasi_hanya_milik_dpjp(): void
    {
        $cppt = $this->layanan->simpan($this->data(), 5);
        $this->layanan->finalkan($cppt);

        // Pendaftaran memakai dokter_id 1; verifikasi oleh dokter lain harus ditolak.
        $this->expectException(CpptException::class);
        $this->expectExceptionMessage('DPJP');

        try {
            $this->layanan->verifikasi($cppt->fresh(), $this->idBukanDpjp);
        } catch (\Throwable $t) {
            throw $t;
        }
    }

    public function test_verifikasi_oleh_dpjp_berhasil(): void
    {
        $cppt = $this->layanan->simpan($this->data(), 5);
        $this->layanan->finalkan($cppt);

        $hasil = $this->layanan->verifikasi($cppt->fresh(), $this->idDpjp);

        $this->assertNotNull($hasil->diverifikasi_oleh);
        $this->assertNotNull($hasil->diverifikasi_pada);
    }

    public function test_verifikasi_tidak_dapat_diulang(): void
    {
        $cppt = $this->layanan->simpan($this->data(), 5);
        $this->layanan->finalkan($cppt);
        $this->layanan->verifikasi($cppt->fresh(), $this->idDpjp);

        $this->expectException(CpptException::class);
        $this->expectExceptionMessage('diverifikasi ulang');

        $this->layanan->verifikasi($cppt->fresh(), $this->idDpjp);
    }

    public function test_entri_belum_final_tidak_dapat_diverifikasi(): void
    {
        $cppt = $this->layanan->simpan($this->data(), 5);

        $this->expectException(CpptException::class);
        $this->expectExceptionMessage('belum final');

        $this->layanan->verifikasi($cppt->fresh(), $this->idDpjp);
    }

    public function test_koreksi_final_membuat_entri_baru(): void
    {
        $cppt = $this->layanan->simpan($this->data(), 5);
        $this->layanan->finalkan($cppt);

        $baru = $this->layanan->koreksi(
            $cppt->fresh(),
            $this->data(['asesmen' => 'Migrain tanpa aura']),
            6,
        );

        $this->assertSame($cppt->id, $baru->mengoreksi_cppt_id);
        $this->assertSame('Migrain tanpa aura', $baru->asesmen);

        // Riwayat tidak hilang.
        $this->assertSame('Suspek migrain', $cppt->fresh()->asesmen);
        $this->assertSame(2, Cppt::count());
    }
}
