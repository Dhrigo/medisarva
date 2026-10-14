<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Controllers\Master\Subspesialis_Controller;
use App\Models\Module\Master\Data\Manajemen\Posker;
use App\Models\Module\Master\Data\Medis\Spesialis;
use App\Models\Module\Master\Data\Medis\Subspesialis;
use App\Models\Module\SDM\Dokter;
use App\Models\Module\SDM\Staff;
use App\Models\User;
use App\Services\Master\LayananSubspesialis;
use App\Support\PeranIzin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Uji pemetaan dokter ke subspesialis: pasang idempoten, penggeseran
 * penanda utama, lepas idempoten, penolakan rujukan tak ada, dan
 * akses halaman berizin dan tanpa izin.
 *
 * Rute didaftarkan di sini dengan path, nama, controller, dan method
 * yang sama persis dengan pola master produksi
 * (prefix datamaster/medis ala Tarif_Controller dan Paket_Controller);
 * koordinator mendaftarkan rute produksinya, jadi routes/web.php tak disentuh.
 */
final class SubspesialisMappingTest extends TestCase
{
    use RefreshDatabase;

    private LayananSubspesialis $layanan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->layanan = new LayananSubspesialis;

        if (! Route::has('datamaster.medis.subspesialis-mapping.index')) {
            Route::middleware(['web', 'auth'])->prefix('datamaster/medis')->as('datamaster.medis.')->group(function (): void {
                Route::get('/subspesialis-mapping', [Subspesialis_Controller::class, 'index'])->name('subspesialis-mapping.index');
                Route::post('/subspesialis-mapping/pasang', [Subspesialis_Controller::class, 'pasang'])->name('subspesialis-mapping.pasang');
                Route::delete('/subspesialis-mapping/lepas', [Subspesialis_Controller::class, 'lepas'])->name('subspesialis-mapping.lepas');
            });
        }
    }

    /**
     * @param  list<string>  $izin
     */
    private function buatPengguna(array $izin): User
    {
        $user = User::factory()->create();

        foreach (PeranIzin::semuaIzin() as $nama) {
            Permission::firstOrCreate(['name' => $nama, 'guard_name' => 'web']);
        }

        $role = Role::create(['name' => 'Mapping-'.Str::random(6), 'guard_name' => 'web']);
        $role->syncPermissions($izin);

        $posker = Posker::create(['nama' => 'posker-mapping']);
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

    /**
     * @param  array<string, mixed>  $atr
     */
    private function buatDokter(array $atr = []): Dokter
    {
        return Dokter::create(array_merge([
            'nama' => 'dr. Uji '.Str::random(4),
            'nik' => Str::random(16),
            'poli' => 'UMUM',
            'npwp' => '-',
            'tgl_masuk' => now()->toDateString(),
            'kewarganegaraan' => 'WNI',
        ], $atr));
    }

    /**
     * @param  array<string, mixed>  $atr
     */
    private function buatSubspesialis(array $atr = []): Subspesialis
    {
        $spesialis = Spesialis::create([
            'nama' => 'Spesialis '.Str::random(4),
            'kode' => 'SP'.Str::upper(Str::random(4)),
        ]);

        return Subspesialis::create(array_merge([
            'nama' => 'Subspesialis '.Str::random(4),
            'kode' => 'SUB'.Str::upper(Str::random(4)),
            'kode_rujukan' => 'RUJ'.Str::upper(Str::random(4)),
            'id_spesialis' => $spesialis->id,
        ], $atr));
    }

    public function test_pasang_sukses_membuat_satu_baris(): void
    {
        $dokter = $this->buatDokter();
        $subspesialis = $this->buatSubspesialis();

        $this->layanan->pasang($dokter->id, $subspesialis->id);

        $this->assertDatabaseHas('dokter_subspesialis', [
            'dokter_id' => $dokter->id,
            'subspesialis_id' => $subspesialis->id,
        ]);
    }

    public function test_pasang_ganda_idempoten_tetap_satu_baris(): void
    {
        $dokter = $this->buatDokter();
        $subspesialis = $this->buatSubspesialis();

        $this->layanan->pasang($dokter->id, $subspesialis->id);
        $this->layanan->pasang($dokter->id, $subspesialis->id);

        $this->assertSame(1, DB::table('dokter_subspesialis')
            ->where('dokter_id', $dokter->id)
            ->where('subspesialis_id', $subspesialis->id)
            ->count());
    }

    public function test_utama_baru_menggeser_utama_lama(): void
    {
        $dokter = $this->buatDokter();
        $lama = $this->buatSubspesialis();
        $baru = $this->buatSubspesialis();

        $this->layanan->pasang($dokter->id, $lama->id, true);
        $this->layanan->pasang($dokter->id, $baru->id, true);

        $this->assertDatabaseHas('dokter_subspesialis', [
            'dokter_id' => $dokter->id,
            'subspesialis_id' => $baru->id,
            'utama' => true,
        ]);
        $this->assertDatabaseMissing('dokter_subspesialis', [
            'dokter_id' => $dokter->id,
            'subspesialis_id' => $lama->id,
            'utama' => true,
        ]);

        $daftar = $this->layanan->daftarDokter($baru->id);

        $this->assertTrue((bool) $daftar->firstWhere('id', $dokter->id)->utama);
    }

    public function test_lepas_idempoten_tanpa_galat(): void
    {
        $dokter = $this->buatDokter();
        $subspesialis = $this->buatSubspesialis();

        $this->layanan->lepas($dokter->id, $subspesialis->id);

        $this->layanan->pasang($dokter->id, $subspesialis->id);
        $this->layanan->lepas($dokter->id, $subspesialis->id);
        $this->layanan->lepas($dokter->id, $subspesialis->id);

        $this->assertDatabaseMissing('dokter_subspesialis', [
            'dokter_id' => $dokter->id,
            'subspesialis_id' => $subspesialis->id,
        ]);
    }

    public function test_dokter_atau_subspesialis_tak_ada_ditolak(): void
    {
        $subspesialis = $this->buatSubspesialis();

        try {
            $this->layanan->pasang(999999, $subspesialis->id);
            $this->fail('Dokter tak ada wajib ditolak.');
        } catch (RuntimeException $galat) {
            $this->assertStringContainsString('Dokter', $galat->getMessage());
        }

        $dokter = $this->buatDokter();

        try {
            $this->layanan->pasang($dokter->id, 999999);
            $this->fail('Subspesialis tak ada wajib ditolak.');
        } catch (RuntimeException $galat) {
            $this->assertStringContainsString('Subspesialis', $galat->getMessage());
        }

        $user = $this->buatPengguna(['master_data.view', 'master_data.medis']);

        $this->actingAs($user)
            ->post('/datamaster/medis/subspesialis-mapping/pasang', [
                'dokter_id' => 999999,
                'subspesialis_id' => $subspesialis->id,
            ])
            ->assertSessionHasErrors();
    }

    public function test_pasang_dan_lepas_melalui_http(): void
    {
        $user = $this->buatPengguna(['master_data.view', 'master_data.medis']);
        $dokter = $this->buatDokter();
        $subspesialis = $this->buatSubspesialis();

        $this->actingAs($user)
            ->post('/datamaster/medis/subspesialis-mapping/pasang', [
                'dokter_id' => $dokter->id,
                'subspesialis_id' => $subspesialis->id,
                'utama' => true,
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('dokter_subspesialis', [
            'dokter_id' => $dokter->id,
            'subspesialis_id' => $subspesialis->id,
            'utama' => true,
        ]);

        $this->actingAs($user)
            ->delete('/datamaster/medis/subspesialis-mapping/lepas', [
                'dokter_id' => $dokter->id,
                'subspesialis_id' => $subspesialis->id,
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('dokter_subspesialis', [
            'dokter_id' => $dokter->id,
            'subspesialis_id' => $subspesialis->id,
        ]);
    }

    public function test_index_200_dengan_izin_dan_403_tanpa_izin(): void
    {
        $this->withoutVite();

        $subspesialis = $this->buatSubspesialis();
        $dokter = $this->buatDokter();
        $this->layanan->pasang($dokter->id, $subspesialis->id);

        $this->actingAs($this->buatPengguna(['master_data.view', 'master_data.medis']))
            ->get('/datamaster/medis/subspesialis-mapping')
            ->assertOk();

        $this->actingAs($this->buatPengguna([]))
            ->get('/datamaster/medis/subspesialis-mapping')
            ->assertForbidden();
    }
}
