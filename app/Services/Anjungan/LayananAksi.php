<?php

namespace App\Services\Anjungan;

use App\Models\Module\Anjungan\Aksi;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Layanan aksi anjungan mandiri: daftar, panggil, batalkan, selesaikan.
 */
final class LayananAksi
{
    /**
     * Prefix kode panggil menurut jenis aksi.
     */
    private const PREFIX = [
        'loket' => 'LOK',
        'poli' => 'POLI',
        'apotek' => 'BOT',
        'lab' => 'LAB',
    ];

    /**
     * Daftar baru di anjungan; kode panggil dibentuk dari jumlah baris hari
     * ini + 1 dengan prefix per jenis, fallback pad uniqid bila bentrok.
     *
     * @param  array<string, mixed>  $data
     */
    public function daftar(array $data): Aksi
    {
        $jenis = (string) ($data['jenis'] ?? 'loket');
        $prefix = self::PREFIX[$jenis] ?? 'LOK';
        $tanggal = now()->toDateString();

        $kode = $this->kodeBaru($prefix, $tanggal);

        return Aksi::create([
            'kode_panggil' => $kode,
            'no_rm' => $data['no_rm'] ?? null,
            'nama_pasien' => $data['nama_pasien'] ?? null,
            'poli_id' => $data['poli_id'] ?? null,
            'jenis' => $jenis,
            'status' => 'menunggu',
            'tanggal' => $tanggal,
        ]);
    }

    /**
     * Panggil pasien: tandai dipanggil dan catat waktunya.
     */
    public function panggil(Aksi $aksi): Aksi
    {
        $aksi->forceFill([
            'status' => 'dipanggil',
            'waktu_dipanggil' => now(),
        ])->save();

        if ($aksi->antrian === null) {
            $aksi->antrian = $aksi->kode_panggil;
            $aksi->save();
        }

        return $aksi->refresh();
    }

    /**
     * Batalkan aksi; hanya boleh saat masih menunggu atau dipanggil.
     */
    public function batalkan(Aksi $aksi): Aksi
    {
        if ($aksi->status === 'selesai') {
            throw new RuntimeException('Sudah dilayani');
        }

        if (! in_array($aksi->status, ['menunggu', 'dipanggil'], true)) {
            throw new RuntimeException('Aksi sudah dibatalkan');
        }

        $aksi->forceFill(['status' => 'batal'])->save();

        return $aksi->refresh();
    }

    /**
     * Tandai aksi selesai dilayani.
     */
    public function selesaikan(Aksi $aksi): Aksi
    {
        $aksi->forceFill(['status' => 'selesai'])->save();

        return $aksi->refresh();
    }

    /**
     * Bentuk kode unik "{PREFIX}-{NN}" dari jumlah baris hari ini + 1.
     */
    private function kodeBaru(string $prefix, string $tanggal): string
    {
        $kandidat = null;

        DB::transaction(function () use ($prefix, $tanggal, &$kandidat): void {
            $count = Aksi::query()
                ->where('jenis', $this->jenisDariPrefix($prefix))
                ->whereDate('tanggal', $tanggal)
                ->lockForUpdate()
                ->count();

            $kandidat = $prefix.'-'.str_pad((string) ($count + 1), 2, '0', STR_PAD_LEFT);
        });

        // Bentrok (mis. data lama memakai pola sama): fallback pad unik.
        if (Aksi::query()->where('kode_panggil', $kandidat)->exists()) {
            return str_pad(uniqid($prefix.'-'), 60, '0', STR_PAD_RIGHT);
        }

        return $kandidat;
    }

    /**
     * Jenis aksi dari prefix kode (kebalikan peta PREFIX).
     */
    private function jenisDariPrefix(string $prefix): string
    {
        foreach (self::PREFIX as $jenis => $p) {
            if ($p === $prefix) {
                return $jenis;
            }
        }

        return 'loket';
    }
}
