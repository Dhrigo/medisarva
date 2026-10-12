<?php

namespace App\Services\Pelayanan;

use App\Enums\JenisDokumen;
use App\Enums\JenisSurat;
use App\Exceptions\SuratException;
use App\Models\Module\Pemdaftaran\Pendaftaran;
use App\Models\Pelayanan\Surat;
use App\Services\Shared\NomorDokumen;
use Illuminate\Support\Facades\DB;

/**
 * Penerbitan surat medis (SIMGOS: SuratSakit, SuratSehat, SuratKelahiran,
 * SuratOpname) yang disatukan menjadi satu tabel dengan detail JSON.
 *
 * Aturan yang ditegakkan: satu surat per jenis per kunjungan; detail wajib
 * sesuai jenis (surat sakit butuh tanggal mulai + jumlah hari + diagnosis;
 * kelahiran butuh data bayi); jumlah hari bukan nol atau negatif.
 */
final class LayananSurat
{
    public function __construct(private NomorDokumen $nomorDokumen) {}

    /**
     * @param  array<string, mixed>  $detail
     */
    public function terbitkan(Pendaftaran $pendaftaran, JenisSurat $jenis, array $detail, ?int $petugas = null): Surat
    {
        $ada = Surat::query()
            ->where('pendaftaran_id', $pendaftaran->id)
            ->where('jenis', $jenis->value)
            ->first();

        if ($ada !== null) {
            throw SuratException::sudahAda($jenis->label());
        }

        foreach ($jenis->detailWajib() as $kolom) {
            if (! isset($detail[$kolom]) || $detail[$kolom] === null || $detail[$kolom] === '') {
                throw SuratException::detailTidakLengkap($kolom);
            }
        }

        if ($jenis === JenisSurat::SAKIT) {
            $hari = $detail['jumlah_hari'];

            if (! is_int($hari) || $hari <= 0) {
                throw SuratException::hariTidakValid();
            }
        }

        return DB::transaction(function () use ($pendaftaran, $jenis, $detail, $petugas): Surat {
            return Surat::create([
                'nomor' => $this->nomorDokumen->berikut($this->jenisDokumen($jenis)),
                'pendaftaran_id' => $pendaftaran->id,
                'jenis' => $jenis,
                'tanggal' => now(),
                'detail' => $detail,
                'petugas' => $petugas,
            ]);
        });
    }

    private function jenisDokumen(JenisSurat $jenis): JenisDokumen
    {
        return match ($jenis) {
            JenisSurat::SAKIT => JenisDokumen::SURAT_SAKIT,
            JenisSurat::SEHAT => JenisDokumen::SURAT_SEHAT,
            JenisSurat::KELAHIRAN => JenisDokumen::SURAT_KELAHIRAN,
            JenisSurat::OPNAME => JenisDokumen::SURAT_OPNAME,
            JenisSurat::TRANSFER => JenisDokumen::SURAT_TRANSFER,
        };
    }
}
