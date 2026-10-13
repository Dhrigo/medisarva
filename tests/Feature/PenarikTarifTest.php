<?php

namespace Tests\Feature;

use App\Models\Master\MatriksTarif\TarifTindakan;
use App\Models\Module\Master\Data\Medis\Tindakan;
use App\Models\Module\Master\Data\Umum\Penjamin;
use App\Services\Tarif\PenarikTarif;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PenarikTarifTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Seed empat baris matriks untuk satu tindakan + penjamin riil.
     *
     * @return array{id: int, penjamin: int}
     */
    private function seedTindakanDenganMatriks(): array
    {
        $penjamin = Penjamin::create(['nama' => 'BPJS Kesehatan']);
        $penjaminLain = Penjamin::create(['nama' => 'Umum']);

        $tindakanId = Tindakan::create([
            'kode' => 'T-01',
            'nama' => 'EKG',
            'kategori' => 'Penunjang',
            'tarif_dokter' => '10000',
            'tarif_perawat' => '5000',
            'tarif_total' => '75000',
        ])->id;

        TarifTindakan::create([
            'tindakan_id' => $tindakanId,
            'kelas_rawat' => null,
            'penjamin_id' => null,
            'tarif' => 80000,
            'nomor_sk' => 'SK-001',
            'tanggal_sk' => '2026-01-01',
        ]);

        TarifTindakan::create([
            'tindakan_id' => $tindakanId,
            'kelas_rawat' => 1,
            'penjamin_id' => null,
            'tarif' => 90000,
            'nomor_sk' => 'SK-002',
            'tanggal_sk' => '2026-01-02',
        ]);

        TarifTindakan::create([
            'tindakan_id' => $tindakanId,
            'kelas_rawat' => null,
            'penjamin_id' => $penjamin->id,
            'tarif' => 64000,
            'nomor_sk' => 'SK-003',
            'tanggal_sk' => '2026-01-03',
        ]);

        TarifTindakan::create([
            'tindakan_id' => $tindakanId,
            'kelas_rawat' => 1,
            'penjamin_id' => $penjamin->id,
            'tarif' => 99000,
            'nomor_sk' => 'SK-004',
            'tanggal_sk' => '2026-01-04',
        ]);

        return ['id' => $tindakanId, 'penjamin' => $penjamin->id, 'penjamin_lain' => $penjaminLain->id];
    }

    /** Baris paling spesifik (penjamin + kelas) menang. */
    public function test_matriks_paling_spesifik_dipakai(): void
    {
        $tindakan = $this->seedTindakanDenganMatriks();
        $t = app(PenarikTarif::class)->tarifTindakan($tindakan['id'], penjaminId: $tindakan['penjamin'], kelasRawat: 1);

        $this->assertSame('matriks', $t->sumber);
        $this->assertSame(99000.0, $t->harga);
        $this->assertSame('SK-004', $t->nomorSk);
        $this->assertSame('2026-01-04', $t->tanggalSk);
    }

    /** Urutan prioritas: penjamin cocok di atas kelas cocok di atas umum. */
    public function test_urutan_prioritas_penjamin_lalu_kelas_lalu_umum(): void
    {
        $tindakan = $this->seedTindakanDenganMatriks();
        $tarif = app(PenarikTarif::class);

        $penjaminSaja = $tarif->tarifTindakan($tindakan['id'], penjaminId: $tindakan['penjamin'], kelasRawat: 3);
        $this->assertSame(64000.0, $penjaminSaja->harga, 'penjamin 7 menang atas kelas null.');
        $this->assertSame('SK-003', $penjaminSaja->nomorSk);

        $kelasSaja = $tarif->tarifTindakan($tindakan['id'], penjaminId: $tindakan['penjamin_lain'], kelasRawat: 1);
        $this->assertSame(90000.0, $kelasSaja->harga, 'kelas 1 menang atas matriks umum.');
        $this->assertSame('SK-002', $kelasSaja->nomorSk);

        $umum = $tarif->tarifTindakan($tindakan['id']);
        $this->assertSame(80000.0, $umum->harga);
        $this->assertSame('SK-001', $umum->nomorSk);
    }

    /** Tanpa matriks sama sekali: harga master tindakan tanpa SK. */
    public function test_fallback_ke_master_tanpa_sk(): void
    {
        $tindakan = Tindakan::create([
            'kode' => 'T-02',
            'nama' => 'Usg',
            'kategori' => 'Penunjang',
            'tarif_dokter' => '60000',
            'tarif_perawat' => '40000',
            'tarif_total' => '150000',
        ]);

        $t = app(PenarikTarif::class)->tarifTindakan($tindakan->id, penjaminId: 1);

        $this->assertSame('master', $t->sumber);
        $this->assertSame(150000.0, $t->harga);
        $this->assertNull($t->nomorSk);
        $this->assertNull($t->tanggalSk);
    }

    /** lengkapiHarga memasang harga + jejak SK per baris daftar tindakan. */
    public function test_daftar_tindakan_dibawa_harga_terresolusi(): void
    {
        $tindakan = $this->seedTindakanDenganMatriks();

        $daftar = app(PenarikTarif::class)->lengkapiHarga(
            Tindakan::where('id', $tindakan['id'])->get(),
            penjaminId: $tindakan['penjamin'],
        );

        $this->assertSame(64000.0, $daftar->first()['harga_matriks']);
        $this->assertSame('SK-003', $daftar->first()['nomor_sk']);
        $this->assertSame('matriks', $daftar->first()['sumber_tarif']);
        $this->assertSame('75000', $daftar->first()['tarif_total'], 'Kolom master dipertahankan untuk kompatibilitas.');
        $this->assertArrayHasKey('nama', $daftar->first());
    }

    /** jejakBarisSoap mengenali harga yang cocok dengan matriks SK. */
    public function test_jejak_baris_cocok_sk(): void
    {
        $tindakan = $this->seedTindakanDenganMatriks();
        $jejak = app(PenarikTarif::class)->jejakBarisSoap('T-01', 64000.0, $tindakan['penjamin']);

        $this->assertSame('matriks', $jejak['sumber_tarif']);
        $this->assertSame('SK-003', $jejak['nomor_sk']);
        $this->assertSame('2026-01-03', $jejak['tanggal_sk']);
    }

    /** Harga manual (diberi dokter) melepas jejak SK. */
    public function test_jejak_baris_manual_dilepas(): void
    {
        $tindakan = $this->seedTindakanDenganMatriks();
        $jejak = app(PenarikTarif::class)->jejakBarisSoap('T-01', 12345.0, $tindakan['penjamin']);

        $this->assertSame('manual', $jejak['sumber_tarif']);
        $this->assertNull($jejak['nomor_sk']);
        $this->assertNull($jejak['tanggal_sk']);
    }

    /** Kode tindakan tak dikenal: manual penuh, tidak melempar. */
    public function test_jejak_baris_kode_tak_dikenal(): void
    {
        $jejak = app(PenarikTarif::class)->jejakBarisSoap('T-TIDAKADA', 1000.0);

        $this->assertSame('manual', $jejak['sumber_tarif']);
        $this->assertNull($jejak['nomor_sk']);
    }
}
