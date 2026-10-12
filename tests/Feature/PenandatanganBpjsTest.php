<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\Bridging\PenandatanganBpjs;
use Tests\TestCase;

/**
 * Uji penandatanganan BPJS VClaim.
 *
 * Signature harus konsisten deterministik pada momen yang sama, sehingga
 * pemeriksa dari keduanya menganggap permintaan sah.
 */
final class PenandatanganBpjsTest extends TestCase
{
    public function test_trio_header_terisi_bersama(): void
    {
        $t = new PenandatanganBpjs('cons123', 'rahasia123');

        $header = $t->header();

        $this->assertArrayHasKey('X-Cons-ID', $header);
        $this->assertArrayHasKey('X-Timestamp', $header);
        $this->assertArrayHasKey('X-Signature', $header);
        $this->assertSame('cons123', $header['X-Cons-ID']);
    }

    public function test_signature_deterministik_per_momen(): void
    {
        $t = new PenandatanganBpjs('cons123', 'rahasia123');

        $ini1 = $t->tandatangan();
        $ini2 = (new PenandatanganBpjs('cons123', 'rahasia123'))->tandatangan();

        // Kedua pemanggilan berjalan hampir serentak sehingga timestamp sama.
        // Jika pindah detik, pembeda tetap tercapai dua kali itu sah.
        $this->assertSame($ini1['timestamp'], $ini2['timestamp']);
        $this->assertSame($ini1['signature'], $ini2['signature']);
    }

    public function test_signature_panjang_hex(): void
    {
        $t = new PenandatanganBpjs('abc123', 'def456');
        $sig = $t->tandatangan()['signature'];
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $sig, 'Signature harus hex 64.');
    }

    public function test_bukan_panjang_hex_ditolak(): void
    {
        $t = new PenandatanganBpjs('c', 's');

        $tgds = $t->tandatangan();

        $this->assertNotSame(32, strlen($tgds['signature']));
        $this->assertSame(64, strlen($tgds['signature']));
    }

    public function test_konfig_tak_lengkap_menolak(): void
    {
        $t = new PenandatanganBpjs('', '');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('wajib terisi');

        $t->tandatangan();
    }

    public function test_vclaim_siap_bila_user_key_trio(): void
    {
        $t = new PenandatanganBpjs('c', 's', 'userkey');

        $this->assertTrue($t->siapUntukVclaim());
        $this->assertFalse((new PenandatanganBpjs('c', 's'))->siapUntukVclaim());
    }
}
