<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\StatusPiutang;
use App\Exceptions\PembayaranException;
use App\Models\Module\Pasien\Pasien;
use App\Models\Module\Pemdaftaran\Pendaftaran;
use App\Models\Pembayaran\Deposit;
use App\Models\Pembayaran\Piutang;
use App\Models\Pembayaran\Tagihan;
use App\Services\Pembayaran\LayananDeposit;
use App\Services\Pembayaran\LayananPiutang;
use App\Services\Pembayaran\LayananTagihan;
use App\Services\Shared\NomorDokumen;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Uji sambungan kasir-domain: deposit membayar tagihan, deposit mengangsur
 * piutang, dan aturan atomiknya bila salah satu pihak gagal.
 */
final class SambunganKasirTest extends TestCase
{
    use RefreshDatabase;

    private LayananDeposit $deposit;

    private LayananPiutang $piutang;

    private LayananTagihan $tagihan;

    private Pasien $pasien;

    private Pendaftaran $pendaftaran;

    protected function setUp(): void
    {
        parent::setUp();

        $generator = new NomorDokumen;
        $this->deposit = new LayananDeposit($generator);
        $this->piutang = new LayananPiutang($generator);
        $this->tagihan = new LayananTagihan;

        $this->pasien = Pasien::create([
            'uuid' => (string) Str::uuid(),
            'no_rm' => 'RM-'.Str::upper(Str::random(8)),
            'nama' => 'Uji Sambungan',
            'kewarganegaraan' => 'WNI',
        ]);

        $this->pendaftaran = Pendaftaran::create([
            'pasien_id' => $this->pasien->id,
            'nomor_rm' => $this->pasien->no_rm,
            'nomor_register' => 'REG-'.Str::upper(Str::random(6)),
            'tanggal_kujungan' => now()->toDateTimeString(),
            'poli_id' => 1,
            'dokter_id' => 1,
            'Penjamin' => '-',
            'final_hasil' => true,
        ]);
    }

    private function tagihanRincian(float $total): Tagihan
    {
        $tagihan = $this->tagihan->buatTagihan($this->pendaftaran);
        $this->tagihan->tambahRincian($tagihan, 'konsultasi', $total);

        return $tagihan->fresh();
    }

    public function test_deposit_membayar_tagihan_dan_saldo_terpotong(): void
    {
        $this->deposit->setor($this->pasien, 500000.0);

        $tagihan = $this->tagihanRincian(120000.0);
        $bayar = $this->deposit->bayarTagihan($this->pasien->fresh(), $tagihan, 120000.0, 3);

        $this->assertSame('BAYAR:'.$tagihan->nomor, $bayar->referensi);
        $this->assertSame(380000.0, $this->deposit->saldo($this->pasien));
        $this->assertSame(380000.0, $bayar->saldo);
    }

    public function test_pembayaran_deposit_ditolak_melebihi_tagihan(): void
    {
        $this->deposit->setor($this->pasien, 500000.0);
        $tagihan = $this->tagihanRincian(100000.0);

        $this->expectException(PembayaranException::class);
        $this->expectExceptionMessage('melebihi nilai tagihan');

        $this->deposit->bayarTagihan($this->pasien->fresh(), $tagihan, 110000.0);
    }

    public function test_angsuran_piutang_pakai_deposit_tersinkron(): void
    {
        $this->deposit->setor($this->pasien, 300000.0);

        $tagihan = $this->tagihanRincian(500000.0);
        $piutang = $this->piutang->buat($this->pasien, $tagihan, 200000.0, 'Sisa dana perusahaan');

        $angsuran = $this->piutang->angsurDenganDeposit(
            $piutang->fresh(),
            $this->pasien->fresh(),
            200000.0,
            $this->deposit,
            7,
        );

        $piutang = $piutang->fresh();

        $this->assertSame(200000.0, $angsuran->nominal);
        $this->assertSame(StatusPiutang::SELESAI, $piutang->status);
        $this->assertSame(100000.0, $this->deposit->saldo($this->pasien));

        $tarik = Deposit::query()->where('jenis', 'tarik')->where('referensi', 'ANGSURAN-PIUTANG:'.$piutang->nomor)->first();
        $this->assertNotNull($tarik, 'Mutasi deposit tercatat dengan referensi piutang.');
    }

    public function test_angsuran_tanpa_saldo_deposit_tidak_meninggalkan_angsuran(): void
    {
        $tagihan = $this->tagihanRincian(500000.0);
        $piutang = $this->piutang->buat($this->pasien, $tagihan, 100000.0);

        try {
            $this->piutang->angsurDenganDeposit($piutang->fresh(), $this->pasien->fresh(), 50000.0, $this->deposit);
            $this->fail('Harusnya ditolak karena saldo kosong.');
        } catch (PembayaranException) {
            // di-harapkan
        }

        $this->assertSame(0, $piutang->fresh()->angsurans()->count(), 'Angsuran tidak boleh tersimpan saat deposit gagal.');
        $this->assertSame(0.0, $piutang->fresh()->terbayar);
        $this->assertSame(0, Deposit::query()->where('jenis', 'tarik')->count());
    }
}
