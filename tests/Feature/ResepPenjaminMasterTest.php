<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Master\Farmasi\JenisPesertaPenjamin;
use App\Models\Master\Farmasi\MarginPenjaminFarmasi;
use App\Models\Master\Farmasi\PenjaminRuangan;
use App\Models\Master\Resep\FrekuensiAturanResep;
use App\Models\Master\Resep\FrekuensiAturanResepKategori;
use App\Models\Module\Master\Data\Umum\Penjamin;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

/**
 * Uji master aturan frekuensi resep dan master penjamin farmasi.
 *
 * Kelima tabel baru diuji pada lapisan model: penyimpanan aturan frekuensi
 * beserta kategorinya, penolakan margin di luar rentang 0-100 persen pada
 * level mutator, penegakan kunci unik ruangan penjamin, dan jenis peserta.
 */
final class ResepPenjaminMasterTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Aturan frekuensi tersimpan bersama kategorinya dan keduanya terhubung.
     */
    public function test_frekuensi_dan_kategori_tersimpan(): void
    {
        $kategori = FrekuensiAturanResepKategori::create(['nama' => 'Sepekan']);
        $frekuensi = FrekuensiAturanResep::create([
            'nama' => '3x1/hari',
            'tipe' => 'harian',
            'interval_jam' => 8,
            'kategori_id' => $kategori->id,
        ]);

        $this->assertDatabaseHas('master_frekuensi_aturan_reseps', [
            'nama' => '3x1/hari',
            'tipe' => 'harian',
            'interval_jam' => 8,
            'kategori_id' => $kategori->id,
        ]);
        $this->assertSame($kategori->id, $frekuensi->fresh()?->kategori?->id);
        $this->assertSame(8, $frekuensi->interval_jam);
    }

    /**
     * Margin hanya menerima rentang 0-100 persen; 101 dan -5 ditolak mutator.
     */
    public function test_margin_per_penjamin_maksimal_seratus_persen(): void
    {
        $penjamin = Penjamin::create(['nama' => 'Asuransi Pusat']);

        foreach ([101.00, -5.00] as $nilai) {
            $margin = new MarginPenjaminFarmasi;
            $margin->penjamin_id = $penjamin->id;

            try {
                $margin->margin_percent = $nilai;
            } catch (RuntimeException $e) {
                $this->assertStringContainsString('0-100', $e->getMessage());

                continue;
            }

            $this->fail("Margin {$nilai} seharusnya ditolak.");
        }

        $this->assertDatabaseCount('master_margin_penjamin_farmasis', 0);
    }

    /**
     * Margin masuk rentang wajar tersimpan dan terbaca sebagai pecahan.
     */
    public function test_margin_sah_tersimpan(): void
    {
        $penjamin = Penjamin::create(['nama' => 'Perjanjian Kesehatan']);

        $margin = MarginPenjaminFarmasi::create([
            'penjamin_id' => $penjamin->id,
            'margin_percent' => 55.5,
            'nomor_sk' => 'SK-001/2026',
            'tanggal_sk' => '2026-10-13',
        ]);

        $this->assertSame(55.5, $margin->fresh()?->margin_percent);
        $this->assertDatabaseHas('master_margin_penjamin_farmasis', [
            'penjamin_id' => $penjamin->id,
            'nomor_sk' => 'SK-001/2026',
        ]);
    }

    /**
     * Ruangan yang sama pada penjamin dan kelas yang sama ditolak database.
     */
    public function test_penjamin_ruangan_unik(): void
    {
        $penjamin = Penjamin::create(['nama' => 'BPJS Kesehatan']);

        $data = [
            'penjamin_id' => $penjamin->id,
            'ruangan' => 'Bangsal ICU',
            'kelas_rawat' => 3,
        ];

        PenjaminRuangan::create($data + ['nomor_sk' => 'SK-002/2026']);

        $this->expectException(UniqueConstraintViolationException::class);

        PenjaminRuangan::create($data);
    }

    /**
     * Jenis peserta penjamin tersimpan lengkap dengan SK penetapannya.
     */
    public function test_jenis_peserta_tersimpan(): void
    {
        $penjamin = Penjamin::create(['nama' => 'Asuransi Daerah']);

        JenisPesertaPenjamin::create([
            'penjamin_id' => $penjamin->id,
            'jenis' => 'DiriSendiri',
            'nomor_sk' => 'SK-003/2026',
            'tanggal_sk' => '2026-10-13',
        ]);

        $this->assertDatabaseHas('master_jenis_peserta_penjamins', [
            'penjamin_id' => $penjamin->id,
            'jenis' => 'DiriSendiri',
            'nomor_sk' => 'SK-003/2026',
        ]);
    }
}
