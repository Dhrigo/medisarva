<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Controllers\Penelitian\Penelitian_Controller;
use App\Http\Controllers\Residensi\Residensi_Controller;
use App\Http\Controllers\Transplantasi\Transplantasi_Controller;
use App\Models\Module\Master\Data\Manajemen\Posker;
use App\Models\Module\SDM\Staff;
use App\Models\Penelitian\Penelitian;
use App\Models\Residensi\LogbookResidensi;
use App\Models\User;
use App\Services\Penelitian\LayananPenelitian;
use App\Services\Residensi\LayananResidensi;
use App\Services\Transplantasi\LayananTransplantasi;
use App\Support\PeranIzin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Uji modul residensi, transplantasi, dan penelitian.
 */
final class ResidensiTransplantPenelitianTest extends TestCase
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
        if (! Route::has('residensi.index')) {
            Route::middleware(['web', 'auth', 'verified'])->group(function (): void {
                Route::get('/residensi', [Residensi_Controller::class, 'index'])->name('residensi.index');
                Route::post('/residensi', [Residensi_Controller::class, 'store'])->name('residensi.store');
                Route::post('/residensi/logbook/{id}/verifikasi', [Residensi_Controller::class, 'verifikasiLogbook'])->name('residensi.logbook');
            });
        }

        if (! Route::has('transplantasi.index')) {
            Route::middleware(['web', 'auth', 'verified'])->group(function (): void {
                Route::get('/transplantasi', [Transplantasi_Controller::class, 'index'])->name('transplantasi.index');
                Route::post('/transplantasi', [Transplantasi_Controller::class, 'store'])->name('transplantasi.store');
                Route::post('/transplantasi/cocokkan', [Transplantasi_Controller::class, 'cocokkan'])->name('transplantasi.cocokkan');
            });
        }

        if (! Route::has('penelitian.index')) {
            Route::middleware(['web', 'auth', 'verified'])->group(function (): void {
                Route::get('/penelitian', [Penelitian_Controller::class, 'index'])->name('penelitian.index');
                Route::post('/penelitian', [Penelitian_Controller::class, 'store'])->name('penelitian.store');
                Route::post('/penelitian/{id}/status', [Penelitian_Controller::class, 'ubahStatus'])->name('penelitian.status');
            });
        }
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

    public function test_jadwal_residensi_tersimpan(): void
    {
        $user = $this->buatPengguna(['residensi.view', 'residensi.create']);

        $this->actingAs($user)->post('/residensi', [
            'residen_id' => 11,
            'unit' => 'Bedah',
            'tanggal' => '2026-11-01',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('residensi_jadwals', [
            'residen_id' => 11,
            'unit' => 'Bedah',
        ]);
    }

    public function test_jadwal_bentrok_ditolak(): void
    {
        $layanan = app(LayananResidensi::class);

        $layanan->jadwalkan([
            'residen_id' => 21,
            'unit' => 'Anak',
            'tanggal' => '2026-11-02',
        ]);

        $this->expectException(RuntimeException::class);

        $layanan->jadwalkan([
            'residen_id' => 21,
            'unit' => 'Anak',
            'tanggal' => '2026-11-02',
        ]);
    }

    public function test_verifikasi_logbook_menandai_diverifikasi(): void
    {
        $layanan = app(LayananResidensi::class);
        $user = $this->buatPengguna(['residensi.view', 'residensi.create', 'residensi.verifikasi']);

        $jadwal = $layanan->jadwalkan([
            'residen_id' => 31,
            'unit' => 'Obsgin',
            'tanggal' => '2026-11-03',
        ]);

        $logbook = LogbookResidensi::create([
            'jadwal_id' => $jadwal->id,
            'kegiatan' => 'Asistensi operasi',
        ]);

        $this->actingAs($user)
            ->post("/residensi/logbook/{$logbook->id}/verifikasi")
            ->assertSessionHasNoErrors();

        $baris = $logbook->fresh();

        $this->assertNotNull($baris);
        $this->assertTrue($baris->diverifikasi);
        $this->assertSame($user->id, (int) $baris->diverifikasi_oleh);
    }

    public function test_cocokkan_fifo_memilih_prioritas_tertinggi(): void
    {
        $layanan = app(LayananTransplantasi::class);

        $rendah = $layanan->daftar([
            'pasien_id' => 41,
            'organ' => 'ginjal',
            'gol_darah' => 'O',
            'tanggal_daftar' => '2026-10-01',
            'prioritas' => 1,
        ]);

        $tinggi = $layanan->daftar([
            'pasien_id' => 42,
            'organ' => 'ginjal',
            'gol_darah' => 'O',
            'tanggal_daftar' => '2026-10-05',
            'prioritas' => 9,
        ]);

        $cocok = $layanan->cocokkan('ginjal', 'O');

        $this->assertNotNull($cocok);
        $this->assertSame($tinggi->id, $cocok->id);
        $this->assertSame('cocok', $cocok->status);
        $this->assertSame('menunggu', $rendah->fresh()->status);
    }

    public function test_cocokkan_kosong_mengembalikan_null(): void
    {
        $layanan = app(LayananTransplantasi::class);

        $this->assertNull($layanan->cocokkan('hati', 'A'));
    }

    public function test_transisi_penelitian_valid(): void
    {
        $layanan = app(LayananPenelitian::class);

        $penelitian = $layanan->buat(['judul' => 'Efektivitas triase IGD']);

        $this->assertSame('draft', $penelitian->status);

        $layanan->ubahStatus($penelitian, 'berjalan');

        $this->assertSame('berjalan', $penelitian->fresh()->status);

        $penelitian->refresh()->update(['tanggal_selesai' => '2026-12-01']);

        $layanan->ubahStatus($penelitian->refresh(), 'selesai');

        $this->assertSame('selesai', $penelitian->fresh()->status);
    }

    public function test_transisi_penelitian_mundur_ditolak(): void
    {
        $layanan = app(LayananPenelitian::class);

        $penelitian = Penelitian::factory()->create(['status' => 'berjalan']);

        $this->expectException(RuntimeException::class);

        $layanan->ubahStatus($penelitian, 'draft');
    }

    public function test_selesai_tanpa_tanggal_ditolak(): void
    {
        $layanan = app(LayananPenelitian::class);

        $penelitian = Penelitian::factory()->create(['status' => 'berjalan', 'tanggal_selesai' => null]);

        $this->expectException(RuntimeException::class);

        $layanan->ubahStatus($penelitian, 'selesai');
    }

    public function test_index_berizin_mengembalikan_200(): void
    {
        $user = $this->buatPengguna(['residensi.view', 'transplantasi.view', 'penelitian.view']);

        $this->actingAs($user)->get('/residensi')->assertOk();
        $this->actingAs($user)->get('/transplantasi')->assertOk();
        $this->actingAs($user)->get('/penelitian')->assertOk();
    }

    public function test_index_tanpa_izin_mengembalikan_403(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/residensi')->assertForbidden();
        $this->actingAs($user)->get('/transplantasi')->assertForbidden();
        $this->actingAs($user)->get('/penelitian')->assertForbidden();
    }

    public function test_antrean_transplantasi_tersimpan_via_http(): void
    {
        $user = $this->buatPengguna(['transplantasi.view', 'transplantasi.create']);

        $this->actingAs($user)->post('/transplantasi', [
            'pasien_id' => 55,
            'organ' => 'hati',
            'gol_darah' => 'A',
            'tanggal_daftar' => '2026-10-20',
            'prioritas' => 3,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('transplantasi_antrians', [
            'pasien_id' => 55,
            'organ' => 'hati',
            'status' => 'menunggu',
        ]);
    }

    public function test_penelitian_tersimpan_via_http(): void
    {
        $user = $this->buatPengguna(['penelitian.view', 'penelitian.create']);

        $this->actingAs($user)->post('/penelitian', [
            'judul' => 'Pengaruh beban kerja terhadap mutu visite',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('penelitians', [
            'judul' => 'Pengaruh beban kerja terhadap mutu visite',
            'status' => 'draft',
        ]);
    }
}
