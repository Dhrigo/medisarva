<?php

namespace App\Http\Controllers\Module\Master\Data\Medis;

use App\Http\Controllers\Controller;
use App\Models\Module\Master\Data\Medis\Radiologi_Pemeriksaan;
use Illuminate\Http\Request;

class Radiologi_Pemeriksaan_Controller extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'nama' => 'required|string|max:255',
            'id_jenis' => 'required|exists:radiologi_jenis,id',
        ]);

        // Buat pemeriksaan radiologi (dengan id_jenis)
        Radiologi_Pemeriksaan::create([
            'nama' => $request->nama,
            'id_jenis' => $request->id_jenis,
        ]);

        return redirect()->back()->with('success', 'Pemeriksaan radiologi berhasil ditambahkan');
    }

    public function update(Request $request, Radiologi_Pemeriksaan $radiologiPemeriksaan)
    {
        $request->validate([
            'nama' => 'required|string|max:255',
            'id_jenis' => 'required|exists:radiologi_jenis,id',
        ]);

        $radiologiPemeriksaan->update([
            'nama' => $request->nama,
            'id_jenis' => $request->id_jenis,
        ]);

        return redirect()->back()->with('success', 'Pemeriksaan radiologi berhasil diubah');
    }

    public function destroy(Radiologi_Pemeriksaan $radiologiPemeriksaan)
    {
        $radiologiPemeriksaan->delete();

        return redirect()->back()->with('success', 'Pemeriksaan radiologi berhasil dihapus');
    }
}
