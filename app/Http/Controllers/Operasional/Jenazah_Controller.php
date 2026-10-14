<?php

namespace App\Http\Controllers\Operasional;

use App\Http\Controllers\Controller;
use App\Models\Operasional\Jenazah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Penitipan jenazah sampai serah terima atau pemakaman.
 */
class Jenazah_Controller extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('jenazah.view');

        $daftar = Jenazah::query()
            ->when($request->string('q')->isNotEmpty(), function ($query) use ($request): void {
                $q = $request->string('q')->toString();

                $query->where(function ($inner) use ($q): void {
                    $inner->where('nama', 'like', "%{$q}%")
                        ->orWhere('no_rm', 'like', "%{$q}%")
                        ->orWhere('status', 'like', "%{$q}%");
                });
            })
            ->orderByDesc('tanggal_masuk')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('module/jenazah/index', [
            'daftar' => $daftar,
            'filters' => ['q' => $request->string('q')->toString()],
        ]);
    }

    public function store(Request $request)
    {
        Gate::authorize('jenazah.kelola');

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'no_rm' => ['nullable', 'string', 'max:20'],
            'tanggal_masuk' => ['required', 'date'],
            'tanggal_keluar' => ['nullable', 'date'],
            'status' => ['nullable', 'in:dititip,diambil,dimakamkan'],
            'penanggung_jawab' => ['nullable', 'string', 'max:150'],
        ]);

        Jenazah::create($data);

        return back()->with('success', 'Data penitipan jenazah berhasil ditambahkan.');
    }

    public function update(Request $request, int $id)
    {
        Gate::authorize('jenazah.kelola');

        $jenazah = Jenazah::findOrFail($id);

        $jenazah->update($request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'no_rm' => ['nullable', 'string', 'max:20'],
            'tanggal_masuk' => ['required', 'date'],
            'tanggal_keluar' => ['nullable', 'date'],
            'status' => ['required', 'in:dititip,diambil,dimakamkan'],
            'penanggung_jawab' => ['nullable', 'string', 'max:150'],
        ]));

        return back()->with('success', 'Data penitipan jenazah berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        Gate::authorize('jenazah.kelola');

        Jenazah::findOrFail($id)->delete();

        return back()->with('success', 'Data penitipan jenazah berhasil dihapus.');
    }

    /**
     * Serah terima jenazah: catat waktu keluar dan status akhir.
     */
    public function keluarkan(Request $request, int $id)
    {
        Gate::authorize('jenazah.kelola');

        $jenazah = Jenazah::findOrFail($id);

        $data = $request->validate([
            'status' => ['required', 'in:diambil,dimakamkan'],
        ]);

        $jenazah->update([
            'status' => $data['status'],
            'tanggal_keluar' => now(),
        ]);

        return back()->with('success', 'Jenazah dicatat keluar.');
    }
}
