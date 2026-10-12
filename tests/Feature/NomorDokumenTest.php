<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\JenisDokumen;
use App\Services\Shared\NomorDokumen;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Uji generator nomor dokumen terpusat.
 *
 * N-20.0: SIMGOS menyebarkan generator nomor per modul; Apps Klinik menyatukan
 * dengan penghitung harian yang atomik dan direset pertanggal.
 */
final class NomorDokumenTest extends TestCase
{
    public function test_nomor_berurutan_per_jenis(): void
    {
        $generator = new NomorDokumen;

        $pertama = $generator->berikut(JenisDokumen::PIUTANG);
        $kedua = $generator->berikut(JenisDokumen::PIUTANG);
        $surat = $generator->berikut(JenisDokumen::SURAT_SAKIT);

        $this->assertSame('0001', substr($pertama, -4));
        $this->assertSame('0002', substr($kedua, -4));
        $this->assertSame('0001', substr($surat, -4), 'Jenis berbeda punya penghitung sendiri.');
    }

    public function test_penghitung_direset_per_tanggal(): void
    {
        $generator = new NomorDokumen;

        $hariIni = $generator->berikut(JenisDokumen::DEPOSIT);

        $tanggalBaru = now()->addDay();
        DB::table('nomor_dokumens')->where('jenis', 'deposit')->where('tanggal', now()->toDateString())->delete();
        $besok = $generator->berikut(JenisDokumen::DEPOSIT, $tanggalBaru);

        $this->assertSame($tanggalBaru->format('ymd'), substr($besok, 0, 6));
        $this->assertSame('0001', substr($besok, -4));
        $this->assertSame(now()->format('ymd'), substr($hariIni, 0, 6));
    }

    public function test_program_latihan_ganda_tidak_menghasilkan_nomor_ganda(): void
    {
        $generator = new NomorDokumen;

        $nomor = DB::transaction(function () use ($generator): array {
            return [
                $generator->berikut(JenisDokumen::SURAT_SAKIT),
                $generator->berikut(JenisDokumen::SURAT_SAKIT),
            ];
        });

        $this->assertNotSame($nomor[0], $nomor[1]);
    }
}
