<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Module\Master\Data\Manajemen\Posker;
use App\Models\Module\SDM\Staff;
use App\Models\User;
use App\Support\PeranIzin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Penjaga rantai otorisasi User -> Posker -> Role -> Permission.
 *
 * Aplikasi tidak boleh memiliki superuser implisit. Implementasi lama
 * mengembalikan `['Admin']` dari getRolesFromPosker() bila posker tidak
 * ditemukan, sehingga akun mana pun yang terputus dari data kepegawaian
 * otomatis memegang seluruh izin.
 */
final class RantaiOtorisasiTest extends TestCase
{
    use RefreshDatabase;

    private function buatSemuaIzin(): void
    {
        foreach (PeranIzin::semuaIzin() as $izin) {
            Permission::firstOrCreate(['name' => $izin, 'guard_name' => 'web']);
        }
    }

    private function buatPengguna(string $username): User
    {
        return User::factory()->create(['username' => $username]);
    }

    private function hubungkanKePosker(User $user, string $namaPosker, array $namaPeran): void
    {
        $posker = Posker::create(['nama' => $namaPosker]);
        $ids = [];

        foreach ($namaPeran as $peran) {
            $ids[] = Role::create(['name' => $peran, 'guard_name' => 'web'])->id;
        }

        $posker->roles()->sync($ids);

        Staff::create([
            'users' => $user->id,
            'nama' => $user->name,
            'nik' => (string) $user->id.Str::padLeft(10, '0', STR_PAD_LEFT),
            'npwp' => '-',
            'tgl_masuk' => now()->subYear()->toDateString(),
            'kewarganegaraan' => 'WNI',
            'status_pegawaian' => $posker->id,
        ]);
    }

    public function test_pengguna_tanpa_posker_tidak_memiliki_izin_sama_sekali(): void
    {
        $this->buatSemuaIzin();

        $user = $this->buatPengguna('tanpa_posker');

        $this->assertNull($user->getPosker());
        $this->assertSame([], $user->getRolesFromPosker());
        $this->assertCount(0, $user->getPermissionNames());

        // Regresi: implementasi lama memberi izin penuh pada kasus ini.
        foreach (PeranIzin::semuaIzin() as $izin) {
            $this->assertFalse(
                $user->hasIzin($izin),
                "Pengguna tanpa posker tidak boleh memiliki izin '{$izin}'."
            );
        }
    }

    public function test_pengguna_tanpa_posker_ditolak_di_halaman_yang_dilindungi(): void
    {
        $this->buatSemuaIzin();

        $user = $this->buatPengguna('tanpa_posker_http');

        $this->actingAs($user)
            ->get('/pelayanan-penunjang/laboratorium')
            ->assertForbidden();
    }

    public function test_posker_tanpa_peran_tidak_memberi_izin(): void
    {
        $this->buatSemuaIzin();

        $user = $this->buatPengguna('posker_kosong');
        $this->hubungkanKePosker($user, 'Posker Tanpa Peran', []);

        $this->assertNotNull($user->getPosker(), 'Posker harus terdeteksi.');
        $this->assertSame([], $user->getRolesFromPosker());
        $this->assertFalse($user->hasIzin('master_data.view'));
    }

    public function test_peran_mendapat_izin_hanya_dari_domain_miliknya(): void
    {
        $this->buatSemuaIzin();

        $user = $this->buatPengguna('kasir_saja');
        $peran = Role::create(['name' => 'Kasir', 'guard_name' => 'web']);
        $peran->givePermissionTo(Permission::findByName('kasir.view', 'web'));
        $this->hubungkanKePosker($user, 'Posker Kasir', []);

        $posker = $user->getPosker();
        $posker->roles()->sync([$peran->id]);

        $user = $user->fresh();

        $this->assertTrue($user->hasIzin('kasir.view'));
        $this->assertFalse($user->hasIzin('lab.hasil_final'));
        $this->assertFalse($user->hasIzin('master_data.umum'));
    }

    public function test_admin_melalui_posker_memiliki_seluruh_izin(): void
    {
        $this->buatSemuaIzin();

        $peran = Role::create(['name' => 'Admin', 'guard_name' => 'web']);
        $peran->syncPermissions(PeranIzin::semuaIzin());

        $user = $this->buatPengguna('admin_posker');
        $this->hubungkanKePosker($user, 'Administrator', []);

        $user->getPosker()->roles()->sync([$peran->id]);

        $user = $user->fresh();

        $this->assertSame(['Admin'], $user->getRolesFromPosker());

        foreach (PeranIzin::semuaIzin() as $izin) {
            $this->assertTrue(
                $user->hasIzin($izin),
                "Admin melalui posker harus memiliki izin '{$izin}'."
            );
        }
    }

    public function test_gate_menolak_pengguna_tanpa_posker(): void
    {
        $this->buatSemuaIzin();

        $user = $this->buatPengguna('tanpa_posker_gate');

        $this->assertTrue(Gate::forUser($user)->allows('master_data.view') === false);
    }
}
