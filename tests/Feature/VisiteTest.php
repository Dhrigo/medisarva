<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Controllers\Visite\Visite_Controller;
use App\Models\Module\Master\Data\Manajemen\Posker;
use App\Models\Module\Pasien\Pasien;
use App\Models\Module\SDM\Dokter;
use App\Models\Module\SDM\Staff;
use App\Models\User;
use App\Models\Visite\Visite;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Uji modul visite dokter.
 */
final class VisiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->daftarkanRute();
    }

    private function daftarkanRute(): void
    {
        if (Route::has('visite.index')) {
            return;
        }

        Route::middleware(['web', 'auth'])->group(function (): void {
            Route::get('/visite', [Visite_Controller::class, 'index'])->name('visite.index');
            Route::post('/visite', [Visite_Controller::class, 'store'])->name('visite.store');
            Route::post('/visite/{id}/selesai', [Visite_Controller::class, 'selesai'])->name('visite.selesai');
            Route::post('/visite/{id}/batal', [Visite_Controller::class, 'batal'])->name('visite.batal');
        });
    }

    private function buatPengguna(array $izin): User
    {
        $user = User::factory()->create();

        $peran = Role::create(['name' => 'VisiteUji'.Str::random(6), 'guard_name' => 'web']);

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

    private function buatDokter(): Dokter
    {
        return Dokter::create([
            'nama' => 'dr. Uji Visite',
            'nik' => Str::random(16),
            'poli' => 'Umum',
            'npwp' => '-',
            'tgl_masuk' => now()->subYear()->toDateString(),
            'kewarganegaraan' => 'WNI',
        ]);
    }

    private function buatPasien(): Pasien
    {
        return Pasien::create([
            'uuid' => (string) Str::uuid(),
            'no_rm' => 'RM-'.Str::upper(Str::random(8)),
            'nama' => 'Pasien Visite',
            'kewarganegaraan' => 'WNI',
        ]);
    }

    public function test_catat_sukses(): void
    {
        $user = $this->buatPengguna(['visite.view', 'visite.catat']);
        $dokter = $this->buatDokter();
        $pasien = $this->buatPasien();

        $this->actingAs($user)
            ->post('/visite', [
                'pendaftaran_id' => 7,
                'pasien_id' => $pasien->id,
                'dokter_id' => $dokter->id,
                'tanggal' => '2026-10-15',
                'jam' => '09:30',
                'catatan' => 'Kontrol pasca rawat.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('visites', [
            'dokter_id' => $dokter->id,
            'pendaftaran_id' => 7,
            'status' => 'terjadwal',
        ]);
    }

    public function test_duplikat_dokter_tanggal_pendaftaran_ditolak(): void
    {
        $user = $this->buatPengguna(['visite.view', 'visite.catat']);
        $dokter = $this->buatDokter();

        Visite::create([
            'pendaftaran_id' => 9,
            'pasien_id' => null,
            'dokter_id' => $dokter->id,
            'tanggal' => '2026-10-16',
            'status' => 'terjadwal',
        ]);

        $this->actingAs($user)
            ->post('/visite', [
                'dokter_id' => $dokter->id,
                'pendaftaran_id' => 9,
                'tanggal' => '2026-10-16',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(1, Visite::where('dokter_id', $dokter->id)->count());
    }

    public function test_selesaikan_hanya_dari_terjadwal(): void
    {
        $user = $this->buatPengguna(['visite.view', 'visite.catat']);
        $dokter = $this->buatDokter();

        $terjadwal = Visite::create([
            'dokter_id' => $dokter->id,
            'tanggal' => '2026-10-17',
            'status' => 'terjadwal',
        ]);

        $this->actingAs($user)
            ->post("/visite/{$terjadwal->id}/selesai")
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('selesai', $terjadwal->fresh()->status);

        $this->actingAs($user)
            ->post("/visite/{$terjadwal->id}/selesai")
            ->assertRedirect()
            ->assertSessionHas('error');
    }

    public function test_batalkan(): void
    {
        $user = $this->buatPengguna(['visite.view', 'visite.catat']);
        $dokter = $this->buatDokter();

        $visite = Visite::create([
            'dokter_id' => $dokter->id,
            'tanggal' => '2026-10-18',
            'status' => 'terjadwal',
        ]);

        $this->actingAs($user)
            ->post("/visite/{$visite->id}/batal")
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('batal', $visite->fresh()->status);
    }

    public function test_index_200_berizin(): void
    {
        $user = $this->buatPengguna(['visite.view']);

        $this->actingAs($user)
            ->get('/visite')
            ->assertOk();
    }

    public function test_index_403_tanpa_izin(): void
    {
        $user = $this->buatPengguna([]);

        $this->actingAs($user)
            ->get('/visite')
            ->assertForbidden();
    }
}
