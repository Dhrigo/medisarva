<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Module\Master\Data\Manajemen\Posker;
use App\Models\Module\SDM\Staff;
use App\Models\User;
use App\Support\PeranIzin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Penjaga proteksi endpoint API.
 *
 * Endpoint `/api/*` dipakai langsung oleh SPA Inertia. Sebagian pernah
 * terdaftar tanpa middleware apa pun, sehingga `/api/master/pasien` dan
 * `/api/antrian/stats` bisa dibaca pengguna anonim. Test di sini mengunci
 * kembali proteksi tersebut dan menjaga daftar endpoint publik yang disengaja.
 */
final class ProteksiEndpointApiTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Endpoint yang wajib menolak anonim.
     *
     * @return list<array{0: string, 1: string}>
     */
    public static function endpointMelindungiData(): array
    {
        return [
            ['get', '/api/master/pasien'],
            ['get', '/api/master/pasien/search'],
            ['get', '/api/master/poli'],
            ['get', '/api/master/penjamin'],
            ['get', '/api/master/tindakan'],
            ['post', '/api/master/dokter/by-poli'],
            ['get', '/api/antrian/data'],
            ['get', '/api/antrian/stats'],
            ['get', '/api/barang/list'],
        ];
    }

    private function buatPengguna(): User
    {
        $user = User::factory()->create();

        foreach (PeranIzin::semuaIzin() as $izin) {
            Permission::firstOrCreate(['name' => $izin, 'guard_name' => 'web']);
        }

        $peran = Role::create(['name' => 'Admin', 'guard_name' => 'web']);
        $peran->syncPermissions(PeranIzin::semuaIzin());

        $posker = Posker::create(['nama' => 'Administrator-Api']);
        $posker->roles()->sync([$peran->id]);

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

    /**
     * @dataProvider endpointMelindungiData
     */
    #[DataProvider('endpointMelindungiData')]
    public function test_endpoint_menolak_pengguna_anonim(string $metode, string $uri): void
    {
        $this->{$metode}($uri)->assertRedirect('/login');
    }

    /**
     * @dataProvider endpointMelindungiData
     */
    #[DataProvider('endpointMelindungiData')]
    public function test_endpoint_tetap_dibuka_untuk_staff(string $metode, string $uri): void
    {
        $response = $this->actingAs($this->buatPengguna())->{$metode}($uri);

        // Yang diuji adalah properti keamanannya: staff tidak boleh dialihkan
        // ke halaman login. Status lain (misalnya 302 karena validasi atau 401
        // dari layanan eksternal) tetap wajar pada endpoint tertentu.
        $this->assertStringNotContainsString(
            '/login',
            (string) $response->headers->get('Location'),
            "Endpoint '{$uri}' mengarahkan staff ke halaman login."
        );
    }

    public function test_endpoint_bridging_integrasi_tidak_diarahkan_ke_login(): void
    {
        // Integrasi server-to-server memakai kredensial sendiri dan tidak
        // memiliki sesi, sehingga tidak boleh diminta login. Status boleh 401
        // saat layanan BPJS tidak terjangkau, tetapi bukan redirect ke login.
        $response = $this->get('/api/m_jkn/token');

        $this->assertStringNotContainsString(
            '/login',
            (string) $response->headers->get('Location'),
            'Integrasi m_jkn tidak boleh meminta sesi login.'
        );
    }

    public function test_endpoint_share_pasien_tetap_publik(): void
    {
        // `/api/pasien/shared` dipakai antar instalasi dan dijaga kode klinik,
        // bukan sesi. Nilai kode_klinik masih NULL pada dev sehingga 404.
        $response = $this->get('/api/pasien/shared?kode_klinik=apa-saja');

        $this->assertStringNotContainsString(
            '/login',
            (string) $response->headers->get('Location'),
            'Endpoint berbagi antar klinik tidak boleh meminta sesi login.'
        );
    }
}
