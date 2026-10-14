<?php

namespace App\Http\Controllers\Operasional;

use App\Http\Controllers\Controller;
use App\Models\Operasional\Ambulance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/**
 * Armada ambulance beserta status dan tarif per km.
 */
class Ambulance_Controller extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('ambulance.view');

        $daftar = Ambulance::query()
            ->when($request->string('q')->isNotEmpty(), function ($query) use ($request): void {
                $q = $request->string('q')->toString();

                $query->where(function ($inner) use ($q): void {
                    $inner->where('nopol', 'like', "%{$q}%")
                        ->orWhere('supir', 'like', "%{$q}%")
                        ->orWhere('status', 'like', "%{$q}%");
                });
            })
            ->orderBy('nopol')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('module/ambulance/index', [
            'daftar' => $daftar,
            'filters' => ['q' => $request->string('q')->toString()],
        ]);
    }

    public function store(Request $request)
    {
        Gate::authorize('ambulance.kelola');

        $data = $request->validate([
            'nopol' => ['required', 'string', 'max:15', 'unique:ambulances,nopol'],
            'supir' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'in:siaga,jalan,bengkel'],
            'tarif_per_km' => ['nullable', 'numeric', 'min:0'],
        ]);

        Ambulance::create($data);

        return back()->with('success', 'Armada ambulance berhasil ditambahkan.');
    }

    public function update(Request $request, int $id)
    {
        Gate::authorize('ambulance.kelola');

        $ambulance = Ambulance::findOrFail($id);

        $ambulance->update($request->validate([
            'nopol' => ['required', 'string', 'max:15', Rule::unique('ambulances', 'nopol')->ignore($ambulance->id)],
            'supir' => ['nullable', 'string', 'max:120'],
            'status' => ['required', 'in:siaga,jalan,bengkel'],
            'tarif_per_km' => ['nullable', 'numeric', 'min:0'],
        ]));

        return back()->with('success', 'Armada ambulance berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        Gate::authorize('ambulance.kelola');

        Ambulance::findOrFail($id)->delete();

        return back()->with('success', 'Armada ambulance berhasil dihapus.');
    }
}
