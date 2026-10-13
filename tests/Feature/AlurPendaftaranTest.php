<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\JenisPerawatan;
use App\Models\Module\Master\Data\Manajemen\Posker;
use App\Models\Module\Master\Data\Medis\Poli;
use App\Models\Module\Pasien\Pasien;
use App\Models\Module\Pemdaftaran\Pendaftaran;
use App\Models\Module\SDM\Dokter;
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
 * Uji alur pendaftaran seluruh jenis perawatan.
 *
 * Sambungan 13 Okt: sebelumnya hanya Rawat Jalan yang bisa dibuat;
 * enum JenisPerawatan mengurangi sempitnya pilihan, normalisasi nilai
 * lama, dan mengirim `tujuan` menuju alur selanjutnya sesuai jenis.
 */
final class AlurPendaftaranTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (PeranIzin::semuaIzin() as $izin) {
            Permission::firstOrCreate(['name' => $izin, 'guard_name' => 'web']);
        }
    }

    private function admin(): User
    {
        $user = User::factory()->create();

        $posker = Posker::create(['nama' => 'Admin Alur']);
        $peran = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $peran->syncPermissions(PeranIzin::semuaIzin());
        $posker->roles()->sync([$peran->id]);

        Staff::create([
            'users' => $user->id,
            'nama' => $user->name,
            'nik' => (string) $user->id.Str::padLeft(10, '0', STR_PAD_LEFT),
            'npwp' => '-',
            'tgl_masuk' => now()->subYear()->toDateString(),
            'kewarganegaraan' => 'WNI',
            'status_pegawaian' => $posker->id,
        ]);

        return $user;
    }

    /**
     * @return array{0: User, 1: Pasien}
     */
    private function berkasPendaftaran(string $jenis): array
    {
        $user = $this->admin();

        $pasien = Pasien::create([
            'uuid' => (string) Str::uuid(),
            'no_rm' => 'RM-'.Str::upper(Str::random(8)),
            'nama' => 'Pasien Alur',
            'kewarganegaraan' => 'WNI',
        ]);

        $poli = Poli::create([
            'nama' => 'Poli Uji '.$jenis,
            'kode' => 'K1',
            'jenis' => ' Poli',
        ]);

        $dokter = Dokter::create([
            'nama' => 'Dr Alur',
            'nik' => '327'.rand(1000, 9999),
            'poli' => 'ANAK',
            'npwp' => '01.1.1-1',
            'tgl_masuk' => today(),
            'kewarganegaraan' => 'WNI',
        ]);

        return [$user, $pasien, $poli, $dokter];
    }

    /** Uji seluruh jenis perawatan — tujuan tersambung. */
    public function test_seluruh_jenis_perawatan_tersambung_alur(): void
    {
        foreach ([
            ['rawat_jalan', '/pendaftaran'],
            ['rawat_inap', '/rawat-inap/tempat-tidur'],
            ['igd', '/igd/triase'],
            ['promotif_preventif', '/pendaftaran'],
            ['ranap_kebidanan', '/obstetri/persalinan'],
        ] as $uji) {
            [$user, $pasien, $poli, $dokter] = $this->berkasPendaftaran($uji[0]);

            $penjamin = \DB::table('penjamins')->insertGetId(['nama' => 'Umum', 'created_at' => now(), 'updated_at' => now()]);

            $respons = $this->actingAs($user, 'web')->postJson('/api/pendaftaran', [
                'pasien_id' => $pasien->id,
                'jenis_kunjungan' => 'sakit',
                'perawatan' => $uji[0],
                'poli_id' => $poli->id,
                'dokter_id' => $dokter->id,
                'penjamin_id' => $penjamin,
                'tanggal' => today()->toDateString(),
                'jam' => '08:00',
                'pasien_info' => ['nama' => $pasien->nama, 'no_rm' => $pasien->no_rm],
            ]);

            $respons->assertStatus(200);
            $respons->assertJson(['success' => true]);
            $respons->assertJsonPath('data.tujuan', $uji[1]);

            $this->assertDatabaseHas('pendaftarans', [
                'pasien_id' => $pasien->id,
                'perawatan' => $uji[0],
            ]);

            // Nilai lama dipetakan ke normal.
            Pendaftaran::query()->where('pasien_id', $pasien->id)->delete();
        }
    }

    public function test_perawatan_lama_dinormalisasi_dan_ditolak_bila_patut(): void
    {
        [$user, $pasien, $poli, $dokter] = $this->berkasPendaftaran('normalisasi');

        $penjamin = DB::table('penjamins')->insertGetId(['nama' => 'Umum', 'created_at' => now(), 'updated_at' => now()]);

        // Nilai lama 'Rawat Jalan' (kapital) diakui.
        $respons = $this->actingAs($user, 'web')->postJson('/api/pendaftaran', [
            'pasien_id' => $pasien->id,
            'jenis_kunjungan' => 'sakit',
            'perawatan' => 'Rawat Jalan',
            'poli_id' => $poli->id,
            'dokter_id' => $dokter->id,
            'penjamin_id' => $penjamin,
            'tanggal' => today()->toDateString(),
            'jam' => '09:00',
            'pasien_info' => ['nama' => $pasien->nama, 'no_rm' => $pasien->no_rm],
        ]);

        $respons->assertStatus(200);

        $this->assertDatabaseHas('pendaftarans', [
            'pasien_id' => $pasien->id,
            'perawatan' => 'rawat_jalan',
        ]);

        // Nilai yang tidak dikenal ditolak oleh validator.
        $respons2 = $this->actingAs($user, 'web')->postJson('/api/pendaftaran', [
            'pasien_id' => $pasien->id,
            'jenis_kunjungan' => 'sakit',
            'perawatan' => 'jenis_tak_ada',
            'poli_id' => $poli->id,
            'dokter_id' => $dokter->id,
            'penjamin_id' => $penjamin,
            'tanggal' => today()->toDateString(),
            'jam' => '09:30',
            'pasien_info' => ['nama' => $pasien->nama, 'no_rm' => $pasien->no_rm],
        ]);

        $respons2->assertStatus(422);
        $respons2->assertJsonValidationErrors(['perawatan']);
    }
}
