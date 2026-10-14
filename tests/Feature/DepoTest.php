<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Exceptions\DepoException;
use App\Http\Controllers\Depo\Depo_Controller;
use App\Models\Depo\DepoFarmasi;
use App\Models\Module\Master\Data\Manajemen\Posker;
use App\Models\Module\SDM\Staff;
use App\Models\User;
use App\Services\Depo\LayananDepo;
use App\Support\PeranIzin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Uji modul depo farmasi.
 *
 * Depo berdiri sendiri: stok depo diakumulasi per [depo_id, kode_barang]
 * dan distribusi hanya mengurangi stok depo tanpa menyentuh tabel lain.
 */
final class DepoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (PeranIzin::semuaIzin() as $izin) {
            Permission::firstOrCreate(['name' => $izin, 'guard_name' => 'web']);
        }

        // Route depo didaftarkan pemiliknya di routes/web.php; bila belum ada
        // (misal berkas route belum dimuat), daftarkan cadangan lokal agar
        // uji HTTP tetap berjalan tanpa menyentuh routes/web.php.
        if (! Route::has('depo.index')) {
            Route::middleware(['auth'])->prefix('depo')->as('depo.')->group(function () {
                Route::get('/', [Depo_Controller::class, 'index'])->name('index');
                Route::post('/', [Depo_Controller::class, 'store'])->name('store');
                Route::post('/{depo}/stok', [Depo_Controller::class, 'tambahStok'])->name('stok');
                Route::post('/{depo}/distribusi', [Depo_Controller::class, 'distribusi'])->name('distribusi');
            });
        }
    }

    /**
     * Buat pengguna dengan izin tertentu melalui rantai Staff -> Posker -> Role.
     *
     * @param  list<string>  $izin
     */
    private function buatPengguna(string $namaPeran, array $izin): User
    {
        $user = User::factory()->create();

        $posker = Posker::firstOrCreate(['nama' => 'Penguji Depo '.$namaPeran]);
        $role = Role::firstOrCreate(['name' => $namaPeran, 'guard_name' => 'web']);
        $role->syncPermissions($izin);
        $posker->roles()->sync([$role->id]);

        Staff::firstOrCreate(
            ['users' => $user->id],
            [
                'nama' => $user->name,
                'nik' => 'D'.$user->id.Str::padLeft(10, '0'),
                'npwp' => '-',
                'tgl_masuk' => now()->subYear()->toDateString(),
                'kewarganegaraan' => 'WNI',
                'status_pegawaian' => $posker->id,
            ],
        );

        return $user;
    }

    public function test_depo_dibuat(): void
    {
        $user = $this->buatPengguna('Depo Kelola', ['depo.view', 'depo.kelola']);

        $this->actingAs($user)
            ->post('/depo', ['kode' => 'DPO-UTAMA', 'nama' => 'Depo Utama', 'ruang' => 'IGD'])
            ->assertRedirect();

        $this->assertDatabaseHas('depo_farmasis', [
            'kode' => 'DPO-UTAMA',
            'nama' => 'Depo Utama',
            'ruang' => 'IGD',
        ]);
    }

    public function test_tambah_stok_terakumulasi(): void
    {
        $depo = DepoFarmasi::create(['kode' => 'DPO-A', 'nama' => 'Depo A']);
        $layanan = app(LayananDepo::class);

        $layanan->tambahStok($depo->id, [
            'kode_barang' => 'BRG-001',
            'nama_barang' => 'Kasa Steril',
            'satuan' => 'pcs',
            'qty' => 10,
        ]);

        $layanan->tambahStok($depo->id, [
            'kode_barang' => 'BRG-001',
            'nama_barang' => 'Kasa Steril',
            'satuan' => 'pcs',
            'qty' => 5,
        ]);

        $this->assertSame(15.0, (float) $depo->stoks()->where('kode_barang', 'BRG-001')->value('qty'));
        $this->assertSame(1, $depo->stoks()->where('kode_barang', 'BRG-001')->count());
    }

    public function test_distribusi_melebihi_stok_ditolak(): void
    {
        $depo = DepoFarmasi::create(['kode' => 'DPO-B', 'nama' => 'Depo B']);
        $layanan = app(LayananDepo::class);

        $layanan->tambahStok($depo->id, [
            'kode_barang' => 'BRG-002',
            'nama_barang' => 'Infus Set',
            'qty' => 3,
        ]);

        try {
            $layanan->distribusi($depo->id, ['kode_barang' => 'BRG-002', 'qty' => 10]);
            $this->fail('Distribusi melebihi stok seharusnya ditolak.');
        } catch (DepoException $galat) {
            $this->assertStringContainsString('3', $galat->getMessage());
        }

        $this->assertSame(3.0, (float) $depo->stoks()->where('kode_barang', 'BRG-002')->value('qty'));
    }

    public function test_distribusi_mengurangi_stok(): void
    {
        $depo = DepoFarmasi::create(['kode' => 'DPO-C', 'nama' => 'Depo C']);
        $layanan = app(LayananDepo::class);

        $layanan->tambahStok($depo->id, [
            'kode_barang' => 'BRG-003',
            'nama_barang' => 'Spuit 5ml',
            'qty' => 20,
        ]);

        $hasil = $layanan->distribusi($depo->id, [
            'kode_barang' => 'BRG-003',
            'qty' => 7,
            'no_rawat' => 'RW/2026/0001',
        ]);

        $this->assertSame(13.0, $hasil['sisa']);
        $this->assertSame(13.0, (float) $depo->stoks()->where('kode_barang', 'BRG-003')->value('qty'));
    }

    public function test_index_berhasil_dengan_izin(): void
    {
        $user = $this->buatPengguna('Depo Lihat', ['depo.view']);

        DepoFarmasi::create(['kode' => 'DPO-D', 'nama' => 'Depo D']);

        $this->actingAs($user)
            ->get('/depo')
            ->assertOk()
            ->assertInertia(fn ($hal) => $hal
                ->component('module/depo/index')
                ->has('daftar.data', 1)
            );
    }

    public function test_index_ditolak_tanpa_izin(): void
    {
        $user = $this->buatPengguna('Depo Tanpa Izin', ['pasien.view']);

        $this->actingAs($user)
            ->get('/depo')
            ->assertForbidden();
    }
}
