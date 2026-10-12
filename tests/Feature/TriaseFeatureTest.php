<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Module\Master\Data\Manajemen\Posker;
use App\Models\Module\Pasien\Pasien;
use App\Models\Module\Pemdaftaran\Pendaftaran;
use App\Models\Module\SDM\Staff;
use App\Models\Triase\Triase;
use App\Models\User;
use App\Support\PeranIzin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Uji endpoint triase.
 *
 * Yang dijaga: skor GCS dihitung server dan tingkat triase wajib didukung
 * tanda vital. Bila aturan itu lepas, petugas dapat menaikkan prioritas
 * tanpa dasar seperti pada SIMGOS.
 */
final class TriaseFeatureTest extends TestCase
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

        $posker = Posker::create(['nama' => $peran.'-triase']);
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
            'nama' => 'Uji Triase',
            'kewarganegaraan' => 'WNI',
        ]);

        return Pendaftaran::create([
            'pasien_id' => $pasien->id,
            'nomor_rm' => $pasien->no_rm,
            'nomor_register' => 'REG-'.Str::upper(Str::random(6)),
            'tanggal_kujungan' => now()->toDateTimeString(),
            'poli_id' => 1,
            'dokter_id' => 1,
            'Penjamin' => '-',
        ]);
    }

    private function data(array $ubah = []): array
    {
        return array_merge([
            'pendaftaran_id' => $this->buatPendaftaran()->id,
            'gcs_mata' => 4,
            'gcs_verbal' => 5,
            'gcs_motorik' => 6,
            'sistolik' => 120,
            'diastolik' => 80,
            'frek_nafas' => 16,
            'frek_nadi' => 80,
            'suhu' => 36.5,
            'saturasi' => 98,
            'skala_nyeri' => 0,
            'tingkat' => 'non_urgent',
        ], $ubah);
    }

    // --- Otorisasi ---

    public function test_tamu_ditolak(): void
    {
        $this->get('/igd/triase')->assertRedirect('/login');
        $this->postJson('/igd/triase', $this->data())->assertUnauthorized();
    }

    public function test_peran_tanpa_izin_triase_ditolak(): void
    {
        $this->actingAs($this->buatPengguna('Kasir'))
            ->get('/igd/triase')
            ->assertForbidden();
    }

    public function test_perawat_bisa_membuka_daftar(): void
    {
        $this->actingAs($this->buatPengguna('Perawat'))
            ->get('/igd/triase')
            ->assertOk();
    }

    // --- Skor dihitung server ---

    public function test_gcs_dihitung_server_bukan_diisi_klien(): void
    {
        $user = $this->buatPengguna('Perawat');

        $respons = $this->actingAs($user)
            ->postJson('/igd/triase', $this->data())
            ->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('gcs', 15)
            ->assertJsonPath('kesadaran', 'COMPOS MENTIS');

        $triase = Triase::first();

        $this->assertSame(15, $triase->gcs, 'Skor total dihitung server.');
        $this->assertSame('COMPOS MENTIS', $triase->kesadaran);
    }

    public function test_komponen_gcs_di_luar_batas_ditolak(): void
    {
        $user = $this->buatPengguna('Perawat');

        $respons = $this->actingAs($user)
            ->postJson('/igd/triase', $this->data(['gcs_mata' => 9]))
            ->assertStatus(422);

        $this->assertArrayHasKey('gcs_mata', $respons->json('errors') ?? []);
        $this->assertSame(0, Triase::count());
    }

    // --- Tingkat wajib didukung ---

    public function test_tingkat_tanpa_dukungan_ditolak(): void
    {
        $user = $this->buatPengguna('Perawat');

        // Tanda vital normal, tetapi tingkat resusitasi.
        $this->actingAs($user)
            ->postJson('/igd/triase', $this->data(['tingkat' => 'resusitasi']))
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        $this->assertSame(0, Triase::count());
    }

    public function test_tingkat_sesuai_diterima(): void
    {
        $user = $this->buatPengguna('Perawat');

        // Sistolik 70 memicu temuan "di bawah 80 mmhg" yang masuk kriteria emergency.
        $this->actingAs($user)
            ->postJson('/igd/triase', $this->data(['sistolik' => 70, 'tingkat' => 'emergency']))
            ->assertStatus(201);

        $triase = Triase::first();

        $this->assertSame('emergency', $triase->tingkat);
    }

    public function test_pasien_terisi_otomatis_dari_pendaftaran(): void
    {
        $user = $this->buatPengguna('Perawat');

        $this->actingAs($user)->postJson('/igd/triase', $this->data());

        $triase = Triase::first();

        $this->assertNotNull($triase->pasien_id, 'Pasien harus terisi dari pendaftaran.');
        $this->assertSame($user->id, $triase->dibuat_oleh);
    }

    public function test_tanda_vital_tersimpan_sebagai_angka(): void
    {
        $user = $this->buatPengguna('Perawat');

        $this->actingAs($user)->post('/igd/triase', $this->data(['sistolik' => 110]));

        $triase = Triase::first();

        $this->assertSame(110, $triase->sistolik);
        $this->assertSame(36.5, $triase->suhu);
        $this->assertSame(98, $triase->saturasi);
    }

    public function test_final_tercatat_beserta_petugas(): void
    {
        $user = $this->buatPengguna('Perawat');

        $this->actingAs($user)
            ->postJson('/igd/triase', $this->data(['final' => true]));

        $triase = Triase::first();

        $this->assertTrue($triase->final);
        $this->assertSame($user->id, $triase->final_oleh);
        $this->assertNotNull($triase->final_pada);
    }

    public function test_daftar_bisa_difilter_per_tingkat(): void
    {
        $user = $this->buatPengguna('Perawat');

        $this->actingAs($user)->postJson('/igd/triase', $this->data());

        $this->actingAs($user)
            ->get('/igd/triase?tingkat=non_urgent')
            ->assertOk();
    }
}
