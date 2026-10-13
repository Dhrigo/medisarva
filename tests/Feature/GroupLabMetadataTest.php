<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Lab\LabParameter;
use App\Models\Master\GroupLab\GroupLab;
use App\Models\Master\GroupLab\GroupPemeriksaan;
use App\Models\Master\GroupLab\Item;
use App\Models\Master\Metadata\PpnPenjualan;
use App\Models\Master\Metadata\SnomedCt;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Uji master group tindakan laboratorium dan master metadata.
 *
 * Group tindakan lab mengikat parameter pemeriksaan ke dalam satu daftar
 * yang dipakai pengisian hasil. Yang diuji: keanggotaan item yang unik per
 * group, kaskade saat group atau parameter dihapus, serta perilaku dasar
 * model metadata (simpan dan hapus SNOMED CT, tariff PPN dengan penanda aktif).
 * Rute belum tersedia, sehingga rute tidak diuji di sini.
 */
final class GroupLabMetadataTest extends TestCase
{
    use RefreshDatabase;

    private function parameter(array $atr = []): LabParameter
    {
        return LabParameter::create(array_merge([
            'kode' => 'HB',
            'nama' => 'Hemoglobin',
            'satuan' => 'g/dL',
            'numerik' => true,
            'aktif' => true,
        ], $atr));
    }

    private function item(GroupLab $group, LabParameter $parameter, int $urutan = 1): Item
    {
        return Item::create([
            'group_id' => $group->id,
            'parameter_id' => $parameter->id,
            'urutan' => $urutan,
        ]);
    }

    public function test_group_tersimpan_dengan_item_sempel(): void
    {
        $group = GroupLab::create(['nama' => 'Fungsi Darah']);
        $parameter = $this->parameter();

        $item = $this->item($group, $parameter, 2);

        $this->assertDatabaseHas('master_group_labs', ['nama' => 'Fungsi Darah']);
        $this->assertDatabaseHas('master_group_tindakan_labs', [
            'group_id' => $group->id,
            'parameter_id' => $parameter->id,
            'urutan' => 2,
        ]);

        $this->assertSame($group->id, $item->group->id);
        $this->assertSame($parameter->id, $item->parameter->id);
        $this->assertCount(1, $group->items);
    }

    public function test_item_group_dan_parameter_harus_unik(): void
    {
        $group = GroupLab::create(['nama' => 'Fungsi Darah']);
        $parameter = $this->parameter();

        $this->item($group, $parameter);

        $this->expectException(UniqueConstraintViolationException::class);

        $this->item($group, $parameter, 2);
    }

    public function test_group_dihapus_maka_item_ikut_kaskade(): void
    {
        $group = GroupLab::create(['nama' => 'Fungsi Darah']);
        $parameter = $this->parameter();

        $item = $this->item($group, $parameter);

        $group->delete();

        $this->assertDatabaseMissing('master_group_tindakan_labs', ['id' => $item->id]);
    }

    public function test_parameter_dihapus_maka_item_ikut_kaskade(): void
    {
        $group = GroupLab::create(['nama' => 'Fungsi Darah']);
        $parameter = $this->parameter();

        $item = $this->item($group, $parameter);

        $parameter->delete();

        $this->assertDatabaseMissing('master_group_tindakan_labs', ['id' => $item->id]);
    }

    public function test_group_pemeriksaan_menerima_bidang_nullable(): void
    {
        $denganBidang = GroupPemeriksaan::create(['nama' => 'Kimia Klinik', 'bidang' => 'kimia']);
        $tanpaBidang = GroupPemeriksaan::create(['nama' => 'Lainnya']);

        $this->assertDatabaseHas('master_group_pemeriksaans', [
            'id' => $denganBidang->id,
            'nama' => 'Kimia Klinik',
            'bidang' => 'kimia',
        ]);
        $this->assertNull($tanpaBidang->bidang);
    }

    public function test_snomed_bisa_dibuat_dan_dihapus(): void
    {
        $snomed = SnomedCt::create([
            'kode' => '363796003',
            'deskripsi' => 'Mass of structure of body region',
        ]);

        $this->assertDatabaseHas('master_snomed_cts', ['kode' => '363796003']);
        $this->assertTrue($snomed->refresh()->aktif);

        $snomed->delete();

        $this->assertDatabaseMissing('master_snomed_cts', ['kode' => '363796003']);
    }

    public function test_ppn_aktif_dan_tanggal_berlaku_tercasting(): void
    {
        $aktif = PpnPenjualan::create([
            'persen' => 12.0,
            'berlaku_mulai' => '2026-10-13',
            'aktif' => true,
        ]);

        $nonaktif = PpnPenjualan::create([
            'persen' => 11.0,
            'berlaku_mulai' => '2025-01-01',
            'aktif' => false,
        ]);

        $this->assertSame(12.0, $aktif->persen);
        $this->assertInstanceOf(Carbon::class, $aktif->berlaku_mulai);
        $this->assertTrue($aktif->aktif);
        $this->assertFalse($nonaktif->aktif);
    }
}
