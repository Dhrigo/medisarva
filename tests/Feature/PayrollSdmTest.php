<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Module\Payroll\Cuti;
use App\Models\Module\Payroll\PegajianGaji;
use App\Models\Module\Payroll\Periode;
use App\Models\User;
use App\Services\Payroll\LayananPayroll;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Uji modul payroll & SDM.
 *
 * Mencakup pegajian gaji idempoten dengan jumlah akhir (jumlah + tunjangan -
 * potongan, minimal nol), penutupan periode, absensi masuk-keluar yang menolak
 * jam keluar tidak lebih maju, serta cuti berstatus bawaan `menunggu`.
 */
final class PayrollSdmTest extends TestCase
{
    use RefreshDatabase;

    public function test_pegajian_menghasilkan_jumlah_final_dan_idempoten(): void
    {
        $layanan = app(LayananPayroll::class);
        $periode = Periode::create(['periode' => '2026-09-01']);
        $user = User::factory()->create();

        $gaji = $layanan->hitungPegajian($periode, $user, 3000000.0, 500000.0, 250000.0);

        $this->assertSame(3250000.0, (float) $gaji->jumlah_final);
        $this->assertSame("PGJ-{$periode->id}-{$user->id}", $gaji->nomor);
        $this->assertDatabaseHas('pegajian_gajis', [
            'nomor' => $gaji->nomor,
            'jumlah' => 3000000,
            'tunjangan' => 500000,
            'potongan' => 250000,
        ]);

        // Penyajian ulang pada periode yang sama tidak menduplikasi baris.
        $gajiLagi = $layanan->hitungPegajian($periode, $user, 3000000.0, 500000.0, 250000.0);

        $this->assertSame($gaji->id, $gajiLagi->id);
        $this->assertSame(1, PegajianGaji::query()->count());
        $this->assertSame($periode->id, $gajiLagi->periode->id);
        $this->assertSame($user->id, $gajiLagi->user->id);

        // Periode yang ditutup terkunci.
        $layanan->tutup($periode);

        $this->assertTrue($periode->refresh()->harga_lock);
    }

    public function test_jumlah_final_minimal_nol_bila_potongan_melebihi_penerimaan(): void
    {
        $layanan = app(LayananPayroll::class);
        $periode = Periode::create(['periode' => '2026-09-02']);
        $user = User::factory()->create();

        $gaji = $layanan->hitungPegajian($periode, $user, 1000000.0, 0.0, 1500000.0);

        $this->assertSame(0.0, (float) $gaji->jumlah_final);
    }

    public function test_absensi_masuk_keluar_berjalan_dan_menolak_jam_lebih_dini(): void
    {
        $layanan = app(LayananPayroll::class);
        $user = User::factory()->create();

        $masuk = $layanan->absen($user, 'masuk', '08:00');

        $this->assertSame('hadir', $masuk->status);
        $this->assertSame('08:00:00', $masuk->jam_masuk);
        $this->assertSame(now()->toDateString(), $masuk->tanggal->toDateString());

        $keluar = $layanan->absen($user, 'keluar', '17:30');

        $this->assertSame('17:30:00', $keluar->jam_keluar);
        $this->assertDatabaseHas('absensis', [
            'user_id' => $user->id,
            'jam_masuk' => '08:00:00',
            'jam_keluar' => '17:30:00',
            'status' => 'hadir',
        ]);

        // Absen keluar dengan jam lebih dini daripada jam masuk ditolak.
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('absensi ditutup');

        $layanan->absen($user, 'keluar', '07:00');
    }

    public function test_cuti_baru_berstatus_default_menunggu(): void
    {
        $user = User::factory()->create();

        $cuti = Cuti::create([
            'user_id' => $user->id,
            'mulai' => '2026-10-13',
            'selesai' => '2026-10-15',
            'jenis' => 'tahunan',
        ]);

        $this->assertSame('menunggu', $cuti->status);
        $this->assertDatabaseHas('cutis', [
            'user_id' => $user->id,
            'mulai' => '2026-10-13',
            'selesai' => '2026-10-15',
            'status' => 'menunggu',
        ]);
    }
}
