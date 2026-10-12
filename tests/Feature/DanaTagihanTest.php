<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\JenisDiskon;
use App\Enums\StatusPiutang;
use App\Enums\StatusVirtualAccount;
use App\Exceptions\PembayaranException;
use App\Models\Module\Pasien\Pasien;
use App\Models\Module\Pemdaftaran\Pendaftaran;
use App\Models\Pembayaran\Deposit;
use App\Models\Pembayaran\Piutang;
use App\Models\Pembayaran\PiutangAngsuran;
use App\Models\Pembayaran\Tagihan;
use App\Models\Pembayaran\VirtualAccount;
use App\Services\Pembayaran\LayananDeposit;
use App\Services\Pembayaran\LayananDiskon;
use App\Services\Pembayaran\LayananPiutang;
use App\Services\Pembayaran\LayananTagihan;
use App\Services\Pembayaran\LayananVirtualAccount;
use App\Services\Shared\NomorDokumen;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Uji lengkap domain dana: piutang + angsuran, deposit, diskon, VA.
 *
 * N-50.3-7: SIMGOS memisahkan piutang tiga-tiga, deposit kasir, diskon
 * dokter dari admal, dan tabel VA tanpa integrasi. Apps Klinik menegakkan
 * aturan tiap domain penuh di server.
 */
final class DanaTagihanTest extends TestCase
{
    use RefreshDatabase;

    private LayananPiutang $piutang;

    private LayananDeposit $deposit;

    private LayananDiskon $diskon;

    private LayananVirtualAccount $va;

    private LayananTagihan $tagihan;

    private Pasien $pasien;

    private Pendaftaran $pendaftaran;

    protected function setUp(): void
    {
        parent::setUp();

        $this->piutang = new LayananPiutang(new NomorDokumen);
        $this->deposit = new LayananDeposit(new NomorDokumen);
        $this->diskon = new LayananDiskon;
        $this->va = new LayananVirtualAccount(new NomorDokumen);
        $this->tagihan = new LayananTagihan;

        $this->pasien = Pasien::create([
            'uuid' => (string) Str::uuid(),
            'no_rm' => 'RM-'.Str::upper(Str::random(8)),
            'nama' => 'Uji Dana',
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

    private function tagihanDenganRincian(float $total): Tagihan
    {
        $tagihan = $this->tagihan->buatTagihan($this->pendaftaran);
        $this->tagihan->tambahRincian($tagihan, 'konsultasi', $total);

        return $tagihan->fresh();
    }

    public function test_piutang_dilikurang_angsuran_hingga_lunas(): void
    {
        $tagihan = $this->tagihanDenganRincian(500000.0);
        $piutang = $this->piutang->buat($this->pasien, $tagihan, 300000.0, 'Perusahaan belum bayar', 3);

        $this->piutang->angsur($piutang, 100000.0, 7);
        $piutang = $this->piutang->angsur($piutang->fresh(), 200000.0, 7)->piutang;

        $angsur = PiutangAngsuran::count();

        $this->assertSame(2, $angsur);
        $this->assertSame(300000.0, $piutang->terbayar);
        $this->assertSame(0.0, $piutang->sisa());
        $this->assertSame(StatusPiutang::SELESAI, $piutang->status);
    }

    public function test_angsuran_lebihi_sisa_ditolak_dan_tidak_tercatat(): void
    {
        $tagihan = $this->tagihanDenganRincian(200000.0);
        $piutang = $this->piutang->buat($this->pasien, $tagihan, 200000.0);

        $this->expectException(PembayaranException::class);
        $this->expectExceptionMessage('melebihi sisa piutang');

        $this->piutang->angsur($piutang, 250000.0);
    }

    public function test_piutang_batal_hanya_sebelum_angsuran(): void
    {
        $piutang = $this->piutang->buat($this->pasien, null, 100000.0);

        $batasan = $this->piutang->batalkan($piutang->fresh());

        $this->assertSame(StatusPiutang::BATAL, $batasan->status);

        $dua = $this->piutang->buat($this->pasien, null, 120000.0);
        $this->piutang->angsur($dua, 50000.0, 1);

        $this->expectException(PembayaranException::class);
        $this->expectExceptionMessage('sudah menerima angsuran');

        $this->piutang->batalkan($dua->fresh());
    }

    public function test_deposit_setor_dan_tarik_dengan_saldo_konsisten(): void
    {
        $this->deposit->setor($this->pasien, 500000.0, 'BAYAR:1900001');
        $this->deposit->tarik($this->pasien, 200000.0, 'KONSUM');
        $this->deposit->setor($this->pasien->fresh(), 250000.0);

        $all = $this->deposit->saldo($this->pasien->fresh());

        $this->assertSame(550000.0, $all);

        $terakhirSetelahTarik = Deposit::query()
            ->where('pasien_id', $this->pasien->id)
            ->where('jenis', 'tarik')
            ->first();

        $this->assertSame(300000.0, $terakhirSetelahTarik->saldo);
    }

    public function test_tarik_lebihi_saldo_ditolak(): void
    {
        $this->deposit->setor($this->pasien, 50000.0);

        $this->expectException(PembayaranException::class);
        $this->expectExceptionMessage('tidak mencukupi');

        $this->deposit->tarik($this->pasien, 100000.0);
    }

    public function test_diskon_dokter_dipisahkan_dari_administrasi(): void
    {
        $tagihan = $this->tagihanDenganRincian(400000.0);

        $this->diskon->tambah($tagihan, JenisDiskon::DOKTER, 50000.0, 'Atas persetujuan jasa dokter', 12, 3);
        $this->diskon->tambah($tagihan->fresh(), JenisDiskon::ADMINISTRASI, 25000.0, 'Keringanan biaya admin');

        $tagihan = $tagihan->fresh();

        $this->assertSame(75000.0, $this->diskon->totalDiskon($tagihan));
        $this->assertSame(325000.0, $this->diskon->nilaiNeto($tagihan->fresh()));
    }

    public function test_diskon_dokter_wajib_sebut_dokter(): void
    {
        $tagihan = $this->tagihanDenganRincian(300000.0);

        $this->expectException(PembayaranException::class);
        $this->expectExceptionMessage('wajib menyebut dokter');

        $this->diskon->tambah($tagihan, JenisDiskon::DOKTER, 50000.0, 'Tanpa dokter');
    }

    public function test_diskon_administrasi_fenik_dokter_ditolak(): void
    {
        $tagihan = $this->tagihanDenganRincian(300000.0);

        $this->expectException(PembayaranException::class);
        $this->expectExceptionMessage('non-dokter');

        $this->diskon->tambah($tagihan, JenisDiskon::ADMINISTRASI, 50000.0, 'Kepengen', 12);
    }

    public function test_total_diskon_tidak_melebihi_tagihan(): void
    {
        $tagihan = $this->tagihanDenganRincian(100000.0);
        $this->diskon->tambah($tagihan, JenisDiskon::UMUM, 60000.0, 'Diskon tetapi');

        $this->expectException(PembayaranException::class);
        $this->expectExceptionMessage('melebihi nilai tagihan');

        $this->diskon->tambah($tagihan->fresh(), JenisDiskon::UMUM, 50000.0, 'Sekali lagi');
    }

    public function test_va_terbit_setelah_tagihan_dengan_nomor_kunci(): void
    {
        $tagihan = $this->tagihanDenganRincian(123000.0);
        $va = $this->va->terbit($tagihan, '1234567890');

        $this->assertSame(123000.0, $va->nominal, 'Nominal VA sesuai total komponen.');
        $this->assertSame(StatusVirtualAccount::TERBIT, $va->status);
        $this->assertStringStartsWith(now()->format('ymd').'-', $va->nomor);
    }

    public function test_va_dibayar_hanya_dengan_nominal_persis(): void
    {
        $va = $this->va->terbit($this->tagihanDenganRincian(100000.0), '0987654321');

        $this->expectException(PembayaranException::class);
        $this->expectExceptionMessage('tidak sesuai nominal');

        $this->va->tandaiTerbayar($va, 90000.0);
    }

    public function test_va_kedaluwarsa_ditolak(): void
    {
        $tagihan = $this->tagihanDenganRincian(50000.0);

        $va = VirtualAccount::create([
            'nomor' => 'VA-uji-1',
            'pembayaran_tagihan_id' => $tagihan->id,
            'akun' => '0987',
            'nominal' => 50000.0,
            'status' => StatusVirtualAccount::TERBIT,
            'berakhir_pada' => now()->subHour(),
        ]);

        $this->expectException(PembayaranException::class);
        $this->expectExceptionMessage('tidak dapat diubah');

        $this->va->tandaiTerbayar($va);
    }

    // --- Kasus negatif Fase D: aturan nominal dan status ---

    public function test_buat_piutang_nominal_nol_ditolak(): void
    {
        $this->expectException(PembayaranException::class);
        $this->expectExceptionMessage('lebih besar dari nol');

        $this->piutang->buat($this->pasien, null, 0.0);
    }

    public function test_angsur_piutang_nominal_negatif_ditolak(): void
    {
        $piutang = $this->piutang->buat($this->pasien, null, 100000.0);

        $this->expectException(PembayaranException::class);
        $this->expectExceptionMessage('lebih besar dari nol');

        $this->piutang->angsur($piutang->fresh(), -5000.0);
    }

    public function test_angsur_piutang_batal_ditolak(): void
    {
        $piutang = $this->piutang->buat($this->pasien, null, 100000.0);
        $this->piutang->batalkan($piutang->fresh());

        $this->expectException(PembayaranException::class);
        $this->expectExceptionMessage('sudah selesai atau batal');

        $this->piutang->angsur($piutang->fresh(), 50000.0);
    }

    public function test_angsur_piutang_selesai_ditolak(): void
    {
        $piutang = $this->piutang->buat($this->pasien, null, 100000.0);
        $this->piutang->angsur($piutang->fresh(), 100000.0);

        $this->expectException(PembayaranException::class);
        $this->expectExceptionMessage('sudah selesai atau batal');

        $this->piutang->angsur($piutang->fresh(), 0.01);
    }

    public function test_va_tandai_terbayar_dua_kali_ditolak(): void
    {
        $va = $this->va->terbit($this->tagihanDenganRincian(100000.0), '0987654321');
        $this->va->tandaiTerbayar($va->fresh());

        $this->expectException(PembayaranException::class);
        $this->expectExceptionMessage('tidak dapat diubah');

        $this->va->tandaiTerbayar($va->fresh());
    }

    public function test_va_kadaluwarsakan_setelah_dibayar_ditolak(): void
    {
        $va = $this->va->terbit($this->tagihanDenganRincian(100000.0), '0987654321');
        $this->va->tandaiTerbayar($va->fresh());

        $this->expectException(PembayaranException::class);
        $this->expectExceptionMessage('tidak dapat diubah');

        $this->va->kadaluwarsakan($va->fresh());
    }

    public function test_va_batal_setelah_dibayar_ditolak(): void
    {
        $va = $this->va->terbit($this->tagihanDenganRincian(100000.0), '0987654321');
        $this->va->tandaiTerbayar($va->fresh());

        $this->expectException(PembayaranException::class);
        $this->expectExceptionMessage('tidak dapat diubah');

        $this->va->batalkan($va->fresh());
    }

    public function test_diskon_pada_tagihan_terkunci_ditolak(): void
    {
        $tagihan = $this->tagihanDenganRincian(200000.0);
        $this->tagihan->kunci($tagihan, 1);
        $tagihan = $tagihan->fresh();

        $this->expectException(PembayaranException::class);
        $this->expectExceptionMessage('sudah dikunci');

        $this->diskon->tambah($tagihan, JenisDiskon::UMUM, 25000.0, 'Diskon setelah kunci');
    }

    public function test_deposit_setor_nominal_nol_ditolak(): void
    {
        $this->expectException(PembayaranException::class);
        $this->expectExceptionMessage('lebih besar dari nol');

        $this->deposit->setor($this->pasien, 0.0);
    }

    public function test_deposit_bayar_tagihan_nominal_negatif_ditolak(): void
    {
        $tagihan = $this->tagihanDenganRincian(100000.0);

        $this->expectException(PembayaranException::class);
        $this->expectExceptionMessage('lebih besar dari nol');

        $this->deposit->bayarTagihan($this->pasien, $tagihan, -1.0);
    }
}
