<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\JenisKelamin;
use App\Enums\Lab\BenderaNilai;
use App\Enums\StatusHasilLab;
use App\Enums\StatusOrderLab;
use App\Exceptions\HasilLaboratoriFinalException;
use App\Models\Lab\LabOrder;
use App\Models\Lab\LabOrderItem;
use App\Models\Lab\LabParameter;
use App\Models\Lab\LabRentangRujukan;
use App\Models\Module\Master\Data\Manajemen\Posker;
use App\Models\Module\Pasien\Pasien;
use App\Models\Module\Pemdaftaran\Pendaftaran;
use App\Models\Module\SDM\Staff;
use App\Models\User;
use App\Services\Lab\PenyimpanHasilLab;
use App\Support\PeranIzin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Uji end-to-end modul laboratorium pada database test terpisah.
 *
 * Setiap kasus di sini guarding regresi atas bug yang ditemukan saat
 * verifikasi manual: `$request` tak terdefinisi di `show()`, argumen route
 * yang tidak cocok dengan nama parameter controller, serta hasil final yang
 * masih bisa ditimpa.
 */
final class LaboratoriumFeatureTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Seeding permission dari matriks PeranIzin lalu menempelkannya ke peran.
     *
     * Test tidak memakai daftar izin hardcode supaya perubahan PeranIzin tetap
     * ikut teruji di sini.
     */
    private function buatPeran(string $namaPeran): Role
    {
        $peran = Role::create([
            'name' => $namaPeran,
            'guard_name' => 'web',
        ]);

        $izin = PeranIzin::izinUntukPeran(PeranIzin::daftarPeran(['laboratorium'])[$namaPeran] ?? []);

        foreach ($izin as $namaIzin) {
            $izinModel = Permission::firstOrCreate([
                'name' => $namaIzin,
                'guard_name' => 'web',
            ]);

            $peran->givePermissionTo($izinModel);
        }

        return $peran->fresh();
    }

    private function buatPenggunaDenganPeran(string $namaPeran): User
    {
        $user = User::factory()->create();

        $posker = Posker::create(['nama' => $namaPeran.'-uji']);

        $posker->roles()->attach($this->buatPeran($namaPeran)->id);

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

    private function buatPasien(?JenisKelamin $jk = JenisKelamin::LAKI_LAKI, string $lahir = '1990-01-01'): Pasien
    {
        return Pasien::create([
            'uuid' => (string) Str::uuid(),
            'no_rm' => 'RM-'.Str::upper(Str::random(8)),
            'nama' => 'Uji Lab Pasien',
            'kewarganegaraan' => 'WNI',
            'jenis_kelamin' => $jk,
            'tanggal_lahir' => $lahir,
        ]);
    }

    private function buatPendaftaran(Pasien $pasien): Pendaftaran
    {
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

    /**
     * Parameter numerik selalu disertai rentang rujukan.
     *
     * Parameter numerik tanpa rujukan ditolak oleh sistem dengan sengaja, jadi
     * test harus menyediakan rentangnya seperti pada instalasi sungguhan.
     *
     * @param  array{min?: string, maks?: string, kritisMin?: string, kritisMaks?: string}  $rentang
     */
    private function buatParameter(array $rentang = []): LabParameter
    {
        $parameter = LabParameter::create([
            'kode' => 'HB',
            'nama' => 'Hemoglobin',
            'satuan' => 'g/dL',
            'numerik' => true,
            'aktif' => true,
        ]);

        LabRentangRujukan::create([
            'lab_parameter_id' => $parameter->id,
            'nilai_min' => $rentang['min'] ?? 12,
            'nilai_max' => $rentang['maks'] ?? 16,
            'nilai_min_kritis' => $rentang['kritisMin'] ?? 7,
            'nilai_max_kritis' => $rentang['kritisMaks'] ?? 20,
            'aktif' => true,
            // Rentang uji dianggap sudah ditelaah agar dapat dipakai menilai.
            'terverifikasi' => true,
        ]);

        return $parameter;
    }

    private function buatOrderDenganItem(Pasien $pasien): array
    {
        $order = LabOrder::create([
            'nomor' => 'LAB-'.Str::upper(Str::random(8)),
            'pendaftaran_id' => $this->buatPendaftaran($pasien)->id,
            'pasien_id' => $pasien->id,
            'tanggal' => now(),
            'status' => StatusOrderLab::DRAF,
        ]);

        $item = LabOrderItem::create([
            'lab_order_id' => $order->id,
            'nama' => 'Darah Lengkap',
            'parameter_ids' => [],
            'status' => 'menunggu',
        ]);

        return [$order->fresh(), $item];
    }

    public function test_tamu_diarahkan_ke_halaman_masuk(): void
    {
        $this->get('/pelayanan-penunjang/laboratorium')
            ->assertRedirect('/login');
    }

    public function test_pengguna_tanpa_izin_laboratorium_ditolak(): void
    {
        $user = $this->buatPenggunaDenganPeran('Pendaftaran');

        $this->actingAs($user)
            ->get('/pelayanan-penunjang/laboratorium')
            ->assertForbidden();

        $this->actingAs($user)
            ->get('/pelayanan-penunjang/laboratorium-parameter')
            ->assertForbidden();
    }

    public function test_halaman_daftar_dapat_diakses_oleh_peran_lab(): void
    {
        $user = $this->buatPenggunaDenganPeran('Lab');

        $this->actingAs($user)
            ->get('/pelayanan-penunjang/laboratorium')
            ->assertOk();
    }

    public function test_halaman_detail_order_dapat_diakses(): void
    {
        $user = $this->buatPenggunaDenganPeran('Lab');
        [$order] = $this->buatOrderDenganItem($this->buatPasien());

        // Regresi: show() sebelumnya memakai $request yang tidak dideklarasikan
        // sehingga halaman detail selalu 500.
        $this->actingAs($user)
            ->get("/pelayanan-penunjang/laboratorium/{$order->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('module/pelayanan-penunjang/laboratorium/show'));
    }

    public function test_halaman_detail_menampilkan_parameter_yang_diminta(): void
    {
        $user = $this->buatPenggunaDenganPeran('Lab');
        $pasien = $this->buatPasien();

        [$order, $item] = $this->buatOrderDenganItem($pasien);
        $parameter = $this->buatParameter();

        $item->update(['parameter_ids' => [$parameter->id]]);

        // Tanpa payload ini halaman detail tidak punya cara untuk menampilkan
        // kolom input parameter, sehingga hasil baru tidak dapat diinput.
        $this->actingAs($user)
            ->get("/pelayanan-penunjang/laboratorium/{$order->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('order.parameter_diminta', [
                    (string) $item->id => [[
                        'id' => $parameter->id,
                        'kode' => $parameter->kode,
                        'nama' => $parameter->nama,
                        'satuan' => $parameter->satuan,
                        'numerik' => true,
                    ]],
                ])
            );
    }

    public function test_order_baru_menyimpan_parameter_yang_diminta(): void
    {
        $user = $this->buatPenggunaDenganPeran('Lab');
        $pasien = $this->buatPasien();
        $pendaftaran = $this->buatPendaftaran($pasien);
        $parameter = $this->buatParameter();

        $this->actingAs($user)
            ->post('/pelayanan-penunjang/laboratorium', [
                'pendaftaran_id' => $pendaftaran->id,
                'cito' => false,
                'items' => [[
                    'nama' => 'Darah Lengkap',
                    'bidang' => 'Hematologi',
                    'parameter_ids' => [$parameter->id],
                ]],
            ])
            ->assertSessionHasNoErrors();

        $order = LabOrder::latest('id')->first();

        $this->assertNotNull($order);
        $this->assertSame([$parameter->id], $order->items->first()->parameter_ids);
    }

    public function test_formulir_order_baru_dapat_diakses(): void
    {
        $user = $this->buatPenggunaDenganPeran('Lab');

        $this->actingAs($user)
            ->get('/pelayanan-penunjang/laboratorium/create')
            ->assertOk();
    }

    public function test_master_parameter_dapat_diakses(): void
    {
        $user = $this->buatPenggunaDenganPeran('Lab');

        $this->actingAs($user)
            ->get('/pelayanan-penunjang/laboratorium-parameter')
            ->assertOk();
    }

    public function test_item_dari_order_lain_ditolak_saat_menyimpan_hasil(): void
    {
        $user = $this->buatPenggunaDenganPeran('Lab');
        $pasien = $this->buatPasien();

        [$order] = $this->buatOrderDenganItem($pasien);
        [, $itemLain] = $this->buatOrderDenganItem($pasien);

        $parameter = $this->buatParameter();

        // Mencegah penulisan hasil ke order berbeda hanya dengan menebak id item.
        $this->actingAs($user)
            ->post("/pelayanan-penunjang/laboratorium/{$order->id}/item/{$itemLain->id}/hasil", [
                'lab_parameter_id' => $parameter->id,
                'nilai' => '13',
            ])
            ->assertNotFound();
    }

    public function test_nilai_kritis_dideteksi_dan_ditandai(): void
    {
        $user = $this->buatPenggunaDenganPeran('Lab');
        $pasien = $this->buatPasien(JenisKelamin::LAKI_LAKI, '1990-01-01');
        [$order, $item] = $this->buatOrderDenganItem($pasien);

        $parameter = $this->buatParameter();

        $this->actingAs($user)
            ->post("/pelayanan-penunjang/laboratorium/{$order->id}/item/{$item->id}/hasil", [
                'lab_parameter_id' => $parameter->id,
                'nilai' => '5',
            ])
            ->assertRedirect();

        $hasil = $item->hasil()->first();

        $this->assertNotNull($hasil);
        $this->assertEqualsWithDelta(5.0, (float) $hasil->nilai_numerik, 0.0001);
        $this->assertTrue(
            $hasil->bendera->kritis(),
            "Nilai 5 di bawah batas kritis 7 seharusnya ditandai kritis, dapat {$hasil->bendera->label()}."
        );
    }

    public function test_hasil_yang_sudah_final_tidak_dapat_ditimpa(): void
    {
        $pasien = $this->buatPasien();
        [$order, $item] = $this->buatOrderDenganItem($pasien);
        $parameter = $this->buatParameter();

        $penyimpan = app(PenyimpanHasilLab::class);
        $hasil = $penyimpan->simpan($item, $parameter, '14');
        $penyimpan->finalkan($hasil, 1);

        $this->assertSame(StatusHasilLab::SUDAH_FINAL, $hasil->fresh()->status);

        // Regresi: implementasi lama hanya mempertahankan status final tetapi
        // tetap menimpa nilai, flag, dan catatan.
        $this->expectException(HasilLaboratoriFinalException::class);

        $penyimpan->simpan($item, $parameter, '99');
    }

    public function test_menggagal_menimpa_hasil_final_lewat_endpoint_memberi_pesan(): void
    {
        $user = $this->buatPenggunaDenganPeran('Lab');
        $pasien = $this->buatPasien();
        [$order, $item] = $this->buatOrderDenganItem($pasien);
        $parameter = $this->buatParameter();

        $penyimpan = app(PenyimpanHasilLab::class);
        $hasil = $penyimpan->simpan($item, $parameter, '14');
        $penyimpan->finalkan($hasil, 1);

        $this->actingAs($user)
            ->post("/pelayanan-penunjang/laboratorium/{$order->id}/item/{$item->id}/hasil", [
                'lab_parameter_id' => $parameter->id,
                'nilai' => '99',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame('14', $hasil->fresh()->nilai);
    }

    public function test_status_final_tidak_dibuka_kembali_saat_menyimpan_nilai_baru(): void
    {
        $pasien = $this->buatPasien();
        [, $item] = $this->buatOrderDenganItem($pasien);
        $parameter = $this->buatParameter();

        $penyimpan = app(PenyimpanHasilLab::class);
        $hasil = $penyimpan->simpan($item, $parameter, '14');
        $penyimpan->finalkan($hasil, 1);

        $sebelum = $hasil->fresh();

        try {
            $penyimpan->simpan($item, $parameter, '3');
        } catch (HasilLaboratoriFinalException) {
            // diharapkan
        }

        $sesudah = $hasil->fresh();

        $this->assertSame($sebelum->nilai, $sesudah->nilai);
        $this->assertSame($sebelum->nilai_numerik, $sesudah->nilai_numerik);
        $this->assertSame($sebelum->bendera, $sesudah->bendera);
        $this->assertSame(StatusHasilLab::SUDAH_FINAL, $sesudah->status);
    }

    public function test_parameter_nonumerik_tidak_menghasilkan_flag_abnormal(): void
    {
        $pasien = $this->buatPasien();
        [, $item] = $this->buatOrderDenganItem($pasien);

        $parameter = LabParameter::create([
            'kode' => 'GOL',
            'nama' => 'Golongan Darah',
            'satuan' => null,
            'numerik' => false,
            'aktif' => true,
        ]);

        $hasil = app(PenyimpanHasilLab::class)->simpan($item, $parameter, 'O positif');

        $this->assertSame(BenderaNilai::NORMAL, $hasil->bendera);
        $this->assertNull($hasil->nilai_numerik);
        $this->assertSame('O positif', $hasil->nilai);
    }
}
