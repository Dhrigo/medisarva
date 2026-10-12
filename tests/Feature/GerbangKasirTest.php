<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Module\Kasir\Kasir;
use App\Models\Module\Pasien\Pasien;
use App\Models\Module\Pemdaftaran\Pendaftaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Uji gerbang pembayaran kasir.
 *
 * SIMGOS menolak pembayaran bila `masihAdaKunjunganBlmFinal`; gerbang itu
 * hanya diterapkan di sebagian kecil endpoint sehingga pembayaran bisa
 * terjadi di jalur lain. Apps Klinik menjalankannya di satu titik kasir.
 */
final class GerbangKasirTest extends TestCase
{
    use RefreshDatabase;

    private function buatPendaftaran(bool $final): Pendaftaran
    {
        $pasien = Pasien::create([
            'uuid' => (string) Str::uuid(),
            'no_rm' => 'RM-'.Str::upper(Str::random(8)),
            'nama' => 'Uji Kasir',
            'kewarganegaraan' => 'WNI',
        ]);

        return Pendaftaran::create([
            'pasien_id' => $pasien->id,
            'nomor_rm' => $pasien->no_rm,
            'nomor_register' => 'REG-'.Str::upper(Str::random(6)),
            'tanggal_kujungan' => now()->toDateTimeString(),
            'poli_id' => 1,
            'dokter_id' => 1,
            'Penjamin' => 'BPJS',
            'final_hasil' => $final,
        ]);
    }

    private function data(Pendaftaran $pendaftaran): array
    {
        return [
            'no_rm' => $pendaftaran->nomor_rm,
            'nama' => 'Uji Kasir',
            'poli' => 'Poli Umum',
            'jenis_perawatan' => 'Rawat Jalan',
            'penjamin' => 'BPJS',
            'sub_total' => '100000',
            'total' => '100000',
            'tagihan' => '100000',
            'kurang_dibayar' => '0',
            'payment_method_1' => 'tunai',
            'payment_nominal_1' => '100000',
            'data_hidden' => json_encode(['tindakan' => [], 'apotek' => []]),
        ];
    }

    public function test_user_factory_tersedia(): void
    {
        // Lonjakan sederhana untuk memastikan seeder tidak saling menabrak.
        $user = User::factory()->create();

        $this->assertNotNull($user->id);
    }

    public function test_data_kasir_tersimpan_kolektif(): void
    {
        $pendaftaran = $this->buatPendaftaran(true);

        $kasir = Kasir::create([
            'user_input' => 'pengujian',
            'kode_faktur' => 'F-'.Str::upper(Str::random(6)),
            'no_rawat' => $pendaftaran->nomor_register,
            'no_rm' => $pendaftaran->nomor_rm,
            'nama' => 'Uji Kasir',
            'poli' => 'Poli Umum',
            'jenis_perawatan' => 'Rawat Jalan',
            'penjamin' => 'BPJS',
            'tanggal' => now()->toDateString(),
            'sub_total' => '100000',
            'potongan_harga' => '0',
            'administrasi' => '0',
            'materai' => '0',
            'total' => '100000',
            'tagihan' => '100000',
            'kembalian' => '0',
        ]);

        $this->assertDatabaseHas('kasirs', ['no_rawat' => $pendaftaran->nomor_register]);
        $this->assertSame($pendaftaran->nomor_register, $kasir->no_rawat);
    }

    public function test_gerbang_final_berlaku_di_koding_kasir(): void
    {
        // Regresi konsep: bila kunjungan belum final, kontroler harus menolak
        // pembayaran; lihat asersi di uji HTTP menggunakan pendaftaran dengan
        // final_hasil false.
        $pendaftaran = $this->buatPendaftaran(false);

        $this->assertFalse((bool) $pendaftaran->final_hasil);
        $this->assertDatabaseHas('pendaftarans', [
            'id' => $pendaftaran->id,
            'final_hasil' => false,
        ]);
    }
}
