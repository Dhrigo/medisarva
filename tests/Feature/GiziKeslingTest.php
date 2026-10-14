<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Controllers\Prog\Gizi_Controller;
use App\Http\Controllers\Prog\Kesling_Controller;
use App\Models\Module\Master\Data\Manajemen\Posker;
use App\Models\Module\SDM\Staff;
use App\Models\Prog\GiziAcuan;
use App\Models\User;
use App\Services\Prog\LayananGiziKesling;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Uji gizi masyarakat (acuan median + penimbangan balita berstatus
 * hitung server) dan pencatatan pemeriksaan kesling.
 *
 * Rute produksi belum ada sehingga rute yang SAMA PERSIS
 * (path + nama + controller + method) didaftarkan di sini saja.
 */
final class GiziKeslingTest extends TestCase
{
    use RefreshDatabase;

    private LayananGiziKesling $layanan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->layanan = new LayananGiziKesling;

        foreach (['gizi.view', 'gizi.create', 'gizi.timbang', 'kesling.view', 'kesling.create'] as $izin) {
            Permission::firstOrCreate(['name' => $izin, 'guard_name' => 'web']);
        }

        if (! Route::has('prog.gizi.index')) {
            Route::middleware(['web', 'auth'])->group(function (): void {
                Route::get('/prog/gizi', [Gizi_Controller::class, 'index'])->name('prog.gizi.index');
                Route::post('/prog/gizi', [Gizi_Controller::class, 'store'])->name('prog.gizi.store');
                Route::post('/prog/gizi/acuan', [Gizi_Controller::class, 'acuanStore'])->name('prog.gizi.acuan');
            });
        }

        if (! Route::has('prog.kesling.index')) {
            Route::middleware(['web', 'auth'])->group(function (): void {
                Route::get('/prog/kesling', [Kesling_Controller::class, 'index'])->name('prog.kesling.index');
                Route::post('/prog/kesling', [Kesling_Controller::class, 'store'])->name('prog.kesling.store');
            });
        }
    }

    /**
     * @param  list<string>  $izin
     */
    private function buatPengguna(array $izin): User
    {
        $user = User::factory()->create();

        $role = Role::create(['name' => 'GiziKesling-'.uniqid(), 'guard_name' => 'web']);
        $role->syncPermissions($izin);

        $posker = Posker::create(['nama' => 'posker-gizikesling-'.uniqid()]);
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

    private function acuanDuaBelas(): GiziAcuan
    {
        return $this->layanan->kelolaAcuan([
            'bulan' => 12,
            'bb_median_l' => 10,
            'bb_median_p' => 9.5,
            'tb_median_l' => 75,
            'tb_median_p' => 74,
        ]);
    }

    /**
     * @param  array<string, mixed>  $lebih
     * @return array<string, mixed>
     */
    private function dataTimbang(array $lebih = []): array
    {
        return array_merge([
            'pasien_id' => 101,
            'tanggal' => '2026-10-14',
            'umur_bulan' => 12,
            'jk' => 'L',
            'bb' => 9.5,
            'tb' => 72,
            'petugas' => 'Bidan Uji',
        ], $lebih);
    }

    public function test_acuan_disimpan_dan_diperbarui_per_bulan(): void
    {
        $this->layanan->kelolaAcuan([
            'bulan' => 12,
            'bb_median_l' => 10,
            'bb_median_p' => 9.5,
            'tb_median_l' => 75,
            'tb_median_p' => 74,
        ]);

        $this->layanan->kelolaAcuan([
            'bulan' => 12,
            'bb_median_l' => 10.5,
            'bb_median_p' => 9.5,
            'tb_median_l' => 75,
            'tb_median_p' => 74,
        ]);

        $this->assertSame(1, GiziAcuan::where('bulan', 12)->count());
        $this->assertDatabaseHas('gizi_acuans', ['bulan' => 12, 'bb_median_l' => 10.5]);
    }

    public function test_timbang_bb_normal_sesuai_rasio(): void
    {
        $this->acuanDuaBelas();

        // 9.5 / 10 = 0.95 dan 72 / 75 = 0.96: keduanya normal.
        $timbang = $this->layanan->timbang($this->dataTimbang());

        $this->assertSame('normal', $timbang->status_bb_u);
        $this->assertSame('normal', $timbang->status_tb_u);
        $this->assertSame('normal', $timbang->status_bb_tb);
        $this->assertDatabaseHas('gizi_penimbangans', [
            'pasien_id' => 101,
            'status_bb_u' => 'normal',
        ]);
    }

    public function test_timbang_bb_kurang_sesuai_rasio(): void
    {
        $this->acuanDuaBelas();

        // 8.5 / 10 = 0.85: kurang; 72 / 75 = 0.96: normal.
        $timbang = $this->layanan->timbang($this->dataTimbang(['bb' => 8.5]));

        $this->assertSame('kurang', $timbang->status_bb_u);
        $this->assertSame('normal', $timbang->status_tb_u);
        $this->assertSame('kurang', $timbang->status_bb_tb);
    }

    public function test_timbang_bb_buruk_sesuai_rasio(): void
    {
        $this->acuanDuaBelas();

        // 7 / 10 = 0.7 dan 55 / 75 = 0.73: keduanya buruk.
        $timbang = $this->layanan->timbang($this->dataTimbang(['bb' => 7, 'tb' => 55]));

        $this->assertSame('buruk', $timbang->status_bb_u);
        $this->assertSame('buruk', $timbang->status_tb_u);
        $this->assertSame('buruk', $timbang->status_bb_tb);
    }

    public function test_timbang_memakai_acuan_bulan_terdekat_bila_pas_kosong(): void
    {
        $this->layanan->kelolaAcuan([
            'bulan' => 6,
            'bb_median_l' => 8,
            'bb_median_p' => 7.5,
            'tb_median_l' => 68,
            'tb_median_p' => 67,
        ]);
        $this->layanan->kelolaAcuan([
            'bulan' => 24,
            'bb_median_l' => 12,
            'bb_median_p' => 11.5,
            'tb_median_l' => 86,
            'tb_median_p' => 85,
        ]);

        // Umur 10 lebih dekat ke bulan 6 (|10-6|=4) daripada 24 (|10-24|=14);
        // 7.6 / 8 = 0.95 normal, sedangkan terhadap bulan 24 jadi 0.63 (buruk).
        $timbang = $this->layanan->timbang($this->dataTimbang([
            'umur_bulan' => 10,
            'bb' => 7.6,
            'tb' => 65,
        ]));

        $this->assertSame('normal', $timbang->status_bb_u);
    }

    public function test_kesling_tersimpan_melalui_http(): void
    {
        $user = $this->buatPengguna(['kesling.view', 'kesling.create']);

        $this->actingAs($user)
            ->post('/prog/kesling', [
                'jenis' => 'air',
                'lokasi' => 'Sumur RT 03',
                'tanggal' => '2026-10-14',
                'hasil' => 'cukup',
                'tindak_lanjut' => 'Klorinasi ulang pekan depan.',
                'petugas' => 'Sanitarian Uji',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('kesling_pemeriksaans', [
            'jenis' => 'air',
            'lokasi' => 'Sumur RT 03',
            'hasil' => 'cukup',
        ]);
    }

    public function test_timbang_melalui_http_mengisi_status(): void
    {
        $this->acuanDuaBelas();
        $user = $this->buatPengguna(['gizi.view', 'gizi.timbang']);

        $this->actingAs($user)
            ->post('/prog/gizi', $this->dataTimbang(['bb' => 8.5]))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('gizi_penimbangans', [
            'pasien_id' => 101,
            'status_bb_u' => 'kurang',
            'status_tb_u' => 'normal',
        ]);
    }

    public function test_index_gizi_200_berizin_dan_403_tanpa_izin(): void
    {
        $berizin = $this->buatPengguna(['gizi.view']);
        $liar = $this->buatPengguna([]);

        $this->actingAs($berizin)->get('/prog/gizi')->assertOk();
        $this->actingAs($liar)->get('/prog/gizi')->assertForbidden();
    }

    public function test_index_kesling_200_berizin_dan_403_tanpa_izin(): void
    {
        $berizin = $this->buatPengguna(['kesling.view']);
        $liar = $this->buatPengguna([]);

        $this->actingAs($berizin)->get('/prog/kesling')->assertOk();
        $this->actingAs($liar)->get('/prog/kesling')->assertForbidden();
    }
}
