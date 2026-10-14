<?php

namespace App\Http\Controllers\Operasional;

use App\Http\Controllers\Controller;
use App\Models\Operasional\LayananKhusus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/**
 * Ruang layanan khusus (ICU/HCU/NICU/HD).
 */
class LayananKhusus_Controller extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('layanan_khusus.view');

        $daftar = LayananKhusus::query()
            ->when($request->string('q')->isNotEmpty(), function ($query) use ($request): void {
                $q = $request->string('q')->toString();

                $query->where(function ($inner) use ($q): void {
                    $inner->where('jenis', 'like', "%{$q}%")
                        ->orWhere('nama_ruang', 'like', "%{$q}%");
                });
            })
            ->orderBy('jenis')
            ->orderBy('nama_ruang')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('module/layanan-khusus/index', [
            'daftar' => $daftar,
            'filters' => ['q' => $request->string('q')->toString()],
        ]);
    }

    public function store(Request $request)
    {
        Gate::authorize('layanan_khusus.kelola');

        $data = $request->validate([
            'jenis' => ['required', 'in:ICU,HCU,NICU,HD'],
            'nama_ruang' => ['required', 'string', 'max:100'],
            'kapasitas' => ['nullable', 'integer', 'min:0'],
            'terisi' => ['nullable', 'integer', 'min:0'],
            'aktif' => ['nullable', 'boolean'],
        ]);

        $data['nama_ruang'] = trim($data['nama_ruang']);

        $sudahAda = LayananKhusus::where('jenis', $data['jenis'])
            ->where('nama_ruang', $data['nama_ruang'])
            ->exists();

        if ($sudahAda) {
            return back()->withErrors(['nama_ruang' => 'Ruang tersebut sudah terdaftar pada jenis ini.']);
        }

        LayananKhusus::create($data);

        return back()->with('success', 'Ruang layanan khusus berhasil ditambahkan.');
    }

    public function update(Request $request, int $id)
    {
        Gate::authorize('layanan_khusus.kelola');

        $ruang = LayananKhusus::findOrFail($id);

        $data = $request->validate([
            'jenis' => ['required', 'in:ICU,HCU,NICU,HD'],
            'nama_ruang' => [
                'required', 'string', 'max:100',
                Rule::unique('layanan_khususes')->where(fn ($query) => $query->where('jenis', $request->input('jenis')))->ignore($ruang->id),
            ],
            'kapasitas' => ['nullable', 'integer', 'min:0'],
            'terisi' => ['nullable', 'integer', 'min:0'],
            'aktif' => ['nullable', 'boolean'],
        ]);

        $ruang->update($data);

        return back()->with('success', 'Ruang layanan khusus berhasil diperbarui.');
    }

    public function destroy(int $id)
    {
        Gate::authorize('layanan_khusus.kelola');

        LayananKhusus::findOrFail($id)->delete();

        return back()->with('success', 'Ruang layanan khusus berhasil dihapus.');
    }
}
