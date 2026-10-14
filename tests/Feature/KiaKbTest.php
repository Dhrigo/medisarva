<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Controllers\Prog\Kb_Controller;
use App\Http\Controllers\Prog\Kia_Controller;
use App\Models\Module\Master\Data\Manajemen\Posker;
use App\Models\Module\SDM\Staff;
use App\Models\Prog\KbPeserta;
use App\Models\User;
use App\Services\Prog\LayananKiaKb;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Uji modul KIA + KB puskesmas: pendaftaran ibu, kunjungan ANC,
 * penolakan kunjungan pada register selesai, pendaftaran KB,
 * penolakan kontrol mundur, dan otorisasi halaman.
 *
 * Rute produksi belum ada sehingga rute yang SAMA PERSIS
 * (path + nama + controller + method) didaftarkan di sini saja.
 */
final class KiaKbTest extends TestCase
{
    use RefreshDatabase;

    private LayananKiaKb $layanan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->layanan = new LayananKiaKb;

        foreach (['kia.view', 'kia.create', 'kia.update', 'kb.view', 'kb.create', 'kb.update'] as $izin) {
            Permission::firstOrCreate(['name' => $izin, 'guard_name' => 'web']);
        }

        if (! Route::has('prog.kia.index')) {
            Route::middleware(['web', 'auth'])->group(function (): void {
                Route::get('/prog/kia', [Kia_Controller::class, 'index'])->name('prog.kia.index');
                Route::post('/prog/kia', [Kia_Controller::class, 'ibuStore'])->name('prog.kia.store');
                Route::post('/prog/kia/{kia}/kunjungan', [Kia_Controller::class, 'kunjunganStore'])->name('prog.kia.kunjungan');
            });
        }

        if (! Route::has('prog.kb.index')) {
            Route::middleware(['web', 'auth'])->group(function (): void {
                Route::get('/prog/kb', [Kb_Controller::class, 'index'])->name('prog.kb.index');
                Route::post('/prog/kb', [Kb_Controller::class, 'store'])->name('prog.kb.store');
                Route::post('/prog/kb/{kb}/kontrol', [Kb_Controller::class, 'kontrol'])->name('prog.kb.kontrol');
            });
        }
    }

    /**
     * @param  list<string>  $izin
     */
    private function buatPengguna(array $izin): User
    {
        $user = User::factory()->create();

        $role = Role::create(['name' => 'KiaKb-'.uniqid(), 'guard_name' => 'web']);
        $role->syncPermissions($izin);

        $posker = Posker::create(['nama' => 'posker-kiakb-'.uniqid()]);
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

    public function test_ibu_hamil_didaftarkan(): void
    {
        $register = $this->layanan->daftarIbu([
            'pasien_id' => 101,
            'nama_ibu' => 'Ny. Siti Aminah',
            'hpht' => '2026-03-10',
            'hpl' => '2026-12-15',
        ]);

        $this->assertDatabaseHas('kia_registers', [
            'id' => $register->id,
            'nama_ibu' => 'Ny. Siti Aminah',
            'status' => 'hamil',
            'risiko' => 'rendah',
        ]);
    }

    public function test_kunjungan_anc_tersimpan(): void
    {
        $register = $this->layanan->daftarIbu([
            'pasien_id' => 102,
            'nama_ibu' => 'Ny. Dewi Lestari',
        ]);

        $kunjungan = $this->layanan->catatKunjungan($register, [
            'tanggal' => '2026-10-14',
            'jenis' => 'ANC',
            'bb' => 58.5,
            'tb' => 155.0,
            'tensi' => '110/70',
            'djj' => 140,
        ]);

        $this->assertDatabaseHas('kia_kunjungans', [
            'id' => $kunjungan->id,
            'register_id' => $register->id,
            'jenis' => 'ANC',
        ]);
        $this->assertSame(1, $register->kunjungans()->count());
    }

    public function test_kunjungan_register_selesai_ditolak(): void
    {
        $register = $this->layanan->daftarIbu([
            'pasien_id' => 103,
            'nama_ibu' => 'Ny. Rina Wulandari',
            'status' => 'selesai',
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('selesai');

        $this->layanan->catatKunjungan($register, [
            'tanggal' => '2026-10-14',
            'jenis' => 'PNC',
        ]);
    }

    public function test_peserta_kb_didaftarkan(): void
    {
        $peserta = $this->layanan->daftarKb([
            'pasien_id' => 201,
            'metode' => 'suntik',
            'tanggal_pasang' => '2026-10-01',
        ]);

        $this->assertDatabaseHas('kb_pesertas', [
            'id' => $peserta->id,
            'metode' => 'suntik',
            'status' => 'aktif',
        ]);
    }

    public function test_kontrol_mundur_ditolak(): void
    {
        $peserta = $this->layanan->daftarKb([
            'pasien_id' => 202,
            'metode' => 'IUD',
            'tanggal_pasang' => '2026-10-10',
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('setelah tanggal pasang');

        $this->layanan->kontrolUlang($peserta, '2026-10-05');
    }

    public function test_kontrol_maju_tersimpan_melalui_http(): void
    {
        $user = $this->buatPengguna(['kb.view', 'kb.create']);

        $this->actingAs($user)->post('/prog/kb', [
            'pasien_id' => 203,
            'metode' => 'implant',
            'tanggal_pasang' => '2026-10-01',
        ])->assertSessionHasNoErrors();

        $id = KbPeserta::where('pasien_id', 203)->value('id');
        $this->assertNotNull($id);

        $this->actingAs($user)->post("/prog/kb/{$id}/kontrol", [
            'tanggal' => '2026-11-01',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('kb_pesertas', [
            'id' => $id,
            'kontrol_berikutnya' => '2026-11-01',
        ]);
    }

    public function test_ibu_tersimpan_melalui_http(): void
    {
        $user = $this->buatPengguna(['kia.view', 'kia.create']);

        $this->actingAs($user)->post('/prog/kia', [
            'pasien_id' => 104,
            'nama_ibu' => 'Ny. Maya Putri',
            'hpht' => '2026-04-01',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('kia_registers', [
            'nama_ibu' => 'Ny. Maya Putri',
        ]);
    }

    public function test_index_kia_berizin_mengembalikan_200(): void
    {
        $this->actingAs($this->buatPengguna(['kia.view']))
            ->get('/prog/kia')
            ->assertOk();
    }

    public function test_index_kb_berizin_mengembalikan_200(): void
    {
        $this->actingAs($this->buatPengguna(['kb.view']))
            ->get('/prog/kb')
            ->assertOk();
    }

    public function test_index_tanpa_izin_mengembalikan_403(): void
    {
        $liar = $this->buatPengguna([]);

        $this->actingAs($liar)->get('/prog/kia')->assertForbidden();
        $this->actingAs($liar)->get('/prog/kb')->assertForbidden();
    }
}
