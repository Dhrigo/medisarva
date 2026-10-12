<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Obstetri\CaraPersalinan;
use App\Exceptions\PersalinanException;
use App\Models\Module\Pasien\Pasien;
use App\Models\Module\Pemdaftaran\Pendaftaran;
use App\Models\Obstetri\Kelahiran;
use App\Models\Obstetri\Persalinan;
use App\Services\Obstetri\LayananPersalinan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Uji persalinan dan kelahiran.
 *
 * Aturan yang diuji: persalinan dengan cara yang tidak dikenal menolak pembuatan
 * kelahiran; gesasi menjelang kaki maupun lewat batas menolak; kelahiran banyak bayi
 * tersimpan tribut nama yang benar.
 */
final class LayananPersalinanTest extends TestCase
{
    use RefreshDatabase;

    private LayananPersalinan $layanan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->layanan = new LayananPersalinan;
    }

    private function pendaftaran(): Pendaftaran
    {
        $pasien = Pasien::create([
            'uuid' => (string) Str::uuid(),
            'no_rm' => 'RM-'.Str::upper(Str::random(8)),
            'nama' => 'Uji Persalinan',
            'kewarganegaraan' => 'WNI',
            'jenis_kelamin' => 'P',
        ]);

        return Pendaftaran::create([
            'pasien_id' => $pasien->id,
            'nomor_rm' => $pasien->no_rm,
            'nomor_register' => 'REG-'.Str::upper(Str::random(6)),
            'tanggal_kujungan' => now()->toDateTimeString(),
            'poli_id' => 1,
            'dokter_id' => 1,
            'Penjamin' => '-',
        ]);
    }

    private function persalinan(array $ubah = []): Persalinan
    {
        return $this->layanan->buat(array_merge([
            'pendaftaran_id' => $this->pendaftaran()->id,
            'cara' => 'spontan',
            'tanggal_persalinan' => now()->toDateTimeString(),
            'umur_gestasi_minggu' => 39,
        ], $ubah), 7);
    }

    private function dataKelahiran(array $ubah = []): array
    {
        return array_merge([
            'nama_bayi' => 'Baby A',
            'jenis_kelamin' => 'L',
            'panjang_cm' => 50,
            'berat_gram' => 3100,
            'nama_ayah' => 'Pend B',
            'nama_ibu' => 'Uji Persalinan',
        ], $ubah);
    }

    public function test_persalinan_tersimpan_dengan_pasien_dari_pendaftaran(): void
    {
        $hasil = $this->persalinan();

        $this->assertNotNull($hasil->pasien_id);
        $this->assertSame(CaraPersalinan::Spontan->value, $hasil->cara);
        $this->assertSame(7, $hasil->oleh);
    }

    public function test_kelahiran_tersimpan_baik(): void
    {
        $persalinan = $this->persalinan();

        $kelahiran = $this->layanan->catatKelahiran(
            $this->dataKelahiran(['persalinan_id' => $persalinan->id]),
            7,
        );

        $this->assertSame('Baby A', $kelahiran->nama_bayi);
        $this->assertSame('L', $kelahiran->jenis_kelamin);
        $this->assertSame(3100, $kelahiran->berat_gram);
        $this->assertSame($persalinan->id, $kelahiran->persalinan_id);
    }

    public function test_cara_persalinan_tidak_valid_ditolak(): void
    {
        $persalinan = $this->persalinan(['cara' => 'teleport']);

        $this->expectException(PersalinanException::class);
        $this->expectExceptionMessage('dikenal');

        $this->layanan->catatKelahiran(
            $this->dataKelahiran(['persalinan_id' => $persalinan->id]),
            null,
        );
    }

    public function test_umur_gestasi_di_luar_batas_ditolak(): void
    {
        $persalinan = $this->persalinan(['umur_gestasi_minggu' => 15]);

        $this->expectException(PersalinanException::class);
        $this->expectExceptionMessage('gestasi');

        $this->layanan->catatKelahiran(
            $this->dataKelahiran(['persalinan_id' => $persalinan->id]),
            null,
        );
    }

    public function test_gestasi_atas_batas_ditolak(): void
    {
        $persalinan = $this->persalinan(['umur_gestasi_minggu' => 44]);

        $this->expectException(PersalinanException::class);
        $this->expectExceptionMessage('gestasi');

        $this->layanan->catatKelahiran(
            $this->dataKelahiran(['persalinan_id' => $persalinan->id]),
            null,
        );
    }

    public function test_jenis_kelamin_dinormalisasi_ke_l_atau_p(): void
    {
        $persalinan = $this->persalinan();

        $kelahiran = $this->layanan->catatKelahiran(
            $this->dataKelahiran(['persalinan_id' => $persalinan->id, 'jenis_kelamin' => 'X']),
            null,
        );

        $this->assertSame('L', $kelahiran->jenis_kelamin, 'Jawaban lain diturun ke L secara aman.');
    }

    public function test_bayi_kembar_dapat_dicatat_terpisah(): void
    {
        $persalinan = $this->persalinan();

        $this->layanan->catatKelahiran($this->dataKelahiran(['persalinan_id' => $persalinan->id, 'nama_bayi' => 'Baby A']), null);
        $this->layanan->catatKelahiran($this->dataKelahiran(['persalinan_id' => $persalinan->id, 'nama_bayi' => 'Baby B', 'jenis_kelamin' => 'P']), null);

        $persalinan->refresh();

        $this->assertSame(2, $persalinan->kelahirans()->count());
        $this->assertSame('Baby A', $persalinan->kelahirans[0]->nama_bayi);
        $this->assertSame('Baby B', $persalinan->kelahirans[1]->nama_bayi);
    }

    public function test_kelahiran_bersalinan_tidak_ada_menolak(): void
    {
        $this->expectException(PersalinanException::class);
        $this->expectExceptionMessage('ditemukan');

        $this->layanan->catatKelahiran($this->dataKelahiran(['persalinan_id' => 9999]), null);
    }
}
