<?php

namespace App\Http\Controllers\Module\Master\Data\Medis;

use App\Http\Controllers\Controller;
use App\Models\Module\Master\Data\Medis\Penggunaan_Obat;
use Illuminate\Http\Request;
use Inertia\Inertia;

class Penggunaan_Obat_Controller extends Controller
{
    public function index(Request $request)
    {
        $query = Penggunaan_Obat::query();

        if ($request->has('search') && $request->search != '') {
            $search = $request->search;
            $query->where('nama', 'LIKE', "%{$search}%");
        }

        $penggunaan_obats = $query->paginate(10);

        return Inertia::render('module/master/medis/penggunaan-obat/index', [
            'penggunaan_obats' => $penggunaan_obats,
            'filters' => $request->only(['search']),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama' => 'required|string|max:255',
        ]);

        Penggunaan_Obat::create([
            'nama' => $request->nama,
        ]);

        return redirect()->back()->with('success', 'Cara penggunaan obat berhasil ditambahkan');
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'nama' => 'required|string|max:255',
        ]);

        $penggunaanObat = Penggunaan_Obat::findOrFail($id);
        $penggunaanObat->update([
            'nama' => $request->nama,
        ]);

        return redirect()->back()->with('success', 'Cara penggunaan obat berhasil diubah');
    }

    public function destroy($id)
    {
        $penggunaanObat = Penggunaan_Obat::findOrFail($id);
        $penggunaanObat->delete();

        return redirect()->back()->with('success', 'Cara penggunaan obat berhasil dihapus');
    }

    /**
     * Get list for API/dropdown usage
     */
    public function getList(Request $request)
    {
        $search = $request->query('search', '');

        $query = Penggunaan_Obat::query();

        if ($search) {
            $query->where('nama', 'like', '%'.$search.'%');
        }

        $data = $query->orderBy('nama', 'asc')->get();

        return response()->json($data);
    }
}
