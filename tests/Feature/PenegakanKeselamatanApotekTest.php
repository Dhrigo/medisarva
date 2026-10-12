<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Apotek\PelanggaranKeselamatan;
use App\Exceptions\PelanggaranKeselamatanException;
use App\Models\Apotek\AuditBypass;
use App\Models\Apotek\RestriksiHariObat;
use App\Models\Apotek\RestriksiVariabelObat;
use App\Models\User;
use App\Services\Apotek\GerbangKeselamatan;
use App\Services\Apotek\HasilGerbang;
use App\Services\Apotek\ItemResep;
use App\Services\Apotek\KonteksGerbang;
use App\Services\Apotek\PencatatBypass;
use App\Services\Apotek\PeringatanResep;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Uji dua tingkat penegakan dan jejak audit bypass.
 *
 * Tingkat peringatan tidak boleh pernah menolak, dan setiap bypass harus
 * meninggalkan jejak yang menyebut petugas serta alasannya.
 */
final class PenegakanKeselamatanApotekTest extends TestCase
{
    use RefreshDatabase;

    private CarbonImmutable $rabu;

    protected function setUp(): void
    {
        parent::setUp();

        // 2026-10-14 adalah Rabu, hari ISO 3.
        $this->rabu = CarbonImmutable::create(2026, 10, 14, 8, 0);
    }

    /**
     * @param  list<ItemResep>  $items
     * @param  array<string, mixed>  $lainnya
     */
    private function konteks(array $items, array $lainnya = []): KonteksGerbang
    {
        return new KonteksGerbang(
            tanggalTindakan: $lainnya['tanggal_tindakan'] ?? $this->rabu,
            tanggalPulang: $this->rabu,
            items: $items,
            stok: $lainnya['stok'] ?? ['AMOX' => 100.0],
            restriksiHari: $lainnya['restriksi_hari'] ?? [],
            restriksiVariabel: $lainnya['restriksi_variabel'] ?? [],
            formulariumResep: $lainnya['formularium'] ?? 3,
            diagnosis: $lainnya['diagnosis'] ?? [],
            dpjp: $lainnya['dpjp'] ?? [],
        );
    }

    private function item(array $atribut = []): ItemResep
    {
        $ambil = fn (string $kunci, mixed $bawaan): mixed => array_key_exists($kunci, $atribut)
            ? $atribut[$kunci]
            : $bawaan;

        return new ItemResep(
            id: $ambil('id', 1),
            nama: $ambil('nama', 'Amoksisilin'),
            kodeBarang: $ambil('kode_barang', 'AMOX'),
            ruangId: $ambil('ruang_id', 1),
            qty: $ambil('qty', 10),
            asalResep: $ambil('asal_resep', 'P'),
        );
    }

    // --- Master restriksi ---

    public function test_master_restriksi_hari_bisa_disimpan_dan_dibaca(): void
    {
        RestriksiHariObat::create([
            'kode_barang' => 'AMOX',
            'hari' => 1,
            'catatan' => 'Antibiotik pilihan pertama',
        ]);

        $this->assertDatabaseHas('apotek_restriksi_hari', ['kode_barang' => 'AMOX', 'hari' => 1]);
        $this->assertSame('Senin', RestriksiHariObat::first()->namaHari());
    }

    public function test_restriksi_hari_sekunder_ditolak(): void
    {
        RestriksiHariObat::create(['kode_barang' => 'AMOX', 'hari' => 1]);

        $this->expectException(QueryException::class);

        RestriksiHariObat::create(['kode_barang' => 'AMOX', 'hari' => 1]);
    }

    public function test_restriksi_variabel_disimpan_sebagai_daftar(): void
    {
        RestriksiVariabelObat::create([
            'kode_barang' => 'VANCO',
            'formularium' => 3,
            'diagnosis' => ['A41.9'],
            'dpjp' => ['DR-001'],
        ]);

        $model = RestriksiVariabelObat::first();

        $this->assertSame(['A41.9'], $model->diagnosis);
        $this->assertSame(
            ['formularium' => 3, 'diagnosis' => ['A41.9'], 'dpjp' => ['DR-001']],
            $model->sebagaiSyarat(),
        );
    }

    public function test_restriksi_variabel_kosong_tidak_menghasilkan_syarat(): void
    {
        RestriksiVariabelObat::create(['kode_barang' => 'OBAT-X']);

        $this->assertSame([], RestriksiVariabelObat::first()->sebagaiSyarat());
    }

    // --- Tingkat 1: peringatan tidak boleh menolak ---

    public function test_peringatan_restriksi_hari_diberikan_tanpa_menolak(): void
    {
        RestriksiHariObat::create(['kode_barang' => 'AMOX', 'hari' => 2]);

        $konteks = $this->konteks([$this->item()], [
            'restriksi_hari' => ['AMOX' => [2]],
        ]);

        $peringatan = app(PeringatanResep::class);

        $this->assertTrue($peringatan->adaPeringatan($konteks));

        $daftar = $peringatan->untuk($konteks);

        $this->assertCount(1, $daftar);
        $this->assertSame(PelanggaranKeselamatan::RestriksiHari->value, $daftar[0]['jenis']);
        $this->assertSame('peringatan', $daftar[0]['tahap']);
    }

    public function test_tidak_ada_peringatan_untuk_resep_wajar(): void
    {
        $this->assertFalse(app(PeringatanResep::class)->adaPeringatan($this->konteks([$this->item()])));
    }

    public function test_peringatan_variabel_mencakup_formularium_dan_diagnosis(): void
    {
        $konteks = $this->konteks([$this->item()], [
            'formularium' => 1,
            'diagnosis' => ['J06.9'],
            'restriksi_variabel' => ['AMOX' => ['formularium' => 3, 'diagnosis' => ['A09']]],
        ]);

        $daftar = app(PeringatanResep::class)->untuk($konteks);

        $this->assertCount(1, $daftar);
        $this->assertCount(2, $daftar[0]['context']['catatan']);
    }

    // --- Tingkat 2: gerbang tetap memblokir ---

    public function test_gerbang_tetap_memblokir_walau_peringatan_diberikan(): void
    {
        $konteks = $this->konteks([$this->item()], ['restriksi_hari' => ['AMOX' => [2]]]);

        $hasil = app(GerbangKeselamatan::class)->periksa($konteks);

        // Peringatan di tahap pertama memang tidak memblokir, tetapi temuan
        // tetap menghalangi sampai ada bypass berpika. Bila tidak begitu,
        // aturan restriksi bisa terdorong tanpa siapa pun menyetujui.
        $this->assertTrue($hasil->adaYangMemblokir());
        $this->assertSame([], $hasil->tidakDapatDilewati());

        $bisa = new HasilGerbang($hasil->temuan, [0], 'Kebutuhan klinis');

        $this->assertFalse($bisa->adaYangMemblokir(), 'Dengan bypass yang sah, gerbang harus lolos.');
    }

    public function test_gerbang_memblokir_yang_tidak_boleh_dilewati(): void
    {
        $konteks = $this->konteks([$this->item(['qty' => 150])], ['stok' => ['AMOX' => 100.0]]);

        $this->expectException(PelanggaranKeselamatanException::class);

        app(GerbangKeselamatan::class)->pastikanLolos($konteks);
    }

    // --- Audit bypass ---

    public function test_bypass_tercatat_beserta_petugas_dan_alasan(): void
    {
        $user = User::factory()->create();
        $konteks = $this->konteks([$this->item()], ['restriksi_hari' => ['AMOX' => [2]]]);

        $hasil = app(GerbangKeselamatan::class)->pastikanLolos($konteks, [0], 'Infeksi memang perlu antibiotik');

        $tersimpan = app(PencatatBypass::class)->catat(
            $hasil,
            'pendaftaran:123',
            'Infeksi memang perlu antibiotik',
            $user->id,
        );

        $this->assertCount(1, $tersimpan);

        $audit = AuditBypass::first();

        $this->assertSame('pendaftaran:123', $audit->episode_ref);
        $this->assertSame('AMOX', $audit->kode_barang);
        $this->assertSame(PelanggaranKeselamatan::RestriksiHari->value, $audit->jenis_pelanggaran);
        $this->assertSame($user->id, $audit->disetujui_oleh);
        $this->assertNotNull($audit->disetujui_pada);
        $this->assertSame(PelanggaranKeselamatan::RestriksiHari, $audit->jenis());
    }

    public function test_bypass_tanpa_alasan_ditolak(): void
    {
        $konteks = $this->konteks([$this->item()], ['restriksi_hari' => ['AMOX' => [2]]]);
        $hasil = app(GerbangKeselamatan::class)->periksa($konteks);

        $this->expectException(PelanggaranKeselamatanException::class);
        $this->expectExceptionMessage('alasan tertulis');

        app(PencatatBypass::class)->catat($hasil, 'pendaftaran:123', '   ', null, [0]);
    }

    public function test_aturan_yang_tidak_boleh_dilewati_tidak_bisa_dicatat(): void
    {
        $user = User::factory()->create();
        $konteks = $this->konteks([$this->item(['qty' => 150])], ['stok' => ['AMOX' => 100.0]]);
        $hasil = app(GerbangKeselamatan::class)->periksa($konteks);

        // Jalur resmi sudah menolak lebih dulu di GerbangKeselamatan. Yang diuji
        // di sini adalah pertahanan lapis kedua apabila HasilGerbang
        // dirakit sendiri di luar jalur tersebut.
        $dirakit = new HasilGerbang(
            $hasil->temuan,
            [0],
            'Stok kurang',
        );

        $this->expectException(PelanggaranKeselamatanException::class);
        $this->expectExceptionMessage('tidak dapat dilewati');

        app(PencatatBypass::class)->catat($dirakit, 'pendaftaran:123', 'Stok kurang', $user->id);
    }

    public function test_indeks_bypass_ngawur_ditolak_saat_mencatat(): void
    {
        $konteks = $this->konteks([$this->item()]);
        $hasil = app(GerbangKeselamatan::class)->periksa($konteks);

        $dirakit = new HasilGerbang($hasil->temuan, [7], 'Alasan');

        $this->expectException(PelanggaranKeselamatanException::class);
        $this->expectExceptionMessage('tidak menunjuk temuan');

        app(PencatatBypass::class)->catat($dirakit, 'pendaftaran:123', 'Alasan', null);
    }

    public function test_tidak_ada_baris_audit_saat_tidak_ada_bypass(): void
    {
        $hasil = app(GerbangKeselamatan::class)->periksa($this->konteks([$this->item()]));

        app(PencatatBypass::class)->catat($hasil, 'pendaftaran:123', 'Tidak ada yang dilanggar', null);

        $this->assertSame(0, AuditBypass::count());
    }

    public function test_riwayat_bypass_terbaca_beserta_nama_petugas(): void
    {
        $user = User::factory()->create(['name' => 'Apoteker Rina']);
        $konteks = $this->konteks([$this->item()], ['restriksi_hari' => ['AMOX' => [2]]]);
        $hasil = app(GerbangKeselamatan::class)->pastikanLolos($konteks, [0], 'Klinis');

        app(PencatatBypass::class)->catat($hasil, 'pendaftaran:123', 'Klinis', $user->id);

        $riwayat = app(PencatatBypass::class)->riwayat('pendaftaran:123');

        $this->assertCount(1, $riwayat);
        $this->assertSame('Apoteker Rina', $riwayat[0]->petugas->name);
    }

    public function test_hitungan_per_jenis_benar(): void
    {
        $user = User::factory()->create();
        $konteks = $this->konteks([
            $this->item(['id' => 1, 'kode_barang' => 'AMOX', 'ruang_id' => 1]),
            $this->item(['id' => 2, 'kode_barang' => 'VANCO', 'ruang_id' => 2]),
        ], [
            'stok' => ['AMOX' => 100.0, 'VANCO' => 100.0],
            'restriksi_hari' => ['AMOX' => [2], 'VANCO' => [2]],
        ]);

        $hasil = app(GerbangKeselamatan::class)->pastikanLolos($konteks, [0, 1], 'Klinis');

        app(PencatatBypass::class)->catat($hasil, 'pendaftaran:123', 'Klinis', $user->id);

        $hitungan = app(PencatatBypass::class)->hitungPerJenis('pendaftaran:123');

        $this->assertSame([PelanggaranKeselamatan::RestriksiHari->value => 2], $hitungan);
    }
}
