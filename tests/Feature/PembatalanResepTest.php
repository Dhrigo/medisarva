<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Apotek\StatusResep;
use App\Exceptions\PelanggaranKeselamatanException;
use App\Models\Apotek\Resep;
use App\Models\Apotek\StokMutasi;
use App\Models\User;
use App\Services\Apotek\PembatalResep;
use App\Services\Apotek\PenyerahObat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Uji pembatalan resep beserta pengembalian stok.
 *
 * Jika pembatalan tidak mengembalikan stok yang sudah diserahkan, inventaris
 * akan menyimpang dari stok fisik setiap kali resep dibatalkan. Regresi ini
 * sebelumnya lolos tanpa terdeteksi karena alur batal dan alur serah terpisah.
 */
final class PembatalanResepTest extends TestCase
{
    use RefreshDatabase;

    private Resep $resep;

    private User $petugas;

    protected function setUp(): void
    {
        parent::setUp();

        $this->petugas = User::factory()->create();

        $this->resep = Resep::create([
            'episode_type' => 'pendaftaran',
            'episode_id' => 1,
            'tanggal' => '2026-10-14 08:00:00',
            'formularium' => 3,
            'status' => StatusResep::Diverifikasi,
        ]);
    }

    private function tambahItem(string $kode, float $qty): void
    {
        $this->resep->items()->create([
            'kode_barang' => $kode,
            'nama_barang' => 'Amoksisilin',
            'qty' => $qty,
            'satuan' => 'tablet',
            'ruang_id' => 1,
            'asal_resep' => 'P',
        ]);
    }

    private function tambahBatch(string $kode, string $qty, string $expired): void
    {
        DB::table('stok_apoteks')->insert([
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

    public function test_batal_sebelum_diserahkan_tidak_mengembalikan_stok(): void
    {
        $this->tambahBatch('AMOX', '100', '2028-01-01');

        $hasil = app(PembatalResep::class)->batalkan($this->resep, $this->petugas->id, 'Diagnosis berubah');

        $this->assertSame(StatusResep::Dibatalkan, $hasil['resep']->fresh()->status);
        $this->assertSame([], $hasil['dikembalikan'], 'Belum ada stok keluar, tidak ada yang dikembalikan.');
        $this->assertSame(0, StokMutasi::count());
    }

    public function test_batal_setelah_diserahkan_kembalikan_stok(): void
    {
        $this->tambahItem('AMOX', 30);
        $this->tambahBatch('AMOX', '100', '2028-01-01');

        app(PenyerahObat::class)->serahkan($this->resep, $this->petugas->id);
        $this->assertSame(70.0, $this->stok('AMOX', '2028-01-01'));

        $hasil = app(PembatalResep::class)->batalkan($this->resep, $this->petugas->id, 'Pasien pulang lebih awal');

        $this->assertSame(StatusResep::Dibatalkan, $hasil['resep']->fresh()->status);
        $this->assertCount(1, $hasil['dikembalikan']);
        $this->assertSame(100.0, $this->stok('AMOX', '2028-01-01'));
    }

    public function test_batal_diberi_catatan_pada_ledger(): void
    {
        $this->tambahItem('AMOX', 30);
        $this->tambahBatch('AMOX', '100', '2028-01-01');

        app(PenyerahObat::class)->serahkan($this->resep, $this->petugas->id);
        app(PembatalResep::class)->batalkan($this->resep, $this->petugas->id, 'Pasien pulang lebih awal');

        $penyesuaian = StokMutasi::where('tipe', 'penyesuaian')->first();

        $this->assertSame('Pasien pulang lebih awal', $penyesuaian->catatan);
        $this->assertSame($this->petugas->id, $penyesuaian->user_input);
    }

    public function test_batal_kembali_akan_ditolak(): void
    {
        app(PembatalResep::class)->batalkan($this->resep, $this->petugas->id, 'Diagnosis berubah');

        $this->assertSame(StatusResep::Dibatalkan, $this->resep->fresh()->status);

        $this->expectException(PelanggaranKeselamatanException::class);

        app(PembatalResep::class)->batalkan($this->resep->fresh(), $this->petugas->id, 'Batal lagi');
    }

    public function test_kembalikan_tidak_dipanggil_ulang_setelah_batal(): void
    {
        $this->tambahItem('AMOX', 30);
        $this->tambahBatch('AMOX', '100', '2028-01-01');

        $pembatal = app(PembatalResep::class);

        app(PenyerahObat::class)->serahkan($this->resep, $this->petugas->id);
        $pembatal->batalkan($this->resep, $this->petugas->id, 'Batal pertama');
        $this->assertSame(100.0, $this->stok('AMOX', '2028-01-01'));

        // Pembatalan kedua ditolak status, tapi pengembalian memang tidak boleh
        // dijalankan lagi walau pembatalan kedua berhasil.
        $this->assertFalse($pembatal->sudahMempotongStok($this->resep->fresh()));
    }

    public function test_status_sudah_memierahkan_stok_dilaporkan_benar(): void
    {
        $this->tambahItem('AMOX', 10);
        $this->tambahBatch('AMOX', '100', '2028-01-01');

        $pembatal = app(PembatalResep::class);

        $this->assertFalse($pembatal->sudahMempotongStok($this->resep));

        app(PenyerahObat::class)->serahkan($this->resep, $this->petugas->id);

        $this->assertTrue($pembatal->sudahMempotongStok($this->resep->fresh()));

        $pembatal->batalkan($this->resep->fresh(), $this->petugas->id, 'Batal');

        $this->assertFalse(
            $pembatal->sudahMempotongStok($this->resep->fresh()),
            'Setelah dikembalikan, tidak boleh lagi dianggap memotong stok.',
        );
    }
}
