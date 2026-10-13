<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Module\Master\Data\Manajemen\Posker;
use App\Models\Module\SDM\Staff;
use App\Models\User;
use App\Support\PeranIzin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Sisa kejurulan semua halaman GET tanpa parameter.
 *
 * Menjalan administrasi lama dengan admin; melaporkan SEMUA halaman yamg
 * membalas 500 (server error) dan 419 (CSRF/konfigurasi salv) — dua cikat
 * yang bikin halaman macet tampilan. Halaman yang butuh parameter atau
 * unduhan disaring di daftar.
 */
final class SweepHalamanTest extends TestCase
{
    use RefreshDatabase;

    /** Menampilkan jumlah & daftar halaman yang gagal di stderr bila ada. */
    public function test_semua_halaman_get_tanpa_error_server(): void
    {
        foreach (PeranIzin::semuaIzin() as $izin) {
            Permission::firstOrCreate(['name' => $izin, 'guard_name' => 'web']);
        }

        $user = User::factory()->create();
        $posker = Posker::create(['nama' => 'Somen Admin']);
        $peran = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $peran->syncPermissions(PeranIzin::semuaIzin());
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

        $halaman = collect(Route::getRoutes()->getRoutes())
            ->filter(function ($r) {
                if (! in_array('GET', $r->methods(), true)) {
                    return false;
                }
                if (str_starts_with($r->uri(), 'api/')) {
                    return false;
                }
                if (preg_match('/\{/', $r->uri())) {
                    return false;
                }
                if (preg_match('/_inertia|broadcasting|verify-email|reset-password|email\/verification/', $r->uri())) {
                    return false;
                }
                if (preg_match('/pdf|download|export|print|cetak|signature|icon|gambar/', strtolower($r->uri()))) {
                    return false;
                }

                return true;
            })
            ->map(fn ($r) => '/'.$r->uri() === '/' ? '/' : '/'.$r->uri())
            ->values()
            ->unique()
            ->all();

        $galat = [];
        $mungkar = [];

        $this->actingAs($user, 'web');

        foreach ($halaman as $laman) {
            $respons = $this->get($laman);
            $status = $respons->getStatusCode();

            if ($status >= 500) {
                $galat[] = $laman.' => '.$status;
            } elseif ($status === 419) {
                $mungkar[] = $laman.' => '.$status;
            }
        }

        fwrite(STDERR, 'HALAMAN DIUJI: '.count($halaman).PHP_EOL);
        fwrite(STDERR, 'MENUNGGU 500: '.implode(' | ', $galat).PHP_EOL);
        fwrite(STDERR, 'MENUNGGU-419: '.implode(' | ', $mungkar).PHP_EOL);

        $this->assertSame([], $galat, 'Halaman-peceksak melayani bila ini tidak kosong.');
        $this->assertSame([], $mungkar, 'Halaman 419 (CSRF/sesi) — konfigurasi middleware perlu diperiksa.');
    }
}
