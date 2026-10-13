<?php

namespace Tests\Feature;

use App\Models\Master\Farmasi\MarginPenjaminFarmasi;
use App\Models\Module\Master\Data\Umum\Penjamin;
use App\Services\Apotek\PenarikHargaJual;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PenarikHargaJualTest extends TestCase
{
    use RefreshDatabase;

    /** Dengan margin master SK: harga naik persen dan jejak SK ikut. */
    public function test_margin_menaikkan_harga_dengan_sk(): void
    {
        $penjamin = Penjamin::create(['nama' => 'BPJS Kesehatan']);

        MarginPenjaminFarmasi::create([
            'penjamin_id' => $penjamin->id,
            'margin_percent' => 12.5,
            'nomor_sk' => 'SK-MARGIN-01',
            'tanggal_sk' => '2026-02-01',
        ]);

        $hasil = app(PenarikHargaJual::class)->hargaAkhir(10000.0, $penjamin->id);

        $this->assertSame(11250.0, $hasil['harga']);
        $this->assertSame('margin', $hasil['sumber']);
        $this->assertSame('SK-MARGIN-01', $hasil['nomor_sk']);
        $this->assertSame('2026-02-01', $hasil['tanggal_sk']);
    }

    /** Tanpa margin master: harga dasar tetap dan tidak ada jejak SK. */
    public function test_tanpa_margin_dasar(): void
    {
        $penjamin = Penjamin::create(['nama' => 'Umum']);

        $hasil = app(PenarikHargaJual::class)->hargaAkhir(5000.0, $penjamin->id);

        $this->assertSame(5000.0, $hasil['harga']);
        $this->assertSame('dasar', $hasil['sumber']);
        $this->assertNull($hasil['nomor_sk']);
    }

    /** Penjamin tidak dikirim / harga nol: sumber dasar, tanpa error. */
    public function test_penjamin_null_atau_harga_nol(): void
    {
        $nol = app(PenarikHargaJual::class)->hargaAkhir(0.0, 1);
        $tanpa = app(PenarikHargaJual::class)->hargaAkhir(7500.0);

        $this->assertSame(0.0, $nol['harga']);
        $this->assertSame('dasar', $nol['sumber']);
        $this->assertSame(7500.0, $tanpa['harga']);
    }
}
