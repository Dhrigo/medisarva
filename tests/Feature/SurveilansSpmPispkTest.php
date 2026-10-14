<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Controllers\Prog\PisPk_Controller;
use App\Http\Controllers\Prog\Spm_Controller;
use App\Http\Controllers\Prog\Surveilans_Controller;
use App\Models\Module\Master\Data\Manajemen\Posker;
use App\Models\Module\SDM\Staff;
use App\Models\Prog\PisPkKeluarga;
use App\Models\Prog\SpmCapaian;
use App\Models\Prog\StpLaporan;
use App\Models\Prog\StpPenyakit;
use App\Models\User;
use App\Services\Prog\LayananPisPk;
use App\Services\Prog\LayananSpm;
use App\Services\Prog\LayananSurveilans;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Uji modul surveilans STP + SPM + PIS-PK: lapor mingguan dengan KLB
 * otomatis, alert KLB, hitung IKS keluarga, susun capaian SPM,
 * dan otorisasi halaman.
 *
 * Rute produksi belum ada sehingga rute yang SAMA PERSIS
 * (path + nama + controller + method) didaftarkan di sini saja.
 */
final class SurveilansSpmPispkTest extends TestCase
{
    use RefreshDatabase;

    private LayananSurveilans $surveilans;

    private LayananPisPk $pispk;

    private LayananSpm $spm;

    protected function setUp(): void
    {
        parent::setUp();

        $this->surveilans = new LayananSurveilans;
        $this->pispk = new LayananPisPk;
        $this->spm = new LayananSpm;

        foreach (['surveilans.view', 'surveilans.create', 'surveilans.alert', 'spm.view', 'spm.susun', 'pis_pk.view', 'pis_pk.create', 'pis_pk.hitung'] as $izin) {
            Permission::firstOrCreate(['name' => $izin, 'guard_name' => 'web']);
        }

        if (! Route::has('prog.surveilans.index')) {
            Route::middleware(['web', 'auth'])->group(function (): void {
                Route::get('/prog/surveilans', [Surveilans_Controller::class, 'index'])->name('prog.surveilans.index');
                Route::post('/prog/surveilans', [Surveilans_Controller::class, 'laporStore'])->name('prog.surveilans.store');
                Route::post('/prog/surveilans/penyakit', [Surveilans_Controller::class, 'penyakitStore'])->name('prog.surveilans.penyakit');
                Route::post('/prog/surveilans/lapor', [Surveilans_Controller::class, 'laporStore'])->name('prog.surveilans.lapor');
                Route::get('/prog/surveilans/alert', [Surveilans_Controller::class, 'alerts'])->name('prog.surveilans.alert');
            });
        }

        if (! Route::has('prog.spm.index')) {
            Route::middleware(['web', 'auth'])->group(function (): void {
                Route::get('/prog/spm', [Spm_Controller::class, 'index'])->name('prog.spm.index');
                Route::post('/prog/spm', [Spm_Controller::class, 'susun'])->name('prog.spm.store');
            });
        }

        if (! Route::has('prog.pispk.index')) {
            Route::middleware(['web', 'auth'])->group(function (): void {
                Route::get('/prog/pispk', [PisPk_Controller::class, 'index'])->name('prog.pispk.index');
                Route::post('/prog/pispk', [PisPk_Controller::class, 'keluargaStore'])->name('prog.pispk.store');
                Route::post('/prog/pispk/keluarga', [PisPk_Controller::class, 'keluargaStore'])->name('prog.pispk.keluarga');
                Route::post('/prog/pispk/indikator', [PisPk_Controller::class, 'indikatorStore'])->name('prog.pispk.indikator');
                Route::post('/prog/pispk/hitung', [PisPk_Controller::class, 'hitung'])->name('prog.pispk.hitung');
            });
        }
    }

    /**
     * @param  list<string>  $izin
     */
    private function buatPengguna(array $izin): User
    {
        $user = User::factory()->create();

        $role = Role::create(['name' => 'Stp-'.uniqid(), 'guard_name' => 'web']);
        $role->syncPermissions($izin);

        $posker = Posker::create(['nama' => 'posker-stp-'.uniqid()]);
        $posker->roles()->sync([$role->id]);

        Staff::create([
            'users' => $user->id,
            'nama' => $user->name,
            'nik' => (string) $user->id.str_pad('0', 10, '0', STR_PAD_LEFT),
            'npwp' => '-',
            'tgl_masuk' => now()->subYear()->toDateString(),
            'kewarganegaraan' => 'WNI',
            'status_pegawaian' => $posker->id,
        ]);

        return $user->fresh();
    }

    public function test_penyakit_dibuat_melalui_http(): void
    {
        $user = $this->buatPengguna(['surveilans.create']);

        $this->actingAs($user)->post('/prog/surveilans/penyakit', [
            'kode' => 'PERTUSIS',
            'nama' => 'Pertusis',
            'kategori' => 'PD3I',
            'klb_ambang' => 1,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('stp_penyakits', [
            'kode' => 'PERTUSIS',
            'nama' => 'Pertusis',
            'klb_ambang' => 1,
        ]);
    }

    public function test_lapor_mingguan_klb_otomatis_saat_ambang_terlampaui(): void
    {
        $penyakit = StpPenyakit::factory()->create(['kode' => 'KOLERA', 'klb_ambang' => 2]);

        $laporan = $this->surveilans->laporMingguan([
            'penyakit_id' => $penyakit->id,
            'tahun' => 2026,
            'minggu_ke' => 41,
            'suspek' => 5,
            'konfirmasi' => 3,
        ]);

        $this->assertTrue($laporan->klb, 'Konfirmasi 3 >= ambang 2 wajib menaikkan KLB.');
        $this->assertDatabaseHas('stp_laporans', [
            'penyakit_id' => $penyakit->id,
            'tahun' => 2026,
            'minggu_ke' => 41,
            'klb' => true,
        ]);
    }

    public function test_lapor_di_bawah_ambang_tidak_klb_dan_idempoten(): void
    {
        $penyakit = StpPenyakit::factory()->create(['kode' => 'MPOX', 'klb_ambang' => 2]);

        $this->surveilans->laporMingguan([
            'penyakit_id' => $penyakit->id,
            'tahun' => 2026,
            'minggu_ke' => 42,
            'suspek' => 1,
            'konfirmasi' => 1,
        ]);
        $ulang = $this->surveilans->laporMingguan([
            'penyakit_id' => $penyakit->id,
            'tahun' => 2026,
            'minggu_ke' => 42,
            'suspek' => 2,
            'konfirmasi' => 1,
        ]);

        $this->assertFalse($ulang->klb, 'Konfirmasi 1 < ambang 2 tidak boleh KLB.');
        $this->assertSame(1, StpLaporan::where('penyakit_id', $penyakit->id)->where('tahun', 2026)->where('minggu_ke', 42)->count());
        $this->assertSame(2, $ulang->fresh()->suspek);
    }

    public function test_alert_memuat_laporan_klb_minggu_itu(): void
    {
        $klb = StpPenyakit::factory()->create(['kode' => 'CHIK', 'klb_ambang' => 1]);
        $tenang = StpPenyakit::factory()->create(['kode' => 'LEPTO', 'klb_ambang' => 5]);

        $this->surveilans->laporMingguan(['penyakit_id' => $klb->id, 'tahun' => 2026, 'minggu_ke' => 40, 'konfirmasi' => 2]);
        $this->surveilans->laporMingguan(['penyakit_id' => $tenang->id, 'tahun' => 2026, 'minggu_ke' => 40, 'konfirmasi' => 1]);

        $alerts = $this->surveilans->daftarAlert(2026, 40);

        $this->assertSame(1, $alerts->count());
        $this->assertSame($klb->id, (int) $alerts->first()->penyakit_id);

        $this->actingAs($this->buatPengguna(['surveilans.alert']))
            ->get('/prog/surveilans/alert?tahun=2026&minggu=40')
            ->assertOk();
    }

    public function test_minggu_54_ditolak(): void
    {
        $penyakit = StpPenyakit::factory()->create(['kode' => 'MERS', 'klb_ambang' => 1]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('1-53');

        $this->surveilans->laporMingguan([
            'penyakit_id' => $penyakit->id,
            'tahun' => 2026,
            'minggu_ke' => 54,
            'konfirmasi' => 1,
        ]);
    }

    public function test_iks_seratus_kategori_sehat(): void
    {
        $keluarga = $this->pispk->simpanKeluarga(['no_kk' => '1111000000000001', 'jml_anggota' => 4]);

        foreach (LayananPisPk::KODE_INDIKATOR as $kode) {
            $this->pispk->setIndikator($keluarga, $kode, true);
        }

        $hasil = $this->pispk->hitungIks((int) $keluarga->id);

        $this->assertSame(100.0, $hasil['iks']);
        $this->assertSame('sehat', $hasil['kategori']);
    }

    public function test_iks_limapuluh_kategori_pra(): void
    {
        $keluarga = $this->pispk->simpanKeluarga(['no_kk' => '1111000000000002', 'jml_anggota' => 4]);

        foreach (array_slice(LayananPisPk::KODE_INDIKATOR, 0, 6) as $kode) {
            $this->pispk->setIndikator($keluarga, $kode, true);
        }

        foreach (array_slice(LayananPisPk::KODE_INDIKATOR, 6) as $kode) {
            $this->pispk->setIndikator($keluarga, $kode, false);
        }

        $hasil = $this->pispk->hitungIks((int) $keluarga->id);

        $this->assertSame(50.0, $hasil['iks']);
        $this->assertSame('pra', $hasil['kategori']);
    }

    public function test_iks_nol_bila_tak_ada_berlaku(): void
    {
        $kosong = $this->pispk->simpanKeluarga(['no_kk' => '1111000000000003']);
        $nonaktif = $this->pispk->simpanKeluarga(['no_kk' => '1111000000000004']);
        $this->pispk->setIndikator($nonaktif, 'IKS01', true, false);

        $this->assertSame(['iks' => 0.0, 'kategori' => 'tidak', 'berlaku' => 0, 'sehat' => 0], $this->pispk->hitungIks((int) $kosong->id));
        $this->assertSame('tidak', $this->pispk->hitungIks((int) $nonaktif->id)['kategori']);
    }

    public function test_indikator_kode_invalid_ditolak(): void
    {
        $keluarga = $this->pispk->simpanKeluarga(['no_kk' => '1111000000000005']);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('IKS01..IKS12');

        $this->pispk->setIndikator($keluarga, 'SALAH', true);
    }

    public function test_spm_susun_idempoten_dan_ringkasan(): void
    {
        $this->spm->susun(['indikator' => 'Imunisasi dasar lengkap', 'target' => 100, 'capaian' => 70, 'periode' => '2026-10']);
        $this->spm->susun(['indikator' => 'Imunisasi dasar lengkap', 'target' => 100, 'capaian' => 80, 'periode' => '2026-10']);

        $this->assertSame(1, SpmCapaian::where('indikator', 'Imunisasi dasar lengkap')->where('periode', '2026-10')->count());

        $ringkasan = $this->spm->ringkasan('2026-10');

        $this->assertSame(1, $ringkasan->count());
        $this->assertSame(80.0, (float) $ringkasan->first()->capaian);
        $this->assertSame(80.0, (float) $ringkasan->first()->getAttribute('persen'));

        $user = $this->buatPengguna(['spm.view', 'spm.susun']);

        $this->actingAs($user)->post('/prog/spm', [
            'indikator' => 'Persalinan di faskes',
            'target' => 100,
            'capaian' => 90,
            'periode' => '2026-10',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('spm_capaians', ['indikator' => 'Persalinan di faskes', 'periode' => '2026-10']);
    }

    public function test_index_berizin_200_dan_tanpa_izin_403(): void
    {
        $this->actingAs($this->buatPengguna(['surveilans.view']))->get('/prog/surveilans')->assertOk();
        $this->actingAs($this->buatPengguna(['spm.view']))->get('/prog/spm')->assertOk();
        $this->actingAs($this->buatPengguna(['pis_pk.view']))->get('/prog/pispk')->assertOk();

        $this->actingAs($this->buatPengguna(['surveilans.create', 'surveilans.alert']))
            ->post('/prog/surveilans/lapor', [
                'penyakit_id' => StpPenyakit::factory()->create(['klb_ambang' => 99])->id,
                'tahun' => 2026,
                'minggu_ke' => 41,
                'suspek' => 0,
                'konfirmasi' => 0,
            ])->assertSessionHasNoErrors();

        $this->actingAs($this->buatPengguna(['pis_pk.create', 'pis_pk.hitung']))
            ->post('/prog/pispk/hitung', [
                'keluarga_id' => PisPkKeluarga::factory()->create()->id,
            ])->assertSessionHasNoErrors();

        $liar = $this->buatPengguna([]);

        $this->actingAs($liar)->get('/prog/surveilans')->assertForbidden();
        $this->actingAs($liar)->get('/prog/surveilans/alert')->assertForbidden();
        $this->actingAs($liar)->get('/prog/spm')->assertForbidden();
        $this->actingAs($liar)->get('/prog/pispk')->assertForbidden();
    }
}
