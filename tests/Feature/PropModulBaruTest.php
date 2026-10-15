<?php

declare(strict_types=1);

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

/**
 * Uji prop halaman modul baru: setiap halaman index mengirim properti yang
 * dibaca komponen TSX-nya, sehingga tidak ada dropdown/tabel undefined.
 */
final class PropModulBaruTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (PeranIzin::semuaIzin() as $izin) {
            Permission::firstOrCreate(['name' => $izin, 'guard_name' => 'web']);
        }
    }

    private function buatAdmin(string $namaPeran): User
    {
        $user = User::factory()->create();

        $posker = Posker::firstOrCreate(['nama' => 'Penguji Prop Baru']);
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

    /**
     * @param  list<string>  $prop
     */
    private function assertProp(string $url, string $komponen, array $prop, string $peran): void
    {
        $this->actingAs($this->buatAdmin($peran))
            ->get($url)
            ->assertOk()
            ->assertInertia(function ($hal) use ($komponen, $prop): void {
                $hal->component($komponen);

                foreach ($prop as $nama) {
                    $hal->has($nama);
                }
            });
    }

    public function test_prop_halaman_kia(): void
    {
        $this->assertProp('/prog/kia', 'module/prog/kia/index', ['daftar', 'filter'], 'Prop Kia');
    }

    public function test_prop_halaman_kb(): void
    {
        $this->assertProp('/prog/kb', 'module/prog/kb/index', ['daftar', 'filter'], 'Prop Kb');
    }

    public function test_prop_halaman_imunisasi(): void
    {
        $this->assertProp('/prog/imunisasi', 'module/prog/imunisasi/index', ['riwayat', 'jadwals'], 'Prop Imun');
    }

    public function test_prop_halaman_gizi(): void
    {
        $this->assertProp('/prog/gizi', 'module/prog/gizi/index', ['daftar', 'acuans'], 'Prop Gizi');
    }

    public function test_prop_halaman_kesling(): void
    {
        $this->assertProp('/prog/kesling', 'module/prog/kesling/index', ['daftar'], 'Prop Kesl');
    }

    public function test_prop_halaman_surveilans(): void
    {
        $this->assertProp(
            '/prog/surveilans', 'module/prog/surveilans/index',
            ['penyakits', 'laporan', 'alerts', 'filter'], 'Prop Surv'
        );
    }

    public function test_prop_halaman_spm(): void
    {
        $this->assertProp(
            '/prog/spm', 'module/prog/spm/index',
            ['daftar', 'ringkasan', 'periode'], 'Prop Spm'
        );
    }

    public function test_prop_halaman_pispk(): void
    {
        $this->assertProp(
            '/prog/pispk', 'module/prog/pispk/index',
            ['daftar', 'kodeIndikator'], 'Prop Pispk'
        );
    }

    public function test_prop_halaman_icu_dan_hd(): void
    {
        $this->assertProp('/icu', 'module/icu/index', ['daftar', 'ruangs'], 'Prop Icu');
        $this->assertProp('/hd', 'module/hd/index', ['daftar', 'ruangs'], 'Prop Hd');
    }

    public function test_prop_halaman_radioterapi_dan_forensik(): void
    {
        $this->assertProp('/radioterapi', 'module/radioterapi/index', ['daftar'], 'Prop Radio');
        $this->assertProp('/forensik', 'module/forensik/index', ['daftar'], 'Prop Forensik');
    }

    public function test_prop_halaman_riset(): void
    {
        $this->assertProp('/residensi', 'module/residensi/index', ['jadwals'], 'Prop Resid');
        $this->assertProp('/transplantasi', 'module/transplantasi/index', ['antreans'], 'Prop Trans');
        $this->assertProp('/penelitian', 'module/penelitian/index', ['penelitians'], 'Prop Penel');
    }

    public function test_prop_halaman_subspesialis_mapping(): void
    {
        $this->assertProp(
            '/datamaster/medis/subspesialis-mapping', 'module/master/medis/subspesialis/index',
            ['daftar', 'subspesialis', 'spesialis', 'dokters'], 'Prop Submap'
        );
    }

    public function test_prop_halaman_payroll_aset_anjungan(): void
    {
        $this->assertProp(
            '/sdm/payroll', 'module/payroll/index',
            ['daftar', 'periodes', 'jabatans', 'pegawais'], 'Prop Payroll'
        );
        $this->assertProp(
            '/aset', 'module/aset/index',
            ['daftar', 'asetsPindah', 'opnames'], 'Prop Aset'
        );
        $this->assertProp('/anjungan', 'module/anjungan/index', ['daftar', 'polis'], 'Prop Anjung');
    }
}
