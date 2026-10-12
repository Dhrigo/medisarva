<?php

namespace App\Http\Controllers\Module\Apotek;

use App\Http\Controllers\Controller;
use App\Models\Module\Apotek\Stok_Apotek;
use App\Models\Module\Gudang\Stok_Obat_Klinik;
use Illuminate\Http\Request;
use Inertia\Inertia;

class Stok_Apotek_Controller extends Controller
{
    public function index()
    {
        $stok_apotek = Stok_Apotek::all();

        $stok_obat_klinik = Stok_Obat_Klinik::select(
            'stok_obat_klinik.kode_obat_alkes',
            'stok_obat_klinik.nama_obat_alkes',
            \Illuminate\Support\Facades\DB::raw('SUM(stok_obat_klinik.qty) as total_stok'),
            'daftar_barang.satuan',
            'daftar_barang.satuan_kecil',
            'daftar_barang.satuan_sedang',
            'daftar_barang.satuan_besar'
        )
            ->leftJoin('daftar_barang', 'stok_obat_klinik.kode_obat_alkes', '=', 'daftar_barang.kode')
            ->groupBy(
                'stok_obat_klinik.kode_obat_alkes',
                'stok_obat_klinik.nama_obat_alkes',
                'daftar_barang.satuan',
                'daftar_barang.satuan_kecil',
                'daftar_barang.satuan_sedang',
                'daftar_barang.satuan_besar'
            )
            ->having('total_stok', '>', 0)
            ->orderBy('stok_obat_klinik.nama_obat_alkes')
            ->get();

        return Inertia::render('module/apotek/stok-apotek/index', [
            'stok_apotek' => $stok_apotek,
            'stok_obat_klinik' => $stok_obat_klinik,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'kode_obat' => 'required|string',
            'nama_obat' => 'required|string',
            'qty' => 'required|integer|min:1',
            'satuan' => 'required|string',
        ]);

        $kodeObat = $request->kode_obat;
        $namaObat = $request->nama_obat;
        $qtyDiminta = $request->qty;
        $satuan = $request->satuan;

        $totalStokTersedia = Stok_Obat_Klinik::where('kode_obat_alkes', $kodeObat)
            ->sum('qty');

        if ($totalStokTersedia < $qtyDiminta) {
            return back()->withErrors([
                'qty' => "Stok tidak mencukupi. Tersedia: {$totalStokTersedia}, Diminta: {$qtyDiminta}",
            ]);
        }

        // Ambil stok berdasarkan FEFO (First Expired First Out)
        $stokList = \App\Models\Module\Gudang\Stok_Obat_Klinik::where('kode_obat_alkes', $kodeObat)
            ->where('qty', '>', 0)
            ->orderBy('expired', 'asc')
            ->orderBy('tanggal_terima_obat', 'asc')
            ->get();

        $sisaQtyDiminta = $qtyDiminta;
        $stokApotekData = [];

        foreach ($stokList as $stok) {
            if ($sisaQtyDiminta <= 0) {
                break;
            }

            $qtyDiambil = min($stok->qty, $sisaQtyDiminta);

            $stokApotekData[] = [
                'kode_obat' => $kodeObat,
                'nama_obat' => $namaObat,
                'qty' => $qtyDiambil,
                'satuan' => $satuan,
                'expired' => $stok->expired,
                'user_input' => auth()->user()->name ?? 'System',
                'created_at' => now(),
                'updated_at' => now(),
            ];

            $stok->qty -= $qtyDiambil;
            $stok->save();

            $sisaQtyDiminta -= $qtyDiambil;
        }

        if (! empty($stokApotekData)) {
            Stok_Apotek::insert($stokApotekData);
        }

        return back()->with('success', "Berhasil menambahkan {$qtyDiminta} {$satuan} {$namaObat} ke stok apotek!");
    }
}
