<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Apotek\StatusResep;
use App\Exceptions\PelanggaranKeselamatanException;
use App\Exceptions\StokApotekTidakCukupException;
use App\Models\Apotek\Resep;
use App\Models\Apotek\RestriksiHariObat;
use App\Models\Apotek\StokMutasi;
use App\Models\User;
use App\Services\Apotek\PengurangStokApotek;
use App\Services\Apotek\PenyerahObat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Uji pengurangan stok saat obat diserahkan.
 *
 * Yang diuji adalah bagian yang paling rawan: pengurangan stok terjadi di luar
 * transaksi verifikasi sehingga harus benar-benar atomik, dan pilihan batch
 * harus mengikuti kedaluwarsa terdekat.
 */
final class PenyerahanObatTest extends TestCase
{
    use RefreshDatabase;

    private Resep $resep;

    private User $apoteker;

    protected function setUp(): void
    {
        parent::setUp();

        $this->apoteker = User::factory()->create();

        $this->resep = Resep::create([
            'episode_type' => 'pendaftaran',
            'episode_id' => 1,
            'tanggal' => '2026-10-14 08:00:00',
            'formularium' => 3,
            'status' => StatusResep::Diverifikasi,
        ]);
    }

    private function tambahItem(string $kode, float $qty, string $nama = 'Amoksisilin'): void
    {
        $this->resep->items()->create([
            'kode_barang' => $kode,
            'nama_barang' => $nama,
            'qty' => $qty,
            'satuan' => 'tablet',
            'ruang_id' => 1,
            'asal_resep' => 'P',
        ]);
    }

    private function tambahBatch(string $kode, string $qty, string $expired): int
    {
        return DB::table('stok_apoteks')->insertGetId([
            'kode_obat' => $kode,
            'nama_obat' => $kode,
            'qty' => $qty,
            'satuan' => 'tablet',
            'expired' => $expired,
            'user_input' => 'pengujian',
        ]);
    }

    private function stok(string $kode, string $expired): float
    {
        return (float) DB::table('stok_apoteks')
            ->where('kode_obat', $kode)
            ->where('expired', $expired)
            ->value(DB::raw('CAST(qty AS DECIMAL(12,4))'));
    }

    // --- Pengurangan dasar ---

    public function test_stok_berkurang_saat_diserahkan(): void
    {
        $this->tambahItem('AMOX', 30);
        $this->tambahBatch('AMOX', '100', '2028-01-01');

        app(PenyerahObat::class)->serahkan($this->resep, $this->apoteker->id);

        $this->assertSame(70.0, $this->stok('AMOX', '2028-01-01'));
    }

    public function test_ledger_mencatat_saldo_sebelum_dan_sesudah(): void
    {
        $this->tambahItem('AMOX', 30);
        $this->tambahBatch('AMOX', '100', '2028-01-01');

        app(PenyerahObat::class)->serahkan($this->resep, $this->apoteker->id);

        $mutasi = StokMutasi::first();

        $this->assertSame('keluar', $mutasi->tipe);
        $this->assertSame(30.0, $mutasi->qty);
        $this->assertSame(100.0, $mutasi->qty_sebelum);
        $this->assertSame(70.0, $mutasi->qty_sesudah);
        $this->assertSame('apotek_resep', $mutasi->referensi_tipe);
        $this->assertSame($this->apoteker->id, $mutasi->user_input);
    }

    // --- Urutan batch ---

    public function test_batch_terdepan_dipakai_dulu(): void
    {
        $this->tambahItem('AMOX', 30);

        // Disisipkan terbalik agar urutan fisik tidak menentukan.
        $this->tambahBatch('AMOX', '50', '2029-01-01');
        $this->tambahBatch('AMOX', '50', '2026-06-01');
        $this->tambahBatch('AMOX', '50', '2027-01-01');

        app(PenyerahObat::class)->serahkan($this->resep, $this->apoteker->id);

        $this->assertSame(20.0, $this->stok('AMOX', '2026-06-01'), 'Batch terdekat kedaluwarsa harus pertama.');
        $this->assertSame(50.0, $this->stok('AMOX', '2027-01-01'));
        $this->assertSame(50.0, $this->stok('AMOX', '2029-01-01'));
    }

    public function test_melewati_ke_batch_berikutnya_bila_tidak_cukup(): void
    {
        $this->tambahItem('AMOX', 80);
        $this->tambahBatch('AMOX', '30', '2026-06-01');
        $this->tambahBatch('AMOX', '100', '2027-01-01');

        app(PenyerahObat::class)->serahkan($this->resep, $this->apoteker->id);

        $this->assertSame(0.0, $this->stok('AMOX', '2026-06-01'));
        $this->assertSame(50.0, $this->stok('AMOX', '2027-01-01'));
        $this->assertSame(2, StokMutasi::count());
    }

    // --- Stok tidak cukup ---

    public function test_stok_tidak_cukup_menolak_dan_tidak_mengubah_apapun(): void
    {
        $this->tambahItem('AMOX', 150);
        $this->tambahBatch('AMOX', '100', '2028-01-01');

        try {
            app(PenyerahObat::class)->serahkan($this->resep, $this->apoteker->id);
            $this->fail('Harus ditolak.');
        } catch (PelanggaranKeselamatanException $exception) {
            $this->assertStringContainsString('melebihi stok', $exception->getMessage());
        }

        // Stok harus utuh dan ledger kosong.
        $this->assertSame(100.0, $this->stok('AMOX', '2028-01-01'));
        $this->assertSame(0, StokMutasi::count());
    }

    public function test_stok_nol_ditolak(): void
    {
        $this->tambahItem('AMOX', 10);
        $this->tambahBatch('AMOX', '0', '2028-01-01');

        $this->expectException(PelanggaranKeselamatanException::class);

        app(PenyerahObat::class)->serahkan($this->resep, $this->apoteker->id);
    }

    public function test_pengurang_menolak_langsung_saat_stok_hilang_saat_antre(): void
    {
        // Kasus balapan: stok cukup saat gerbang dijalankan, lalu habis sebelum
        // pengurangan. Penjaga inilah yang menangkap, bukan gerbang.
        $this->tambahBatch('AMOX', '5', '2028-01-01');

        try {
            app(PengurangStokApotek::class)->kurangi(
                ['AMOX' => 10],
                'apotek_resep',
                1,
                'pendaftaran:1',
                $this->apoteker->id,
            );
            $this->fail('Harus ditolak.');
        } catch (StokApotekTidakCukupException $exception) {
            $this->assertSame('AMOX', $exception->kodeBarang);
            $this->assertSame(10.0, $exception->diminta);
            $this->assertSame(5.0, $exception->tersedia);
        }

        $this->assertSame(5.0, $this->stok('AMOX', '2028-01-01'), 'Stok tidak boleh berkurang.');
        $this->assertSame(0, StokMutasi::count());
    }

    // -- Syarat status ---

    public function test_resep_bukan_diverifikasi_tidak_boleh_diserahkan(): void
    {
        $this->resep->update(['status' => StatusResep::Draf]);
        $this->tambahItem('AMOX', 10);
        $this->tambahBatch('AMOX', '100', '2028-01-01');

        $this->expectException(PelanggaranKeselamatanException::class);

        app(PenyerahObat::class)->serahkan($this->resep->fresh(), $this->apoteker->id);
    }

    public function test_resep_kosong_tidak_boleh_diserahkan(): void
    {
        $this->tambahBatch('AMOX', '100', '2028-01-01');

        $this->expectException(PelanggaranKeselamatanException::class);

        app(PenyerahObat::class)->serahkan($this->resep, $this->apoteker->id);
    }

    // --- Gerbang dijalankan ulang ---

    public function test_gerbang_dijalankan_ulang_saat_penyerahan(): void
    {
        // Restriksi dibuat setelah resep diverifikasi; surrender harus
        // pervifikasi ulang sehingga stok tidak keluar untuk aturan baru.
        RestriksiHariObat::create(['kode_barang' => 'AMOX', 'hari' => 2]);
        $this->tambahItem('AMOX', 10);
        $this->tambahBatch('AMOX', '100', '2028-01-01');

        $this->expectException(PelanggaranKeselamatanException::class);

        try {
            app(PenyerahObat::class)->serahkan($this->resep, $this->apoteker->id);
        } finally {
            $this->assertSame(100.0, $this->stok('AMOX', '2028-01-01'));
        }
    }

    // --- Pengembalian ---

    public function test_pengembalian_mengembalikan_stok(): void
    {
        $this->tambahItem('AMOX', 30);
        $this->tambahBatch('AMOX', '100', '2028-01-01');

        $penyerah = app(PenyerahObat::class);
        $penyerah->serahkan($this->resep, $this->apoteker->id);
        $this->assertSame(70.0, $this->stok('AMOX', '2028-01-01'));

        $penyerah->kembalikan($this->resep, $this->apoteker->id, 'Resep dibatalkan');

        $this->assertSame(100.0, $this->stok('AMOX', '2028-01-01'));
    }

    public function test_pengembalian_tidak_menggandakan_stok(): void
    {
        $this->tambahItem('AMOX', 30);
        $this->tambahBatch('AMOX', '100', '2028-01-01');

        $penyerah = app(PenyerahObat::class);
        $penyerah->serahkan($this->resep, $this->apoteker->id);
        $penyerah->kembalikan($this->resep, $this->apoteker->id, 'Resep dibatalkan');

        $kedua = $penyerah->kembalikan($this->resep, $this->apoteker->id, 'Pengembalian kedua');

        $this->assertSame([], $kedua, 'Pengembalian kedua tidak boleh menambah stok lagi.');
        $this->assertSame(100.0, $this->stok('AMOX', '2028-01-01'));
    }

    public function test_pelanggaran_boleh_dilewati_menghalangi_tanpa_bypass(): void
    {
        // Regresi: implementasi lama menganggap aturan yang boleh dilewati sebagai
        // "tidak memblokir sama sekali". Akibatnya restriksi hari dapat terdorong
        // saat penyerahan tanpa siapa pun menyetujui, dan stok tetap berkurang.
        RestriksiHariObat::create(['kode_barang' => 'AMOX', 'hari' => 2]);
        $this->tambahItem('AMOX', 10);
        $this->tambahBatch('AMOX', '100', '2028-01-01');

        try {
            app(PenyerahObat::class)->serahkan($this->resep, $this->apoteker->id);
            $this->fail('Harus ditolak tanpa bypass.');
        } catch (PelanggaranKeselamatanException $exception) {
            $this->assertStringContainsString('hari', $exception->getMessage());
        }

        $this->assertSame(100.0, $this->stok('AMOX', '2028-01-01'), 'Stok tidak boleh berkurang.');
    }

    public function test_pelanggaran_boleh_dilewati_lolos_dengan_bypass_bersurat(): void
    {
        RestriksiHariObat::create(['kode_barang' => 'AMOX', 'hari' => 2]);
        $this->tambahItem('AMOX', 10);
        $this->tambahBatch('AMOX', '100', '2028-01-01');

        app(PenyerahObat::class)->serahkan(
            $this->resep,
            $this->apoteker->id,
            [0],
            'Pasien perlu antibiotik hari ini',
        );

        $this->assertSame(90.0, $this->stok('AMOX', '2028-01-01'));
    }

    public function test_penanda_pembalikan_hanya_terisi_sekali(): void
    {
        $this->tambahItem('AMOX', 10);
        $this->tambahBatch('AMOX', '100', '2028-01-01');

        $penyerah = app(PenyerahObat::class);
        $penyerah->serahkan($this->resep, $this->apoteker->id);

        $asli = StokMutasi::where('tipe', 'keluar')->first();

        $this->assertNull($asli->dibalik_oleh);

        $penyerah->kembalikan($this->resep, $this->apoteker->id, 'Dibatalkan');

        $asli->refresh();

        $pembalikan = StokMutasi::where('tipe', 'penyesuaian')->first();

        $this->assertSame($pembalikan->id, $asli->dibalik_oleh);
    }

    public function test_ledger_tidak_boleh_diubah_kecuali_penanda(): void
    {
        $this->tambahItem('AMOX', 10);
        $this->tambahBatch('AMOX', '100', '2028-01-01');
        app(PenyerahObat::class)->serahkan($this->resep, $this->apoteker->id);

        $mutasi = StokMutasi::where('tipe', 'keluar')->first();
        $sebelum = $mutasi->getOriginal();

        $qtyDitolak = false;

        try {
            $mutasi->update(['qty' => 999]);
        } catch (\LogicException) {
            $qtyDitolak = true;
        }

        $saldoDitolak = false;

        try {
            $mutasi->update(['qty_sebelum' => 1]);
        } catch (\LogicException) {
            $saldoDitolak = true;
        }

        $penandaUlangDitolak = false;

        try {
            $mutasi->update(['dibalik_oleh' => 1]);
        } catch (\LogicException) {
            $penandaUlangDitolak = true;
        }

        $this->assertTrue($qtyDitolak, 'Perubahan qty harus ditolak.');
        $this->assertTrue($saldoDitolak, 'Perubahan saldo harus ditolak.');
        $this->assertTrue($penandaUlangDitolak, 'Penanda pembalikan tidak boleh diisi ulang.');
        // Dibandingkan per kolom material: `update()` menyentuh updated_at
        // bahkan ketika perubahan ditolak oleh model.
        foreach (['qty', 'qty_sebelum', 'qty_sesudah', 'dibalik_oleh'] as $kolom) {
            $this->assertSame(
                $sebelum[$kolom],
                $mutasi->getOriginal($kolom),
                "Kolom {$kolom} harus tidak berubah.",
            );
        }
    }

    // --- Ledger immutable ---

    public function test_ledger_tidak_bisa_diubah(): void
    {
        $this->tambahItem('AMOX', 10);
        $this->tambahBatch('AMOX', '100', '2028-01-01');
        app(PenyerahObat::class)->serahkan($this->resep, $this->apoteker->id);

        $this->expectException(\LogicException::class);

        StokMutasi::first()->update(['qty' => 999]);
    }
}
