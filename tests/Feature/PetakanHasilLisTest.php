<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Lis\VendorLis;
use App\Services\Lis\PetakanHasilLis;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Uji tiga vendor LIS dan pemetaan hasil masuk.
 */
final class PetakanHasilLisTest extends TestCase
{
    use RefreshDatabase;

    private PetakanHasilLis $petakan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->petakan = new PetakanHasilLis;
    }

    private function vendor(string $nama = 'Winacom', bool $aktif = true): VendorLis
    {
        return VendorLis::create([
            'nama' => $nama,
            'kode_scheduler' => strtolower($nama),
            'aktif' => $aktif,
        ]);
    }

    public function test_tiga_vendor_dicatat_tanpa_duplikat_pemetaan(): void
    {
        $this->vendor('Winacom');
        $this->vendor('Novanet');
        $this->vendor('Vanslab');

        $this->assertSame(3, VendorLis::count());
    }

    public function test_vendor_aktif_dikembalikan_satu(): void
    {
        $this->vendor('Winacom', false);
        $aktif = $this->vendor('Vanslab', true);

        $hasil = $this->petakan->vendorAktif();

        $this->assertSame($aktif->id, $hasil?->id);
    }

    public function test_hasil_masuk_tersimpan_dengan_petakan(): void
    {
        $this->vendor('Winacom');

        $hasil = $this->petakan->masukkan('Winacom', [
            'no_sep' => 'SEP-1',
            'no_rm' => 'RM-1',
            'kode_test_vendor' => 'HB',
            'kode_test_his' => 'HB',
            'nilai_mentah' => '13.5',
            'nilai_terminologi_kode' => '718-7',
        ], 9);

        $this->assertTrue($hasil->berhasil_dipetakan);
        $this->assertNull($hasil->pesan_petakan);
    }

    public function test_kode_tidak_cocok_ditandai_gagal(): void
    {
        $this->vendor('Novanet');

        $hasil = $this->petakan->masukkan('Novanet', [
            'kode_test_vendor' => 'TEST_A',
            'kode_test_his' => 'TEST_B',
            'nilai_mentah' => '12',
        ], null);

        $this->assertFalse($hasil->berhasil_dipetakan);
        $this->assertStringContainsString('mapping', $hasil->pesan_petakan ?? '');
    }

    public function test_vendor_tak_aktif_ditolak(): void
    {
        $this->vendor('Vanslab', false);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('tidak aktif');

        $this->petakan->masukkan('Vanslab', ['kode_test_vendor' => 'X', 'kode_test_his' => 'X'], null);
    }

    public function test_vendor_tak_terdaftar_ditolak(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('tidak tersedia');

        $this->petakan->masukkan('Vandersel tidak ada', ['kode_test_vendor' => 'A', 'kode_test_his' => 'A'], null);
    }

    public function test_nilai_mentah_tersimpan_utuh(): void
    {
        $this->vendor('Winacom');

        $hasil = $this->petakan->masukkan('Winacom', [
            'kode_test_vendor' => 'HCT',
            'kode_test_his' => 'HCT',
            'nilai_mentah' => '42.5 ~ AHL',
        ], null);

        $this->assertSame('42.5 ~ AHL', $hasil->nilai_mentah);
    }
}
