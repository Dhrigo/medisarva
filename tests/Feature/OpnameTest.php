<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Gudang\StatusOpname;
use App\Exceptions\OpnameException;
use App\Services\Gudang\LayananOpname;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class OpnameTest extends TestCase
{
    use RefreshDatabase;

    private LayananOpname $opname;

    protected function setUp(): void
    {
        parent::setUp();

        $this->opname = new LayananOpname;
    }

    private function barangStok(float $qty): array
    {
        $r = DB::table('gudang_barangs')->insertGetId([
            'kode' => 'B-'.rand(1, 999), 'nama' => 'Barang', 'kategori' => '1', 'aktif' => true,
        ]);
        $s = DB::table('gudang_stoks')->insertGetId([
            'gudang_barang_id' => $r, 'ruang' => 'Ruang A', 'stok' => $qty,
        ]);

        return ['barang' => $r, 'stok' => $s, 'dikunjungan' => $r];
    }

    public function test_opname_tersimpan_proses(): void
    {
        $o = $this->opname->buat('Ruang A', 'Opname awal', null);

        $this->assertSame(StatusOpname::Proses, $o->status);
    }

    public function test_finalkan_menghasilkan_mutasi_penyesuaian(): void
    {
        $k = $this->barangStok(100);
        $o = $this->opname->buat('Ruang A', null, null);

        $this->opname->finalkan($o, [
            ['gudang_stok_id' => $k['stok'], 'qty_hasil' => 92],
        ], 7);

        $stok = DB::table('gudang_stoks')->where('id', $k['stok'])->value('stok');

        $this->assertSame(92.0, (float) $stok);

        $m = DB::table('gudang_mutasi_stoks')->where('referensi_tipe', 'gudang_opname')->first();
        $this->assertNotNull($m);
        $this->assertSame('penyesuaian', $m->tipe);
        $this->assertSame(100.0, (float) $m->qty_sebelum);
        $this->assertSame(92.0, (float) $m->qty_sesudah);
        $this->assertNull($m->dibalik_oleh);
    }

    public function test_finalkan_tanpa_hasil_ditolak(): void
    {
        $o = $this->opname->buat('Ruang A', null, null);

        $this->expectException(OpnameException::class);
        $this->expectExceptionMessage('daftar hitung');

        $this->opname->finalkan($o, [], null);
    }

    public function test_finalkan_dua_kali_ditolak(): void
    {
        $k = $this->barangStok(50);
        $o = $this->opname->buat('Ruang A', null, null);

        $this->opname->finalkan($o, [['gudang_stok_id' => $k['stok'], 'qty_hasil' => 50]], 8);

        $this->expectException(OpnameException::class);
        $this->expectExceptionMessage('final');

        $this->opname->finalkan($o->fresh(), [['gudang_stok_id' => $k['stok'], 'qty_hasil' => 50]], 8);
    }

    public function test_opname_sudah_final_tidak_bisa_dibatalkan(): void
    {
        $k = $this->barangStok(100);
        $o = $this->opname->buat('Ruang A', null, null);
        $this->opname->finalkan($o, [['gudang_stok_id' => $k['stok'], 'qty_hasil' => 100]], null);

        $this->expectException(OpnameException::class);
        $this->expectExceptionMessage('final');

        $this->opname->batalkan($o->fresh(), 'Batal');
    }

    public function test_batal_setelah_mutasi_ditolak(): void
    {
        $o = $this->opname->buat('Ruang A', null, null);
        $this->opname->batalkan($o, 'Dibatalkan');

        $this->expectException(OpnameException::class);
        $this->expectExceptionMessage('batal');

        $this->opname->finalkan($o->fresh(), [], null);
    }

    public function test_alasan_wajib_batal(): void
    {
        $o = $this->opname->buat('Ruang A', null, null);

        $this->expectException(OpnameException::class);
        $this->expectExceptionMessage('wajib');

        $this->opname->batalkan($o, '  ');
    }

    public function test_selisih_nol_tidak_membuat_mutasi(): void
    {
        $k = $this->barangStok(40);
        $o = $this->opname->buat('Ruang A', null, null);

        $this->opname->finalkan($o, [['gudang_stok_id' => $k['stok'], 'qty_hasil' => 40]], null);

        $this->assertSame(0, DB::table('gudang_mutasi_stoks')->count());
    }
}
