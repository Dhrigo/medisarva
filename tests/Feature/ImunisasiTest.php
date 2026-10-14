<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Controllers\Prog\Imunisasi_Controller;
use App\Models\Module\Master\Data\Manajemen\Posker;
use App\Models\Module\SDM\Staff;
use App\Models\Prog\ImunisasiRiwayat;
use App\Models\User;
use App\Services\Prog\LayananImunisasi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Uji modul imunisasi: jadwal IDAI, riwayat SIMGOS, penolakan duplikat,
 * status anak, dan otorisasi halaman.
 *
 * Rute /prog/imunisasi didaftarkan saat runtime di sini saja
 * (routes/web.php tidak disentuh): GET /prog/imunisasi,
 * POST /prog/imunisasi, POST /prog/imunisasi/jadwal.
 */
final class ImunisasiTest extends TestCase
{
    use RefreshDatabase;

    private LayananImunisasi $layanan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->layanan = new LayananImunisasi;

        foreach (['imunisasi.view', 'imunisasi.create', 'imunisasi.jadwal'] as $izin) {
            Permission::firstOrCreate(['name' => $izin, 'guard_name' => 'web']);
        }

        if (! Route::has('prog.imunisasi.index')) {
            Route::middleware(['web', 'auth'])->group(function (): void {
                Route::get('/prog/imunisasi', [Imunisasi_Controller::class, 'index'])->name('prog.imunisasi.index');
                Route::post('/prog/imunisasi', [Imunisasi_Controller::class, 'store'])->name('prog.imunisasi.store');
                Route::post('/prog/imunisasi/jadwal', [Imunisasi_Controller::class, 'jadwalStore'])->name('prog.imunisasi.jadwal');
            });
        }
    }

    /**
     * @param  list<string>  $izin
     */
    private function buatPengguna(array $izin): User
    {
        $user = User::factory()->create();

        $peran = Role::create(['name' => 'ImunisasiUji'.Str::random(6), 'guard_name' => 'web']);

        foreach ($izin as $namaIzin) {
            $peran->givePermissionTo(Permission::firstOrCreate(['name' => $namaIzin, 'guard_name' => 'web']));
        }

        $posker = Posker::create(['nama' => 'Posker-'.Str::random(6)]);
        $posker->roles()->attach($peran->id);

        Staff::create([
            'users' => $user->id,
            'nama' => $user->name,
            'nik' => Str::random(16),
            'npwp' => '-',
            'tgl_masuk' => now()->subYear()->toDateString(),
            'kewarganegaraan' => 'WNI',
            'status_pegawaian' => $posker->id,
        ]);

        return $user->fresh();
    }

    public function test_jadwal_dibuat(): void
    {
        $jadwal = $this->layanan->tambahJadwal([
            'vaksin' => 'HepB',
            'dosis_ke' => 1,
            'usia_bulan_min' => 2,
            'combo_grup' => null,
            'keterangan' => 'Jadwal IDAI 2024',
        ]);

        $this->assertDatabaseHas('imunisasi_jadwals', [
            'id' => $jadwal->id,
            'vaksin' => 'HepB',
            'dosis_ke' => 1,
        ]);
    }

    public function test_riwayat_tersimpan(): void
    {
        $jadwal = $this->layanan->tambahJadwal([
            'vaksin' => 'Polio',
            'dosis_ke' => 1,
            'usia_bulan_min' => 2,
        ]);

        $riwayat = $this->layanan->catatRiwayat([
            'pasien_id' => 101,
            'jadwal_id' => $jadwal->id,
            'vaksin' => 'Polio',
            'dosis_ke' => 1,
            'tanggal' => '2026-04-10',
            'usia_bulan' => 2,
            'merk' => 'Biofarma',
            'no_batch' => 'BATCH-0001',
            'tempat' => 'Puskesmas',
            'petugas' => 'Bidan Sari',
            'reaksi' => 'Tidak ada reaksi.',
        ]);

        $this->assertDatabaseHas('imunisasi_riwayats', [
            'id' => $riwayat->id,
            'pasien_id' => 101,
            'vaksin' => 'Polio',
            'no_batch' => 'BATCH-0001',
        ]);
    }

    public function test_dosis_duplikat_ditolak(): void
    {
        $this->layanan->catatRiwayat([
            'pasien_id' => 202,
            'vaksin' => 'BCG',
            'dosis_ke' => 1,
            'tanggal' => '2026-02-01',
        ]);

        $this->expectException(RuntimeException::class);

        $this->layanan->catatRiwayat([
            'pasien_id' => 202,
            'vaksin' => 'BCG',
            'dosis_ke' => 1,
            'tanggal' => '2026-02-02',
        ]);
    }

    public function test_status_sudah_benar(): void
    {
        $this->layanan->tambahJadwal([
            'vaksin' => 'HepB',
            'dosis_ke' => 1,
            'usia_bulan_min' => 2,
        ]);

        $this->layanan->catatRiwayat([
            'pasien_id' => 301,
            'vaksin' => 'HepB',
            'dosis_ke' => 1,
            'tanggal' => '2026-03-01',
        ]);

        $status = $this->layanan->statusAnak(301, '2026-01-01', '2026-08-01');

        $this->assertSame('sudah', $status[0]['status']);
        $this->assertSame('HepB', $status[0]['vaksin']);
        $this->assertSame(1, $status[0]['dosis_ke']);
    }

    public function test_status_belum_benar(): void
    {
        $this->layanan->tambahJadwal([
            'vaksin' => 'Polio',
            'dosis_ke' => 1,
            'usia_bulan_min' => 4,
        ]);

        $status = $this->layanan->statusAnak(302, '2026-01-01', '2026-02-01');

        $this->assertSame('belum', $status[0]['status']);
    }

    public function test_status_terlambat_benar(): void
    {
        $this->layanan->tambahJadwal([
            'vaksin' => 'DTP',
            'dosis_ke' => 1,
            'usia_bulan_min' => 2,
        ]);

        $status = $this->layanan->statusAnak(303, '2026-01-01', '2026-12-01');

        $this->assertSame('terlambat', $status[0]['status']);
    }

    public function test_index_200_berizin(): void
    {
        $user = $this->buatPengguna(['imunisasi.view']);

        $this->actingAs($user)
            ->get('/prog/imunisasi')
            ->assertOk();
    }

    public function test_index_403_tanpa_izin(): void
    {
        $user = $this->buatPengguna([]);

        $this->actingAs($user)
            ->get('/prog/imunisasi')
            ->assertForbidden();
    }

    public function test_store_menolak_duplikat_lewat_http(): void
    {
        $user = $this->buatPengguna(['imunisasi.view', 'imunisasi.create']);

        $payload = [
            'pasien_id' => 404,
            'vaksin' => 'MR',
            'dosis_ke' => 1,
            'tanggal' => '2026-09-10',
            'no_batch' => 'BATCH-MR1',
            'reaksi' => 'Demam ringan.',
        ];

        $this->actingAs($user)->post('/prog/imunisasi', $payload)->assertRedirect();

        $this->actingAs($user)->post('/prog/imunisasi', $payload)->assertSessionHas('error');

        $this->assertSame(1, ImunisasiRiwayat::where('pasien_id', 404)->count());
    }
}
