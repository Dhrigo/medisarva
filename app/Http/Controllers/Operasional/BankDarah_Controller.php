<?php

namespace App\Http\Controllers\Operasional;

use App\Http\Controllers\Controller;
use App\Models\Operasional\BankDarah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Stok kantong darah per golongan, rhesus, dan komponen.
 */
class BankDarah_Controller extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('bank_darah.view');

        $daftar = BankDarah::query()
            ->when($request->string('q')->isNotEmpty(), function ($query) use ($request): void {
                $q = $request->string('q')->toString();

                $query->where(function ($inner) use ($q): void {
                    $inner->where('golongan', 'like', "%{$q}%")
                        ->orWhere('komponen', 'like', "%{$q}%");
                });
            })
            ->orderBy('golongan')
            ->orderBy('komponen')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('module/bank-darah/index', [
            'daftar' => $daftar,
            'filters' => ['q' => $request->string('q')->toString()],
        ]);
    }

    public function store(Request $request)
    {
        Gate::authorize('bank_darah.kelola');

        $data = $request->validate([
            'golongan' => ['required', 'in:A,B,AB,O'],
            'rhesus' => ['required', 'in:+,-'],
            'komponen' => ['required', 'string', 'max:40'],
            'jumlah_kantong' => ['nullable', 'integer', 'min:0'],
            'kedaluwarsa' => ['nullable', 'date'],
        ]);

        BankDarah::create($data);

        return back()->with('success', 'Stok bank darah berhasil ditambahkan.');
    }

    public function update(Request $request, int $id)
    {
        Gate::authorize('bank_darah.kelola');

        $stok = BankDarah::findOrFail($id);

        $stok->update($request->validate([
            'golongan' => ['required', 'in:A,B,AB,O'],
            'rhesus' => ['required', 'in:+,-'],
            'komponen' => ['required', 'string', 'max:40'],
            'jumlah_kantong' => ['nullable', 'integer', 'min:0'],
            'kedaluwarsa' => ['nullable', 'date'],
        ]));

        return back()->with('success', 'Stok bank darah berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        Gate::authorize('bank_darah.kelola');

        BankDarah::findOrFail($id)->delete();

        return back()->with('success', 'Stok bank darah berhasil dihapus.');
    }
}
