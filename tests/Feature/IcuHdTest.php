<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Controllers\Hd\Hd_Controller;
use App\Http\Controllers\Icu\Icu_Controller;
use App\Models\Hd\HdJadwal;
use App\Models\Module\Master\Data\Manajemen\Posker;
use App\Models\Module\SDM\Staff;
use App\Models\Operasional\LayananKhusus;
use App\Models\User;
use App\Services\Icu\LayananIcuHd;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Uji penilaian ICU (kategori otomatis + aturan ventilator) dan jadwal HD
 * (tolak double-booking, transisi terjadwal -> selesai/batal).
 */
final class IcuHdTest extends TestCase
{
    use RefreshDatabase;

    private LayananIcuHd $layanan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->layanan = new LayananIcuHd;

        if (! Route::has('icu.index')) {
            Route::middleware(['web', 'auth'])->group(function (): void {
                Route::get('/icu', [Icu_Controller::class, 'index'])->name('icu.index');
                Route::post('/icu', [Icu_Controller::class, 'store'])->name('icu.store');
            });
        }

        if (! Route::has('hd.index')) {
            Route::middleware(['web', 'auth'])->group(function (): void {
                Route::get('/hd', [Hd_Controller::class, 'index'])->name('hd.index');
                Route::post('/hd', [Hd_Controller::class, 'store'])->name('hd.store');
                Route::post('/hd/{hd}/selesai', [Hd_Controller::class, 'selesai'])->name('hd.selesai');
                Route::post('/hd/{hd}/batal', [Hd_Controller::class, 'batal'])->name('hd.batal');
            });
        }
    }

    /**
     * @param  list<string>  $izin
     */
    private function buatPengguna(array $izin): User
    {
        $user = User::factory()->create();

        $peran = Role::create(['name' => 'IcuHdUji'.Str::random(6), 'guard_name' => 'web']);

        foreach ($izin as $namaIzin) {
            $peran->givePermissionTo(Permission::firstOrCreate(['name' => $namaIzin, 'guard_name' => 'web']));
        }

        $posker = Posker::create(['nama' => 'Posker-'.Str::random(6)]);
        $posker->roles()->attach($peran->id);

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

    public function test_penilaian_tersimpan_dengan_kategori_benar(): void
    {
        $ruang = LayananKhusus::factory()->create(['jenis' => 'ICU']);

        $ringan = $this->layanan->nilaiIcu([
            'layanan_id' => $ruang->id,
            'pasien_id' => 101,
            'tanggal' => '2026-10-14',
            'ventilator' => false,
            'skor' => 20,
        ]);

        $sedang = $this->layanan->nilaiIcu([
            'layanan_id' => null,
            'pasien_id' => 102,
            'tanggal' => '2026-10-14',
            'ventilator' => false,
            'skor' => 70,
        ]);

        $berat = $this->layanan->nilaiIcu([
            'layanan_id' => $ruang->id,
            'pasien_id' => 103,
            'tanggal' => '2026-10-14',
            'ventilator' => true,
            'skor' => 85,
        ]);

        $this->assertSame('ringan', $ringan->kategori);
        $this->assertSame('sedang', $sedang->kategori);
        $this->assertSame('berat', $berat->kategori);

        $this->assertDatabaseHas('icu_penilaians', [
            'pasien_id' => 101,
            'skor' => 20,
            'kategori' => 'ringan',
        ]);
    }

    public function test_ventilator_skor_rendah_ditolak(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Inkonsisten klinis');

        $this->layanan->nilaiIcu([
            'layanan_id' => null,
            'pasien_id' => 104,
            'tanggal' => '2026-10-14',
            'ventilator' => true,
            'skor' => 25,
        ]);
    }

    public function test_hd_double_booking_ditolak(): void
    {
        $this->layanan->jadwalkanHd([
            'pasien_id' => 201,
            'layanan_id' => null,
            'tanggal' => '2026-10-15',
            'sesi' => 2,
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('ganda');

        $this->layanan->jadwalkanHd([
            'pasien_id' => 201,
            'layanan_id' => null,
            'tanggal' => '2026-10-15',
            'sesi' => 2,
        ]);
    }

    public function test_hd_selesaikan_hanya_dari_terjadwal(): void
    {
        $jadwal = $this->layanan->jadwalkanHd([
            'pasien_id' => 202,
            'tanggal' => '2026-10-16',
            'sesi' => 1,
        ]);

        $this->layanan->selesaikanHd($jadwal);

        $this->assertSame('selesai', $jadwal->fresh()->status);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('terjadwal');

        $this->layanan->selesaikanHd($jadwal->fresh());
    }

    public function test_hd_batal_hanya_dari_terjadwal(): void
    {
        $jadwal = $this->layanan->jadwalkanHd([
            'pasien_id' => 203,
            'tanggal' => '2026-10-17',
            'sesi' => 3,
        ]);

        $this->layanan->batalkanHd($jadwal);

        $this->assertSame('batal', $jadwal->fresh()->status);

        $this->expectException(RuntimeException::class);

        $this->layanan->batalkanHd($jadwal->fresh());
    }

    public function test_store_icu_http_menyimpan_kategori(): void
    {
        $user = $this->buatPengguna(['layanan_khusus.view', 'layanan_khusus.kelola']);
        $ruang = LayananKhusus::factory()->create(['jenis' => 'ICU']);

        $this->actingAs($user)
            ->post('/icu', [
                'layanan_id' => $ruang->id,
                'pasien_id' => 301,
                'tanggal' => '2026-10-14',
                'ventilator' => false,
                'skor' => 80,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('icu_penilaians', [
            'pasien_id' => 301,
            'skor' => 80,
            'kategori' => 'berat',
        ]);
    }

    public function test_store_hd_http_menolak_ganda(): void
    {
        $user = $this->buatPengguna(['layanan_khusus.view', 'layanan_khusus.kelola']);

        $payload = [
            'pasien_id' => 302,
            'tanggal' => '2026-10-18',
            'sesi' => 1,
        ];

        $this->actingAs($user)->post('/hd', $payload)->assertRedirect()->assertSessionHas('success');

        $this->actingAs($user)->post('/hd', $payload)->assertRedirect()->assertSessionHas('error');

        $this->assertSame(1, HdJadwal::where('pasien_id', 302)->count());
    }

    public function test_hd_selesai_batal_http(): void
    {
        $user = $this->buatPengguna(['layanan_khusus.view', 'layanan_khusus.kelola']);

        $jadwal = HdJadwal::create([
            'pasien_id' => 303,
            'tanggal' => '2026-10-19',
            'sesi' => 2,
            'status' => 'terjadwal',
        ]);

        $this->actingAs($user)
            ->post("/hd/{$jadwal->id}/selesai")
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('selesai', $jadwal->fresh()->status);

        $jadwalDua = HdJadwal::create([
            'pasien_id' => 304,
            'tanggal' => '2026-10-19',
            'sesi' => 1,
            'status' => 'terjadwal',
        ]);

        $this->actingAs($user)
            ->post("/hd/{$jadwalDua->id}/batal")
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('batal', $jadwalDua->fresh()->status);
    }

    public function test_index_200_berizin(): void
    {
        $user = $this->buatPengguna(['layanan_khusus.view']);

        $this->actingAs($user)->get('/icu')->assertOk();
        $this->actingAs($user)->get('/hd')->assertOk();
    }

    public function test_index_403_tanpa_izin(): void
    {
        $user = $this->buatPengguna([]);

        $this->actingAs($user)->get('/icu')->assertForbidden();
        $this->actingAs($user)->get('/hd')->assertForbidden();
    }
}
