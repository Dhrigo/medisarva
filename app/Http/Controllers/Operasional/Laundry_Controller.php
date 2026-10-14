<?php

namespace App\Http\Controllers\Operasional;

use App\Http\Controllers\Controller;
use App\Models\Operasional\Laundry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Arus linen kotor dan bersih per tanggal.
 */
class Laundry_Controller extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('laundry.view');

        $daftar = Laundry::query()
            ->when($request->string('q')->isNotEmpty(), function ($query) use ($request): void {
                $q = $request->string('q')->toString();

                $query->where(function ($inner) use ($q): void {
                    $inner->where('jenis_linen', 'like', "%{$q}%")
                        ->orWhere('tanggal', 'like', "%{$q}%");
                });
            })
            ->orderByDesc('tanggal')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('module/laundry/index', [
            'daftar' => $daftar,
            'filters' => ['q' => $request->string('q')->toString()],
        ]);
    }

    public function store(Request $request)
    {
        Gate::authorize('laundry.kelola');

        $data = $request->validate([
            'jenis_linen' => ['required', 'string', 'max:80'],
            'qty_kotor' => ['nullable', 'integer', 'min:0'],
            'qty_bersih' => ['nullable', 'integer', 'min:0'],
            'tanggal' => ['required', 'date'],
            'catatan' => ['nullable', 'string'],
        ]);

        Laundry::create($data);

        return back()->with('success', 'Catatan laundry berhasil ditambahkan.');
    }

    public function update(Request $request, int $id)
    {
        Gate::authorize('laundry.kelola');

        $laundry = Laundry::findOrFail($id);

        $laundry->update($request->validate([
            'jenis_linen' => ['required', 'string', 'max:80'],
            'qty_kotor' => ['nullable', 'integer', 'min:0'],
            'qty_bersih' => ['nullable', 'integer', 'min:0'],
            'tanggal' => ['required', 'date'],
            'catatan' => ['nullable', 'string'],
        ]));

        return back()->with('success', 'Catatan laundry berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        Gate::authorize('laundry.kelola');

        Laundry::findOrFail($id)->delete();

        return back()->with('success', 'Catatan laundry berhasil dihapus.');
    }
}
