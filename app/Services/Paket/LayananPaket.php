<?php

namespace App\Services\Paket;

use App\Models\Master\Paket\Detil;
use App\Models\Master\Paket\Distribusi;
use App\Models\Master\Paket\Paket;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Pengelolaan paket layanan.
 *
 * Aturan yang ditegakkan:
 * - total paket selalu dihitung ulang dari SUM(harga * qty) seluruh detil;
 * - detil tidak sah bila qty atau harga kosong/negatif;
 * - distribusi tarif tidak pernah melebihi 100 persen;
 * - nonaktif hanya mematikan baris, tidak menghapus.
 */
final class LayananPaket
{
    /**
     * Membuat paket baru; total mulai dari payload/default dan akan
     * dihitung ulang setiap detil ditambahkan.
     *
     * @param  array<string, mixed>  $data
     */
    public function buat(array $data, ?int $oleh = null): Paket
    {
        return DB::transaction(function () use ($data): Paket {
            return Paket::create($data);
        });
    }

    /**
     * Menambahkan detil ke paket lalu menghitung ulang totalnya.
     *
     * @param  array<string, mixed>  $data
     */
    public function tambahDetil(Paket $paket, array $data, ?int $oleh = null): Detil
    {
        return DB::transaction(function () use ($paket, $data): Detil {
            $qty = (int) ($data['qty'] ?? 0);
            $harga = (float) ($data['harga'] ?? 0);

            if ($qty <= 0 || $harga <= 0) {
                throw new RuntimeException('Nominal paket tidak boleh kosong/negatif.');
            }

            $detil = $paket->detils()->create([
                'paket_id' => $paket->id,
                'jenis' => $data['jenis'] ?? 'lainnya',
                'tindakan_id' => $data['tindakan_id'] ?? null,
                'label' => $data['label'] ?? null,
                'qty' => $qty,
                'harga' => $harga,
                'nomor_sk' => $data['nomor_sk'] ?? null,
                'tanggal_sk' => $data['tanggal_sk'] ?? null,
            ]);

            $this->hitungUlangTotal($paket);

            return $detil;
        });
    }

    /**
     * Menambahkan distribusi tarif dan menjamin akumulasinya
     * tidak melebihi 100 persen.
     */
    public function tambahDistribusi(Paket $paket, string $jenis, float $persen, ?string $nomorSk = null, ?\DateTimeInterface $tanggalSk = null): Distribusi
    {
        return DB::transaction(function () use ($paket, $jenis, $persen, $nomorSk, $tanggalSk): Distribusi {
            $terpakai = (float) $paket->distribusis()->sum('persen');
            $totalPersen = round($terpakai + $persen, 2);

            if ($totalPersen > 100.00) {
                throw new RuntimeException('Distribusi tarif paket melebihi 100 persen.');
            }

            return $paket->distribusis()->create([
                'paket_id' => $paket->id,
                'jenis' => $jenis,
                'persen' => $persen,
                'nomor_sk' => $nomorSk,
                'tanggal_sk' => $tanggalSk,
            ]);
        });
    }

    /**
     * Menonaktifkan paket tanpa menghapus barisnya.
     */
    public function nonaktifkan(Paket $paket): Paket
    {
        return DB::transaction(function () use ($paket): Paket {
            $paket->update(['aktif' => false]);

            return $paket;
        });
    }

    /**
     * Menghitung ulang total paket dari seluruh detilnya.
     */
    private function hitungUlangTotal(Paket $paket): void
    {
        $total = (float) $paket->detils()
            ->sum(DB::raw('harga * qty'));

        $paket->update(['total' => $total]);
    }
}
