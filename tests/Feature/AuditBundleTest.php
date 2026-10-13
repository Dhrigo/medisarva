<?php

namespace Tests\Feature;

use App\Models\Module\Keselamatan\AuditBundle;
use App\Models\Module\Keselamatan\AuditBundleHasil;
use App\Models\Module\Keselamatan\AuditBundleItem;
use App\Models\Module\Master\Data\Manajemen\Posker;
use App\Models\Module\SDM\Staff;
use App\Models\User;
use App\Support\PeranIzin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AuditBundleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (PeranIzin::semuaIzin() as $izin) {
            Permission::firstOrCreate(['name' => $izin, 'guard_name' => 'web']);
        }
    }

    private function pengguna(string $peran): User
    {
        $user = User::factory()->create();

        $posker = Posker::firstOrCreate(['nama' => 'Penguji Audit']);
        $role = Role::firstOrCreate(['name' => $peran, 'guard_name' => 'web']);
        $role->syncPermissions(PeranIzin::izinUntukPeran(['audit_keselamatan' => ['*']]));

        $posker->roles()->sync([$role->id]);

        Staff::firstOrCreate(
            ['users' => $user->id],
            [
                'nama' => $user->name,
                'nik' => 'U'.$user->id,
                'npwp' => '-',
                'tgl_masuk' => now()->toDateString(),
                'kewarganegaraan' => 'WNI',
                'status_pegawaian' => $posker->id,
            ],
        );

        return $user;
    }

    private function buatPaketDengan3Item(): array
    {
        $paket = AuditBundle::create([
            'kode' => 'CTM',
            'nama' => 'Cuci Tangan Medis',
            'aktif' => true,
        ]);

        $items = [];
        foreach (['Momen 1', 'Momen 2', 'Momen 3'] as $i => $t) {
            $items[] = AuditBundleItem::create([
                'audit_bundle_id' => $paket->id,
                'pertanyaan' => $t,
                'urutan' => $i + 1,
                'aktif' => true,
            ]);
        }

        return ['paket' => $paket, 'items' => $items];
    }

    public function test_admin_dapat_membuka_halaman_audit(): void
    {
        $this->buatPaketDengan3Item();
        $user = $this->pengguna('Audit Penguji');

        $this->actingAs($user)
            ->get('/keamanan/audit-bundle')
            ->assertOk()
            ->assertInertia(fn ($h) => $h
                ->component('module/keamanan/audit/index')
                ->has('daftar', 1),
            );
    }

    public function test_simpan_audit_skor_persen_dengan_item_abai(): void
    {
        [$paket, $items] = array_values($this->buatPaketDengan3Item());
        $user = $this->pengguna('Audit Penguji');

        $payload = [
            'audit_bundle_id' => $paket->id,
            'tanggal' => now()->toDateString(),
            'lokasi' => 'Poli Umum',
            'nomor_register' => 'REG-1',
            'jawaban' => [
                ['item_id' => $items[0]->id, 'ya' => true],
                ['item_id' => $items[1]->id, 'ya' => false],
                ['item_id' => $items[2]->id, 'ya' => false, 'tidak_aplikabel' => true],
                // item tak dikenal: harus diabaikan
                ['item_id' => 999, 'ya' => true],
            ],
        ];

        $this->actingAs($user)
            ->post('/keamanan/audit-bundle', $payload)
            ->assertRedirect();

        $hasil = AuditBundleHasil::query()->latest('id')->first();

        $this->assertNotNull($hasil);
        $this->assertSame(50, $hasil->skor_persen, '2 terbaca (1 ya, 1 tidak, item-3 T/A dikecualikan, tak dikenal diabaikan).');
        $this->assertSame('Poli Umum', $hasil->lokasi);
        $this->assertCount(3, $hasil->jawaban);
    }

    public function test_tanpa_izin_audit_ditolak(): void
    {
        $this->buatPaketDengan3Item();
        $user = $this->pengguna('Tanpa Audit Penguji');
        $rol = Role::where('name', 'Tanpa Audit Penguji')->first();
        $rol?->syncPermissions([]);

        $this->actingAs($user)
            ->get('/keamanan/audit-bundle')
            ->assertForbidden();
    }
}
