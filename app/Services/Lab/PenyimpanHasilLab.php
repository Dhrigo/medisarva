<?php

namespace App\Services\Lab;

use App\Enums\JenisKelamin;
use App\Enums\Lab\BenderaNilai;
use App\Enums\StatusHasilLab;
use App\Exceptions\HasilLaboratoriFinalException;
use App\Models\Lab\LabHasil;
use App\Models\Lab\LabOrderItem;
use App\Models\Lab\LabParameter;
use App\Models\Module\Pasien\Pasien;

/**
 * Menyimpan hasil laboratorium beserta flag abnormal yang dihitung di server.
 *
 * Parameter `bendera` tidak pernah diambil dari permintaan klien. Seluruh
 * perhitungan dilakukan di server demi keselamatan pasien.
 */
final class PenyimpanHasilLab
{
    /**
     * Hitung usia pasien dalam bulan.
     *
     * SIMGOS menyimpan tanggal lahir sebagai kolom varchar sehingga perhitungan
     * usia harus dilakukan di aplikasi. Untuk assessment anak (mis. rujukan
     * elektrolit atau glukosa), ketelitian bulan sangat menentukan.
     */
    public function usiaBulan(Pasien $pasien, ?\DateTimeInterface $acuan = null): int
    {
        $lahir = $this->tanggalLahir($pasien);

        if ($lahir === null) {
            throw new \RuntimeException('Tanggal lahir pasien tidak tersedia untuk memilih rujukan.');
        }

        $acuan ??= now();

        // Tanpa flag ABSOLUTE, diff() selalu mengembalikan nilai positif, sehingga
        // tanggal lahir yang salah (lebih besar dari tanggal acuan) akan menghasilkan
        // usia positif. Tanggal lahir di masa depan ditolak dengan nilai 0.
        if ($lahir > $acuan) {
            return 0;
        }

        $selisih = $lahir->diff($acuan);

        return ($selisih->y * 12) + $selisih->m;
    }

    /**
     * Hitung bendera untuk satu hasil numerik.
     */
    public function hitungBendera(
        LabParameter $parameter,
        float $hasil,
        int $usiaBulan,
        ?JenisKelamin $jenisKelamin,
    ): BenderaNilai {
        if (! $parameter->numerik) {
            return BenderaNilai::NORMAL;
        }

        $rentang = $parameter->rentangsUntuk($usiaBulan, $jenisKelamin?->value);

        return (new PenilaiNilaiLab($rentang))->nilai($hasil);
    }

    /**
     * Simpan hasil untuk satu parameter pada satu item order.
     */
    public function simpan(
        LabOrderItem $item,
        LabParameter $parameter,
        ?string $nilai,
        ?float $nilaiNumerik = null,
        ?string $catatan = null,
        ?int $dimasukanOleh = null,
    ): LabHasil {
        $pasien = $item->order->pasien;

        if ($pasien === null) {
            throw new \RuntimeException('Order laboratorium tidak terhubung ke pasien.');
        }

        $usiaBulan = $this->usiaBulan($pasien);
        $jenisKelamin = $this->jenisKelamin($pasien);

        // Nilai numerik bisa diisi eksplisit, atau diturunkan dari teks.
        $angka = $nilaiNumerik;

        if ($angka === null && $nilai !== null && $parameter->numerik) {
            $angka = $this->keAngka($nilai);
        }

        $bendera = $angka !== null
            ? $this->hitungBendera($parameter, $angka, $usiaBulan, $jenisKelamin)
            : BenderaNilai::NORMAL;

        $hasil = LabHasil::firstOrNew([
            'lab_order_id' => $item->lab_order_id,
            'lab_parameter_id' => $parameter->id,
        ]);

        // Hasil yang sudah final bersifat immutable: nilai, flag, dan catatan
        // terkunci. Menimpanya di sini akan menghapus jejak nilai yang sudah
        // diverifikasi tanpa riwayat. Koreksi harus lewat alur amendment.
        if ($hasil->exists && $hasil->status->final()) {
            throw HasilLaboratoriFinalException::untuk($hasil->id);
        }

        $hasil->fill([
            'lab_order_item_id' => $item->id,
            'nilai' => $nilai,
            'nilai_numerik' => $angka,
            'satuan' => $parameter->satuan,
            'bendera' => $bendera,
            'catatan' => $catatan,
            'tanggal_hasil' => now(),
            'dimasukan_oleh' => $dimasukanOleh,
            'status' => StatusHasilLab::BELUM_FINAL,
        ]);

        $hasil->save();

        return $hasil;
    }

    /**
     * Finalkan hasil: tandai sudah final dan catat kapan serta oleh siapa.
     */
    public function finalkan(LabHasil $hasil, int $diverifikasiOleh): LabHasil
    {
        if ($hasil->status->final()) {
            return $hasil;
        }

        if ($hasil->nilai === null) {
            throw new \RuntimeException('Hasil tanpa nilai tidak dapat difinalkan.');
        }

        $hasil->update([
            'status' => StatusHasilLab::SUDAH_FINAL,
            'diverifikasi_oleh' => $diverifikasiOleh,
            'tanggal_verifikasi' => now(),
        ]);

        return $hasil;
    }

    /**
     * Ubah teks hasil menjadi angka bila memungkinkan.
     *
     * Mengembalikan null bila teks tidak berupa angka, misalnya "Negatif" atau
     * "<0,01". Untuk parameter nonnumerik nilai ini memang tidak relevan.
     */
    public function keAngka(string $nilai): ?float
    {
        $bersih = trim(str_replace([' ', ','], ['', '.'], $nilai));

        if ($bersih === '' || ! is_numeric($bersih)) {
            return null;
        }

        return (float) $bersih;
    }

    /**
     * Tanggal lahir pasien dalam format objek.
     */
    private function tanggalLahir(Pasien $pasien): ?\DateTimeInterface
    {
        $mentah = $pasien->tanggal_lahir;

        if ($mentah === null || $mentah === '') {
            return null;
        }

        try {
            return new \DateTimeImmutable((string) $mentah);
        } catch (\Exception) {
            return null;
        }
    }

    private function jenisKelamin(Pasien $pasien): ?JenisKelamin
    {
        return JenisKelamin::tryFrom((string) $pasien->jenis_kelamin);
    }
}
