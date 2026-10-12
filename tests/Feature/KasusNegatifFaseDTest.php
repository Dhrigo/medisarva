<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\StatusOrderLab;
use App\Exceptions\CpptException;
use App\Exceptions\OperasiException;
use App\Exceptions\PelanggaranKeselamatanException;
use App\Models\Bedah\Operasi;
use App\Models\Lab\LabHasil;
use App\Models\Lab\LabOrder;
use App\Models\Lab\LabOrderItem;
use App\Models\Lab\LabParameter;
use App\Models\Module\Pasien\Pasien;
use App\Models\Module\Pemdaftaran\Pendaftaran;
use App\Services\Bedah\LayananOperasi;
use App\Services\Lab\GeneratorNomorOrderLab;
use App\Services\Lab\LayananOrderLab;
use App\Services\Lab\PenyimpanHasilLab;
use App\Services\Pelayanan\LayananCppt;
use App\Services\Pendaftaran\FinalisasiKunjungan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Kasus uji negatif Fase D — menutup gap yang terbukti dari audit aturan.
 *
 * RENCANA-IMPLEMENTASI Prioritas 1: setiap aturan wajib punya kasus uji
 * negatif. Berkas ini menaungi yang belum pernah dites: transisi order lab
 * tidak sah, item masih berjalan, parameter nonaktif, hasil tanpa nilai,
 * CPPT final ganda, koreksi pra-final, batal-final pra-final, dan operasi
 * tanpa alasan.
 */
final class KasusNegatifFaseDTest extends TestCase
{
    use RefreshDatabase;

    private Pasien $pasien;

    private Pendaftaran $pendaftaran;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pasien = Pasien::create([
            'uuid' => (string) Str::uuid(),
            'no_rm' => 'RM-'.Str::upper(Str::random(8)),
            'nama' => 'Uji Negatif Fase D',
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

    // --- Laboratorium ---

    public function test_transisi_status_tidak_sah_ditolak_order_lab(): void
    {
        $order = $this->orderLabSelesai();

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('tidak dapat diubah dari \'Selesai\'');

        (new LayananOrderLab(new GeneratorNomorOrderLab))->ubahStatus($order, StatusOrderLab::DIBATALKAN);
    }

    public function test_order_lab_tidak_dapat_diselesaikan_saat_item_masih_berjalan(): void
    {
        $layanan = new LayananOrderLab(new GeneratorNomorOrderLab);

        $order = $this->orderLab();
        $layanan->ubahStatus($order, StatusOrderLab::DIKIRIM);
        $layanan->ubahStatus($order->fresh(), StatusOrderLab::SEDANG_DIPROSES);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('masih ada pemeriksaan yang berjalan');

        $layanan->ubahStatus($order->fresh(), StatusOrderLab::SELESAI);
    }

    public function test_parameter_nonaktif_ditolak_saat_membuat_order_lab(): void
    {
        $param = LabParameter::create([
            'kode' => 'GLU'.rand(100, 999),
            'nama' => 'Glukosa Darah',
            'aktif' => false,
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('tidak ditemukan atau sedang tidak aktif');

        (new LayananOrderLab(new GeneratorNomorOrderLab))->buat($this->pendaftaran, [
            'items' => [['nama' => 'Kimia Klinik', 'parameter_ids' => [$param->id]]],
        ]);
    }

    public function test_hasil_tanpa_nilai_tidak_dapat_difinalkan(): void
    {
        $layananHasil = new PenyimpanHasilLab;

        $parameter = LabParameter::create([
            'kode' => 'HGB'.rand(100, 999),
            'nama' => 'Hemoglobin',
            'aktif' => true,
        ]);

        $order = $this->orderLab();
        $item = LabOrderItem::query()->where('lab_order_id', $order->id)->firstOrFail();

        $hasil = LabHasil::create([
            'lab_order_item_id' => $item->id,
            'lab_order_id' => $order->id,
            'lab_parameter_id' => $parameter->id,
            'nilai' => null,
            'nilai_numerik' => null,
            'satuan' => 'g/dL',
            'status' => 'belum_final',
            'tanggal_hasil' => now(),
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('tanpa nilai tidak dapat difinalkan');

        $layananHasil->finalkan($hasil, 1);
    }

    // --- CPPT ---

    public function test_finalkan_cppt_dua_kali_ditolak(): void
    {
        $layanan = new LayananCppt;

        $cppt = $layanan->simpan([
            'pendaftaran_id' => $this->pendaftaran->id,
            'subjektif' => 'S: batuk tiga hari',
            'objektif' => 'O: suhu 37.8',
            'asesmen' => 'A: ISPA',
            'rencana' => 'P: simptomatik',
        ], 1);

        $layanan->finalkan($cppt->fresh());

        $this->expectException(CpptException::class);
        $this->expectExceptionMessage('sudah final');

        $layanan->finalkan($cppt->fresh());
    }

    public function test_koreksi_entri_cppt_belum_final_ditolak(): void
    {
        $layanan = new LayananCppt;

        $cppt = $layanan->simpan([
            'pendaftaran_id' => $this->pendaftaran->id,
            'subjektif' => 'S: nyeri dada',
            'objektif' => 'O: EKG ST depresi',
            'asesmen' => 'A: ACS',
            'rencana' => 'P: rujuk',
        ], 1);

        $this->expectException(CpptException::class);
        $this->expectExceptionMessage('belum final');

        $layanan->koreksi($cppt->fresh(), ['rencana' => 'P: kateter pemeriksaan jantung'], 1);
    }

    // --- Finalisasi kunjungan ---

    public function test_batal_final_pada_kunjungan_belum_final_ditolak(): void
    {
        $layanan = app(FinalisasiKunjungan::class);

        $belumFinal = $this->pendaftaran->replicate();
        $belumFinal->nomor_register = 'REG-'.Str::upper(Str::random(6));
        $belumFinal->final_hasil = false;
        $belumFinal->save();

        $this->expectException(PelanggaranKeselamatanException::class);
        $this->expectExceptionMessage('belum difinalkan');

        $layanan->batalFinalkan($belumFinal, 1, 'Kesalahan finalisasi');
    }

    // --- Bedah ---

    public function test_batalkan_operasi_tanpa_alasan_ditolak(): void
    {
        $layanan = new LayananOperasi;

        $operasi = Operasi::create([
            'pendaftaran_id' => $this->pendaftaran->id,
            'nama_operasi' => 'Appendektomi',
            'tanggal_mulai' => now()->addHour(),
            'status' => 'dijadwalkan',
        ]);

        $this->expectException(OperasiException::class);
        $this->expectExceptionMessage('Alasan pembatalan operasi wajib diisi.');

        $layanan->batalkan($operasi, '   ');
    }

    // --- Helper ---

    private function orderLab(): LabOrder
    {
        return (new LayananOrderLab(new GeneratorNomorOrderLab))->buat($this->pendaftaran, [
            'items' => [['nama' => 'CBC', 'parameter_ids' => []]],
        ]);
    }

    private function orderLabSelesai(): LabOrder
    {
        $order = $this->orderLab();

        LabOrderItem::query()->where('lab_order_id', $order->id)->update(['status' => 'selesai']);

        (new LayananOrderLab(new GeneratorNomorOrderLab))->ubahStatus($order, StatusOrderLab::SELESAI);

        return $order->fresh();
    }
}
