<?php

namespace App\Services\Gizi;

use App\Models\Module\Gizi\MenuMakan;
use App\Models\Module\Gizi\PesanMakan;
use Illuminate\Support\Carbon;

/**
 * Layanan pesanan gizi pasien.
 *
 * Bila pesanan pada hari tertentu (senin..minggu) belum memiliki menu yang
 * ditetapkan, layanan mengambil menu pertama sesuai nama hari; bila hari itu
 * memang tidak punya menu, menu dibiarkan kosong namun pesanan tetap tercatat.
 */
final class LayananPesanGizi
{
    /** @var list<string> */
    public const HARIS = ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu'];

    public function pesan(array $data, ?int $user_id = null): PesanMakan
    {
        $tanggal = $data['tanggal'] ?? Carbon::today()->toDateString();
        $namaHari = $this->namaHari($tanggal);

        $menuId = $data['menu_id'] ?? null;

        if ($menuId === null && $namaHari !== null) {
            $menuId = MenuMakan::query()
                ->where('hari', $namaHari)
                ->orderBy('id')
                ->value('id');
        }

        return PesanMakan::create([
            'user_id' => $user_id,
            'nomor_register' => $data['nomor_register'] ?? null,
            'pasien' => $data['pasien'] ?? null,
            'tanggal' => $tanggal,
            'menu_id' => $menuId,
            'label' => $data['label'] ?? null,
            'jumlah' => $data['jumlah'] ?? 1,
            'catatan' => $data['catatan'] ?? null,
        ]);
    }

    private function namaHari(string $tanggal): ?string
    {
        $indeks = Carbon::parse($tanggal)->dayOfWeekIso; // 1 = Senin .. 7 = Minggu

        return self::HARIS[$indeks - 1] ?? null;
    }
}
