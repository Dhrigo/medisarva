<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Module\Akuntansi\Coa;
use App\Models\Module\Anjungan\Aksi;
use App\Models\Module\Aset\Aset;
use App\Models\Module\Gizi\MenuMakan;
use App\Models\Module\Master\Data\Manajemen\Posker;
use App\Models\Module\Pasien\Pasien;
use App\Models\Module\Payroll\Cuti;
use App\Models\Module\Payroll\Periode;
use App\Models\Module\Pemdaftaran\Pendaftaran;
use App\Models\Module\SDM\Staff;
use App\Models\User;
use App\Services\Pembayaran\LayananTagihan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Uji HTTP form internal: entry payroll lewat halaman (bukan service
 * langsung) serta entry, pindah, dan opname aset.
 */
final class FormInternalTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  list<string>  $izin
     */
    private function buatPengguna(array $izin): User
    {
        foreach ($izin as $nama) {
            Permission::firstOrCreate(['name' => $nama, 'guard_name' => 'web']);
        }

        $user = User::factory()->create();

        $role = Role::create(['name' => 'Internal-'.uniqid(), 'guard_name' => 'web']);
        $role->syncPermissions($izin);

        $posker = Posker::create(['nama' => 'posker-internal-'.uniqid()]);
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

    public function test_entry_payroll_lewat_http_menyimpan_pph_ter(): void
    {
        $pengguna = $this->buatPengguna(['sdm.view', 'sdm.payroll']);
        $periode = Periode::create(['periode' => '2026-10-01']);
        $pegawai = User::factory()->create();

        $this->actingAs($pengguna)
            ->post('/sdm/payroll', [
                'periode_id' => $periode->id,
                'user_id' => $pegawai->id,
                'jumlah' => 10000000,
                'tunjangan' => 0,
                'potongan' => 0,
                'status_ptkp' => 'TK/0',
                'npwp' => true,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('pegajian_gajis', [
            'periode_id' => $periode->id,
            'user_id' => $pegawai->id,
            'bruto' => 10000000,
            'pph21' => 200000,
            'metode_pph' => 'ter',
        ]);
    }

    public function test_entry_payroll_tanpa_izin_ditolak(): void
    {
        $liar = $this->buatPengguna([]);
        $periode = Periode::create(['periode' => '2026-10-01']);

        $this->actingAs($liar)
            ->post('/sdm/payroll', [
                'periode_id' => $periode->id,
                'user_id' => $liar->id,
                'jumlah' => 10000000,
            ])
            ->assertForbidden();
    }

    public function test_entry_aset_pindah_dan_opname_lewat_http(): void
    {
        $pengguna = $this->buatPengguna(['inventory.view']);

        $this->actingAs($pengguna)
            ->post('/aset', [
                'nomor' => 'AST-HTTP-1',
                'nama' => 'Bedside Monitor',
                'kategori' => 'alkes',
                'harga_beli' => 25000000,
                'lokasi' => 'Gudang',
                'kondisi' => 'baik',
            ])
            ->assertRedirect();

        $aset = Aset::query()->where('nomor', 'AST-HTTP-1')->firstOrFail();

        $this->actingAs($pengguna)
            ->post("/aset/{$aset->id}/pindah", ['lokasi_baru' => 'IGD'])
            ->assertRedirect();

        $this->assertSame('IGD', $aset->refresh()->lokasi);

        $this->actingAs($pengguna)
            ->post("/aset/{$aset->id}/opname", [
                'fisik_ada' => true,
                'kondisi' => 'rusak_ringan',
                'petugas' => 'Petugas Uji',
            ])
            ->assertRedirect();

        $this->assertSame('rusak_ringan', $aset->refresh()->kondisi);
        $this->assertDatabaseHas('akun_aset_opnames', [
            'aset_id' => $aset->id,
            'kondisi' => 'rusak_ringan',
        ]);
    }

    public function test_absensi_masuk_keluar_lewat_http(): void
    {
        $pengguna = $this->buatPengguna(['sdm.view', 'sdm.payroll']);

        $this->actingAs($pengguna)
            ->post('/sdm/payroll/absensi', ['jenis' => 'masuk', 'waktu' => '08:00'])
            ->assertRedirect();

        $this->actingAs($pengguna)
            ->post('/sdm/payroll/absensi', ['jenis' => 'keluar', 'waktu' => '17:00'])
            ->assertRedirect();

        $this->assertDatabaseHas('absensis', [
            'user_id' => $pengguna->id,
            'jam_masuk' => '08:00:00',
            'jam_keluar' => '17:00:00',
        ]);
    }

    public function test_cuti_ajukan_lalu_disetujui_dan_ganda_ditolak(): void
    {
        $pengguna = $this->buatPengguna(['sdm.view', 'sdm.payroll']);

        $this->actingAs($pengguna)
            ->post('/sdm/payroll/cuti', [
                'user_id' => $pengguna->id,
                'mulai' => '2026-11-03',
                'selesai' => '2026-11-05',
                'jenis' => 'tahunan',
            ])
            ->assertRedirect();

        $cuti = Cuti::query()->where('user_id', $pengguna->id)->firstOrFail();
        $this->assertSame('menunggu', $cuti->status);

        $this->actingAs($pengguna)
            ->post("/sdm/payroll/cuti/{$cuti->id}/verifikasi", ['status' => 'disetujui'])
            ->assertRedirect();

        $this->assertSame('disetujui', $cuti->refresh()->status);

        $this->actingAs($pengguna)
            ->post("/sdm/payroll/cuti/{$cuti->id}/verifikasi", ['status' => 'ditolak'])
            ->assertRedirect();

        $this->assertSame('disetujui', $cuti->refresh()->status);
    }

    public function test_entry_jurnal_seimbang_tersimpan_dan_tak_seimbang_ditolak(): void
    {
        $pengguna = $this->buatPengguna(['reporting.pendapatan']);
        $kas = Coa::create(['kode' => '1101', 'nama' => 'Kas', 'jenis' => 'aset']);
        $pendapatan = Coa::create(['kode' => '4101', 'nama' => 'Pendapatan', 'jenis' => 'pendapatan']);

        $this->actingAs($pengguna)
            ->post('/akuntansi/jurnal', [
                'nomor' => 'JU-HTTP-1',
                'tanggal' => '2026-10-15',
                'keterangan' => 'Uji seimbang',
                'details' => [
                    ['coa_id' => $kas->id, 'debit' => 500000, 'kredit' => 0],
                    ['coa_id' => $pendapatan->id, 'debit' => 0, 'kredit' => 500000],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('jurnal_umums', ['nomor' => 'JU-HTTP-1']);

        $this->actingAs($pengguna)
            ->post('/akuntansi/jurnal', [
                'nomor' => 'JU-HTTP-2',
                'tanggal' => '2026-10-15',
                'details' => [
                    ['coa_id' => $kas->id, 'debit' => 500000, 'kredit' => 0],
                    ['coa_id' => $pendapatan->id, 'debit' => 0, 'kredit' => 400000],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseMissing('jurnal_umums', ['nomor' => 'JU-HTTP-2']);
    }

    public function test_pesan_gizi_lewat_http_tersimpan(): void
    {
        $pengguna = $this->buatPengguna(['master_data.view']);
        $menu = MenuMakan::create(['nama' => 'Nasi Tim', 'hari' => 'senin', 'jenis' => 'biasa', 'harga' => 15000]);

        $this->actingAs($pengguna)
            ->post('/gizi', [
                'pasien' => 'Pasien Uji',
                'menu_id' => $menu->id,
                'jumlah' => 2,
                'tanggal' => '2026-10-15',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('gizi_pesan_makans', [
            'pasien' => 'Pasien Uji',
            'menu_id' => $menu->id,
            'jumlah' => 2,
        ]);
    }

    public function test_anjungan_daftar_manual_checkin_dan_posisi_lewat_http(): void
    {
        $pengguna = $this->buatPengguna(['pasien.view']);

        $this->actingAs($pengguna)
            ->post('/anjungan', ['jenis' => 'loket', 'nama_pasien' => 'Walk-in Uji'])
            ->assertRedirect();

        $this->assertDatabaseHas('anjungan_aksis', [
            'jenis' => 'loket',
            'nama_pasien' => 'Walk-in Uji',
            'status' => 'menunggu',
        ]);

        Pasien::create([
            'uuid' => (string) Str::uuid(),
            'no_rm' => '000777',
            'nama' => 'Pasien Checkin',
            'kewarganegaraan' => 'WNI',
        ]);

        $this->actingAs($pengguna)
            ->post('/anjungan/checkin', ['no_rm' => '000777', 'jenis' => 'poli'])
            ->assertRedirect();

        $this->assertDatabaseHas('anjungan_aksis', [
            'no_rm' => '000777',
            'nama_pasien' => 'Pasien Checkin',
        ]);

        $aksi = Aksi::query()->where('nama_pasien', 'Walk-in Uji')->firstOrFail();

        $this->actingAs($pengguna)
            ->get("/anjungan/{$aksi->id}/posisi")
            ->assertRedirect();
    }

    public function test_va_terbit_lewat_http_dari_tagihan_terkunci(): void
    {
        $pengguna = $this->buatPengguna(['kasir.view', 'kasir.virtual_account']);

        $pasien = Pasien::create([
            'uuid' => (string) Str::uuid(),
            'no_rm' => 'RM-VA-1',
            'nama' => 'Pasien VA',
            'kewarganegaraan' => 'WNI',
        ]);

        $pendaftaran = Pendaftaran::create([
            'pasien_id' => $pasien->id,
            'nomor_rm' => $pasien->no_rm,
            'nomor_register' => 'REG-VA-1',
            'tanggal_kujungan' => now()->toDateTimeString(),
            'poli_id' => 1,
            'dokter_id' => 1,
            'Penjamin' => '-',
            'final_hasil' => true,
        ]);

        $layanan = new LayananTagihan;
        $tagihan = $layanan->buatTagihan($pendaftaran);
        $layanan->tambahRincian($tagihan, 'konsultasi', 150000.0);
        $layanan->kunci($tagihan->fresh(), $pengguna->id);

        $this->actingAs($pengguna)
            ->post('/dana/va/terbit', [
                'pembayaran_tagihan_id' => $tagihan->id,
                'akun' => '8888123456',
                'bank' => 'Bank Uji',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('pembayaran_virtual_accounts', [
            'pembayaran_tagihan_id' => $tagihan->id,
            'status' => 'terbit',
        ]);
    }
}
