<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Radiologi\StatusOrderRadiologi;
use App\Models\Module\Master\Data\Manajemen\Posker;
use App\Models\Module\Pasien\Pasien;
use App\Models\Module\Pemdaftaran\Pendaftaran;
use App\Models\Module\SDM\Staff;
use App\Models\Radiologi\RadiologiOrder;
use App\Models\User;
use App\Support\PeranIzin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Uji endpoint order radiologi.
 *
 * Yang dijaga: pemisahan kewenangan membuat order, memverifikasi, dan menulis
 * bacaan. Tanpa pemisahan, satu peran dapat menutup order tanpa status
 * kehamilan yang perlu diverifikasi lebih dulu.
 */
final class RadiologiFeatureTest extends TestCase
{
    use RefreshDatabase;

    private function buatPengguna(string $peran): User
    {
        $user = User::factory()->create();

        foreach (PeranIzin::semuaIzin() as $izin) {
            Permission::firstOrCreate(['name' => $izin, 'guard_name' => 'web']);
        }

        $role = Role::create(['name' => $peran, 'guard_name' => 'web']);
        $role->syncPermissions(PeranIzin::izinUntukPeran(PeranIzin::daftarPeran(['radiologi'])[$peran] ?? []));

        $posker = Posker::create(['nama' => $peran.'-radiologi']);
        $posker->roles()->sync([$role->id]);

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

    private function payload(array $atribut = []): array
    {
        $pasien = Pasien::create([
            'uuid' => (string) Str::uuid(),
            'no_rm' => 'RM-'.Str::upper(Str::random(8)),
            'nama' => 'Uji Radiologi',
            'kewarganegaraan' => 'WNI',
        ]);

        $pendaftaran = Pendaftaran::create([
            'pasien_id' => $pasien->id,
            'nomor_rm' => $pasien->no_rm,
            'nomor_register' => 'REG-'.Str::upper(Str::random(6)),
            'tanggal_kujungan' => now()->toDateTimeString(),
            'poli_id' => 1,
            'dokter_id' => 1,
            'Penjamin' => '-',
        ]);

        return array_merge([
            'pendaftaran_id' => $pendaftaran->id,
            'pasien_id' => $pasien->id,
            'prioritas' => 'rutin',
            'tanggal' => '2026-10-14 08:00:00',
            'hamil' => false,
            'items' => [['nama_pemeriksaan' => 'Foto Thoraks', 'ruang_id' => 'Poli Umum']],
        ], $atribut);
    }

    // --- Otorisasi ---

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/pelayanan-penunjang/radiologi')->assertRedirect('/login');
    }

    public function test_peran_tanpa_izin_ditolak(): void
    {
        $this->actingAs($this->buatPengguna('Kasir'))
            ->get('/pelayanan-penunjang/radiologi')
            ->assertForbidden();
    }

    public function test_radiografer_bisa_membuka_daftar(): void
    {
        $this->actingAs($this->buatPengguna('Radiografer'))
            ->get('/pelayanan-penunjang/radiologi')
            ->assertOk();
    }

    // --- Penyimpanan ---

    public function test_order_disimpan_sebagai_draf(): void
    {
        $this->actingAs($this->buatPengguna('Radiografer'))
            ->post('/pelayanan-penunjang/radiologi', $this->payload())
            ->assertRedirect();

        $this->assertSame(1, RadiologiOrder::count());
        $this->assertSame(StatusOrderRadiologi::Draf, RadiologiOrder::first()->status);
        $this->assertNull(RadiologiOrder::first()->target_baca);
    }

    public function test_order_tanpa_item_ditolak(): void
    {
        $payload = $this->payload();
        $payload['items'] = [];

        $this->actingAs($this->buatPengguna('Radiografer'))
            ->post('/pelayanan-penunjang/radiologi', $payload)
            ->assertSessionHasErrors('items');
    }

    public function test_status_kehamilan_wajib_dipilih(): void
    {
        // null berarti "belum diketahui", dan harus memblokir verifikasi
        // sehingga pemeriksaan radiasi tidak diputuskan sembarangan.
        $this->actingAs($this->buatPengguna('Radiografer'))
            ->post('/pelayanan-penunjang/radiologi', $this->payload(['hamil' => null]))
            ->assertSessionHasErrors('hamil');
    }

    public function test_prioritas_tidak_dikenal_ditolak(): void
    {
        $this->actingAs($this->buatPengguna('Radiografer'))
            ->post('/pelayanan-penunjang/radiologi', $this->payload(['prioritas' => 'sepele']))
            ->assertSessionHasErrors('prioritas');
    }

    // --- Verifikasi ---

    public function test_verifikasi_menetapkan_target_baca(): void
    {
        $radiografer = $this->buatPengguna('Radiografer');
        $this->actingAs($radiografer)->post('/pelayanan-penunjang/radiologi', $this->payload(['prioritas' => 'darurat']));
        $order = RadiologiOrder::first();

        $this->actingAs($radiografer)
            ->post("/pelayanan-penunjang/radiologi/{$order->id}/verifikasi")
            ->assertSessionHas('success');

        $order->refresh();

        $this->assertSame(StatusOrderRadiologi::Diverifikasi, $order->status);
        $this->assertSame(
            '2026-10-14 09:00:00',
            $order->target_baca->format('Y-m-d H:i:s'),
            'Darurat harus terbaca dalam sejam.',
        );
    }

    public function test_petugas_tanpa_izin_verifikasi_tidak_bisa_verifikasi(): void
    {
        $radiografer = $this->buatPengguna('Radiografer');
        $this->actingAs($radiografer)->post('/pelayanan-penunjang/radiologi', $this->payload());
        $order = RadiologiOrder::first();

        $this->actingAs($this->buatPengguna('Dokter'))
            ->post("/pelayanan-penunjang/radiologi/{$order->id}/verifikasi");

        // Dokter tidak memiliki izin verifikasi, jadi status tetap draf.
        $this->assertSame(StatusOrderRadiologi::Draf, $order->fresh()->status);
    }

    public function test_order_diverifikasi_tidak_diverifikasi_ulang(): void
    {
        $radiografer = $this->buatPengguna('Radiografer');
        $this->actingAs($radiografer)->post('/pelayanan-penunjang/radiologi', $this->payload());
        $order = RadiologiOrder::first();

        $this->actingAs($radiografer)->post("/pelayanan-penunjang/radiologi/{$order->id}/verifikasi");
        $this->actingAs($radiografer)
            ->post("/pelayanan-penunjang/radiologi/{$order->id}/verifikasi")
            ->assertSessionHas('error');

        $this->assertSame(StatusOrderRadiologi::Diverifikasi, $order->fresh()->status);
    }

    // --- Bacaan ---

    public function test_bacaan_menutup_order(): void
    {
        $radiografer = $this->buatPengguna('Radiografer');
        $this->actingAs($radiografer)->post('/pelayanan-penunjang/radiologi', $this->payload());
        $order = RadiologiOrder::first();

        $this->actingAs($radiografer)->post("/pelayanan-penunjang/radiologi/{$order->id}/verifikasi");

        $this->actingAs($radiografer)
            ->post("/pelayanan-penunjang/radiologi/{$order->id}/baca", [
                'temuan' => 'Bayi jelas utuh',
                'kesan' => 'Fraktur tertutup',
                'abnormal' => true,
                'study_instance_uid' => '1.2.3.4',
            ])
            ->assertSessionHas('success');

        $order->refresh();

        $this->assertSame(StatusOrderRadiologi::SelesaiDibaca, $order->status);
        $this->assertTrue($order->hasils->first()->abnormal);
    }

    public function test_bacaan_kosong_ditolak(): void
    {
        $radiografer = $this->buatPengguna('Radiografer');
        $this->actingAs($radiografer)->post('/pelayanan-penunjang/radiologi', $this->payload());
        $order = RadiologiOrder::first();

        $this->actingAs($radiografer)->post("/pelayanan-penunjang/radiologi/{$order->id}/verifikasi");

        $this->actingAs($radiografer)
            ->post("/pelayanan-penunjang/radiologi/{$order->id}/baca", [
                'temuan' => '',
                'kesan' => '',
                'abnormal' => false,
            ])
            ->assertSessionHasErrors('temuan');

        $this->assertSame(StatusOrderRadiologi::Diverifikasi, $order->fresh()->status);
    }

    public function test_order_selesai_tidak_bisa_dibatalkan(): void
    {
        $radiografer = $this->buatPengguna('Radiografer');
        $this->actingAs($radiografer)->post('/pelayanan-penunjang/radiologi', $this->payload());
        $order = RadiologiOrder::first();

        $this->actingAs($radiografer)->post("/pelayanan-penunjang/radiologi/{$order->id}/verifikasi");
        $this->actingAs($radiografer)
            ->post("/pelayanan-penunjang/radiologi/{$order->id}/baca", [
                'temuan' => 'Normal',
                'kesan' => 'Normal',
                'abnormal' => false,
            ]);

        $this->actingAs($radiografer)
            ->post("/pelayanan-penunjang/radiologi/{$order->id}/batal", ['catatan' => 'Tidak jadi diperiksa'])
            ->assertSessionHas('error');

        $this->assertSame(StatusOrderRadiologi::SelesaiDibaca, $order->fresh()->status);
    }

    public function test_batal_tanpa_keterangan_ditolak(): void
    {
        $radiografer = $this->buatPengguna('Radiografer');
        $this->actingAs($radiografer)->post('/pelayanan-penunjang/radiologi', $this->payload());
        $order = RadiologiOrder::first();

        $this->actingAs($radiografer)
            ->post("/pelayanan-penunjang/radiologi/{$order->id}/batal", ['catatan' => 'a'])
            ->assertSessionHasErrors('catatan');

        $this->assertSame(StatusOrderRadiologi::Draf, $order->fresh()->status);
    }

    public function test_batal_dengan_keterangan_berhasil(): void
    {
        $radiografer = $this->buatPengguna('Radiografer');
        $this->actingAs($radiografer)->post('/pelayanan-penunjang/radiologi', $this->payload());
        $order = RadiologiOrder::first();

        $this->actingAs($radiografer)
            ->post("/pelayanan-penunjang/radiologi/{$order->id}/batal", [
                'catatan' => 'Pasien menolak pemaparan',
            ])
            ->assertSessionHas('success');

        $this->assertSame(StatusOrderRadiologi::Dibatalkan, $order->fresh()->status);
        $this->assertSame('Pasien menolak pemaparan', $order->fresh()->catatan);
    }

    // --- Tampilan ---

    public function test_halaman_detail_menampilkan_order(): void
    {
        $radiografer = $this->buatPengguna('Radiografer');
        $this->actingAs($radiografer)->post('/pelayanan-penunjang/radiologi', $this->payload());
        $order = RadiologiOrder::first();

        $this->actingAs($radiografer)
            ->get("/pelayanan-penunjang/radiologi/{$order->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('module/pelayanan-penunjang/radiologi/show'));
    }
}
