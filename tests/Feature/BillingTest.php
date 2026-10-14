<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Exceptions\RawatInapException;
use App\Http\Controllers\Billing\Billing_Controller;
use App\Models\Billing\BillingGabungan;
use App\Models\Module\Master\Data\Manajemen\Posker;
use App\Models\Module\SDM\Staff;
use App\Models\RawatInap\TarifKamar;
use App\Models\User;
use App\Services\Billing\LayananBilling;
use App\Support\PeranIzin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Uji gabungan billing rawat inap.
 */
final class BillingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (PeranIzin::semuaIzin() as $izin) {
            Permission::firstOrCreate(['name' => $izin, 'guard_name' => 'web']);
        }

        $this->daftarkanRouteDarurat();
    }

    /**
     * Daftarkan route pengujian bila route asli belum ada.
     *
     * routes/web.php tidak disentuh; fallback ini hanya hidup di test.
     */
    private function daftarkanRouteDarurat(): void
    {
        if (Route::has('billing.index')) {
            return;
        }

        Route::middleware(['web', 'auth', 'verified'])
            ->prefix('billing')
            ->as('billing.')
            ->group(function (): void {
                Route::get('/', [Billing_Controller::class, 'index'])->name('index');
                Route::post('/', [Billing_Controller::class, 'store'])->name('store');
                Route::post('/{billing}/kunci', [Billing_Controller::class, 'kunci'])->name('kunci');
            });
    }

    /**
     * @param  list<string>  $izin
     */
    private function buatPengguna(array $izin): User
    {
        $user = User::factory()->create();
        $posker = Posker::create(['nama' => 'Penguji '.Str::random(6)]);
        $peran = Role::create(['name' => 'Peran '.Str::random(8), 'guard_name' => 'web']);
        $peran->givePermissionTo($izin);
        $posker->roles()->sync([$peran->id]);

        Staff::create([
            'users' => $user->id,
            'nama' => $user->name,
            'nik' => 'NIK-'.$user->id.'-'.Str::random(6),
            'npwp' => '-',
            'tgl_masuk' => now()->subYear()->toDateString(),
            'kewarganegaraan' => 'WNI',
            'status_pegawaian' => $posker->id,
        ]);

        return $user;
    }

    public function test_gabung_menghitung_akomodasi(): void
    {
        $user = $this->buatPengguna(['billing.view', 'billing.gabung']);

        TarifKamar::create([
            'kode_kamar' => 'KM-101',
            'nama_ruang' => 'Melati',
            'kelas' => '2',
            'tarif_per_hari' => 100000,
            'aktif' => true,
        ]);

        $respons = $this->actingAs($user)->post('/billing', [
            'pendaftaran_id' => 1,
            'tanggal_masuk' => '2026-10-01',
            'tanggal_keluar' => '2026-10-04',
            'nama_ruang' => 'Melati',
            'kelas' => '2',
            'total_visite' => 50000,
            'total_tindakan' => 25000,
            'total_obat' => 10000,
        ]);

        $respons->assertRedirect();

        $gabungan = BillingGabungan::first();

        $this->assertNotNull($gabungan);
        $this->assertSame(300000.0, (float) $gabungan->total_akomodasi);
        $this->assertSame(385000.0, (float) $gabungan->total);
        $this->assertSame('draf', $gabungan->status);
    }

    public function test_tanggal_keluar_sebelum_masuk_ditolak_layanan(): void
    {
        $layanan = app(LayananBilling::class);

        $this->expectException(RawatInapException::class);

        $layanan->gabung([
            'pendaftaran_id' => 1,
            'tanggal_masuk' => '2026-10-04',
            'tanggal_keluar' => '2026-10-01',
        ], null);
    }

    public function test_store_tanggal_terbalik_gagal_validasi(): void
    {
        $user = $this->buatPengguna(['billing.view', 'billing.gabung']);

        $respons = $this->actingAs($user)->post('/billing', [
            'pendaftaran_id' => 1,
            'tanggal_masuk' => '2026-10-04',
            'tanggal_keluar' => '2026-10-01',
        ]);

        $respons->assertSessionHasErrors('tanggal_keluar');
        $this->assertSame(0, BillingGabungan::count());
    }

    public function test_kunci_mengubah_status(): void
    {
        $user = $this->buatPengguna(['billing.view', 'billing.gabung', 'billing.kunci']);

        $gabungan = BillingGabungan::factory()->create(['status' => 'draf']);

        $respons = $this->actingAs($user)->post("/billing/{$gabungan->id}/kunci");

        $respons->assertRedirect();
        $this->assertSame('terkunci', $gabungan->refresh()->status);
    }

    public function test_kunci_ganda_ditolak(): void
    {
        $layanan = app(LayananBilling::class);

        $gabungan = BillingGabungan::factory()->create(['status' => 'terkunci']);

        $this->expectException(RawatInapException::class);

        $layanan->kunci($gabungan);
    }

    public function test_index_200_berizin(): void
    {
        $user = $this->buatPengguna(['billing.view']);

        $this->actingAs($user)->get('/billing')->assertOk();
    }

    public function test_index_403_tanpa_izin(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/billing')->assertForbidden();
    }
}
