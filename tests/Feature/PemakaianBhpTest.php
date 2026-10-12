<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Exceptions\StokApotekTidakCukupException;
use App\Models\Gudang\GudangBarang;
use App\Models\Gudang\GudangStok;
use App\Models\Gudang\MutasiStok;
use App\Services\Gudang\LayananPemakaianBhp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Uji pemakaian BHP beserta ledger stok.
 *
 * Poin penting yang membedakan dari SIMGOS: input pengeluaran langsung menjadi
 * mutasi hingga stok berkurang, tanpa pencatatan ganda.
 */
final class PemakaianBhpTest extends TestCase
{
    use RefreshDatabase;

    private LayananPemakaianBhp $layanan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->layanan = new LayananPemakaianBhp;
    }

    private function barang(string $kode = 'ALKES001', string $nama = 'Sarung Tangan'): GudangBarang
    {
        return GudangBarang::create([
            'kode' => $kode,
            'nama' => $nama,
            'kategori' => '2',
            'satuan' => 'pasang',
            'aktif' => true,
        ]);
    }

    private function stok(GudangBarang $barang, string $masaBerlaku, float $qty, string $ruang = 'Ruang A'): GudangStok
    {
        return GudangStok::create([
            'gudang_barang_id' => $barang->id,
            'ruang' => $ruang,
            'masa_berlaku' => $masaBerlaku,
            'stok' => $qty,
        ]);
    }

    public function test_barang_baru_tanpa_stok_ditolak(): void
    {
        $this->barang('NONEXIST');

        $this->expectException(StokApotekTidakCukupException::class);

        $this->layanan->keluarkan(['NONEXIST' => 10], null, null, null);
    }

    public function test_pemakaian_mengurangkan_stok_dan_menyimpan_mutasi(): void
    {
        $barang = $this->barang();
        $stok = $this->stok($barang, '2028-01-01', 100);

        $mutasi = $this->layanan->keluarkan(
            ['ALKES001' => 20],
            null,
            'Ruang A',
            7,
        );

        $stok->refresh();

        $this->assertSame(80.0, $stok->stok);
        $this->assertSame(1, count($mutasi));
        $this->assertSame('keluar', $mutasi[0]->tipe);
        $this->assertSame(20.0, $mutasi[0]->qty);
        $this->assertSame(100.0, $mutasi[0]->qty_sebelum);
        $this->assertSame(80.0, $mutasi[0]->qty_sesudah);
        $this->assertSame(7, $mutasi[0]->user_input);
        $this->assertSame('pemakaian_bhp', $mutasi[0]->referensi_tipe);
    }

    public function test_batch_kedaluwarsa_terdekat_dipakai_dulu(): void
    {
        $barang = $this->barang('OBAT001', 'Paracetamol');
        $this->stok($barang, '2027-01-01', 50, 'Ruang A');
        $this->stok($barang, '2026-05-01', 50, 'Ruang A');
        $this->stok($barang, '2028-01-01', 50, 'Ruang A');

        $mutasi = $this->layanan->keluarkan(['OBAT001' => 60], null, 'Ruang A', null);

        $stok2026 = GudangStok::where('masa_berlaku', '2026-05-01')->first();
        $stok2027 = GudangStok::where('masa_berlaku', '2027-01-01')->first();
        $stok2028 = GudangStok::where('masa_berlaku', '2028-01-01')->first();

        $this->assertSame(0.0, $stok2026->stok, 'Batch 2026 pakai dulu hingga habis.');
        $this->assertSame(40.0, $stok2027->stok, 'Sisa 10 diambil dari batch 2027.');
        $this->assertSame(50.0, $stok2028->stok);
        $this->assertSame(2, count($mutasi));
    }

    public function test_stok_tidak_mencukupi_menolak(): void
    {
        $barang = $this->barang('ALKES001');
        $this->stok($barang, '2028-01-01', 15);

        try {
            $this->layanan->keluarkan(['ALKES001' => 20], null, null, null);
            $this->fail('Harus ditolak.');
        } catch (StokApotekTidakCukupException $galat) {
            $this->assertSame('ALKES001', $galat->kodeBarang);
            $this->assertSame(20.0, $galat->diminta);
            $this->assertSame(15.0, $galat->tersedia);
        }

        $this->assertSame(15.0, GudangStok::first()->stok, 'Stok tidak boleh berubah.');
        $this->assertSame(0, MutasiStok::count(), 'Ledger tidak boleh menambah baris.');
    }

    public function test_qty_lebih_dari_nol_saja_diproses(): void
    {
        $barang = $this->barang();
        $this->stok($barang, '2028-01-01', 50);

        $mutasi = $this->layanan->keluarkan(
            ['ALKES001' => 10, 'TIDAKADA' => 0],
            null,
            null,
            null,
        );

        $this->assertSame(1, count($mutasi));
    }

    public function test_stok_dianggap_tersedia_hanya_di_ruang_ya_kemarin_terbatas(): void
    {
        $barang = $this->barang();

        // Stok hanya di ruang lain.
        $this->stok($barang, '2028-01-01', 100, 'Ruang B');

        try {
            $this->layanan->keluarkan(['ALKES001' => 10], null, 'Ruang A', null);
            $this->fail('Harus ditolak.');
        } catch (StokApotekTidakCukupException $galat) {
            $this->assertSame(0.0, $galat->tersedia);
        }

        $this->assertSame(
            100.0,
            GudangStok::where('masa_berlaku', '2028-01-01')->where('ruang', 'Ruang B')->first()->stok,
        );
    }

    public function test_referensi_pemakaian_bhp_bila_tanpa_pendaftaran(): void
    {
        $barang = $this->barang();
        $stok = $this->stok($barang, '2028-01-01', 50);

        $mutasi = $this->layanan->keluarkan(['ALKES001' => 5], null, null, null);

        $this->assertSame('pemakaian_bhp', $mutasi[0]->referensi_tipe);
        $this->assertNull($mutasi[0]->referensi_id);
        $this->assertSame($stok->id, $mutasi[0]->gudang_stok_id);
    }

    public function test_ruang_optional_mengelompokkan_batch(): void
    {
        $barang = $this->barang();
        $this->stok($barang, '2028-01-01', 30, 'Ruang A');
        $stokB = $this->stok($barang, '2028-01-01', 30, 'Ruang B');

        $this->layanan->keluarkan(['ALKES001' => 5], null, 'Ruang B', null);

        $stokB->refresh();

        $this->assertSame(25.0, $stokB->stok);
    }
}
