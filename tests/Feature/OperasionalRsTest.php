<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Module\Master\Data\Manajemen\Posker;
use App\Models\Module\SDM\Staff;
use App\Models\Operasional\Jenazah;
use App\Models\User;
use App\Support\PeranIzin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Uji CRUD kecil enam modul penunjang rumah sakit.
 *
 * Mencakup pembuatan data tiap modul, status bawaan paket CSSD,
 * alur keluar jenazah, serta akses halaman berizin dan tanpa izin.
 */
final class OperasionalRsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  list<string>  $izin
     */
    private function buatPengguna(array $izin): User
    {
        $user = User::factory()->create();

        foreach (PeranIzin::semuaIzin() as $nama) {
            Permission::firstOrCreate(['name' => $nama, 'guard_name' => 'web']);
        }

        $role = Role::create(['name' => 'Penunjang-'.Str::random(6), 'guard_name' => 'web']);
        $role->syncPermissions($izin);

        $posker = Posker::create(['nama' => 'posker-penunjang']);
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

    /**
     * @return list<string>
     */
    private function izinPenuh(): array
    {
        return [
            'layanan_khusus.view', 'layanan_khusus.kelola',
            'cssd.view', 'cssd.kelola',
            'bank_darah.view', 'bank_darah.kelola',
            'jenazah.view', 'jenazah.kelola',
            'ambulance.view', 'ambulance.kelola',
            'laundry.view', 'laundry.kelola',
        ];
    }

    public function test_layanan_khusus_tersimpan(): void
    {
        $this->actingAs($this->buatPengguna($this->izinPenuh()))
            ->post('/layanan-khusus', [
                'jenis' => 'ICU',
                'nama_ruang' => 'ICU Barat',
                'kapasitas' => 8,
                'terisi' => 3,
                'aktif' => true,
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('layanan_khususes', [
            'jenis' => 'ICU',
            'nama_ruang' => 'ICU Barat',
            'kapasitas' => 8,
        ]);
    }

    public function test_cssd_tersimpan(): void
    {
        $this->actingAs($this->buatPengguna($this->izinPenuh()))
            ->post('/cssd', [
                'nama_paket' => 'Paket Bedah Minor',
                'jenis' => 'instrumen',
                'status' => 'cuci',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('cssd_pakets', [
            'nama_paket' => 'Paket Bedah Minor',
            'status' => 'cuci',
        ]);
    }

    public function test_bank_darah_tersimpan(): void
    {
        $this->actingAs($this->buatPengguna($this->izinPenuh()))
            ->post('/bank-darah', [
                'golongan' => 'O',
                'rhesus' => '+',
                'komponen' => 'PRC',
                'jumlah_kantong' => 12,
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('bank_darahs', [
            'golongan' => 'O',
            'rhesus' => '+',
            'komponen' => 'PRC',
            'jumlah_kantong' => 12,
        ]);
    }

    public function test_jenazah_tersimpan(): void
    {
        $this->actingAs($this->buatPengguna($this->izinPenuh()))
            ->post('/jenazah', [
                'nama' => 'Tn. Karta',
                'tanggal_masuk' => now()->toDateTimeString(),
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('jenazahs', [
            'nama' => 'Tn. Karta',
            'status' => 'dititip',
        ]);
    }

    public function test_ambulance_tersimpan(): void
    {
        $this->actingAs($this->buatPengguna($this->izinPenuh()))
            ->post('/ambulance', [
                'nopol' => 'AB 1234 CD',
                'status' => 'siaga',
                'tarif_per_km' => 5000,
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('ambulances', ['nopol' => 'AB 1234 CD']);
    }

    public function test_laundry_tersimpan(): void
    {
        $this->actingAs($this->buatPengguna($this->izinPenuh()))
            ->post('/laundry', [
                'jenis_linen' => 'Sprei',
                'qty_kotor' => 20,
                'qty_bersih' => 15,
                'tanggal' => today()->toDateString(),
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('laundries', [
            'jenis_linen' => 'Sprei',
            'qty_kotor' => 20,
        ]);
    }

    public function test_cssd_tanpa_status_memakai_kotor(): void
    {
        $this->actingAs($this->buatPengguna($this->izinPenuh()))
            ->post('/cssd', ['nama_paket' => 'Paket Tanpa Status'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('cssd_pakets', [
            'nama_paket' => 'Paket Tanpa Status',
            'status' => 'kotor',
        ]);
    }

    public function test_jenazah_keluar_mengubah_status(): void
    {
        $user = $this->buatPengguna($this->izinPenuh());

        $this->actingAs($user)->post('/jenazah', [
            'nama' => 'Ny. Sarmi',
            'tanggal_masuk' => now()->toDateTimeString(),
        ]);

        $id = Jenazah::where('nama', 'Ny. Sarmi')->value('id');

        $this->actingAs($user)
            ->post("/jenazah/{$id}/keluar", ['status' => 'diambil'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('jenazahs', [
            'id' => $id,
            'status' => 'diambil',
        ]);

        $this->assertNotNull(
            Jenazah::find($id)->tanggal_keluar
        );
    }

    public function test_index_berizin_mengembalikan_200(): void
    {
        $this->actingAs($this->buatPengguna(['layanan_khusus.view']))
            ->get('/layanan-khusus')
            ->assertOk();
    }

    public function test_index_tanpa_izin_mengembalikan_403(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/layanan-khusus')
            ->assertForbidden();
    }
}
