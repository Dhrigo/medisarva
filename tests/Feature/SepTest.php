<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Controllers\Bpjs\Sep_Controller;
use App\Models\Bpjs\Sep;
use App\Models\Module\Master\Data\Manajemen\Posker;
use App\Models\Module\SDM\Staff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Uji modul SEP: terbit, duplikat, ubah, hapus lunak, dan otorisasi halaman.
 *
 * Rute /sep didaftarkan saat runtime di sini saja (routes/web.php tidak
 * disentuh): GET /sep, POST /sep, PUT /sep/{id}, DELETE /sep/{id}.
 */
final class SepTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['sep.view', 'sep.terbit', 'sep.update', 'sep.hapus'] as $izin) {
            Permission::firstOrCreate(['name' => $izin, 'guard_name' => 'web']);
        }

        if (! Route::has('sep.index')) {
            Route::middleware(['web', 'auth'])->group(function (): void {
                Route::get('/sep', [Sep_Controller::class, 'index'])->name('sep.index');
                Route::post('/sep', [Sep_Controller::class, 'store'])->name('sep.store');
                Route::put('/sep/{sep}', [Sep_Controller::class, 'update'])->name('sep.update');
                Route::delete('/sep/{sep}', [Sep_Controller::class, 'destroy'])->name('sep.destroy');
            });
        }
    }

    /**
     * @param  list<string>  $izin
     */
    private function buatPengguna(string $namaPeran, array $izin): User
    {
        $user = User::factory()->create();

        $role = Role::create(['name' => $namaPeran, 'guard_name' => 'web']);
        $role->syncPermissions($izin);

        $posker = Posker::create(['nama' => $namaPeran.'-sep']);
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

    /**
     * @return array<string, mixed>
     */
    private function data(array $ubah = []): array
    {
        return array_merge([
            'no_sep' => 'SEP1234567890',
            'no_kartu' => '0001234567890123',
            'no_rm' => 'RM000001',
            'nama_pasien' => 'Pasien Uji SEP',
            'tanggal_sep' => '2026-10-14',
            'jenis_pelayanan' => 'ranap',
            'kelas_rawat' => '2',
            'kode_diagnosa' => 'J06.9',
            'kode_poli' => 'ANA',
            'kode_dokter' => 'D000000001',
        ], $ubah);
    }

    public function test_terbit_sukses(): void
    {
        $user = $this->buatPengguna('Penerbit SEP', ['sep.terbit']);

        $this->actingAs($user)->post('/sep', $this->data())->assertRedirect();

        $this->assertDatabaseHas('bpjs_seps', [
            'no_sep' => 'SEP1234567890',
            'status' => 'terbit',
            'status_bridging' => 'menunggu',
        ]);
    }

    public function test_no_sep_duplikat_ditolak(): void
    {
        $user = $this->buatPengguna('Penerbit Duplikat', ['sep.terbit']);

        $this->actingAs($user)->post('/sep', $this->data())->assertRedirect();
        $this->actingAs($user)->post('/sep', $this->data())->assertSessionHasErrors('no_sep');

        $this->assertSame(1, Sep::where('no_sep', 'SEP1234567890')->count());
    }

    public function test_update_ditolak_saat_status_hapus(): void
    {
        $user = $this->buatPengguna('Pengubah SEP', ['sep.update']);
        $sep = Sep::factory()->create(['no_sep' => 'SEPHAPUS0001', 'status' => 'hapus']);

        $this->actingAs($user)->put("/sep/{$sep->id}", $this->data(['no_sep' => 'SEPHAPUS0001', 'nama_pasien' => 'Berubah']))
            ->assertSessionHas('error');

        $this->assertSame('hapus', $sep->fresh()->status);
    }

    public function test_hapus_idempoten(): void
    {
        $user = $this->buatPengguna('Penghapus SEP', ['sep.hapus']);
        $sep = Sep::factory()->create(['no_sep' => 'SEPHAPUS0002']);

        $this->actingAs($user)->delete("/sep/{$sep->id}")
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->actingAs($user)->delete("/sep/{$sep->id}")
            ->assertSessionHas('error');

        $this->assertDatabaseHas('bpjs_seps', ['id' => $sep->id, 'status' => 'hapus']);
    }

    public function test_index_200_untuk_user_berizin(): void
    {
        $user = $this->buatPengguna('Pelihat SEP', ['sep.view']);
        Sep::factory()->create();

        $this->actingAs($user)->get('/sep')->assertOk();
    }

    public function test_index_403_tanpa_izin(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/sep')->assertForbidden();
    }
}
