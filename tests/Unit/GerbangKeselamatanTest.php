<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Enums\Apotek\PelanggaranKeselamatan;
use App\Exceptions\PelanggaranKeselamatanException;
use App\Services\Apotek\GerbangKeselamatan;
use App\Services\Apotek\HasilGerbang;
use App\Services\Apotek\ItemResep;
use App\Services\Apotek\KonteksGerbang;
use App\Services\Apotek\TemuanKeselamatan;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Uji aturan gerbang keselamatan obat.
 *
 * Ini adalah aturan yang mencegah medication error, sehingga setiap aturan diuji
 * pada batasnya: tepat pada ambang, satu di bawahnya, dan satu di atasnya.
 * Gerbang ini murni tanpa database agar perilakunya tidak bergantung pada isi
 * tabel klinik.
 */
final class GerbangKeselamatanTest extends TestCase
{
    private GerbangKeselamatan $gerbang;

    protected function setUp(): void
    {
        parent::setUp();

        $this->gerbang = new GerbangKeselamatan;
    }

    /**
     * 2026-10-14 adalah Rabu (hari ISO 3).
     */
    private function rabu(int $tahun = 2026, int $bulan = 10, int $hari = 14): CarbonImmutable
    {
        return CarbonImmutable::create($tahun, $bulan, $hari, 8, 0);
    }

    /**
     * @param  list<ItemResep>  $items
     * @param  array<string, mixed>  $lainnya
     */
    private function konteks(array $items, array $lainnya = []): KonteksGerbang
    {
        return new KonteksGerbang(
            tanggalTindakan: $lainnya['tanggal_tindakan'] ?? $this->rabu(),
            tanggalPulang: $lainnya['tanggal_pulang'] ?? $this->rabu(),
            items: $items,
            stok: $lainnya['stok'] ?? ['AMOX' => 100.0],
            restriksiHari: $lainnya['restriksi_hari'] ?? [],
            restriksiVariabel: $lainnya['restriksi_variabel'] ?? [],
            formulariumResep: $lainnya['formularium'] ?? 3,
            diagnosis: $lainnya['diagnosis'] ?? [],
            dpjp: $lainnya['dpjp'] ?? [],
            asalResepSah: $lainnya['asal_resep_sah'] ?? ['P', 'I', 'AP1'],
            usiaPasien: $lainnya['usia_pasien'] ?? null,
            jenisKelaminPasien: $lainnya['jenis_kelamin'] ?? null,
            restriksiDimensi: $lainnya['restriksi_dimensi'] ?? [],
        );
    }

    private function item(array $atribut = []): ItemResep
    {
        // array_key_exists dipakai, bukan `??`, karena operator itu menganggap
        // null sebagai "atribut tidak ada" dan akan mengganti nilai null yang
        // justru sedang diuji.
        $ambil = fn (string $kunci, mixed $bawaan): mixed => array_key_exists($kunci, $atribut)
            ? $atribut[$kunci]
            : $bawaan;

        return new ItemResep(
            id: $ambil('id', 1),
            nama: $ambil('nama', 'Amoksisilin'),
            kodeBarang: $ambil('kode_barang', 'AMOX'),
            ruangId: $ambil('ruang_id', 1),
            qty: $ambil('qty', 10),
            satuan: $ambil('satuan', 'tablet'),
            asalResep: $ambil('asal_resep', 'P'),
            sisaLayanan: $ambil('sisa_layanan', null),
        );
    }

    public function test_resep_aman_lolos_tanpa_temuan(): void
    {
        $hasil = $this->gerbang->periksa($this->konteks([$this->item()]));

        $this->assertSame([], $hasil->temuan);
        $this->assertFalse($hasil->adaYangMemblokir());
    }

    // --- Aturan 1: tanggal tindakan melewati tanggal pulang ---

    public function test_tanggal_tindakan_setelah_tanggal_pulang_diblokir(): void
    {
        $hasil = $this->gerbang->periksa($this->konteks([$this->item()], [
            'tanggal_tindakan' => $this->rabu(),
            'tanggal_pulang' => $this->rabu(2026, 10, 13),
        ]));

        $this->assertSame(
            [PelanggaranKeselamatan::TanggalMelampauiPulang],
            array_map(fn ($t) => $t->jenis, $hasil->temuan),
        );
        $this->assertTrue($hasil->adaYangMemblokir());
    }

    public function test_tanggal_tindakan_sama_dengan_tanggal_pulang_boleh(): void
    {
        $hasil = $this->gerbang->periksa($this->konteks([$this->item()]));

        $this->assertFalse($hasil->adaYangMemblokir());
    }

    public function test_tidak_rawat_inap_tidak_diperiksa_tanggal_pulang(): void
    {
        $hasil = $this->gerbang->periksa($this->konteks([$this->item()], [
            'tanggal_pulang' => null,
        ]));

        $this->assertSame([], $hasil->temuan);
    }

    // --- Aturan 2: item terduplikasi ---

    public function test_item_sama_di_ruang_sama_ditandai_terduplikasi(): void
    {
        $hasil = $this->gerbang->periksa($this->konteks([
            $this->item(['id' => 1]),
            $this->item(['id' => 2]),
        ]));

        $temuan = $this->temuanDenganJenis($hasil, PelanggaranKeselamatan::ItemTerduplikasi);

        $this->assertCount(1, $temuan);
        $this->assertSame(2, $temuan[0]->context['jumlah_baris']);
    }

    public function test_item_sama_di_ruang_berbeda_bukan_terduplikasi(): void
    {
        $hasil = $this->gerbang->periksa($this->konteks([
            $this->item(['id' => 1, 'ruang_id' => 1]),
            $this->item(['id' => 2, 'ruang_id' => 2]),
        ]));

        $this->assertSame([], $this->temuanDenganJenis($hasil, PelanggaranKeselamatan::ItemTerduplikasi));
    }

    public function test_nama_obat_berbeda_tidak_terduplikasi(): void
    {
        $hasil = $this->gerbang->periksa($this->konteks([
            $this->item(['id' => 1, 'nama' => 'Amoksisilin']),
            $this->item(['id' => 2, 'nama' => 'Asam Mefenamat', 'kode_barang' => 'AMF']),
        ]));

        $this->assertSame([], $this->temuanDenganJenis($hasil, PelanggaranKeselamatan::ItemTerduplikasi));
    }

    // --- Aturan 3: stok ---

    public function test_qty_melebihi_stok_diblokir(): void
    {
        $hasil = $this->gerbang->periksa($this->konteks(
            [$this->item(['qty' => 150])],
            ['stok' => ['AMOX' => 100.0]],
        ));

        $temuan = $this->temuanDenganJenis($hasil, PelanggaranKeselamatan::StokTidakCukup);

        $this->assertCount(1, $temuan);
        $this->assertSame(150.0, $temuan[0]->context['diminta']);
        $this->assertSame(100.0, $temuan[0]->context['tersedia']);
    }

    public function test_qty_sama_dengan_stok_boleh(): void
    {
        $hasil = $this->gerbang->periksa($this->konteks(
            [$this->item(['qty' => 100])],
            ['stok' => ['AMOX' => 100.0]],
        ));

        $this->assertSame([], $this->temuanDenganJenis($hasil, PelanggaranKeselamatan::StokTidakCukup));
    }

    public function test_qty_dua_baris_diumlahkan_terhadap_stok(): void
    {
        $hasil = $this->gerbang->periksa($this->konteks([
            $this->item(['id' => 1, 'qty' => 60, 'ruang_id' => 1]),
            $this->item(['id' => 2, 'qty' => 60, 'ruang_id' => 2]),
        ], ['stok' => ['AMOX' => 100.0]]));

        $temuan = $this->temuanDenganJenis($hasil, PelanggaranKeselamatan::StokTidakCukup);

        $this->assertCount(1, $temuan, 'Dua baris untuk barang sama harus dijumlahkan, bukan dicek terpisah.');
        $this->assertSame(120.0, $temuan[0]->context['diminta']);
    }

    public function test_stok_tidak_tercatat_ditandai_bukan_berhasil(): void
    {
        $hasil = $this->gerbang->periksa($this->konteks(
            [$this->item()],
            ['stok' => []],
        ));

        $this->assertCount(1, $this->temuanDenganJenis($hasil, PelanggaranKeselamatan::StokTidakCukup));
    }

    // --- Aturan 4: restriksi hari ---

    public function test_obat_terlarang_hari_ini_ditandai(): void
    {
        // Rabu ada di hari 3, jadi daftar yang diizinkan sengaja melewatkannya.
        $hasil = $this->gerbang->periksa($this->konteks([$this->item()], [
            'restriksi_hari' => ['AMOX' => [1, 2, 4, 5]],
        ]));

        $temuan = $this->temuanDenganJenis($hasil, PelanggaranKeselamatan::RestriksiHari);

        $this->assertCount(1, $temuan);
        $this->assertSame(3, $temuan[0]->context['hari_pelayanan']);
        $this->assertStringContainsString('Rabu', $temuan[0]->pesan);
    }

    public function test_obat_terlarang_pada_hari_yang_diizinkan_boleh(): void
    {
        $hasil = $this->gerbang->periksa($this->konteks([$this->item()], [
            'restriksi_hari' => ['AMOX' => [3, 4, 5]],
        ]));

        $this->assertSame([], $this->temuanDenganJenis($hasil, PelanggaranKeselamatan::RestriksiHari));
    }

    // --- Aturan 5: restriksi variabel ---

    public function test_formularium_terlalu_rendah_ditandai(): void
    {
        $hasil = $this->gerbang->periksa($this->konteks([$this->item()], [
            'formularium' => 1,
            'restriksi_variabel' => ['AMOX' => ['formularium' => 3]],
        ]));

        $this->assertCount(1, $this->temuanDenganJenis($hasil, PelanggaranKeselamatan::RestriksiVariabel));
    }

    public function test_formularium_cukup_boleh(): void
    {
        $hasil = $this->gerbang->periksa($this->konteks([$this->item()], [
            'formularium' => 3,
            'restriksi_variabel' => ['AMOX' => ['formularium' => 2]],
        ]));

        $this->assertSame([], $this->temuanDenganJenis($hasil, PelanggaranKeselamatan::RestriksiVariabel));
    }

    public function test_diagnosis_tidak_cocok_ditandai(): void
    {
        $hasil = $this->gerbang->periksa($this->konteks([$this->item()], [
            'diagnosis' => ['J06.9'],
            'restriksi_variabel' => ['AMOX' => ['diagnosis' => ['A09', 'J18.9']]],
        ]));

        $temuan = $this->temuanDenganJenis($hasil, PelanggaranKeselamatan::RestriksiVariabel);

        $this->assertCount(1, $temuan);
        $this->assertStringContainsString('A09', $temuan[0]->pesan);
    }

    public function test_diagnosis_cocok_boleh(): void
    {
        $hasil = $this->gerbang->periksa($this->konteks([$this->item()], [
            'diagnosis' => ['J18.9', 'J06.9'],
            'restriksi_variabel' => ['AMOX' => ['diagnosis' => ['J18.9']]],
        ]));

        $this->assertSame([], $this->temuanDenganJenis($hasil, PelanggaranKeselamatan::RestriksiVariabel));
    }

    public function test_dpjp_tidak_cocok_ditandai(): void
    {
        $hasil = $this->gerbang->periksa($this->konteks([$this->item()], [
            'dpjp' => ['DR-001'],
            'restriksi_variabel' => ['AMOX' => ['dpjp' => ['DR-999']]],
        ]));

        $this->assertCount(1, $this->temuanDenganJenis($hasil, PelanggaranKeselamatan::RestriksiVariabel));
    }

    // --- Aturan 6: sisa layanan ---

    public function test_qty_melebihi_sisa_layanan_diblokir(): void
    {
        $hasil = $this->gerbang->periksa($this->konteks([
            $this->item(['qty' => 30, 'sisa_layanan' => 20]),
        ]));

        $temuan = $this->temuanDenganJenis($hasil, PelanggaranKeselamatan::QtySisaLayanan);

        $this->assertCount(1, $temuan);
        $this->assertTrue($hasil->adaYangMemblokir());
    }

    public function test_qty_sama_dengan_sisa_layanan_boleh(): void
    {
        $hasil = $this->gerbang->periksa($this->konteks([
            $this->item(['qty' => 20, 'sisa_layanan' => 20]),
        ]));

        $this->assertSame([], $this->temuanDenganJenis($hasil, PelanggaranKeselamatan::QtySisaLayanan));
    }

    // --- Aturan 7: asal resep ---

    #[DataProvider('asalResepTidakDikenali')]
    public function test_asal_resep_tidak_dikenali_diblokir(?string $asalResep): void
    {
        $hasil = $this->gerbang->periksa($this->konteks([
            $this->item(['asal_resep' => $asalResep]),
        ]));

        $this->assertCount(1, $this->temuanDenganJenis($hasil, PelanggaranKeselamatan::AsalResep));
        $this->assertTrue($hasil->adaYangMemblokir());
    }

    /**
     * @return array<string, array{0: ?string}>
     */
    public static function asalResepTidakDikenali(): array
    {
        return [
            'kosong' => [''],
            'null' => [null],
            'tidak terdaftar' => ['XX9'],
        ];
    }

    public function test_asal_resep_terdaftar_boleh(): void
    {
        $hasil = $this->gerbang->periksa($this->konteks([$this->item(['asal_resep' => 'AP1'])]));

        $this->assertSame([], $this->temuanDenganJenis($hasil, PelanggaranKeselamatan::AsalResep));
    }

    // --- Policies: apa yang boleh dilewati ---

    public function test_restriksi_dimensi_jenis_kelamin_mismatch_ditemukan(): void
    {
        $konteks = $this->konteks([$this->item()], [
            'jenis_kelamin' => 'L',
            'restriksi_dimensi' => ['AMOX' => ['dimensi' => 'jenis_kelamin', 'jenis_kelamin' => 'P']],
        ]);

        $temuan = $this->temuanDenganJenis($this->gerbang->periksa($konteks), PelanggaranKeselamatan::RestriksiDimensi);

        $this->assertCount(1, $temuan);
        $this->assertStringContainsString('perempuan', $temuan[0]->pesan);
    }

    public function test_restriksi_dimensi_usia_di_luar_rentang_ditemukan(): void
    {
        $konteks = $this->konteks([$this->item()], [
            'usia_pasien' => 40,
            'restriksi_dimensi' => ['AMOX' => ['dimensi' => 'usia', 'usia_max' => 12]],
        ]);

        $temuan = $this->temuanDenganJenis($this->gerbang->periksa($konteks), PelanggaranKeselamatan::RestriksiDimensi);

        $this->assertCount(1, $temuan);
        $this->assertStringContainsString('usia maksimum', $temuan[0]->pesan);
    }

    public function test_restriksi_dimensi_sesuai_tanpa_temuan(): void
    {
        $konteks = $this->konteks([$this->item()], [
            'usia_pasien' => 5,
            'jenis_kelamin' => 'P',
            'restriksi_dimensi' => ['AMOX' => ['dimensi' => 'usia', 'usia_max' => 12]],
        ]);

        $this->assertSame([], $this->temuanDenganJenis($this->gerbang->periksa($konteks), PelanggaranKeselamatan::RestriksiDimensi));
    }

    public function test_restriksi_dimensi_usia_tanpa_data_ditemukan(): void
    {
        $konteks = $this->konteks([$this->item()], [
            'restriksi_dimensi' => ['AMOX' => ['dimensi' => 'usia', 'usia_min' => 1]],
        ]);

        $temuan = $this->temuanDenganJenis($this->gerbang->periksa($konteks), PelanggaranKeselamatan::RestriksiDimensi);

        $this->assertCount(1, $temuan);
        $this->assertStringContainsString('tidak dikenal', $temuan[0]->pesan);
    }

    public function test_restriksi_dimensi_gender_tanpa_data_pasien_ditemukan(): void
    {
        $konteks = $this->konteks([$this->item()], [
            'restriksi_dimensi' => ['AMOX' => ['dimensi' => 'jenis_kelamin', 'jenis_kelamin' => 'P']],
        ]);

        $temuan = $this->temuanDenganJenis($this->gerbang->periksa($konteks), PelanggaranKeselamatan::RestriksiDimensi);

        $this->assertCount(1, $temuan, 'Tanpa data gender, syarat gender tetap melaporkan pemeriksaan.');
    }

    public function test_hanya_restriksi_hari_dan_variabel_yang_boleh_dilewati(): void
    {
        $boleh = array_values(array_map(
            fn (PelanggaranKeselamatan $j) => $j->value,
            array_filter(PelanggaranKeselamatan::cases(), fn ($j) => $j->bypassable()),
        ));

        $this->assertSame(
            ['restriksi_hari', 'restriksi_variabel', 'restriksi_dimensi'],
            $boleh,
        );
    }

    public function test_bypass_tidak_dapat_menerobos_aturan_yang_harus_keras(): void
    {
        $konteks = $this->konteks([$this->item(['qty' => 150])], ['stok' => ['AMOX' => 100.0]]);

        $this->expectException(PelanggaranKeselamatanException::class);
        $this->expectExceptionMessage('tidak dapat dilewati');

        $this->gerbang->pastikanLolos($konteks, [0], 'Stok memang kurang');
    }

    public function test_bypass_restriksi_hari_diterima_dan_dicatat(): void
    {
        $konteks = $this->konteks([$this->item()], [
            'restriksi_hari' => ['AMOX' => [1, 2, 4, 5]],
        ]);

        $hasil = $this->gerbang->pastikanLolos($konteks, [0], 'Kebutuhan klinis');

        $this->assertTrue($hasil->adaBypass());
        $this->assertFalse($hasil->adaYangMemblokir());
        $this->assertCount(1, $hasil->ringkasanBypass());
    }

    public function test_bypass_tanpa_temuan_mencetus_galat(): void
    {
        $this->expectException(PelanggaranKeselamatanException::class);
        $this->expectExceptionMessage('tidak menunjuk temuan');

        $this->gerbang->pastikanLolos($this->konteks([$this->item()]), [5], 'Alasan');
    }

    public function test_galat_berisi_daftar_pelanggaran(): void
    {
        $konteks = $this->konteks([
            $this->item(['id' => 1, 'qty' => 150]),
        ], ['stok' => ['AMOX' => 100.0]]);

        try {
            $this->gerbang->pastikanLolos($konteks);
            $this->fail('Harus melempar galat.');
        } catch (PelanggaranKeselamatanException $exception) {
            $this->assertCount(1, $exception->pelanggaran);
            $this->assertStringContainsString('melebihi stok', $exception->pelanggaran[0]);
        }
    }

    public function test_banyak_pelanggaran_terkumpul_bukan_hanya_yang_pertama(): void
    {
        $hasil = $this->gerbang->periksa($this->konteks([
            $this->item(['id' => 1, 'qty' => 150, 'asal_resep' => 'ZZ']),
            $this->item(['id' => 2, 'nama' => 'Asam Mefenamat', 'kode_barang' => 'AMF', 'ruang_id' => 2, 'qty' => 5, 'sisa_layanan' => 1]),
        ], ['stok' => ['AMOX' => 100.0, 'AMF' => 50.0]]));

        $jenis = array_map(fn ($t) => $t->jenis, $hasil->temuan);

        $this->assertContains(PelanggaranKeselamatan::StokTidakCukup, $jenis);
        $this->assertContains(PelanggaranKeselamatan::AsalResep, $jenis);
        $this->assertContains(PelanggaranKeselamatan::QtySisaLayanan, $jenis);
    }

    /**
     * @return list<TemuanKeselamatan>
     */
    private function temuanDenganJenis(
        HasilGerbang $hasil,
        PelanggaranKeselamatan $jenis,
    ): array {
        return array_values(array_filter(
            $hasil->temuan,
            fn ($temuan) => $temuan->jenis === $jenis,
        ));
    }
}
