<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Lab\LabParameter;
use App\Models\Lab\LabRentangRujukan;
use App\Models\Module\Master\Data\Manajemen\Posker;
use App\Models\Module\SDM\Staff;
use App\Models\User;
use App\Support\PeranIzin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Uji pengelolaan master parameter laboratorium.
 *
 * Master ini adalah tempat operator memasukkan rujukan klinis dari pedoman
 * laboratorium masing-masing instalasi. Karena itu yang diuji adalah:
 * konsistensi rentang yang ditolak, pemilihan rentang yang paling sesuai,
 * dan penghapusan yang tidak merusak rekam medis lama.
 */
final class MasterParameterLabTest extends TestCase
{
    use RefreshDatabase;

    private function buatPengguna(string $peran): User
    {
        $user = User::factory()->create();

        foreach (PeranIzin::semuaIzin() as $izin) {
            Permission::firstOrCreate(['name' => $izin, 'guard_name' => 'web']);
        }

        $role = Role::create(['name' => $peran, 'guard_name' => 'web']);
        $role->syncPermissions(PeranIzin::izinUntukPeran(PeranIzin::daftarPeran(['laboratorium'])[$peran]));

        $posker = Posker::create(['nama' => $peran.'-master']);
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

    private function parameter(array $atr = []): LabParameter
    {
        return LabParameter::create(array_merge([
            'kode' => 'HB',
            'nama' => 'Hemoglobin',
            'satuan' => 'g/dL',
            'numerik' => true,
            'aktif' => true,
        ], $atr));
    }

    public function test_halaman_master_bisa_diakses(): void
    {
        $this->actingAs($this->buatPengguna('Lab'))
            ->get('/pelayanan-penunjang/laboratorium-master')
            ->assertOk();
    }

    public function test_parameter_disimpan_dengan_kode_dinormalisasi(): void
    {
        $user = $this->buatPengguna('Lab');

        $this->actingAs($user)
            ->post('/pelayanan-penunjang/laboratorium-master/parameter', [
                'kode' => '  hb  ',
                'nama' => 'hemoglobin',
                'satuan' => 'g/dL',
                'numerik' => true,
                'aktif' => true,
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('lab_parameters', ['kode' => 'HB', 'nama' => 'Hemoglobin']);
    }

    public function test_kode_parameter_harus_unik(): void
    {
        $user = $this->buatPengguna('Lab');
        $this->parameter(['kode' => 'HB']);

        $this->actingAs($user)
            ->post('/pelayanan-penunjang/laboratorium-master/parameter', [
                'kode' => 'HB',
                'nama' => 'Duplikat',
                'satuan' => 'g/dL',
                'numerik' => true,
                'aktif' => true,
            ])
            ->assertSessionHasErrors('kode');
    }

    public function test_parameter_numerik_wajib_punya_satuan(): void
    {
        $user = $this->buatPengguna('Lab');

        $this->actingAs($user)
            ->post('/pelayanan-penunjang/laboratorium-master/parameter', [
                'kode' => 'GLU',
                'nama' => 'Glukosa',
                'numerik' => true,
                'aktif' => true,
            ])
            ->assertSessionHasErrors('satuan');
    }

    public function test_parameter_non_numerik_tidak_wajib_punya_satuan(): void
    {
        $user = $this->buatPengguna('Lab');

        $this->actingAs($user)
            ->post('/pelayanan-penunjang/laboratorium-master/parameter', [
                'kode' => 'GOL',
                'nama' => 'Golongan Darah',
                'numerik' => false,
                'aktif' => true,
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('lab_parameters', ['kode' => 'GOL']);
    }

    public function test_rentang_menolak_nilai_maksimal_di_bawah_minimal(): void
    {
        $user = $this->buatPengguna('Lab');
        $parameter = $this->parameter();

        $this->actingAs($user)
            ->post('/pelayanan-penunjang/laboratorium-master/rentang', [
                'lab_parameter_id' => $parameter->id,
                'nilai_min' => 16,
                'nilai_max' => 12,
                'aktif' => true,
            ])
            ->assertSessionHasErrors('nilai_max');
    }

    public function test_rentang_menolak_ambang_kritis_di_dalam_rentang_normal(): void
    {
        $user = $this->buatPengguna('Lab');
        $parameter = $this->parameter();

        $this->actingAs($user)
            ->post('/pelayanan-penunjang/laboratorium-master/rentang', [
                'lab_parameter_id' => $parameter->id,
                'nilai_min' => 12,
                'nilai_max' => 16,
                'nilai_min_kritis' => 14,
                'aktif' => true,
            ])
            ->assertSessionHasErrors('nilai_min_kritis');
    }

    public function test_rentang_menolak_usia_maksimal_di_bawah_minimal(): void
    {
        $user = $this->buatPengguna('Lab');
        $parameter = $this->parameter();

        $this->actingAs($user)
            ->post('/pelayanan-penunjang/laboratorium-master/rentang', [
                'lab_parameter_id' => $parameter->id,
                'usia_min_bulan' => 240,
                'usia_max_bulan' => 12,
                'aktif' => true,
            ])
            ->assertSessionHasErrors('usia_max_bulan');
    }

    public function test_rentang_valid_tersimpan(): void
    {
        $user = $this->buatPengguna('Lab');
        $parameter = $this->parameter();

        $this->actingAs($user)
            ->post('/pelayanan-penunjang/laboratorium-master/rentang', [
                'lab_parameter_id' => $parameter->id,
                'nilai_min' => 12,
                'nilai_max' => 16,
                'nilai_min_kritis' => 7,
                'nilai_max_kritis' => 20,
                'catatan' => 'Pedoman Laboratorium 2023',
                'aktif' => true,
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('lab_rentang_rujukans', [
            'lab_parameter_id' => $parameter->id,
            'catatan' => 'Pedoman Laboratorium 2023',
        ]);
    }

    public function test_parameter_dengan_rentang_dinonaktifkan_bukan_dihapus(): void
    {
        $user = $this->buatPengguna('Lab');
        $parameter = $this->parameter();

        LabRentangRujukan::create([
            'lab_parameter_id' => $parameter->id,
            'nilai_min' => 12,
            'nilai_max' => 16,
            'aktif' => true,
            'terverifikasi' => true,
        ]);

        $this->actingAs($user)
            ->delete("/pelayanan-penunjang/laboratorium-master/parameter/{$parameter->id}");

        $this->assertDatabaseHas('lab_parameters', ['id' => $parameter->id, 'aktif' => false]);
    }

    public function test_parameter_tanpa_rentang_bisa_dihapus(): void
    {
        $user = $this->buatPengguna('Lab');
        $parameter = $this->parameter();

        $this->actingAs($user)
            ->delete("/pelayanan-penunjang/laboratorium-master/parameter/{$parameter->id}");

        $this->assertDatabaseMissing('lab_parameters', ['id' => $parameter->id]);
    }

    public function test_pengguna_tanpa_izin_ditolak(): void
    {
        $this->actingAs($this->buatPengguna('Kasir'))
            ->get('/pelayanan-penunjang/laboratorium-master')
            ->assertForbidden();
    }

    public function test_pemilihan_rentang_memprioritaskan_jenis_kelamin(): void
    {
        $parameter = $this->parameter();

        LabRentangRujukan::create([
            'lab_parameter_id' => $parameter->id,
            'jenis_kelamin' => null,
            'nilai_min' => 10,
            'nilai_max' => 14,
            'aktif' => true,
            'terverifikasi' => true,
        ]);

        LabRentangRujukan::create([
            'lab_parameter_id' => $parameter->id,
            'jenis_kelamin' => 'P',
            'nilai_min' => 12,
            'nilai_max' => 15,
            'aktif' => true,
            'terverifikasi' => true,
        ]);

        $perempuan = $parameter->rentangsUntuk(360, 'P');
        $lakiLaki = $parameter->rentangsUntuk(360, 'L');

        $this->assertSame('12.0000', $perempuan->nilai_min);
        $this->assertSame('10.0000', $lakiLaki->nilai_min);
    }

    public function test_rentang_gender_tidak_dipakai_bila_gender_pasien_tidak_diketahui(): void
    {
        $parameter = $this->parameter();

        LabRentangRujukan::create([
            'lab_parameter_id' => $parameter->id,
            'jenis_kelamin' => null,
            'nilai_min' => 10,
            'nilai_max' => 14,
            'aktif' => true,
            'terverifikasi' => true,
        ]);

        LabRentangRujukan::create([
            'lab_parameter_id' => $parameter->id,
            'jenis_kelamin' => 'P',
            'nilai_min' => 12,
            'nilai_max' => 15,
            'aktif' => true,
            'terverifikasi' => true,
        ]);

        // Regresi: implementasi lama memakai rentang gender 'P' walau gender
        // pasien tidak diketahui, sehingga hasil dapat dinilai dengan acuan salah.
        $terpilih = $parameter->rentangsUntuk(360, null);

        $this->assertNull($terpilih->jenis_kelamin);
    }

    public function test_rentang_usia_terpilih_lebih_sempit(): void
    {
        $parameter = $this->parameter();

        LabRentangRujukan::create([
            'lab_parameter_id' => $parameter->id,
            'usia_min_bulan' => 0,
            'usia_max_bulan' => 1200,
            'nilai_min' => 10,
            'nilai_max' => 14,
            'aktif' => true,
            'terverifikasi' => true,
        ]);

        LabRentangRujukan::create([
            'lab_parameter_id' => $parameter->id,
            'usia_min_bulan' => 0,
            'usia_max_bulan' => 12,
            'nilai_min' => 11,
            'nilai_max' => 16,
            'aktif' => true,
            'terverifikasi' => true,
        ]);

        $bayi = $parameter->rentangsUntuk(6, 'L');
        $dewasa = $parameter->rentangsUntuk(360, 'L');

        $this->assertSame('11.0000', $bayi->nilai_min);
        $this->assertSame('10.0000', $dewasa->nilai_min);
    }

    public function test_rentang_tidak_aktif_diabaikan(): void
    {
        $parameter = $this->parameter();

        LabRentangRujukan::create([
            'lab_parameter_id' => $parameter->id,
            'nilai_min' => 10,
            'nilai_max' => 14,
            'aktif' => true,
            'terverifikasi' => true,
        ]);

        LabRentangRujukan::create([
            'lab_parameter_id' => $parameter->id,
            'nilai_min' => 99,
            'nilai_max' => 100,
            'aktif' => false,
        ]);

        $terpilih = $parameter->rentangsUntuk(360, 'L');

        $this->assertSame('10.0000', $terpilih->nilai_min);
    }

    public function test_parameter_tanpa_rentang_menolak_perhitungan(): void
    {
        $parameter = $this->parameter();

        $this->expectException(\RuntimeException::class);

        $parameter->rentangsUntuk(360, 'L');
    }

    // --- Verifikasi klinis rentang rujukan ---

    public function test_rentang_belum_terverifikasi_tidak_dipakai_menilai(): void
    {
        $parameter = $this->parameter();

        LabRentangRujukan::create([
            'lab_parameter_id' => $parameter->id,
            'nilai_min' => 12,
            'nilai_max' => 16,
            'aktif' => true,
            'terverifikasi' => false,
        ]);

        // Data seed boleh masuk, tetapi tidak boleh diam-diam menentukan
        // penilaian klinis sebelum ditelaah kepala laboratorium.
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('belum diverifikasi');

        $parameter->rentangsUntuk(360, 'L');
    }

    public function test_rentang_terverifikasi_dipakai_menilai(): void
    {
        $parameter = $this->parameter();

        LabRentangRujukan::create([
            'lab_parameter_id' => $parameter->id,
            'nilai_min' => 12,
            'nilai_max' => 16,
            'aktif' => true,
            'terverifikasi' => true,
        ]);

        $terpilih = $parameter->rentangsUntuk(360, 'L');

        $this->assertSame('12.0000', $terpilih->nilai_min);
    }

    public function test_rentang_nonaktif_diabaikan_walau_terverifikasi(): void
    {
        $parameter = $this->parameter();

        LabRentangRujukan::create([
            'lab_parameter_id' => $parameter->id,
            'nilai_min' => 12,
            'nilai_max' => 16,
            'aktif' => false,
            'terverifikasi' => true,
        ]);

        $this->expectException(\RuntimeException::class);

        $parameter->rentangsUntuk(360, 'L');
    }

    public function test_verifikasi_rentang_menandai_terverifikasi(): void
    {
        $user = $this->buatPengguna('Lab');
        $parameter = $this->parameter();

        $rentang = LabRentangRujukan::create([
            'lab_parameter_id' => $parameter->id,
            'nilai_min' => 12,
            'nilai_max' => 16,
            'aktif' => true,
            'terverifikasi' => false,
        ]);

        $this->actingAs($user)
            ->post("/pelayanan-penunjang/laboratorium-master/rentang/{$rentang->id}/verifikasi")
            ->assertSessionHas('success');

        $rentang->refresh();

        $this->assertTrue($rentang->terverifikasi);
        $this->assertSame($user->id, $rentang->terverifikasi_oleh);
        $this->assertNotNull($rentang->terverifikasi_pada);
    }

    public function test_cabut_verifikasi_rentang_menonaktifkan_pemakaian_menilai(): void
    {
        $user = $this->buatPengguna('Lab');
        $parameter = $this->parameter();

        $rentang = LabRentangRujukan::create([
            'lab_parameter_id' => $parameter->id,
            'nilai_min' => 12,
            'nilai_max' => 16,
            'aktif' => true,
            'terverifikasi' => true,
        ]);

        $this->actingAs($user)
            ->delete("/pelayanan-penunjang/laboratorium-master/rentang/{$rentang->id}/verifikasi");

        $rentang->refresh();

        $this->assertFalse($rentang->terverifikasi);
        $this->assertNull($rentang->terverifikasi_oleh);

        // Setelah dicabut, rentang tidak boleh dipakai menilai hasil.
        $this->expectException(\RuntimeException::class);

        $parameter->rentangsUntuk(360, 'L');
    }

    public function test_peran_tanpa_izin_tidak_bisa_memverifikasi_rentang(): void
    {
        $user = $this->buatPengguna('Kasir');
        $parameter = $this->parameter();

        $rentang = LabRentangRujukan::create([
            'lab_parameter_id' => $parameter->id,
            'nilai_min' => 12,
            'nilai_max' => 16,
            'aktif' => true,
        ]);

        $this->actingAs($user)
            ->post("/pelayanan-penunjang/laboratorium-master/rentang/{$rentang->id}/verifikasi")
            ->assertForbidden();

        $this->assertFalse($rentang->fresh()->terverifikasi);
    }

    public function test_halaman_master_mengirim_status_izin_verifikasi(): void
    {
        $user = $this->buatPengguna('Lab');

        $this->actingAs($user)
            ->get('/pelayanan-penunjang/laboratorium-master')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('dapatVerifikasi', true)
                ->where('canManage', true)
            );
    }
}
