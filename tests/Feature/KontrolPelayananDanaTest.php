<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\JenisSurat;
use App\Models\Module\Master\Data\Manajemen\Posker;
use App\Models\Module\Pasien\Pasien;
use App\Models\Module\Pemdaftaran\Pendaftaran as PendaftaranAlias;
use App\Models\Module\SDM\Staff;
use App\Models\Pembayaran\Piutang;
use App\Models\User;
use App\Support\PeranIzin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Uji kontroler baru Fase D: surat, skala, rekonsiliasi, dana, lisensi.
 *
 * Halaman harus terlindungi izin (403 tanpa peran) dan mengalir ke layanan
 * domain dengan benar saat peran memimpi pas.
 */
final class KontrolPelayananDanaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (PeranIzin::semuaIzin() as $izin) {
            Permission::firstOrCreate(['name' => $izin, 'guard_name' => 'web']);
        }
    }

    private function pengguna(): User
    {
        $user = User::factory()->create();

        $posker = Posker::create(['nama' => 'Penguji Kontrol']);

        $peran = Role::create(['name' => 'Admin', 'guard_name' => 'web']);
        $peran->givePermissionTo(PeranIzin::semuaIzin());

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

        return $user;
    }

    private function tanggungan(): array
    {
        $pasien = Pasien::create([
            'uuid' => (string) Str::uuid(),
            'no_rm' => 'RM-'.Str::upper(Str::random(8)),
            'nama' => 'Pasien Kontrol UI',
            'kewarganegaraan' => 'WNI',
        ]);

        $pendaftaran = PendaftaranAlias::create([
            'pasien_id' => $pasien->id,
            'nomor_rm' => $pasien->no_rm,
            'nomor_register' => 'REG-'.Str::upper(Str::random(6)),
            'tanggal_kujungan' => now()->toDateTimeString(),
            'poli_id' => 1,
            'dokter_id' => 1,
            'Penjamin' => '-',
            'final_hasil' => true,
        ]);

        return [$pasien, $pendaftaran];
    }

    public function test_halaman_surat_dan_skala_bertahan_pengguna_admin(): void
    {
        $user = $this->pengguna();

        $this->actingAs($user)->get('/surat')->assertOk();
        $this->actingAs($user)->get('/skala')->assertOk();
    }

    public function test_halaman_dana_dan_lisensi_bertahan(): void
    {
        $user = $this->pengguna();

        $this->actingAs($user)->get('/dana')->assertOk();
        $this->actingAs($user)->get('/sdm/lisensi')->assertOk();
    }

    public function test_halaman_rekonsiliasi_bertahan(): void
    {
        $user = $this->pengguna();

        $this->actingAs($user)->get('/rawat-inap/rekonsiliasi')->assertOk();
    }

    public function test_halaman_grouping_inacbg_bertahan(): void
    {
        $user = $this->pengguna();

        $this->actingAs($user)->get('/inacbg/grouping')->assertOk();
        $this->actingAs($user)->get('/berkas-klaim')->assertOk();
        $this->actingAs($user)->get('/satu-sehat/antrean')->assertOk();
    }

    public function test_halaman_surat_ditolak_tanpa_izin(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/surat')->assertForbidden();
    }

    public function test_penerbitan_surat_menulis_via_layanan(): void
    {
        [$pasien, $pendaftaran] = $this->tanggungan();
        $user = $this->pengguna();

        $respons = $this->actingAs($user)->post('/surat', [
            'pendaftaran_id' => $pendaftaran->id,
            'jenis' => JenisSurat::SAKIT->value,
            'detail' => ['mulai' => today(), 'jumlah_hari' => 2, 'diagnosis' => 'ISPA'],
        ]);

        $respons->assertRedirect();

        $this->assertDatabaseHas('surats', [
            'pendaftaran_id' => $pendaftaran->id,
            'jenis' => 'sakit',
        ]);
    }

    public function test_piutang_diterima_dan_terbayar_via_endpoint(): void
    {
        [$pasien, $pendaftaran] = $this->tanggungan();
        $user = $this->pengguna();

        $respons = $this->actingAs($user)->post('/dana/piutang', [
            'pasien_id' => $pasien->id,
            'total' => 250000,
            'keterangan' => 'Sisa tagihan',
        ]);

        $respons->assertRedirect();

        $this->assertDatabaseHas('pembayaran_piutangs', [
            'pasien_id' => $pasien->id,
            'total' => 250000,
            'terbayar' => 0,
        ]);

        $piutang = Piutang::first();

        $this->actingAs($user)->post("/dana/piutang/{$piutang->id}/angsur", ['nominal' => 250000])
            ->assertRedirect();

        $this->assertDatabaseHas('pembayaran_piutangs', [
            'id' => $piutang->id,
            'status' => 'selesai',
            'terbayar' => 250000,
        ]);
    }
}
