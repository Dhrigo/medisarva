<?php

namespace App\Services\Akuntansi;

use App\Models\Module\Akuntansi\JurnalUmum;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Pengelolaan jurnal umum.
 *
 * Aturan yang ditegakkan:
 * - setiap baris wajib punya nominal (debit atau kredit, tidak keduanya nol);
 * - nominal hanya menerima angka >= 0;
 * - total debit harus sama dengan total kredit (prinsip keseimbangan);
 * - posting hanya boleh terjadi satu kali per jurnal.
 */
final class LayananJurnal
{
    /**
     * Membuat jurnal umum lengkap dengan rinciannya.
     *
     * @param  string  $nomor  Nomor jurnal, unik per tabel.
     * @param  string  $tanggal  Tanggal jurnal (Y-m-d).
     * @param  string|null  $keterangan  Keterangan bebas, boleh kosong.
     * @param  list<array{coa_id: int|string, debit?: mixed, kredit?: mixed}>  $details
     */
    public function buat(string $nomor, string $tanggal, ?string $keterangan, array $details): JurnalUmum
    {
        return DB::transaction(function () use ($nomor, $tanggal, $keterangan, $details): JurnalUmum {
            $barisSah = [];

            foreach ($details as $baris) {
                $debit = $this->nominal($baris['debit'] ?? 0);
                $kredit = $this->nominal($baris['kredit'] ?? 0);

                if ($debit == 0 && $kredit == 0) {
                    throw new RuntimeException('Setiap baris jurnal harus berisi debit atau kredit.');
                }

                $barisSah[] = [
                    'coa_id' => $baris['coa_id'],
                    'debit' => $debit,
                    'kredit' => $kredit,
                ];
            }

            $totalDebit = array_sum(array_column($barisSah, 'debit'));
            $totalKredit = array_sum(array_column($barisSah, 'kredit'));

            if (round((float) $totalDebit, 2) !== round((float) $totalKredit, 2)) {
                throw new RuntimeException('Jurnal tidak seimbang.');
            }

            $jurnal = JurnalUmum::create([
                'nomor' => $nomor,
                'tanggal' => $tanggal,
                'keterangan' => $keterangan,
                'total_debit' => $totalDebit,
                'total_kredit' => $totalKredit,
                'seimbang' => true,
                'diposting' => false,
            ]);

            foreach ($barisSah as $baris) {
                $jurnal->details()->create($baris);
            }

            return $jurnal;
        });
    }

    /**
     * Memposting (menutup) jurnal: hanya sekali, dan hanya bila seimbang.
     */
    public function tutup(JurnalUmum $jurnal): JurnalUmum
    {
        return DB::transaction(function () use ($jurnal): JurnalUmum {
            $terkunci = JurnalUmum::query()
                ->whereKey($jurnal->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($terkunci->diposting) {
                throw new RuntimeException('Journal sudah ditutup.');
            }

            if (! $terkunci->seimbang) {
                throw new RuntimeException('Jurnal tidak seimbang.');
            }

            $terkunci->update(['diposting' => true]);

            $jurnal->setRelation('diposting', true);
            $jurnal->syncOriginalAttribute('diposting');

            return $jurnal;
        });
    }

    /**
     * Menormalkan nominal menjadi angka >= 0.
     */
    private function nominal(mixed $nilai): float
    {
        if (is_string($nilai) && trim($nilai) === '') {
            $nilai = 0;
        }

        if (! is_numeric($nilai)) {
            throw new RuntimeException('Nominal debit/kredit harus angka.');
        }

        $nominal = (float) $nilai;

        if ($nominal < 0) {
            throw new RuntimeException('Nominal debit/kredit tidak boleh negatif.');
        }

        return $nominal;
    }
}
