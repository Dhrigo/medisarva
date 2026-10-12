<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Bpjs\Klaim;
use App\Services\Bpjs\LayananKlaim;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Uji penyimpanan klaim dari respons monitoring BPJS.
 *
 * Empat basis biaya wajib tersimpan utuh; selisih pengajuan vs setujui adalah
 * angka yang menyebabkan selisih penagihan.
 */
final class LayananKlaimTest extends TestCase
{
    use RefreshDatabase;

    private LayananKlaim $layanan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->layanan = new LayananKlaim;
    }

    private function data(array $ubah = []): array
    {
        return array_merge([
            'no_sep' => 'SEP-001',
            'no_kartu' => '0002714111',
            'nama_peserta' => 'Jhon Doe',
            'no_rm' => 'RM-100',
            'kelas_rawat' => 2,
            'poli' => 'Poli Umum',
            'tgl_sep' => '2026-10-12',
            'tgl_pulang' => '2026-10-13',
            'jenis_pelayanan' => 'rawat inap',
            'inacbg_kode' => 'J-1-13-I',
            'inacbg_nama' => 'Infeksi Non SP',
            'biaya_pengajuan' => 1200000,
            'biaya_setujui' => 1000000,
            'biaya_tarif_grouper' => 900000,
            'biaya_tarif_rs' => 1500000,
            'biaya_topup' => 0,
            'status' => 3,
        ], $ubah);
    }

    public function test_klaim_tersimpan_dengan_empat_basis_biaya(): void
    {
        $klaim = $this->layanan->simpanDariMonitoring($this->data(), 7);

        $this->assertSame('SEP-001', $klaim->no_sep);
        $this->assertSame(1200000.0, $klaim->biaya_pengajuan);
        $this->assertSame(1000000.0, $klaim->biaya_setujui);
        $this->assertSame(900000.0, $klaim->biaya_tarif_grouper);
        $this->assertSame(1500000.0, $klaim->biaya_tarif_rs);
        $this->assertSame(3, $klaim->status);
        $this->assertSame(7, $klaim->oleh);
    }

    public function test_klaim_tanpa_sep_ditolak(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('SEP');

        $this->layanan->simpanDariMonitoring($this->data(['no_sep' => '  ']));
    }

    public function test_respon_terbaru_dipakai_bukan_duplikat(): void
    {
        $pertama = $this->layanan->simpanDariMonitoring($this->data(), null);
        $kedua = $this->layanan->simpanDariMonitoring($this->data(['status' => 2]), null);

        $this->assertSame($pertama->id, $kedua->id);
        $this->assertSame(1, Klaim::count());
        $this->assertSame(2, $kedua->fresh()->status, 'Respon terbaru harus dipakai.');
    }

    public function test_status_di_luar_rentang_diumum_jadi_proses_verifikasi(): void
    {
        $klaim = $this->layanan->simpanDariMonitoring($this->data(['status' => 99]));

        $this->assertSame(1, $klaim->status);
    }

    public function test_selisih_pengajuan_setujui_dan_grouper_rs(): void
    {
        $klaim = $this->layanan->simpanDariMonitoring($this->data());

        // 1.000.000 - 1.200.000 = -200.000 (setujui di bawah pengajuan).
        $this->assertSame(-200000.0, $klaim->selisihPengajuanSetujui());

        // 1.500.000 - 900.000 = 600.000 (biaya RS melebihi tarif grouper).
        $this->assertSame(600000.0, $klaim->selisihGrouperRs());
    }

    public function test_rekap_seluruh_klaim(): void
    {
        $this->layanan->simpanDariMonitoring($this->data());
        $this->layanan->simpanDariMonitoring($this->data(['no_sep' => 'SEP-002', 'biaya_pengajuan' => 800000, 'biaya_setujui' => 800000]));

        $rekap = $this->layanan->rekap();

        $this->assertSame(2, $rekap['jumlah']);
        $this->assertSame(2000000.0, $rekap['pengajuan']);
        $this->assertSame(1800000.0, $rekap['setuju']);
        $this->assertSame(-200000.0, $rekap['selisih_setujui']);
    }

    public function test_label_status(): void
    {
        $klaim = $this->layanan->simpanDariMonitoring($this->data());

        $this->assertSame('Klaim', $klaim->labelStatus());
        $this->assertSame('Pending Verifikasi', (new Klaim(['status' => 2]))->labelStatus());
    }
}
