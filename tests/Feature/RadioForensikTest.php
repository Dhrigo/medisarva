<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Controllers\Forensik\Visum_Controller;
use App\Http\Controllers\Radio\Radioterapi_Controller;
use App\Models\Forensik\VisumForensik;
use App\Models\Module\Master\Data\Manajemen\Posker;
use App\Models\Module\SDM\Staff;
use App\Models\Radio\RadioterapiJadwal;
use App\Models\User;
use App\Services\Forensik\LayananVisum;
use App\Services\Radio\LayananRadioterapi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Uji modul radioterapi (+nuklir) dan forensik/visum.
 */
final class RadioForensikTest extends TestCase
{
    use RefreshDatabase;

    private LayananRadioterapi $radio;

    private LayananVisum $visum;

    protected function setUp(): void
    {
        parent::setUp();

        $this->radio = new LayananRadioterapi;
        $this->visum = new LayananVisum;

        $this->daftarkanRute();
    }

    private function daftarkanRute(): void
    {
        if (Route::has('radioterapi.index') && Route::has('forensik.index')) {
            return;
        }

        Route::middleware(['web', 'auth'])->group(function (): void {
            if (! Route::has('radioterapi.index')) {
                Route::get('/radioterapi', [Radioterapi_Controller::class, 'index'])->name('radioterapi.index');
            }
            if (! Route::has('radioterapi.store')) {
                Route::post('/radioterapi', [Radioterapi_Controller::class, 'store'])->name('radioterapi.store');
            }
            if (! Route::has('radioterapi.selesai')) {
                Route::post('/radioterapi/{id}/selesai', [Radioterapi_Controller::class, 'selesai'])->name('radioterapi.selesai');
            }
            if (! Route::has('radioterapi.batal')) {
                Route::post('/radioterapi/{id}/batal', [Radioterapi_Controller::class, 'batal'])->name('radioterapi.batal');
            }
            if (! Route::has('forensik.index')) {
                Route::get('/forensik', [Visum_Controller::class, 'index'])->name('forensik.index');
            }
            if (! Route::has('forensik.store')) {
                Route::post('/forensik', [Visum_Controller::class, 'store'])->name('forensik.store');
            }
            if (! Route::has('forensik.final')) {
                Route::post('/forensik/{id}/final', [Visum_Controller::class, 'finalkan'])->name('forensik.final');
            }
        });
    }

    private function buatPengguna(array $izin): User
    {
        $user = User::factory()->create();

        $peran = Role::create(['name' => 'RadioForensikUji'.Str::random(6), 'guard_name' => 'web']);

        foreach ($izin as $namaIzin) {
            $peran->givePermissionTo(Permission::firstOrCreate(['name' => $namaIzin, 'guard_name' => 'web']));
        }

        $posker = Posker::create(['nama' => 'Posker-'.Str::random(6)]);
        $posker->roles()->attach($peran->id);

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

    public function test_fraksi_sequential_diterima(): void
    {
        $pertama = $this->radio->jadwalkan([
            'pasien_id' => 101,
            'tanggal' => '2026-10-15',
            'fraksi_ke' => 1,
            'dosis_gray' => 2.0,
            'jenis' => 'eksternal',
        ]);

        $kedua = $this->radio->jadwalkan([
            'pasien_id' => 101,
            'tanggal' => '2026-10-16',
            'fraksi_ke' => 2,
            'dosis_gray' => 2.0,
            'jenis' => 'braki',
        ]);

        $this->assertSame(1, $pertama->fraksi_ke);
        $this->assertSame(2, $kedua->fraksi_ke);
        $this->assertSame('terjadwal', $kedua->status);
    }

    public function test_fraksi_loncat_ditolak(): void
    {
        $this->radio->jadwalkan([
            'pasien_id' => 102,
            'tanggal' => '2026-10-15',
            'fraksi_ke' => 1,
            'dosis_gray' => 1.8,
            'jenis' => 'nuklir',
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('berurutan');

        $this->radio->jadwalkan([
            'pasien_id' => 102,
            'tanggal' => '2026-10-16',
            'fraksi_ke' => 3,
            'dosis_gray' => 1.8,
            'jenis' => 'nuklir',
        ]);
    }

    public function test_selesaikan_dan_batalkan_hanya_dari_terjadwal(): void
    {
        $jadwal = $this->radio->jadwalkan([
            'pasien_id' => 103,
            'tanggal' => '2026-10-15',
            'fraksi_ke' => 1,
            'dosis_gray' => 2.0,
            'jenis' => 'eksternal',
        ]);

        $this->assertSame('selesai', $this->radio->selesaikan($jadwal)->status);

        try {
            $this->radio->batalkan($jadwal->fresh());
            $this->fail('Pembatalan setelah selesai harus ditolak.');
        } catch (RuntimeException $galat) {
            $this->assertStringContainsString('terjadwal', $galat->getMessage());
        }

        try {
            $this->radio->selesaikan($jadwal->fresh());
            $this->fail('Penyelesaian ganda harus ditolak.');
        } catch (RuntimeException $galat) {
            $this->assertStringContainsString('terjadwal', $galat->getMessage());
        }
    }

    public function test_visum_no_surat_otomatis_dan_unik(): void
    {
        $pertama = $this->visum->buat([
            'nama' => 'Korban Satu',
            'tanggal' => '2026-10-15',
            'jenis' => 'hidup',
        ]);

        $kedua = $this->visum->buat([
            'nama' => 'Korban Dua',
            'tanggal' => '2026-10-16',
            'jenis' => 'mati',
        ]);

        $this->assertMatchesRegularExpression('/^VRM\/2026\/10\/\d{3}$/', $pertama->no_surat);
        $this->assertMatchesRegularExpression('/^VRM\/2026\/10\/\d{3}$/', $kedua->no_surat);
        $this->assertNotSame($pertama->no_surat, $kedua->no_surat);
    }

    public function test_final_mengunci_edit(): void
    {
        $visum = $this->visum->buat([
            'nama' => 'Korban Kunci',
            'tanggal' => '2026-10-15',
            'jenis' => 'hidup',
        ]);

        $this->assertSame('final', $this->visum->finalkan($visum)->status);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('terkunci');

        $this->visum->ubah($visum->fresh(), ['hasil' => 'diubah setelah final']);
    }

    public function test_store_http_radioterapi_dan_visum(): void
    {
        $user = $this->buatPengguna(['radioterapi.view', 'radioterapi.jadwal', 'forensik.view', 'forensik.create']);

        $this->actingAs($user)
            ->post('/radioterapi', [
                'pasien_id' => 201,
                'tanggal' => '2026-10-15',
                'fraksi_ke' => 1,
                'dosis_gray' => 2.0,
                'jenis' => 'eksternal',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('radioterapi_jadwals', [
            'pasien_id' => 201,
            'fraksi_ke' => 1,
            'status' => 'terjadwal',
        ]);

        $this->actingAs($user)
            ->post('/forensik', [
                'nama' => 'Korban HTTP',
                'tanggal' => '2026-10-15',
                'jenis' => 'mati',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $tersimpan = VisumForensik::where('nama', 'Korban HTTP')->firstOrFail();
        $this->assertStringStartsWith('VRM/2026/10/', $tersimpan->no_surat);

        $this->actingAs($user)
            ->post("/forensik/{$tersimpan->id}/final")
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('final', $tersimpan->fresh()->status);

        $jadwal = RadioterapiJadwal::where('pasien_id', 201)->firstOrFail();

        $this->actingAs($user)
            ->post("/radioterapi/{$jadwal->id}/selesai")
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('selesai', $jadwal->fresh()->status);
    }

    public function test_index_200_berizin(): void
    {
        $user = $this->buatPengguna(['radioterapi.view', 'forensik.view']);

        $this->actingAs($user)->get('/radioterapi')->assertOk();
        $this->actingAs($user)->get('/forensik')->assertOk();
    }

    public function test_index_403_tanpa_izin(): void
    {
        $user = $this->buatPengguna([]);

        $this->actingAs($user)->get('/radioterapi')->assertForbidden();
        $this->actingAs($user)->get('/forensik')->assertForbidden();
    }
}
