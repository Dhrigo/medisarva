<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Apotek\StatusResep;
use App\Models\Apotek\AuditBypass;
use App\Models\Apotek\Resep;
use App\Models\Apotek\RestriksiHariObat;
use App\Models\Apotek\StokMutasi;
use App\Models\Module\Master\Data\Manajemen\Posker;
use App\Models\Module\Pasien\Pasien;
use App\Models\Module\Pemdaftaran\Pendaftaran;
use App\Models\Module\SDM\Staff;
use App\Models\User;
use App\Support\PeranIzin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Uji finalisasi kunjungan beserta gerbang keselamatan obat.
 *
 * Ini inti keselamatan pasien pada SIMGOS: kunjungan ditolak difinalkan dengan
 * ApiProblem(405) bila salah satu dari enam validasi obat dilanggar. Yang diuji
 * di sini adalah bahwa aturan itu benar-benar menolak, dan bahwa bypass selalu
 * meninggalkan jejak.
 */
final class FinalisasiKunjunganTest extends TestCase
{
    use RefreshDatabase;

    private function buatPengguna(string $peran): User
    {
        $user = User::factory()->create();

        foreach (PeranIzin::semuaIzin() as $izin) {
            Permission::firstOrCreate(['name' => $izin, 'guard_name' => 'web']);
        }

        $role = Role::create(['name' => $peran, 'guard_name' => 'web']);
        $role->syncPermissions(PeranIzin::izinUntukPeran(PeranIzin::daftarPeran(['laboratorium'])[$peran] ?? []));

        $posker = Posker::create(['nama' => $peran.'-final']);
        $posker->roles()->sync([$role->id]);

        Staff::create([
            'users' => $user->id,
            'nama' => $user->name,
            'nik' => (string) $user->id.Str::padLeft(10, '0', STR_PAD_LEFT),
            'npwp' => '-',
            'tgl_masuk' => now()->subYear()->toDateString(),
            'kewarganegaraan' => 'WNI',
            'status_pegawaian' => $posker->id,
        ]);

        return $user->fresh();
    }

    private function buatPendaftaran(): Pendaftaran
    {
        $pasien = Pasien::create([
            'uuid' => (string) Str::uuid(),
            'no_rm' => 'RM-'.Str::upper(Str::random(8)),
            'nama' => 'Uji Finalisasi',
            'kewarganegaraan' => 'WNI',
        ]);

        return Pendaftaran::create([
            'pasien_id' => $pasien->id,
            'nomor_rm' => $pasien->no_rm,
            'nomor_register' => 'REG-'.Str::upper(Str::random(6)),
            'tanggal_kujungan' => '2026-10-14 08:00:00',
            'poli_id' => 1,
            'dokter_id' => 1,
            'Penjamin' => '-',
        ]);
    }

    private function buatResep(Pendaftaran $pendaftaran, array $atribut = []): Resep
    {
        $resep = Resep::create([
            'episode_type' => 'pendaftaran',
            'episode_id' => $pendaftaran->id,
            'pendaftaran_id' => $pendaftaran->id,
            'pasien_id' => $pendaftaran->pasien_id,
            'tanggal' => '2026-10-14 08:00:00',
            'formularium' => $atribut['formularium'] ?? 3,
            'status' => StatusResep::Diverifikasi,
        ]);

        $resep->items()->create([
            'kode_barang' => $atribut['kode_barang'] ?? 'AMOX',
            'nama_barang' => $atribut['nama_barang'] ?? 'Amoksisilin',
            'qty' => $atribut['qty'] ?? 10,
            'satuan' => 'tablet',
            'ruang_id' => 1,
            'asal_resep' => 'P',
        ]);

        return $resep;
    }

    private function tambahStok(string $kode, string $qty): void
    {
        DB::table('stok_apoteks')->insert([
            'kode_obat' => $kode,
            'nama_obat' => $kode,
            'qty' => $qty,
            'satuan' => 'tablet',
            'expired' => '2028-01-01',
            'user_input' => 'pengujian',
        ]);
    }

    private function stok(string $kode): float
    {
        return (float) DB::table('stok_apoteks')
            ->where('kode_obat', $kode)
            ->value(DB::raw('CAST(qty AS DECIMAL(12,4))'));
    }

    public function test_kunjungan_aman_dapat_difinalkan(): void
    {
        $user = $this->buatPengguna('Dokter');
        $pendaftaran = $this->buatPendaftaran();
        $this->buatResep($pendaftaran);
        $this->tambahStok('AMOX', '100');

        $this->actingAs($user)
            ->post("/api/pendaftaran/{$pendaftaran->id}/final")
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $pendaftaran->refresh();

        $this->assertTrue($pendaftaran->final_hasil);
        $this->assertSame($user->id, $pendaftaran->final_hasil_oleh);
        $this->assertNotNull($pendaftaran->final_hasil_tanggal);
        $this->assertSame(90.0, $this->stok('AMOX'), 'Stok dipotong saat finalisasi.');
    }

    public function test_stok_kurang_menolak_finalisasi_dengan_405(): void
    {
        $user = $this->buatPengguna('Dokter');
        $pendaftaran = $this->buatPendaftaran();
        $this->buatResep($pendaftaran, ['qty' => 150]);
        $this->tambahStok('AMOX', '100');

        $this->actingAs($user)
            ->post("/api/pendaftaran/{$pendaftaran->id}/final")
            ->assertStatus(405)
            ->assertJsonPath('success', false);

        $pendaftaran->refresh();

        $this->assertFalse($pendaftaran->final_hasil, 'Kunjungan tidak boleh terfinalkan.');
        $this->assertSame(100.0, $this->stok('AMOX'), 'Stok tidak boleh berkurang.');
        $this->assertSame(0, StokMutasi::count());
    }

    public function test_kunjungan_tanpa_resep_dapat_difinalkan(): void
    {
        $user = $this->buatPengguna('Dokter');
        $pendaftaran = $this->buatPendaftaran();

        $this->actingAs($user)
            ->post("/api/pendaftaran/{$pendaftaran->id}/final")
            ->assertStatus(200);

        $this->assertTrue($pendaftaran->fresh()->final_hasil);
    }

    public function test_restriksi_hari_menolak_tanpa_bypass(): void
    {
        $user = $this->buatPengguna('Dokter');
        $pendaftaran = $this->buatPendaftaran();
        $this->buatResep($pendaftaran);
        $this->tambahStok('AMOX', '100');

        // Rabu (3) tidak termasuk hari yang diizinkan.
        RestriksiHariObat::create(['kode_barang' => 'AMOX', 'hari' => 2]);

        $this->actingAs($user)
            ->post("/api/pendaftaran/{$pendaftaran->id}/final")
            ->assertStatus(405);

        $this->assertFalse($pendaftaran->fresh()->final_hasil);
        $this->assertSame(100.0, $this->stok('AMOX'));
    }

    public function test_bypass_tanpa_alasan_menolak_finalisasi(): void
    {
        $user = $this->buatPengguna('Dokter');
        $pendaftaran = $this->buatPendaftaran();
        $this->buatResep($pendaftaran);
        $this->tambahStok('AMOX', '100');

        RestriksiHariObat::create(['kode_barang' => 'AMOX', 'hari' => 2]);

        $this->actingAs($user)
            ->postJson("/api/pendaftaran/{$pendaftaran->id}/final", [
                'temuan_bypass' => [0],
            ])
            ->assertStatus(422);

        $this->assertFalse($pendaftaran->fresh()->final_hasil);
    }

    public function test_bypass_oleh_dokter_tercatat(): void
    {
        $user = $this->buatPengguna('Dokter');
        $pendaftaran = $this->buatPendaftaran();
        $this->buatResep($pendaftaran);
        $this->tambahStok('AMOX', '100');

        RestriksiHariObat::create(['kode_barang' => 'AMOX', 'hari' => 2]);

        $this->actingAs($user)
            ->postJson("/api/pendaftaran/{$pendaftaran->id}/final", [
                'temuan_bypass' => [0],
                'alasan_bypass' => 'Infeksi perlu antibiotik hari ini',
            ])
            ->assertStatus(200);

        $pendaftaran->refresh();

        $this->assertTrue($pendaftaran->final_hasil);
        $this->assertSame(1, AuditBypass::count());
        $this->assertSame($user->id, AuditBypass::first()->disetujui_oleh);
        $this->assertSame('pendaftaran:'.$pendaftaran->id, AuditBypass::first()->episode_ref);
    }

    public function test_kunjungan_sudah_final_tidak_difinalkan_ulang(): void
    {
        $user = $this->buatPengguna('Dokter');
        $pendaftaran = $this->buatPendaftaran();
        $this->tambahStok('AMOX', '100');

        $this->actingAs($user)->post("/api/pendaftaran/{$pendaftaran->id}/final");

        $this->actingAs($user)
            ->post("/api/pendaftaran/{$pendaftaran->id}/final")
            ->assertStatus(405);

        // Stok hanya boleh dipotong satu kali.
        $this->assertSame(100.0, $this->stok('AMOX'));
    }

    public function test_petugas_tanpa_izin_final_ditolak(): void
    {
        $user = $this->buatPengguna('Apoteker');
        $pendaftaran = $this->buatPendaftaran();

        $this->actingAs($user)
            ->post("/api/pendaftaran/{$pendaftaran->id}/final")
            ->assertStatus(403);

        $this->assertFalse($pendaftaran->fresh()->final_hasil);
    }

    public function test_batal_final_mengembalikan_stok(): void
    {
        $user = $this->buatPengguna('Dokter');
        $pendaftaran = $this->buatPendaftaran();
        $this->buatResep($pendaftaran);
        $this->tambahStok('AMOX', '100');

        $this->actingAs($user)->post("/api/pendaftaran/{$pendaftaran->id}/final");
        $this->assertSame(90.0, $this->stok('AMOX'));

        $this->actingAs($user)
            ->postJson("/api/pendaftaran/{$pendaftaran->id}/batal-final", [
                'alasan' => 'Diagnosis berubah',
            ])
            ->assertStatus(200);

        $this->assertFalse($pendaftaran->fresh()->final_hasil);
        $this->assertSame(100.0, $this->stok('AMOX'), 'Stok harus kembali.');
    }

    public function test_batal_final_tanpa_izin_ditolak(): void
    {
        $user = $this->buatPengguna('Dokter');
        $pendaftaran = $this->buatPendaftaran();

        $this->actingAs($user)->post("/api/pendaftaran/{$pendaftaran->id}/final");

        $apoteker = $this->buatPengguna('Apoteker');

        $this->actingAs($apoteker)
            ->postJson("/api/pendaftaran/{$pendaftaran->id}/batal-final", ['alasan' => 'Batal'])
            ->assertStatus(403);

        $this->assertTrue($pendaftaran->fresh()->final_hasil);
    }

    public function test_periksa_final_tidak_mengubah_apa_pun(): void
    {
        $user = $this->buatPengguna('Dokter');
        $pendaftaran = $this->buatPendaftaran();
        $this->buatResep($pendaftaran, ['qty' => 150]);
        $this->tambahStok('AMOX', '100');

        $this->actingAs($user)
            ->get("/api/pendaftaran/{$pendaftaran->id}/periksa-final")
            ->assertStatus(200)
            ->assertJsonPath('memblokir', true)
            ->assertJsonPath('temuan.0.kode', 'STOK');

        $this->assertFalse($pendaftaran->fresh()->final_hasil);
        $this->assertSame(100.0, $this->stok('AMOX'));
        $this->assertSame(0, StokMutasi::count());
    }

    public function test_finalisasi_wajib_login(): void
    {
        $pendaftaran = $this->buatPendaftaran();

        // Yang diuji adalah ketertutupan, bukan bentuk status: tanpa sesi,
        // permintaan tidak boleh dijawab sebagai sukses.
        foreach ([
            ['postJson', "/api/pendaftaran/{$pendaftaran->id}/final"],
            ['postJson', "/api/pendaftaran/{$pendaftaran->id}/batal-final"],
            ['getJson', "/api/pendaftaran/{$pendaftaran->id}/periksa-final"],
        ] as [$metode, $url]) {
            $respons = $this->{$metode}($url);
            $status = $respons->getStatusCode();

            $this->assertContains(
                $status,
                [301, 302, 401],
                "Endpoint '{$url}' tidak boleh dapat diakses tanpa login."
            );
        }
    }
}
