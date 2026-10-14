<?php

namespace App\Services\RawatInap;

use App\Exceptions\RawatInapException;
use App\Models\RawatInap\MutasiRuang;
use App\Models\RawatInap\TarifKamar;
use Illuminate\Support\Facades\DB;

/**
 * Pencatatan mutasi ruang dan pembacaan tarif kamar.
 */
final class LayananMutasi
{
    /**
     * Catat perpindahan kamar.
     *
     * @param  array<string, mixed>  $data
     */
    public function catat(array $data, ?int $oleh): MutasiRuang
    {
        $tujuan = trim((string) ($data['kamar_tujuan'] ?? ''));

        if ($tujuan === '') {
            throw new RawatInapException('Kamar tujuan wajib diisi.');
        }

        $asal = $data['kamar_asal'] ?? null;

        if (is_string($asal) && $asal === $tujuan) {
            throw new RawatInapException('Kamar asal sama dengan kamar tujuan; tidak ada mutasi.');
        }

        return DB::transaction(function () use ($data, $oleh, $tujuan): MutasiRuang {
            return MutasiRuang::create([
                'pendaftaran_id' => $data['pendaftaran_id'] ?? null,
                'pasien_id' => $data['pasien_id'] ?? null,
                'kamar_asal' => $data['kamar_asal'] ?? null,
                'kamar_tujuan' => $tujuan,
                'kelas_asal' => $data['kelas_asal'] ?? null,
                'kelas_tujuan' => $data['kelas_tujuan'] ?? null,
                'tanggal' => $data['tanggal'],
                'alasan' => $data['alasan'] ?? null,
                'dibuat_oleh' => $oleh,
            ]);
        });
    }

    /**
     * Tarif untuk pasangan ruang dan kelas, atau null bila belum ada.
     */
    public function tarifUntuk(string $namaRuang, string $kelas): ?TarifKamar
    {
        return TarifKamar::query()
            ->where('nama_ruang', $namaRuang)
            ->where('kelas', $kelas)
            ->first();
    }
}
