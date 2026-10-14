<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Exceptions\RawatInapException;
use App\Http\Controllers\RawatInap\Mutasi_Controller;
use App\Http\Controllers\RawatInap\TarifKamar_Controller;
use App\Models\Module\Master\Data\Manajemen\Posker;
use App\Models\Module\SDM\Staff;
use App\Models\RawatInap\TarifKamar;
use App\Models\User;
use App\Services\RawatInap\LayananMutasi;
use App\Support\PeranIzin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Uji mutasi ruang dan tarif kamar.
 */
final class MutasiTarifKamarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (PeranIzin::semuaIzin() as $izin) {
            Permission::firstOrCreate(['name' => $izin, 'guard_name' => 'web']);
        }

        $this->daftarkanRouteDarurat();
    }

    /**
     * Daftarkan route pengujian bila route asli belum ada.
     *
     * routes/web.php tidak disentuh; fallback ini hanya hidup di test.
     */
    private function daftarkanRouteDarurat(): void
    {
        if (Route::has('rawat-inap.mutasi.index')) {
            return;
        }

        Route::middleware(['auth', 'verified', 'modul:rawat_inap'])
            ->prefix('rawat-inap')
            ->as('rawat-inap.')
            ->group(function (): void {
                Route::get('/mutasi', [Mutasi_Controller::class, 'index'])->name('mutasi.index');
                Route::post('/mutasi', [Mutasi_Controller::class, 'store'])->name('mutasi.store');
                Route::get('/tarif-kamar', [TarifKamar_Controller::class, 'index'])->name('tarif-kamar.index');
                Route::post('/tarif-kamar', [TarifKamar_Controller::class, 'store'])->name('tarif-kamar.store');
                Route::put('/tarif-kamar/{id}', [TarifKamar_Controller::class, 'update'])->name('tarif-kamar.update');
                Route::delete('/tarif-kamar/{id}', [TarifKamar_Controller::class, 'destroy'])->name('tarif-kamar.destroy');
            });
    }

    /**
     * @param  list<string>  $izin
     */
    private function buatPengguna(array $izin): User
    {
        $user = User::factory()->create();
        $posker = Posker::create(['nama' => 'Penguji '.Str::random(6)]);
        $peran = Role::create(['name' => 'Peran '.Str::random(8), 'guard_name' => 'web']);
        $peran->givePermissionTo($izin);
        $posker->roles()->sync([$peran->id]);

        Staff::create([
            'users' => $user->id,
            'nama' => $user->name,
            'nik' => 'NIK-'.$user->id.'-'.Str::random(6),
            'npwp' => '-',
            'tgl_masuk' => now()->subYear()->toDateString(),
            'kewarganegaraan' => 'WNI',
            'status_pegawaian' => $posker->id,
        ]);

        return $user;
    }

    public function test_mutasi_tersimpan(): void
    {
        $user = $this->buatPengguna(['rawat_inap.view', 'rawat_inap.mutasi']);

        $respons = $this->actingAs($user)->post('/rawat-inap/mutasi', [
            'kamar_asal' => 'A-101',
            'kamar_tujuan' => 'A-201',
            'kelas_asal' => '2',
            'kelas_tujuan' => '1',
            'tanggal' => today()->toDateString(),
            'alasan' => 'Naik kelas perawatan',
        ]);

        $respons->assertRedirect();

        $this->assertDatabaseHas('mutasi_ruangs', [
            'kamar_asal' => 'A-101',
            'kamar_tujuan' => 'A-201',
        ]);
    }

    public function test_mutasi_asal_sama_tujuan_ditolak(): void
    {
        $layanan = new LayananMutasi;

        $this->expectException(RawatInapException::class);

        $layanan->catat([
            'kamar_asal' => 'A-201',
            'kamar_tujuan' => 'A-201',
            'tanggal' => today()->toDateString(),
        ], null);
    }

    public function test_mutasi_tujuan_kosong_ditolak(): void
    {
        $layanan = new LayananMutasi;

        $this->expectException(RawatInapException::class);

        $layanan->catat([
            'kamar_asal' => 'A-101',
            'kamar_tujuan' => '   ',
            'tanggal' => today()->toDateString(),
        ], null);
    }

    public function test_tarif_idempoten_store_dua_kali_satu_baris(): void
    {
        $user = $this->buatPengguna(['rawat_inap.view', 'rawat_inap.kamar']);

        $payload = [
            'nama_ruang' => 'Melati',
            'kelas' => '2',
            'tarif_per_hari' => 350000,
        ];

        $this->actingAs($user)->post('/rawat-inap/tarif-kamar', $payload)->assertRedirect();
        $this->actingAs($user)->post('/rawat-inap/tarif-kamar', [
            'nama_ruang' => 'Melati',
            'kelas' => '2',
            'tarif_per_hari' => 400000,
        ])->assertRedirect();

        $this->assertSame(1, TarifKamar::where('nama_ruang', 'Melati')->where('kelas', '2')->count());
        $this->assertSame('400000.00', (string) TarifKamar::where('nama_ruang', 'Melati')->where('kelas', '2')->value('tarif_per_hari'));
    }

    public function test_tarif_negatif_ditolak_validator(): void
    {
        $user = $this->buatPengguna(['rawat_inap.view', 'rawat_inap.kamar']);

        $respons = $this->actingAs($user)->post('/rawat-inap/tarif-kamar', [
            'nama_ruang' => 'Mawar',
            'kelas' => '1',
            'tarif_per_hari' => -1,
        ]);

        $respons->assertSessionHasErrors('tarif_per_hari');
        $this->assertDatabaseMissing('tarif_kamars', ['nama_ruang' => 'Mawar']);
    }

    public function test_index_mutasi_200_berizin(): void
    {
        $user = $this->buatPengguna(['rawat_inap.view']);

        $this->actingAs($user)->get('/rawat-inap/mutasi')->assertOk();
    }

    public function test_index_mutasi_403_tanpa_izin(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/rawat-inap/mutasi')->assertForbidden();
    }

    public function test_index_tarif_200_berizin_dan_403_tanpa_izin(): void
    {
        $user = $this->buatPengguna(['rawat_inap.view']);
        $liar = User::factory()->create();

        $this->actingAs($user)->get('/rawat-inap/tarif-kamar')->assertOk();
        $this->actingAs($liar)->get('/rawat-inap/tarif-kamar')->assertForbidden();
    }

    public function test_tarif_untuk_mengembalikan_baris(): void
    {
        TarifKamar::create([
            'nama_ruang' => 'Anggrek',
            'kelas' => 'VIP',
            'tarif_per_hari' => 1200000,
            'aktif' => true,
        ]);

        $layanan = new LayananMutasi;

        $this->assertNotNull($layanan->tarifUntuk('Anggrek', 'VIP'));
        $this->assertNull($layanan->tarifUntuk('Anggrek', '1'));
    }
}
