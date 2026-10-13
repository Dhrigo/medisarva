<?php

namespace Tests\Feature;

use App\Models\Bridging\BridgingLog;
use App\Models\Bridging\KesehatanBridging;
use App\Models\Module\Master\Data\Manajemen\Posker;
use App\Models\Module\SDM\Staff;
use App\Models\User;
use App\Support\PeranIzin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class JejakBridgingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (PeranIzin::semuaIzin() as $izin) {
            Permission::firstOrCreate(['name' => $izin, 'guard_name' => 'web']);
        }
    }

    /**
     * Buat pengguna dengan peran tertentu + rantai posker.
     *
     * @param  list<string>  $peran
     */
    private function buatPengguna(string $namaPeran, array $peran = []): User
    {
        $user = User::factory()->create();

        $posker = Posker::firstOrCreate(['nama' => 'Penguji Jejak']);
        $role = Role::firstOrCreate(['name' => $namaPeran, 'guard_name' => 'web']);
        $role->syncPermissions($peran ?: PeranIzin::semuaIzin());
        $posker->roles()->sync([$role->id]);

        Staff::firstOrCreate(
            ['users' => $user->id],
            [
                'nama' => $user->name,
                'nik' => 'J'.$user->id.Str::padLeft(10, '0'),
                'npwp' => '-',
                'tgl_masuk' => now()->subYear()->toDateString(),
                'kewarganegaraan' => 'WNI',
                'status_pegawaian' => $posker->id,
            ],
        );

        return $user;
    }

    /** Admin (seluruh izin) melihat halaman jejak dengan baris terbaru. */
    public function test_admin_melihat_daftar_jejak(): void
    {
        $admin = $this->buatPengguna('Admin Jejak');

        BridgingLog::create([
            'sistem' => 'satusehat',
            'endpoint' => 'https://api-satusehat-stg.dto.kemkes.go.id/fhir-r4/v1/Organization',
            'metode' => 'POST',
            'request' => ['resourceType' => 'Organization'],
            'response' => ['resourceType' => 'Organization', 'id' => 'abc'],
            'kode_http' => 200,
            'durasi_ms' => 320,
        ]);

        $this->actingAs($admin)
            ->get('/integrasi/jejak-bridging')
            ->assertOk()
            ->assertInertia(fn ($hal) => $hal
                ->component('module/integrasi/jejak/index')
                ->where('daftar.data.0.sistem', 'satusehat')
                ->where('daftar.data.0.kode_http', 200)
                ->has('kesehatan')
            );
    }

    /** Badge kesehatan menampilkan status terakhir tiap sistem. */
    public function test_halaman_menampilkan_status_kesehatan(): void
    {
        $admin = $this->buatPengguna('Admin Jejak Sehat');

        KesehatanBridging::create([
            'sistem' => 'satusehat',
            'endpoint' => 'https://contoh.invalid/satusehat',
            'status' => 'terhubung',
            'kode_http' => 200,
            'latency_ms' => 120,
            'diperiksa_pada' => now(),
        ]);

        $this->actingAs($admin)
            ->get('/integrasi/jejak-bridging')
            ->assertOk()
            ->assertInertia(fn ($hal) => $hal
                ->where('kesehatan.satusehat.status', 'terhubung')
                ->where('kesehatan.satusehat.kode_http', 200)
            );
    }

    /** Pengguna tanpa izin bridging ditolak 403. */
    public function test_tanpa_izin_ditolak(): void
    {
        $biasa = $this->buatPengguna('Tanpa Jejak', ['pasien.view']);

        $this->actingAs($biasa)
            ->get('/integrasi/jejak-bridging')
            ->assertForbidden();
    }

    /** Filter "gelat" memunculkan baris kode non-2xx dan tanpa balas. */
    public function test_filter_gagal(): void
    {
        $admin = $this->buatPengguna('Admin Jejak 2');

        BridgingLog::create(['sistem' => 'satusehat', 'kode_http' => 200]);
        BridgingLog::create(['sistem' => 'satusehat', 'kode_http' => 429]);

        $this->actingAs($admin)
            ->get('/integrasi/jejak-bridging?status=gelat')
            ->assertOk()
            ->assertInertia(fn ($hal) => $hal
                ->has('daftar.data', 1)
                ->where('daftar.data.0.kode_http', 429)
            );
    }

    /** Filter cari endpoint bekerja. */
    public function test_pencarian_endpoint(): void
    {
        $admin = $this->buatPengguna('Admin Jejak 3');

        BridgingLog::create(['sistem' => 'bpjs', 'endpoint' => 'https://vclaim/SEP']);
        BridgingLog::create(['sistem' => 'bpjs', 'endpoint' => 'https://vclaim/peserta']);

        $this->actingAs($admin)
            ->get('/integrasi/jejak-bridging?cari=SEP')
            ->assertOk()
            ->assertInertia(fn ($hal) => $hal->has('daftar.data', 1));
    }
}
