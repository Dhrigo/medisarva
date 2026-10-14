<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Exceptions\RawatInapException;
use App\Http\Controllers\Laporan\Bor_Controller;
use App\Http\Controllers\Sirs\Sirs_Controller;
use App\Models\Module\Master\Data\Manajemen\Posker;
use App\Models\Module\SDM\Staff;
use App\Models\Sirs\LaporanSirs;
use App\Models\User;
use App\Services\Sirs\LayananSirs;
use App\Support\PeranIzin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Uji penyusunan + antrean kirim SIRS dan dasbor BOR.
 *
 * Transport Kemenkes asli belum dikonfigurasi sehingga kirim berhenti pada
 * status menunggu; hunian dihitung dari `rawat_inap_tempat_tidurs`.
 */
final class SirsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (PeranIzin::semuaIzin() as $izin) {
            Permission::firstOrCreate(['name' => $izin, 'guard_name' => 'web']);
        }

        if (! Route::has('sirs.index')) {
            Route::middleware('auth')->group(function (): void {
                Route::get('/sirs', [Sirs_Controller::class, 'index'])->name('sirs.index');
                Route::post('/sirs', [Sirs_Controller::class, 'susun'])->name('sirs.store');
                Route::post('/sirs/{laporan}/kirim', [Sirs_Controller::class, 'kirim'])->name('sirs.kirim');
                Route::get('/laporan/bor', [Bor_Controller::class, 'index'])->name('laporan.bor.index');
            });
        }
    }

    /**
     * @param  list<string>  $izin
     */
    private function buatPengguna(string $namaPeran, array $izin): User
    {
        $user = User::factory()->create();

        $posker = Posker::firstOrCreate(['nama' => 'Penguji Sirs '.$namaPeran]);
        $role = Role::firstOrCreate(['name' => $namaPeran, 'guard_name' => 'web']);
        $role->syncPermissions($izin);
        $posker->roles()->sync([$role->id]);

        Staff::firstOrCreate(
            ['users' => $user->id],
            [
                'nama' => $user->name,
                'nik' => 'S'.$user->id.Str::padLeft(10, '0'),
                'npwp' => '-',
                'tgl_masuk' => now()->subYear()->toDateString(),
                'kewarganegaraan' => 'WNI',
                'status_pegawaian' => $posker->id,
            ],
        );

        return $user;
    }

    private function siapkanTidur(int $jumlah, int $terisi): void
    {
        $ruanganId = DB::table('rawat_inap_ruangans')->insertGetId([
            'kode' => 'SR',
            'nama' => 'Ruang Sirs',
            'jenis_ruang' => 'reguler',
            'aktif' => true,
        ]);

        $kamarId = DB::table('rawat_inap_kamars')->insertGetId([
            'rawat_inap_ruangan_id' => $ruanganId,
            'nama_kamar' => '301',
            'kelas' => 2,
        ]);

        $baris = [];

        for ($i = 0; $i < $jumlah; $i++) {
            $baris[] = [
                'rawat_inap_kamar_id' => $kamarId,
                'nama_tempat_tidur' => 'T'.($i + 1),
                'status' => $i < $terisi ? 'terisi' : 'kosong',
            ];
        }

        if ($baris !== []) {
            DB::table('rawat_inap_tempat_tidurs')->insert($baris);
        }
    }

    public function test_susun_rl3_sukses(): void
    {
        $this->siapkanTidur(4, 3);

        $laporan = (new LayananSirs)->susun('RL3', '2026-10', null);

        $this->assertSame('RL3', $laporan->jenis);
        $this->assertSame('2026-10', $laporan->periode);
        $this->assertSame(4, (int) ($laporan->payload['total_bed'] ?? 0));
        $this->assertSame(3, (int) ($laporan->payload['terisi'] ?? 0));
        $this->assertDatabaseHas('laporan_sirs', ['jenis' => 'RL3', 'periode' => '2026-10']);
    }

    public function test_susun_idempoten(): void
    {
        $this->siapkanTidur(2, 1);

        $layanan = new LayananSirs;
        $pertama = $layanan->susun('RL3', '2026-10', null);
        $kedua = $layanan->susun('RL3', '2026-10', null);

        $this->assertSame($pertama->id, $kedua->id);
        $this->assertSame(1, LaporanSirs::query()->where('jenis', 'RL3')->where('periode', '2026-10')->count());
    }

    public function test_susun_jenis_invalid_ditolak(): void
    {
        $this->expectException(RawatInapException::class);

        (new LayananSirs)->susun('RL9', '2026-10', null);
    }

    public function test_susun_periode_invalid_ditolak(): void
    {
        $this->expectException(RawatInapException::class);

        (new LayananSirs)->susun('RL3', '2026-13', null);
    }

    public function test_kirim_tanpa_transport_menjadi_menunggu(): void
    {
        Config::set('services.kemkes.sirs', null);
        $this->siapkanTidur(2, 1);

        $laporan = (new LayananSirs)->susun('RL1', '2026-10', null);

        $hasil = app(LayananSirs::class)->kirim($laporan);

        $this->assertSame('menunggu', $hasil->status);
        $this->assertSame('transport belum dikonfigurasi', $hasil->response);
    }

    public function test_indikator_bor_dihitung_benar(): void
    {
        $this->siapkanTidur(100, 75);

        $indikator = (new LayananSirs)->hitungIndikator('2026-10-14');

        $this->assertSame(100, (int) $indikator->total_bed);
        $this->assertSame(75, (int) $indikator->terisi);
        $this->assertEquals(75.0, (float) $indikator->bor);
    }

    public function test_indikator_tanpa_bed_nol_tanpa_galat(): void
    {
        $indikator = (new LayananSirs)->hitungIndikator('2026-10-14');

        $this->assertEquals(0, (float) $indikator->bor);
        $this->assertEquals(0, (float) $indikator->alos);
        $this->assertEquals(0, (float) $indikator->toi);
        $this->assertEquals(0, (float) $indikator->bto);
    }

    public function test_index_200_berizin(): void
    {
        $user = $this->buatPengguna('Sirs Viewer', ['sirs.view']);

        $this->actingAs($user)
            ->get('/sirs')
            ->assertOk()
            ->assertInertia(fn ($hal) => $hal->component('module/sirs/index'));
    }

    public function test_index_403_tanpa_izin(): void
    {
        $user = $this->buatPengguna('Tanpa Sirs', ['pasien.view']);

        $this->actingAs($user)->get('/sirs')->assertForbidden();
    }

    public function test_bor_index_200_berizin(): void
    {
        $user = $this->buatPengguna('Bor Viewer', ['laporan.view']);

        $this->actingAs($user)
            ->get('/laporan/bor')
            ->assertOk()
            ->assertInertia(fn ($hal) => $hal->component('module/laporan/bor/index'));
    }
}
