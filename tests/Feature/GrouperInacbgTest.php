<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Exceptions\GrouperException;
use App\Models\Module\Pasien\Pasien;
use App\Models\Module\Pemdaftaran\Pendaftaran;
use App\Models\Pembayaran\Tagihan;
use App\Services\Inacbg\LayananGroupingInaCbg;
use App\Services\Pembayaran\LayananTagihan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Uji mesin grouping INA-CBG slice pertama.
 *
 * Aturan yang benar-hingga diperiksa: katalog cocok kode+regional+kelas+jenis;
 * tagihan wajib terkunci; selisih total - tarif jadi tanggungan pasien;
 * kualitas katalog yang tidak dikenal melempar galat bernama.
 */
final class GrouperInacbgTest extends TestCase
{
    use RefreshDatabase;

    private LayananGroupingInaCbg $grouper;

    private LayananTagihan $tagihanService;

    private Pasien $pasien;

    private Pendaftaran $pendaftaran;

    protected function setUp(): void
    {
        parent::setUp();

        $this->grouper = new LayananGroupingInaCbg;
        $this->tagihanService = new LayananTagihan;

        $this->pasien = Pasien::create([
            'uuid' => (string) Str::uuid(),
            'no_rm' => 'RM-'.Str::upper(Str::random(8)),
            'nama' => 'Uji Grouper',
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

    private function tagihanTerkunci(float $total): Tagihan
    {
        $tagihan = $this->tagihanService->buatTagihan($this->pendaftaran);
        $this->tagihanService->tambahRincian($tagihan, 'prosedur_bedah', $total);
        $this->tagihanService->kunci($tagihan->fresh(), 1, 500);

        return $tagihan->fresh();
    }

    private function katalog(string $kode, int $kelas, int $jenis, float $tarif, string $regional = '5'): void
    {
        DB::table('inacbg_tarifs')->insert([
            'inacbg' => $kode,
            'regional' => $regional,
            'kelas_rawat' => $kelas,
            'jenis_pelayanan' => $jenis,
            'tarif' => $tarif,
        ]);
    }

    public function test_grouping_menghemat_tarif_katalog_dan_kunci_selisih(): void
    {
        $this->katalog('Q-01-01-0', 2, 1, 5000000.0);

        $tagihan = $this->tagihanTerkunci(5750000.0);

        $grouping = $this->grouper->kelompokkan($tagihan, 'Q-01-01-0', 2, 1, '5', 9);

        $this->assertSame(5000000.0, $grouping->tarif_inacbg);
        $this->assertSame(5750000.0, $grouping->total_tagihan);
        $this->assertSame(750000.0, $grouping->sisa_pasien);
        $this->assertSame('selesai', $grouping->status);
        $this->assertSame(9, $grouping->grouping_oleh);
        $this->assertSame(5750000.0, (float) $grouping->komponen['prosedur_bedah']);
    }

    public function test_tarif_lebih_tinggi_menyisakan_sisa_pasien_nol(): void
    {
        $this->katalog('Q-05-02-0', 3, 1, 9000000.0);

        $tagihan = $this->tagihanTerkunci(6500000.0);
        $grouping = $this->grouper->kelompokkan($tagihan->fresh(), 'Q-05-02-0', 3, 1, '5');

        $this->assertSame(0.0, $grouping->sisa_pasien);
    }

    public function test_grouping_kembali_denger_kunci_idempoten(): void
    {
        $this->katalog('Q-01-01-0', 2, 1, 5000000.0);

        $tagihan = $this->tagihanTerkunci(5200000.0);

        $pertama = $this->grouper->kelompokkan($tagihan->fresh(), 'Q-01-01-0', 2, 1, '5');
        $kedua = $this->grouper->kelompokkan($tagihan->fresh(), 'Q-01-01-0', 2, 1, '5');

        $this->assertSame($pertama->id, $kedua->id);
    }

    public function test_tagihan_tidak_terkunci_ditolak(): void
    {
        $this->katalog('Q-01-01-0', 2, 1, 5000000.0);

        $tagihan = $this->tagihanService->buatTagihan($this->pendaftaran);
        $this->tagihanService->tambahRincian($tagihan, 'obat', 100000.0);

        $this->expectException(GrouperException::class);
        $this->expectExceptionMessage('harus terkunci');

        $this->grouper->kelompokkan($tagihan->fresh(), 'Q-01-01-0', 2, 1, '5');
    }

    public function test_kode_tidak_ada_melempar_galat_ln(): void
    {
        $tagihan = $this->tagihanTerkunci(1000000.0);

        $this->expectException(GrouperException::class);
        $this->expectExceptionMessage('tidak ditemukan pada katalog');

        $this->grouper->kelompokkan($tagihan->fresh(), 'ZZ-99-99-9', 2, 1, '5');
    }

    public function test_kelas_tidak_valid_ditolak(): void
    {
        $tagihan = $this->tagihanTerkunci(1000000.0);

        $this->expectException(GrouperException::class);
        $this->expectExceptionMessage('Kelas rawat');

        $this->grouper->kelompokkan($tagihan->fresh(), 'Q-01-01-0', 7, 1, '5');
    }

    public function test_naik_kelas_menghitung_selisih_kenaikan_plus_kelebihan(): void
    {
        // Hak kelas 2: 5 jt; naik ke kelas 3 (VIP): 9 jt; total RS: 9,5 jt.
        $this->katalog('Q-01-01-0', 2, 1, 5000000.0);
        $this->katalog('Q-01-01-0', 3, 1, 9000000.0);

        $tagihan = $this->tagihanTerkunci(9500000.0);

        $grouping = $this->grouper->kelompokkan(
            $tagihan,
            'Q-01-01-0',
            3,
            1,
            '5',
            9,
            3,
            0.0,
            2,
        );

        $this->assertSame(2, $grouping->kelas_hak);
        $this->assertSame(5000000.0, $grouping->tarif_hak);
        $this->assertSame(9000000.0, $grouping->tarif_inacbg, 'Tarif kelas naik.');
        // (9jt - 5jt) selisih kenaikan + (9,5jt - 9jt) kelebihan.
        $this->assertSame(4500000.0, $grouping->sisa_pasien);
    }

    public function test_topup_menambah_tanggungan_pasien(): void
    {
        $this->katalog('Q-05-02-0', 2, 1, 5000000.0);

        $tagihan = $this->tagihanTerkunci(4000000.0);
        $grouping = $this->grouper->kelompokkan($tagihan->fresh(), 'Q-05-02-0', 2, 1, '5', null, null, 200000.0);

        $this->assertSame(0.0, $grouping->tarif_hak >= $grouping->total_tagihan ? $grouping->sisa_pasien - $grouping->topup : $grouping->sisa_pasien - $grouping->topup);
        $this->assertSame(200000.0, $grouping->topup);
        $this->assertSame(200000.0, $grouping->sisa_pasien, 'Total di bawah tarif hak: sisa murni topup.');
    }

    public function test_naik_kelas_sama_dengan_hak_ditolak(): void
    {
        $tagihan = $this->tagihanTerkunci(1000000.0);

        $this->expectException(GrouperException::class);
        $this->expectExceptionMessage('Kelas rawat');

        $this->grouper->kelompokkan($tagihan->fresh(), 'Q-01-01-0', 2, 1, '5', null, 2);
    }
}
