<?php

namespace Tests\Feature;

use App\Models\Module\Master\Data\Manajemen\Posker;
use App\Models\Module\SDM\Staff;
use App\Models\User;
use App\Support\PeranIzin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PropHalamanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (PeranIzin::semuaIzin() as $izin) {
            Permission::firstOrCreate(['name' => $izin, 'guard_name' => 'web']);
        }
    }

    private function buatAdmin(string $namaPeran = 'Admin Prop'): User
    {
        $user = User::factory()->create();

        $posker = Posker::firstOrCreate(['nama' => 'Penguji Prop']);
        $role = Role::firstOrCreate(['name' => $namaPeran, 'guard_name' => 'web']);
        $role->syncPermissions(PeranIzin::semuaIzin());
        $posker->roles()->sync([$role->id]);

        Staff::firstOrCreate(
            ['users' => $user->id],
            [
                'nama' => $user->name,
                'nik' => 'P'.$user->id.Str::padLeft(10, '0'),
                'npwp' => '-',
                'tgl_masuk' => now()->subYear()->toDateString(),
                'kewarganegaraan' => 'WNI',
                'status_pegawaian' => $posker->id,
            ],
        );

        return $user;
    }

    /** Halaman pelayanan mengirim prop `pelayanan` yang dibaca halaman. */
    public function test_halaman_pelayanan_mengirim_prop_pelayanan(): void
    {
        $this->actingAs($this->buatAdmin())
            ->get('/pelayanan')
            ->assertOk()
            ->assertInertia(fn ($hal) => $hal
                ->component('module/pelayanan/index')
                ->has('pelayanan')
            );
    }

    /** Halaman tarif tindakan mengirim prop `penjamins` untuk dropdown. */
    public function test_halaman_tarif_tindakan_mengirim_prop_penjamins(): void
    {
        $this->actingAs($this->buatAdmin('Admin Prop Tarif'))
            ->get('/datamaster/medis/tarif/tindakan')
            ->assertOk()
            ->assertInertia(fn ($hal) => $hal
                ->component('module/master/medis/tarif/tindakan')
                ->has('daftar')
                ->has('tindakans')
                ->has('penjamins')
            );
    }

    /** Form resep: picker pendaftaran + dokter (tak ada lagi ketik ID mentah). */
    public function test_form_resep_mengirim_daftar_picker(): void
    {
        $this->actingAs($this->buatAdmin('Admin Prop Resep'))
            ->get('/apotek/resep/create')
            ->assertOk()
            ->assertInertia(fn ($hal) => $hal
                ->component('module/apotek/resep/create')
                ->has('pendaftarans')
                ->has('dokters')
                ->has('frekuensi_resep')
            );
    }

    /** Form order radiologi: picker pendaftaran + dokter. */
    public function test_form_radiologi_mengirim_daftar_picker(): void
    {
        $this->actingAs($this->buatAdmin('Admin Prop Rad'))
            ->get('/pelayanan-penunjang/radiologi/create')
            ->assertOk()
            ->assertInertia(fn ($hal) => $hal
                ->component('module/pelayanan-penunjang/radiologi/create')
                ->has('pendaftarans')
                ->has('dokters')
            );
    }

    /** Dialog persalinan: daftar pendaftaran untuk picker. */
    public function test_halaman_persalinan_mengirim_daftar_pendaftaran(): void
    {
        $this->actingAs($this->buatAdmin('Admin Prop Obg'))
            ->get('/obstetri/persalinan')
            ->assertOk()
            ->assertInertia(fn ($hal) => $hal
                ->component('module/obstetri/persalinan/index')
                ->has('persalinans')
                ->has('pendaftarans')
            );
    }
}
