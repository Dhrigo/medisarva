<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Master\Resep\FrekuensiAturanResep;
use App\Models\Master\Resep\FrekuensiAturanResepKategori;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Master aturan frekuensi resep dan kategorinya.
 *
 * Kelola aturan frekuensi (mis. `3x1/hari`) beserta kategori frekuensi yang
 * mengelompokkan aturan pada satu halaman master.
 */
class Frekuensi_Controller extends Controller
{
    /**
     * Daftar aturan frekuensi beserta kategorinya.
     */
    public function frekuensiIndex(): Response
    {
        Gate::authorize('master_data.view');

        return Inertia::render('module/master/medis/frekuensi/index', [
            'daftar' => FrekuensiAturanResep::query()
                ->with('kategori')
                ->orderBy('nama')
                ->paginate(25),
            'kategoris' => FrekuensiAturanResepKategori::query()
                ->orderBy('nama')
                ->get(['id', 'nama']),
        ]);
    }

    /**
     * Simpan (atau pakai ulang) aturan frekuensi berdasarkan nama.
     */
    public function frekuensiStore(Request $request): RedirectResponse
    {
        Gate::authorize('master_data.view');

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'tipe' => ['required', 'in:harian,sepekan,intermiten,kondisional'],
            'interval_jam' => ['nullable', 'integer', 'min:1'],
            'kategori_id' => ['nullable', 'exists:master_frekuensi_aturan_reseps_kategoris,id'],
        ]);

        FrekuensiAturanResep::updateOrCreate(['nama' => $data['nama']], $data);

        return redirect()->back()->with('success', 'Aturan frekuensi resep tersimpan.');
    }

    /**
     * Hapus satu aturan frekuensi.
     */
    public function frekuensiDestroy(FrekuensiAturanResep $frekuensi): RedirectResponse
    {
        Gate::authorize('master_data.view');

        $frekuensi->delete();

        return redirect()->back()->with('success', 'Aturan frekuensi resep dihapus.');
    }

    /**
     * Daftar kategori frekuensi; halaman sama dengan daftar aturan.
     */
    public function kategoriIndex(): Response
    {
        Gate::authorize('master_data.view');

        return Inertia::render('module/master/medis/frekuensi/index', [
            'daftar' => FrekuensiAturanResep::query()
                ->with('kategori')
                ->orderBy('nama')
                ->paginate(25),
            'kategoris' => FrekuensiAturanResepKategori::query()
                ->orderBy('nama')
                ->get(['id', 'nama']),
        ]);
    }

    /**
     * Simpan (atau pakai ulang) kategori frekuensi berdasarkan nama.
     */
    public function kategoriStore(Request $request): RedirectResponse
    {
        Gate::authorize('master_data.view');

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:60'],
        ]);

        FrekuensiAturanResepKategori::updateOrCreate(['nama' => $data['nama']], $data);

        return redirect()->back()->with('success', 'Kategori frekuensi resep tersimpan.');
    }

    /**
     * Hapus satu kategori frekuensi.
     */
    public function kategoriDestroy(FrekuensiAturanResepKategori $kategori): RedirectResponse
    {
        Gate::authorize('master_data.view');

        $kategori->delete();

        return redirect()->back()->with('success', 'Kategori frekuensi resep dihapus.');
    }
}
