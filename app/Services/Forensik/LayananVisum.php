<?php

namespace App\Services\Forensik;

use App\Models\Forensik\VisumForensik;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Penerbitan surat visum forensik.
 *
 * Nomor surat dibuat otomatis bila kosong dengan pola VRM/YYYY/MM/NNN, dengan
 * NNN nomor urut pada bulan berjalan. Visum berstatus final terkunci: setiap
 * upaya ubah setelah final ditolak.
 */
final class LayananVisum
{
    /**
     * Membuat visum baru; nomor surat diisi otomatis bila kosong.
     *
     * @param  array<string, mixed>  $data
     */
    public function buat(array $data): VisumForensik
    {
        return DB::transaction(function () use ($data): VisumForensik {
            $noSurat = trim((string) ($data['no_surat'] ?? ''));

            if ($noSurat === '') {
                $noSurat = $this->nomorBerikutnya($data['tanggal'] ?? null);
            }

            return VisumForensik::create([
                'nama' => $data['nama'],
                'no_identitas' => $data['no_identitas'] ?? null,
                'tanggal' => $data['tanggal'],
                'jenis' => $data['jenis'],
                'no_surat' => $noSurat,
                'hasil' => $data['hasil'] ?? null,
                'dokter_id' => $data['dokter_id'] ?? null,
                'status' => 'draf',
            ]);
        });
    }

    /**
     * Mengubah visum draf; visum final terkunci.
     *
     * @param  array<string, mixed>  $data
     */
    public function ubah(VisumForensik $visum, array $data): VisumForensik
    {
        if ($visum->status === 'final') {
            throw new RuntimeException('Visum final terkunci dan tidak dapat diubah.');
        }

        $visum->update($data);

        return $visum->refresh();
    }

    /**
     * Memfinalkan visum draf.
     */
    public function finalkan(VisumForensik $visum): VisumForensik
    {
        if ($visum->status !== 'draf') {
            throw new RuntimeException('Hanya visum draf yang dapat difinalkan.');
        }

        $visum->update(['status' => 'final']);

        return $visum->refresh();
    }

    /**
     * Nomor surat berikutnya untuk bulan berjalan: VRM/YYYY/MM/NNN.
     */
    private function nomorBerikutnya(mixed $tanggal): string
    {
        $acuan = $tanggal === null ? Carbon::now() : Carbon::parse($tanggal);
        $awalan = sprintf('VRM/%04d/%02d/', $acuan->year, $acuan->month);

        $terhitung = VisumForensik::query()
            ->where('no_surat', 'like', $awalan.'%')
            ->count();

        $nomor = $terhitung + 1;

        while (VisumForensik::query()->where('no_surat', $awalan.sprintf('%03d', $nomor))->exists()) {
            $nomor++;
        }

        return $awalan.sprintf('%03d', $nomor);
    }
}
