<?php

namespace App\Services\Radiologi;

use App\Enums\Radiologi\StatusOrderRadiologi;
use App\Exceptions\OrderRadiologiException;
use App\Models\Radiologi\RadiologiHasil;
use App\Models\Radiologi\RadiologiOrder;
use Illuminate\Support\Facades\DB;

/**
 * Alur order radiologi: verifikasi, pembacaan, dan pembatalan.
 *
 * Perbedaan dari laboratorium: hasil tidak dihitung sistem, status kehamilan
 * harus diketahui sebelum pemaparan radiasi, dan batas waktu baca mengikuti
 * prioritas sehingga order darurat yang tertahan dapat terlihat.
 */
final class LayananRadiologi
{
    /**
     * Verifikasi order dan tetapkan target baca menurut prioritas.
     */
    public function verifikasi(RadiologiOrder $order): RadiologiOrder
    {
        if (! $order->status->bolehKe(StatusOrderRadiologi::Diverifikasi)) {
            throw OrderRadiologiException::statusTidakLolos($order->status->label());
        }

        if (! $order->items()->exists()) {
            throw OrderRadiologiException::orderKosong();
        }

        if (! $order->statusKehamilanDiketahui()) {
            throw OrderRadiologiException::kehamilanBelumDiketahui();
        }

        return DB::transaction(function () use ($order): RadiologiOrder {
            $order->update([
                'status' => StatusOrderRadiologi::Diverifikasi,
                'target_baca' => $order->tanggal->copy()->addHours(
                    $order->prioritas->batasJam(),
                ),
            ]);

            return $order;
        });
    }

    /**
     * Simpan bacaan radiolog dan menutup order.
     *
     * Order tanpa hasil tertulis tidak boleh selesai; hasil kosong layak
     * dikembalikan ke radiolog alih-alih terlanjur ditutup.
     */
    public function baca(
        RadiologiOrder $order,
        string $temuan,
        string $kesan,
        bool $abnormal = false,
        ?int $dibacaOleh = null,
        ?string $studyInstanceUid = null,
    ): RadiologiHasil {
        if (! $order->status->bolehKe(StatusOrderRadiologi::SelesaiDibaca)) {
            throw OrderRadiologiException::statusTidakLolos($order->status->label());
        }

        if ($temuan === '' && $kesan === '') {
            throw OrderRadiologiException::hasilKosong();
        }

        return DB::transaction(function () use ($order, $temuan, $kesan, $abnormal, $dibacaOleh, $studyInstanceUid): RadiologiHasil {
            $hasil = $order->hasils()->create([
                'temuan' => $temuan,
                'kesan' => $kesan,
                'abnormal' => $abnormal,
                'study_instance_uid' => $studyInstanceUid,
                'dibaca_oleh' => $dibacaOleh,
                'dibaca_pada' => now(),
            ]);

            $order->update(['status' => StatusOrderRadiologi::SelesaiDibaca]);

            return $hasil;
        });
    }

    /**
     * Batalkan order yang belum selesai dibaca.
     *
     * Order yang sudah selesai tidak bisa dibatalkan karena hasilnya sudah
     * menjadi bagian rekam medik dan mungkin sudah dilihat dokter pengirim.
     */
    public function batalkan(RadiologiOrder $order, string $catatan): RadiologiOrder
    {
        if (! $order->status->bolehKe(StatusOrderRadiologi::Dibatalkan)) {
            throw OrderRadiologiException::statusTidakLolos($order->status->label());
        }

        if (trim($catatan) === '') {
            throw OrderRadiologiException::catatanWajib();
        }

        $order->update([
            'status' => StatusOrderRadiologi::Dibatalkan,
            'catatan' => $catatan,
        ]);

        return $order;
    }

    /**
     * Urutan antrean: yang paling mendesak lebih dulu.
     */
    public function antrean(): array
    {
        return RadiologiOrder::query()
            ->where('status', StatusOrderRadiologi::Diverifikasi)
            ->orderByRaw("FIELD(prioritas, 'darurat', 'segera', 'rutin')")
            ->orderBy('tanggal')
            ->get()
            ->all();
    }
}
