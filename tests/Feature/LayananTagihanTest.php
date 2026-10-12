<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Exceptions\PembayaranException;
use App\Models\Module\Pasien\Pasien;
use App\Models\Module\Pemdaftaran\Pendaftaran;
use App\Models\Pembayaran\TagihanKomponen;
use App\Services\Pembayaran\LayananTagihan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Uji tagihan dan distribusi komponen.
 *
 * Aturan inti yang dipertahankan dari SIMGOS: kunjungan wajib final sebelum
 * tagihan, tagihan boleh menaungi beberapa pendaftaran, dan tagihan terkunci
 * tidak berubah lagi.
 */
final class LayananTagihanTest extends TestCase
{
    use RefreshDatabase;

    private LayananTagihan $layanan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->layanan = new LayananTagihan;
    }

    private function pendaftaran(bool $final = true): Pendaftaran
    {
        $pasien = Pasien::create([
            'uuid' => (string) Str::uuid(),
            'no_rm' => 'RM-'.Str::upper(Str::random(8)),
            'nama' => 'Uji Tagihan',
            'kewarganegaraan' => 'WNI',
        ]);

        return Pendaftaran::create([
            'pasien_id' => $pasien->id,
            'nomor_rm' => $pasien->no_rm,
            'nomor_register' => 'REG-'.Str::upper(Str::random(6)),
            'tanggal_kujungan' => now()->toDateTimeString(),
            'poli_id' => 1,
            'dokter_id' => 1,
            'Penjamin' => '-',
            'final_hasil' => $final,
        ]);
    }

    public function test_tagihan_menolak_kunjungan_belum_final(): void
    {
        $this->expectException(PembayaranException::class);
        $this->expectExceptionMessage('belum difinal');

        $this->layanan->buatTagihan($this->pendaftaran(false));
    }

    public function test_nomor_nuat_dengan_urutan(): void
    {
        $tagihan = $this->layanan->buatTagihan($this->pendaftaran());

        $awalan = now()->format('ymd');
        $this->assertStringStartsWith($awalan.'-', $tagihan->nomor);
        $this->assertStringEndsWith('0001', $tagihan->nomor);
    }

    public function test_pendaftaran_disertakan_pada_tagihan(): void
    {
        $pendaftaran = $this->pendaftaran();
        $tagihan = $this->layanan->buatTagihan($pendaftaran);

        $this->assertTrue(
            $tagihan->pendaftarans()->where('pendaftarans.id', $pendaftaran->id)->exists()
        );
    }

    public function test_komponen_tersimpan_dan_total_dihitung(): void
    {
        $tagihan = $this->layanan->buatTagihan($this->pendaftaran());

        $this->layanan->tambahRincian($tagihan, 'konsultasi', 100000.0);
        $this->layanan->tambahRincian($tagihan, 'obat', 23450.0);

        $tagihan = $tagihan->fresh();

        $this->assertSame(123450.0, $tagihan->total);
        $this->assertSame(2, $tagihan->komponens()->count());
    }

    public function test_pembulatan_rumus_persis(): void
    {
        $tagihan = $this->layanan->buatTagihan($this->pendaftaran());
        $this->layanan->tambahRincian($tagihan, 'obat', 123450.0);

        $tagihan = $tagihan->fresh();

        // 123450 mod 500 = 450; sisa > 0 => pembulatan = 500 - 450 = 50.
        $this->assertSame(50.0, $this->layanan->hitungPembulatan($tagihan, 500));

        // Kelipatan 1000: 123450 mod 1000 = 450; pembulatan = 1000 - 450 = 550.
        $this->assertSame(550.0, $this->layanan->hitungPembulatan($tagihan, 1000));
    }

    public function test_pembulatan_tepat_kelipatan_nol(): void
    {
        $tagihan = $this->layanan->buatTagihan($this->pendaftaran());
        $this->layanan->tambahRincian($tagihan, 'obat', 50000.0);

        $tagihan = $tagihan->fresh();

        $this->assertSame(0.0, $this->layanan->hitungPembulatan($tagihan, 500));
    }

    public function test_komponen_diperbarui_bukan_duplikat(): void
    {
        $tagihan = $this->layanan->buatTagihan($this->pendaftaran());

        $this->layanan->tambahRincian($tagihan, 'konsultasi', 50000.0);
        $this->layanan->tambahRincian($tagihan, 'konsultasi', 75000.0);

        $this->assertSame(1, $tagihan->fresh()->komponens()->count());
        $this->assertSame(75000.0, TagihanKomponen::first()->total);
    }

    public function test_kunci_mengisi_pembulatan_dan_menyematkan_petugas(): void
    {
        $tagihan = $this->layanan->buatTagihan($this->pendaftaran());
        $this->layanan->tambahRincian($tagihan, 'obat', 123450.0);

        $kunci = $this->layanan->kunci($tagihan->fresh(), 7, 500);

        $this->assertTrue($kunci->terkunci);
        $this->assertSame(7, $kunci->dikunci_oleh);
        $this->assertNotNull($kunci->dikunci_pada);
        $this->assertSame(123500.0, $kunci->total, 'Total dengan pembulatan.');
    }

    public function test_rincian_ditolak_setelah_dikunci(): void
    {
        $tagihan = $this->layanan->buatTagihan($this->pendaftaran());
        $this->layanan->tambahRincian($tagihan, 'obat', 50000.0);

        $this->layanan->kunci($tagihan->fresh(), null);

        $this->expectException(PembayaranException::class);
        $this->expectExceptionMessage('sudah dikunci');

        $this->layanan->tambahRincian($tagihan->fresh(), 'alkes', 10000.0);
    }

    public function test_tagihan_tanpa_rincian_tidak_dapat_dikunci(): void
    {
        $tagihan = $this->layanan->buatTagihan($this->pendaftaran());

        // Simulasi tagihan tanpa pendaftaran: seluruh penghubung dihapus.
        DB::table('pembayaran_tagihan_pendaftarans')->delete();

        $this->expectException(PembayaranException::class);
        $this->expectExceptionMessage('tanpa rincian');

        $this->layanan->kunci($tagihan->fresh(), null);
    }

    public function test_tagihan_terbuka_dipakai_ulang(): void
    {
        // Tagihan dibuat dua kali untuk pendaftaran yang sama.
        $pendaftaran = $this->pendaftaran();

        $pertama = $this->layanan->buatTagihan($pendaftaran);
        $kedua = $this->layanan->buatTagihan($pendaftaran->fresh());

        $this->assertSame($pertama->id, $kedua->id);
    }
}
