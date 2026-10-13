<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Module\Akuntansi\Coa;
use App\Services\Akuntansi\LayananJurnal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

/**
 * Uji modul akuntansi: keseimbangan jurnal, perhitungan total,
 * penolakan baris kosong, dan posting sekali saja.
 */
final class AkuntansiTest extends TestCase
{
    use RefreshDatabase;

    private LayananJurnal $layanan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->layanan = new LayananJurnal;
    }

    private function coaKas(): Coa
    {
        return Coa::create([
            'kode' => '1-1000',
            'nama' => 'Kas',
            'jenis' => 'aktiva',
        ]);
    }

    private function coaPendapatan(): Coa
    {
        return Coa::create([
            'kode' => '4-1000',
            'nama' => 'Pendapatan Jasa',
            'jenis' => 'pendapatan',
        ]);
    }

    public function test_jurnal_seimbang_disimpan_dan_total_dihitung(): void
    {
        $jurnal = $this->layanan->buat(
            'JU-2026-0001',
            '2026-10-13',
            'Penerimaan kas dari layanan',
            [
                ['coa_id' => $this->coaKas()->id, 'debit' => 250000, 'kredit' => 0],
                ['coa_id' => $this->coaPendapatan()->id, 'debit' => 0, 'kredit' => 250000],
            ],
        );

        $this->assertTrue($jurnal->seimbang);
        $this->assertFalse($jurnal->diposting);
        $this->assertSame(250000.0, (float) $jurnal->fresh()->total_debit);
        $this->assertSame(250000.0, (float) $jurnal->fresh()->total_kredit);
        $this->assertSame(2, $jurnal->fresh()->details()->count());
    }

    public function test_jurnal_tidak_seimbang_ditolak(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Jurnal tidak seimbang.');

        $this->layanan->buat(
            'JU-2026-0002',
            '2026-10-13',
            'Jurnal ngaco',
            [
                ['coa_id' => $this->coaKas()->id, 'debit' => 100000, 'kredit' => 0],
                ['coa_id' => $this->coaPendapatan()->id, 'debit' => 0, 'kredit' => 90000],
            ],
        );
    }

    public function test_baris_semua_nol_ditolak(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('debit atau kredit');

        $this->layanan->buat(
            'JU-2026-0003',
            '2026-10-13',
            'Baris kosong',
            [
                ['coa_id' => $this->coaKas()->id, 'debit' => 0, 'kredit' => 0],
                ['coa_id' => $this->coaPendapatan()->id, 'debit' => 0, 'kredit' => 0],
            ],
        );
    }

    public function test_posting_sekali_dan_double_post_ditolak(): void
    {
        $jurnal = $this->layanan->buat(
            'JU-2026-0004',
            '2026-10-13',
            'Posting tunggal',
            [
                ['coa_id' => $this->coaKas()->id, 'debit' => 50000, 'kredit' => 0],
                ['coa_id' => $this->coaPendapatan()->id, 'debit' => 0, 'kredit' => 50000],
            ],
        );

        $this->layanan->tutup($jurnal);

        $this->assertTrue($jurnal->fresh()->diposting);
        $this->assertTrue($jurnal->fresh()->seimbang);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Journal sudah ditutup.');

        $this->layanan->tutup($jurnal);
    }
}
