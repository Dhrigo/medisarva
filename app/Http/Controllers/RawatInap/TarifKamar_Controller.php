<?php

namespace App\Http\Controllers\RawatInap;

use App\Http\Controllers\Controller;
use App\Models\RawatInap\TarifKamar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Tarif kamar rawat inap per pasangan ruang dan kelas.
 */
class TarifKamar_Controller extends Controller
{
    /**
     * Daftar tarif kamar.
     */
    public function index(Request $request)
    {
        Gate::authorize('rawat_inap.view');

        $daftar = TarifKamar::query()
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('module/rawat-inap/tarif-kamar/index', [
            'daftar' => $daftar,
        ]);
    }

    /**
     * Simpan tarif secara idempoten pada kunci ruang dan kelas.
     */
    public function store(Request $request)
    {
        Gate::authorize('rawat_inap.kamar');

        $data = $request->validate([
            'kode_kamar' => ['nullable', 'string', 'max:30'],
            'nama_ruang' => ['required', 'string', 'max:100'],
            'kelas' => ['required', 'in:1,2,3,VIP,VVIP'],
            'tarif_per_hari' => ['required', 'numeric', 'min:0'],
            'aktif' => ['nullable', 'boolean'],
        ]);

        TarifKamar::updateOrCreate(
            ['nama_ruang' => $data['nama_ruang'], 'kelas' => $data['kelas']],
            [
                'kode_kamar' => $data['kode_kamar'] ?? null,
                'tarif_per_hari' => $data['tarif_per_hari'],
                'aktif' => $data['aktif'] ?? true,
            ]
        );

        return back()->with('success', 'Tarif kamar tersimpan.');
    }

    /**
     * Perbarui tarif kamar.
     */
    public function update(Request $request, int $id)
    {
        Gate::authorize('rawat_inap.kamar');

        $data = $request->validate([
            'kode_kamar' => ['nullable', 'string', 'max:30'],
            'nama_ruang' => ['required', 'string', 'max:100'],
            'kelas' => ['required', 'in:1,2,3,VIP,VVIP'],
            'tarif_per_hari' => ['required', 'numeric', 'min:0'],
            'aktif' => ['nullable', 'boolean'],
        ]);

        $tarifKamar = TarifKamar::findOrFail($id);

        $tarifKamar->update([
            'kode_kamar' => $data['kode_kamar'] ?? null,
            'nama_ruang' => $data['nama_ruang'],
            'kelas' => $data['kelas'],
            'tarif_per_hari' => $data['tarif_per_hari'],
            'aktif' => $data['aktif'] ?? $tarifKamar->aktif,
        ]);

        return back()->with('success', 'Tarif kamar diperbarui.');
    }

    /**
     * Hapus tarif kamar.
     */
    public function destroy(int $id)
    {
        Gate::authorize('rawat_inap.kamar');

        TarifKamar::findOrFail($id)->delete();

        return back()->with('success', 'Tarif kamar dihapus.');
    }
}
