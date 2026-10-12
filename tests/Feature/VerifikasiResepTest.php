<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Apotek\PelanggaranKeselamatan;
use App\Enums\Apotek\StatusResep;
use App\Exceptions\PelanggaranKeselamatanException;
use App\Models\Apotek\AuditBypass;
use App\Models\Apotek\Resep;
use App\Models\Apotek\ResepItem;
use App\Models\Apotek\RestriksiHariObat;
use App\Models\Apotek\RestriksiVariabelObat;
use App\Models\User;
use App\Services\Apotek\PembatalResep;
use App\Services\Apotek\VerifikatorResep;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Uji verifikasi resep terhadap data instalasi sungguhan.
 *
 * Berbeda dari uji GerbangKeselamatan yang murni, berkas ini memastikan adapter
 * membaca tabel dengan benar: qty varchar pada `stok_apoteks` harus dihitung
 * sebagai angka, dan kode barang yang tidak punya stok harus dianggap tidak
 * diketahui, bukan dianggap cukup.
 */
final class VerifikasiResepTest extends TestCase
{
    use RefreshDatabase;

    private Resep $resep;

    protected function setUp(): void
    {
        parent::setUp();

        $this->resep = Resep::create([
            'episode_type' => 'pendaftaran',
            'episode_id' => 1,
            'tanggal' => '2026-10-14 08:00:00',
            'formularium' => 3,
            'status' => StatusResep::Draf,
        ]);
    }

    private function tambahItem(array $atribut = []): ResepItem
    {
        $ambil = fn (string $kunci, mixed $bawaan): mixed => array_key_exists($kunci, $atribut)
            ? $atribut[$kunci]
            : $bawaan;

        return ResepItem::create([
            'apotek_resep_id' => $this->resep->id,
            'kode_barang' => $ambil('kode_barang', 'AMOX'),
            'nama_barang' => $ambil('nama_barang', 'Amoksisilin'),
            'qty' => $ambil('qty', 10),
            'satuan' => 'tablet',
            'ruang_id' => $ambil('ruang_id', 1),
            'asal_resep' => $ambil('asal_resep', 'P'),
            'sisa_layanan_qty' => $ambil('sisa_layanan_qty', null),
        ]);
    }

    private function tambahStok(string $kode, string $qty): void
    {
        DB::table('stok_apoteks')->insert([
            'kode_obat' => $kode,
            'nama_obat' => $kode,
            'qty' => $qty,
            'satuan' => 'tablet',
            'expired' => '2028-01-01',
            'user_input' => 'pengujian',
        ]);
    }

    // --- Adapter membaca tabel dengan benar ---

    public function test_qty_stok_varchar_dihitung_sebagai_angka(): void
    {
        $this->tambahItem(['qty' => 30]);
        $this->tambahStok('AMOX', '100');

        $hasil = app(VerifikatorResep::class)->periksa($this->resep);

        $this->assertSame(
            [],
            $hasil->memblokir(),
            'qty varchar "100" harus dibaca sebagai angka 100.'
        );
    }

    public function test_qty_varchar_tidak_valid_dianggap_stok_tidak_cukup(): void
    {
        $this->tambahItem(['qty' => 10]);
        $this->tambahStok('AMOX', 'bukan-angka');

        $hasil = app(VerifikatorResep::class)->periksa($this->resep);

        $jenis = array_map(fn ($t) => $t->jenis, $hasil->temuan);

        $this->assertContains(PelanggaranKeselamatan::StokTidakCukup, $jenis);
    }

    public function test_barang_tanpa_stok_ditandai_bukan_berhasil(): void
    {
        $this->tambahItem(['qty' => 1]);

        $hasil = app(VerifikatorResep::class)->periksa($this->resep);

        $this->assertTrue($hasil->adaYangMemblokir());
    }

    public function test_stok_berjumlah_ditambah(): void
    {
        $this->tambahItem(['qty' => 150]);
        $this->tambahStok('AMOX', '100');
        $this->tambahStok('AMOX', '30');

        $hasil = app(VerifikatorResep::class)->periksa($this->resep);

        $temuan = array_values(array_filter(
            $hasil->temuan,
            fn ($t) => $t->jenis === PelanggaranKeselamatan::StokTidakCukup,
        ));

        $this->assertSame(130.0, $temuan[0]->context['tersedia']);
    }

    public function test_restriksi_hari_dibaca_dari_master(): void
    {
        RestriksiHariObat::create(['kode_barang' => 'AMOX', 'hari' => 2]);
        $this->tambahItem();
        $this->tambahStok('AMOX', '100');

        $hasil = app(VerifikatorResep::class)->periksa($this->resep);

        $jenis = array_map(fn ($t) => $t->jenis, $hasil->temuan);

        $this->assertContains(PelanggaranKeselamatan::RestriksiHari, $jenis);
    }

    public function test_restriksi_hari_nonaktif_diabaikan(): void
    {
        RestriksiHariObat::create(['kode_barang' => 'AMOX', 'hari' => 2, 'aktif' => false]);
        $this->tambahItem();
        $this->tambahStok('AMOX', '100');

        $hasil = app(VerifikatorResep::class)->periksa($this->resep);

        $this->assertSame([], $hasil->temuan);
    }

    public function test_restriksi_variabel_dibaca_dari_master(): void
    {
        RestriksiVariabelObat::create([
            'kode_barang' => 'AMOX',
            'formularium' => 3,
        ]);
        $this->resep->update(['formularium' => 1]);
        $this->tambahItem();
        $this->tambahStok('AMOX', '100');

        $hasil = app(VerifikatorResep::class)->periksa($this->resep);

        $this->assertContains(
            PelanggaranKeselamatan::RestriksiVariabel,
            array_map(fn ($t) => $t->jenis, $hasil->temuan),
        );
    }

    public function test_asal_resep_dari_konfigurasi_dihormati(): void
    {
        config(['apotek.asal_resep_sah' => ['P']]);
        $this->tambahItem(['asal_resep' => 'AP1']);
        $this->tambahStok('AMOX', '100');

        $hasil = app(VerifikatorResep::class)->periksa($this->resep);

        $this->assertContains(
            PelanggaranKeselamatan::AsalResep,
            array_map(fn ($t) => $t->jenis, $hasil->temuan),
        );
    }

    // --- Peringatan tingkat pertama ---

    public function test_peringatan_diberikan_tanpa_memblokir(): void
    {
        RestriksiHariObat::create(['kode_barang' => 'AMOX', 'hari' => 2]);
        $this->tambahItem();
        $this->tambahStok('AMOX', '100');

        $peringatan = app(VerifikatorResep::class)->peringatan($this->resep);

        $this->assertNotSame([], $peringatan);
        $this->assertSame('peringatan', $peringatan[0]['tahap']);
    }

    // --- Verifikasi ---

    public function test_resep_aman_berhasil_diverifikasi(): void
    {
        $user = User::factory()->create();
        $this->tambahItem();
        $this->tambahStok('AMOX', '100');

        $hasil = app(VerifikatorResep::class)->verifikasi($this->resep, $user->id);

        $this->assertFalse($hasil->adaYangMemblokir());
        $this->assertSame(StatusResep::Diverifikasi, $this->resep->fresh()->status);
        $this->assertSame($user->id, $this->resep->fresh()->diverifikasi_oleh);
    }

    public function test_verifikasi_ditolak_saat_stok_kurang(): void
    {
        $user = User::factory()->create();
        $this->tambahItem(['qty' => 150]);
        $this->tambahStok('AMOX', '100');

        try {
            app(VerifikatorResep::class)->verifikasi($this->resep, $user->id);
            $this->fail('Harus ditolak.');
        } catch (PelanggaranKeselamatanException $exception) {
            $this->assertStringContainsString('melebihi stok', $exception->getMessage());
        }

        $this->assertSame(StatusResep::Draf, $this->resep->fresh()->status, 'Resep harus tetap draf.');
    }

    public function test_verifikasi_dengan_bypass_mencatat_audit(): void
    {
        $user = User::factory()->create();
        RestriksiHariObat::create(['kode_barang' => 'AMOX', 'hari' => 2]);
        $this->tambahItem();
        $this->tambahStok('AMOX', '100');

        app(VerifikatorResep::class)->verifikasi(
            $this->resep,
            $user->id,
            [0],
            'Pasien perlu antibiotik hari ini',
        );

        $this->assertSame(StatusResep::Diverifikasi, $this->resep->fresh()->status);
        $this->assertSame(1, AuditBypass::count());

        $audit = AuditBypass::first();

        $this->assertSame('pendaftaran:1', $audit->episode_ref);
        $this->assertSame('AMOX', $audit->kode_barang);
        $this->assertSame($user->id, $audit->disetujui_oleh);
        $this->assertSame('Pasien perlu antibiotik hari ini', $audit->alasan);
    }

    public function test_bypass_tanpa_alasan_menolak_verifikasi(): void
    {
        $user = User::factory()->create();
        RestriksiHariObat::create(['kode_barang' => 'AMOX', 'hari' => 2]);
        $this->tambahItem();
        $this->tambahStok('AMOX', '100');

        $this->expectException(PelanggaranKeselamatanException::class);

        app(VerifikatorResep::class)->verifikasi($this->resep, $user->id, [0], '');
    }

    public function test_resep_sudah_diverifikasi_tidak_diverifikasi_ulang(): void
    {
        $user = User::factory()->create();
        $this->tambahItem();
        $this->tambahStok('AMOX', '100');

        $verifikator = app(VerifikatorResep::class);
        $verifikator->verifikasi($this->resep, $user->id);

        $this->expectException(PelanggaranKeselamatanException::class);

        $verifikator->verifikasi($this->resep->fresh(), $user->id);
    }

    public function test_resep_dibatalkan_tidak_lagi_dapat_diverifikasi(): void
    {
        $user = User::factory()->create();
        $this->tambahItem();
        $this->tambahStok('AMOX', '100');

        app(PembatalResep::class)->batalkan($this->resep, $user->id, 'Batal uji');

        $this->assertSame(StatusResep::Dibatalkan, $this->resep->fresh()->status);

        $this->expectException(PelanggaranKeselamatanException::class);

        app(VerifikatorResep::class)->verifikasi($this->resep->fresh(), $user->id);
    }

    public function test_resep_tanpa_item_ditolak(): void
    {
        $user = User::factory()->create();

        $this->expectException(PelanggaranKeselamatanException::class);

        app(VerifikatorResep::class)->verifikasi($this->resep, $user->id);
    }
}
