<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Apotek\StatusResep;
use App\Models\Apotek\AuditBypass;
use App\Models\Apotek\Resep;
use App\Models\Apotek\RestriksiHariObat;
use App\Models\Module\Master\Data\Manajemen\Posker;
use App\Models\Module\Pasien\Pasien;
use App\Models\Module\Pemdaftaran\Pendaftaran;
use App\Models\Module\SDM\Staff;
use App\Models\User;
use App\Support\PeranIzin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Uji endpoint resep beserta pemisahan kewenangan verifikasi dan bypass.
 *
 * Pemisahan itu diuji karena merupakan pembeda dari SIMGOS: di sana siapa pun
 * pemegang hak final dapat melewati semua aturan tanpa jejak.
 */
final class ResepApotekFeatureTest extends TestCase
{
    use RefreshDatabase;

    private function buatPengguna(string $peran): User
    {
        $user = User::factory()->create();

        foreach (PeranIzin::semuaIzin() as $izin) {
            Permission::firstOrCreate(['name' => $izin, 'guard_name' => 'web']);
        }

        $role = Role::create(['name' => $peran, 'guard_name' => 'web']);
        $role->syncPermissions(PeranIzin::izinUntukPeran(PeranIzin::daftarPeran(['stok_apotek'])[$peran] ?? []));

        $posker = Posker::create(['nama' => $peran.'-resep']);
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

    private function buatPendaftaran(): Pendaftaran
    {
        $pasien = Pasien::create([
            'uuid' => (string) Str::uuid(),
            'no_rm' => 'RM-'.Str::upper(Str::random(8)),
            'nama' => 'Uji Resep',
            'kewarganegaraan' => 'WNI',
        ]);

        return Pendaftaran::create([
            'pasien_id' => $pasien->id,
            'nomor_rm' => $pasien->no_rm,
            'nomor_register' => 'REG-'.Str::upper(Str::random(6)),
            'tanggal_kujungan' => now()->toDateTimeString(),
            'poli_id' => 1,
            'dokter_id' => 1,
            'Penjamin' => '-',
        ]);
    }

    private function tambahStok(string $kode, string $qty = '100'): void
    {
        DB::table('stok_apoteks')->insert([
            'kode_obat' => $kode,
            'nama_obat' => $kode,
            'qty' => $qty,
            'satuan' => 'tablet',
            'expired' => '2028-01-01',
            'user_input' => 'pengujian',
        ]);
    }

    private function payload(array $item = []): array
    {
        $pendaftaran = $this->buatPendaftaran();

        return [
            'pendaftaran_id' => $pendaftaran->id,
            'pasien_id' => $pendaftaran->pasien_id,
            'tanggal' => '2026-10-14T08:00:00',
            'formularium' => 3,
            'items' => [array_merge([
                'kode_barang' => 'AMOX',
                'nama_barang' => 'Amoksisilin',
                'qty' => 10,
                'satuan' => 'tablet',
                'ruang_id' => 1,
                'asal_resep' => 'P',
            ], $item)],
        ];
    }

    // --- Otorisasi ---

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/apotek/resep')->assertRedirect('/login');
    }

    public function test_peran_tanpa_izin_apotek_ditolak(): void
    {
        $this->actingAs($this->buatPengguna('Kasir'))
            ->get('/apotek/resep')
            ->assertForbidden();
    }

    public function test_apoteker_bisa_membuka_daftar_resep(): void
    {
        $this->actingAs($this->buatPengguna('Apoteker'))
            ->get('/apotek/resep')
            ->assertOk();
    }

    // --- Penyimpanan ---

    public function test_resep_disimpan_sebagai_draf(): void
    {
        $this->tambahStok('AMOX');

        $this->actingAs($this->buatPengguna('Apoteker'))
            ->post('/apotek/resep', $this->payload())
            ->assertRedirect();

        $this->assertSame(1, Resep::count());

        $resep = Resep::first();

        $this->assertSame(StatusResep::Draf, $resep->status);
        $this->assertSame('AMOX', $resep->items->first()->kode_barang);
    }

    public function test_resep_tanpa_item_ditolak(): void
    {
        $payload = $this->payload();
        $payload['items'] = [];

        $this->actingAs($this->buatPengguna('Apoteker'))
            ->post('/apotek/resep', $payload)
            ->assertSessionHasErrors('items');

        $this->assertSame(0, Resep::count());
    }

    public function test_qty_nol_ditolak(): void
    {
        $this->actingAs($this->buatPengguna('Apoteker'))
            ->post('/apotek/resep', $this->payload(['qty' => 0]))
            ->assertSessionHasErrors('items.0.qty');
    }

    public function test_peringatan_dikembalikan_tanpa_memblokir_penyimpanan(): void
    {
        // Rabu tidak termasuk hari yang diizinkan.
        RestriksiHariObat::create(['kode_barang' => 'AMOX', 'hari' => 2]);
        $this->tambahStok('AMOX');

        $this->actingAs($this->buatPengguna('Apoteker'))
            ->post('/apotek/resep', $this->payload())
            ->assertRedirect()
            ->assertSessionHas('peringatan');

        $this->assertSame(1, Resep::count(), 'Peringatan tidak boleh memblokir penyimpanan resep.');
    }

    // --- Verifikasi ---

    public function test_resep_aman_terverifikasi(): void
    {
        $this->tambahStok('AMOX');
        $user = $this->buatPengguna('Apoteker');

        $this->actingAs($user)->post('/apotek/resep', $this->payload());

        $resep = Resep::first();

        $this->actingAs($user)
            ->post("/apotek/resep/{$resep->id}/verifikasi")
            ->assertSessionHas('success');

        $this->assertSame(StatusResep::Diverifikasi, $resep->fresh()->status);
    }

    public function test_verifikasi_ditolak_saat_stok_kurang(): void
    {
        $this->tambahStok('AMOX', '5');
        $user = $this->buatPengguna('Apoteker');

        $this->actingAs($user)->post('/apotek/resep', $this->payload());
        $resep = Resep::first();

        $this->actingAs($user)
            ->post("/apotek/resep/{$resep->id}/verifikasi")
            ->assertSessionHas('error');

        $this->assertSame(StatusResep::Draf, $resep->fresh()->status);
    }

    public function test_verifikasi_ditolak_saat_tidak_ada_izin(): void
    {
        $this->tambahStok('AMOX');
        $apoteker = $this->buatPengguna('Apoteker');

        $this->actingAs($apoteker)->post('/apotek/resep', $this->payload());
        $resep = Resep::first();

        $kasir = $this->buatPengguna('Kasir');

        $this->actingAs($kasir)
            ->post("/apotek/resep/{$resep->id}/verifikasi")
            ->assertForbidden();

        $this->assertSame(StatusResep::Draf, $resep->fresh()->status);
    }

    // --- Pemisahan kewenangan bypass ---

    public function test_bypass_ditolak_bagi_petugas_yang_hanya_boleh_verifikasi(): void
    {
        RestriksiHariObat::create(['kode_barang' => 'AMOX', 'hari' => 2]);
        $this->tambahStok('AMOX');

        $dokter = $this->buatPengguna('Dokter');

        $this->actingAs($dokter)->post('/apotek/resep', $this->payload());
        $resep = Resep::first();

        $this->assertSame(StatusResep::Draf, $resep->fresh()->status);

        $this->actingAs($dokter)
            ->post("/apotek/resep/{$resep->id}/verifikasi", [
                'temuan_bypass' => [0],
                'alasan_bypass' => 'Infeksi perlu antibiotik hari ini',
            ])
            ->assertSessionHas('error');

        $this->assertSame(StatusResep::Draf, $resep->fresh()->status);
    }

    public function test_dokter_tidak_memiliki_izin_bypass(): void
    {
        $dokter = $this->buatPengguna('Dokter');

        $this->assertTrue($dokter->hasIzin('apotek.resep_verify'));
        $this->assertFalse($dokter->hasIzin('apotek.resep_bypass'));
    }

    public function test_bypass_oleh_apoteker_tercatat(): void
    {
        RestriksiHariObat::create(['kode_barang' => 'AMOX', 'hari' => 2]);
        $this->tambahStok('AMOX');
        $apoteker = $this->buatPengguna('Apoteker');

        $this->actingAs($apoteker)->post('/apotek/resep', $this->payload());
        $resep = Resep::first();

        $this->actingAs($apoteker)
            ->post("/apotek/resep/{$resep->id}/verifikasi", [
                'temuan_bypass' => [0],
                'alasan_bypass' => 'Infeksi memang perlu antibiotik hari ini',
            ])
            ->assertSessionHas('success');

        $this->assertSame(StatusResep::Diverifikasi, $resep->fresh()->status);
        $this->assertSame(1, AuditBypass::count());
        $this->assertSame($apoteker->id, AuditBypass::first()->disetujui_oleh);
    }

    public function test_bypass_tanpa_alasan_ditolak_validasi(): void
    {
        RestriksiHariObat::create(['kode_barang' => 'AMOX', 'hari' => 2]);
        $this->tambahStok('AMOX');
        $apoteker = $this->buatPengguna('Apoteker');

        $this->actingAs($apoteker)->post('/apotek/resep', $this->payload());
        $resep = Resep::first();

        $this->actingAs($apoteker)
            ->post("/apotek/resep/{$resep->id}/verifikasi", ['temuan_bypass' => [0]])
            ->assertSessionHasErrors('alasan_bypass');

        $this->assertSame(StatusResep::Draf, $resep->fresh()->status);
    }

    // --- Tampilan ---

    public function test_halaman_detail_menampilkan_temuan(): void
    {
        RestriksiHariObat::create(['kode_barang' => 'AMOX', 'hari' => 2]);
        $this->tambahStok('AMOX');
        $apoteker = $this->buatPengguna('Apoteker');

        $this->actingAs($apoteker)->post('/apotek/resep', $this->payload());
        $resep = Resep::first();

        $this->actingAs($apoteker)
            ->get("/apotek/resep/{$resep->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('module/apotek/resep/show')
                ->has('temuan')
            );
    }

    public function test_resep_yang_sudah_diverifikasi_tidak_diverifikasi_ulang(): void
    {
        $this->tambahStok('AMOX');
        $apoteker = $this->buatPengguna('Apoteker');

        $this->actingAs($apoteker)->post('/apotek/resep', $this->payload());
        $resep = Resep::first();

        $this->actingAs($apoteker)->post("/apotek/resep/{$resep->id}/verifikasi");
        $this->actingAs($apoteker)->post("/apotek/resep/{$resep->id}/verifikasi");

        $this->actingAs($apoteker)
            ->post("/apotek/resep/{$resep->id}/verifikasi")
            ->assertSessionHas('error');
    }

    public function test_resep_dibatalkan_tidak_dapat_diverifikasi_lagi(): void
    {
        $this->tambahStok('AMOX');
        $apoteker = $this->buatPengguna('Apoteker');

        $this->actingAs($apoteker)->post('/apotek/resep', $this->payload());
        $resep = Resep::first();

        // Keterangan pembatalan wajib karena menjadi alasan pada ledger stok.
        $this->actingAs($apoteker)
            ->post("/apotek/resep/{$resep->id}/batal")
            ->assertSessionHasErrors('catatan');

        $this->assertSame(StatusResep::Draf, $resep->fresh()->status);

        $this->actingAs($apoteker)
            ->post("/apotek/resep/{$resep->id}/batal", ['catatan' => 'Diagnosis berubah']);

        $this->assertSame(StatusResep::Dibatalkan, $resep->fresh()->status);

        $this->actingAs($apoteker)
            ->post("/apotek/resep/{$resep->id}/verifikasi")
            ->assertSessionHas('error');
    }
}
