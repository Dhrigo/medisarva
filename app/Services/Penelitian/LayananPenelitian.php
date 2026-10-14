<?php

namespace App\Services\Penelitian;

use App\Models\Penelitian\Penelitian;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Pengelolaan penelitian klinik.
 *
 * Status bergerak maju draft menjadi berjalan lalu selesai; kemunduran atau
 * lompatan ditolak dan penyelesaian mewajibkan tanggal selesai.
 */
final class LayananPenelitian
{
    /**
     * Membuat usulan penelitian baru.
     *
     * @param  array<string, mixed>  $data
     */
    public function buat(array $data): Penelitian
    {
        return DB::transaction(function () use ($data): Penelitian {
            return Penelitian::create([
                'judul' => $data['judul'],
                'ketua_id' => $data['ketua_id'] ?? null,
                'status' => $data['status'] ?? 'draft',
                'tanggal_mulai' => $data['tanggal_mulai'] ?? null,
                'tanggal_selesai' => $data['tanggal_selesai'] ?? null,
                'catatan' => $data['catatan'] ?? null,
            ]);
        });
    }

    /**
     * Mengubah status penelitian mengikuti alur yang sah.
     */
    public function ubahStatus(Penelitian $penelitian, string $status): Penelitian
    {
        return DB::transaction(function () use ($penelitian, $status): Penelitian {
            $alur = [
                'draft' => ['berjalan'],
                'berjalan' => ['selesai'],
                'selesai' => [],
            ];

            $saatIni = $penelitian->status;

            if ($saatIni === $status) {
                return $penelitian;
            }

            if (! in_array($status, $alur[$saatIni] ?? [], true)) {
                throw new RuntimeException('Transisi status penelitian tidak sah.');
            }

            if ($status === 'selesai' && empty($penelitian->tanggal_selesai)) {
                throw new RuntimeException('Penelitian selesai wajib memiliki tanggal selesai.');
            }

            $penelitian->update(['status' => $status]);

            return $penelitian->refresh();
        });
    }
}
