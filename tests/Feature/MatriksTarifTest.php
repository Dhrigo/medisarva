<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Master\MatriksTarif\TarifFarmasiKelas;
use App\Models\Master\MatriksTarif\TarifRuang;
use App\Models\Master\MatriksTarif\TarifTindakan;
use App\Models\Module\Master\Data\Medis\Tindakan;
use App\Models\Module\Master\Data\Umum\Penjamin;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Uji matriks tarif rumah tangga.
 *
 * Fokus pada tingkat model: nomor_sk/tanggal_sk tersimpan dan terbaca sebagai
 * tanggal, margin farmasi per penjamin, kunci unik tarif tindakan, serta
 * keterbacaan baris dari tabel master_tarif_ruangs.
 */
final class MatriksTarifTest extends TestCase
{
    use RefreshDatabase;

    private function buatTindakan(): Tindakan
    {
        return Tindakan::create([
            'kode' => 'T'.random_int(1, 999999),
            'nama' => 'Tindakan uji tarif',
            'kategori' => 'umum',
            'tarif_dokter' => '50000',
            'tarif_perawat' => '25000',
            'tarif_total' => '75000',
        ]);
    }

    public function test_tarif_tindakan_dibuat_dengan_nomor_sk(): void
    {
        $tindakan = $this->buatTindakan();
        $penjamin = Penjamin::create(['nama' => 'Umum']);

        $tarif = TarifTindakan::create([
            'tindakan_id' => $tindakan->id,
            'kelas_rawat' => 1,
            'penjamin_id' => $penjamin->id,
            'tarif' => 150000,
            'nomor_sk' => 'SK/123/2026',
            'tanggal_sk' => '2026-01-05',
        ]);

        $this->assertDatabaseHas('master_tarif_tindakans', [
            'tindakan_id' => $tindakan->id,
            'kelas_rawat' => 1,
            'penjamin_id' => $penjamin->id,
            'tarif' => 150000,
            'nomor_sk' => 'SK/123/2026',
            'tanggal_sk' => '2026-01-05',
        ]);
        $this->assertInstanceOf(Carbon::class, $tarif->tanggal_sk);
        $this->assertSame('2026-01-05', $tarif->tanggal_sk->toDateString());
    }

    public function test_nomor_sk_wajib_dibaca_sebagai_tanggal(): void
    {
        $tindakan = $this->buatTindakan();

        $tarif = TarifTindakan::create([
            'tindakan_id' => $tindakan->id,
            'kelas_rawat' => null,
            'penjamin_id' => null,
            'tarif' => 90000,
            'nomor_sk' => 'SK/456/2026',
            'tanggal_sk' => '2026-01-05',
        ]);

        $this->assertInstanceOf(Carbon::class, $tarif->tanggal_sk);
        $this->assertSame('2026-01-05', $tarif->tanggal_sk->format('Y-m-d'));
    }

    public function test_tarif_farmasi_margin_per_penjamin(): void
    {
        $umum = Penjamin::create(['nama' => 'Umum']);
        $bpjs = Penjamin::create(['nama' => 'BPJS']);

        TarifFarmasiKelas::create([
            'penjamin_id' => $umum->id,
            'margin_percent' => 12.5,
            'nomor_sk' => 'SK/789/2026',
            'tanggal_sk' => '2026-02-01',
        ]);
        TarifFarmasiKelas::create([
            'penjamin_id' => $bpjs->id,
            'margin_percent' => 20,
            'nomor_sk' => 'SK/790/2026',
            'tanggal_sk' => '2026-02-01',
        ]);

        $this->assertSame(12.5, TarifFarmasiKelas::query()->where('penjamin_id', $umum->id)->sole()->margin_percent);
        $this->assertSame(20.0, TarifFarmasiKelas::query()->where('penjamin_id', $bpjs->id)->sole()->margin_percent);
    }

    public function test_unik_kunci_tarif_tindakan(): void
    {
        $tindakan = $this->buatTindakan();
        $penjamin = Penjamin::create(['nama' => 'BPJS']);

        TarifTindakan::create([
            'tindakan_id' => $tindakan->id,
            'kelas_rawat' => 1,
            'penjamin_id' => $penjamin->id,
            'tarif' => 100000,
        ]);

        $this->expectException(UniqueConstraintViolationException::class);

        TarifTindakan::create([
            'tindakan_id' => $tindakan->id,
            'kelas_rawat' => 1,
            'penjamin_id' => $penjamin->id,
            'tarif' => 200000,
        ]);
    }

    public function test_audit_dibaca_dari_master_tarif_ruangan(): void
    {
        TarifRuang::create([
            'ruangan' => 'VIP',
            'kelas_rawat' => 1,
            'tarif_hari' => 750000,
            'nomor_sk' => 'SK/321/2026',
            'tanggal_sk' => '2026-03-10',
        ]);

        $baris = TarifRuang::query()->where('ruangan', 'VIP')->sole();

        $this->assertSame(750000.0, $baris->tarif_hari);
        $this->assertSame('SK/321/2026', $baris->nomor_sk);
        $this->assertInstanceOf(Carbon::class, $baris->tanggal_sk);
        $this->assertSame('2026-03-10', $baris->tanggal_sk->toDateString());
        $this->assertNotNull($baris->created_at);
        $this->assertNotNull($baris->updated_at);
    }
}
