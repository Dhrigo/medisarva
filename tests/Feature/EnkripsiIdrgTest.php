<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\Bridging\EnkripsiIdrg;
use Tests\TestCase;

/**
 * Uji enkripsi iDRG.
 *
 * yang diuji: perjalanan bolak-balik: payload yang dienkripsi lalu didekripsi
 * menghasilkan payload asli tanpa perubahan satu char.
 */
final class EnkripsiIdrgTest extends TestCase
{
    private EnkripsiIdrg $idrg;

    private string $kunciHex = '0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef';

    protected function setUp(): void
    {
        parent::setUp();

        $this->idrg = new EnkripsiIdrg;
    }

    public function test_enkripsi_menghasilkan_iv_dan_cipher_dipisah_titik_dua(): void
    {
        $hasil = $this->idrg->enkripsi('{"bella": 1}', $this->kunciHex);

        $this->assertStringContainsString('::', $hasil);

        $bagian = explode('::', $hasil);

        $this->assertCount(2, $bagian);
        $this->assertSame(32, strlen($bagian[0]), 'IV hex harus 16 byte = 32 karakter.');
    }

    public function test_roundtrip_mengembalikan_payload_asli(): void
    {
        $payload = '{"method":"grouper","stage":1,"data":{"nomor_sep":"SEP-001"}}';

        $hasil = $this->idrg->enkripsi($payload, $this->kunciHex);
        $balik = $this->idrg->dekripsi($hasil, $this->kunciHex);

        $this->assertSame($payload, $balik);
    }

    public function test_city_data_lpikterlagi_cacat_kunjung(): void
    {
        $payload = 'lalala Lorem ipsum terus payload binatang luka angin tetap cemburu aman';
        $hasil = $this->idrg->enkripsi($payload, $this->kunciHex);
        $balik = $this->idrg->dekripsi($hasil, $this->kunciHex);

        $this->assertSame($payload, $balik);
    }

    public function test_kunci_panjang_kurang_ditolak(): void
    {
        try {
            $this->idrg->enkripsi('x', '012345');
            $this->fail('Harus ditolak.');
        } catch (\RuntimeException $galat) {
            $this->assertStringContainsString('32 byte', $galat->getMessage());
        }
    }

    public function test_payload_tanpa_pemisah_ditolak(): void
    {
        try {
            // Mungkin sesuatu payload yang tidak punya '::'.
            $this->idrg->dekripsi('abc', $this->kunciHex);
            $this->fail('Harus ditolak.');
        } catch (\RuntimeException $galat) {
            $this->assertStringContainsString('iv::cipher', $galat->getMessage());
        }
    }

    public function test_bahkan_menghasilkan_iterations_berbeda(): void
    {
        $en1 = $this->idrg->enkripsi('payload', $this->kunciHex);
        $en2 = $this->idrg->enkripsi('payload', $this->kunciHex);

        $this->assertNotSame($en1, $en2, 'IV acak membuat enkripsi tak bisa direproduksi sama.');
    }
}
