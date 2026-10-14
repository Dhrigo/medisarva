<?php

namespace App\Http\Controllers\Operasional;

use App\Http\Controllers\Controller;
use App\Models\Operasional\CssdPaket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Alur paket instrumen CSSD dari kotor sampai distribusi.
 */
class Cssd_Controller extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('cssd.view');

        $daftar = CssdPaket::query()
            ->when($request->string('q')->isNotEmpty(), function ($query) use ($request): void {
                $q = $request->string('q')->toString();

                $query->where(function ($inner) use ($q): void {
                    $inner->where('nama_paket', 'like', "%{$q}%")
                        ->orWhere('jenis', 'like', "%{$q}%")
                        ->orWhere('status', 'like', "%{$q}%");
                });
            })
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('module/cssd/index', [
            'daftar' => $daftar,
            'filters' => ['q' => $request->string('q')->toString()],
        ]);
    }

    public function store(Request $request)
    {
        Gate::authorize('cssd.kelola');

        $data = $request->validate([
            'nama_paket' => ['required', 'string', 'max:120'],
            'jenis' => ['nullable', 'string', 'max:40'],
            'status' => ['nullable', 'in:kotor,cuci,steril,distribusi,rusak'],
            'tanggal_status' => ['nullable', 'date'],
            'catatan' => ['nullable', 'string'],
        ]);

        CssdPaket::create($data);

        return back()->with('success', 'Paket CSSD berhasil ditambahkan.');
    }

    public function update(Request $request, int $id)
    {
        Gate::authorize('cssd.kelola');

        $paket = CssdPaket::findOrFail($id);

        $paket->update($request->validate([
            'nama_paket' => ['required', 'string', 'max:120'],
            'jenis' => ['nullable', 'string', 'max:40'],
            'status' => ['required', 'in:kotor,cuci,steril,distribusi,rusak'],
            'tanggal_status' => ['nullable', 'date'],
            'catatan' => ['nullable', 'string'],
        ]));

        return back()->with('success', 'Paket CSSD berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        Gate::authorize('cssd.kelola');

        CssdPaket::findOrFail($id)->delete();

        return back()->with('success', 'Paket CSSD berhasil dihapus.');
    }
}
