<?php

namespace App\Http\Controllers\Forensik;

use App\Http\Controllers\Controller;
use App\Models\Forensik\VisumForensik;
use App\Services\Forensik\LayananVisum;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use RuntimeException;

/**
 * Surat visum forensik untuk korban hidup maupun mati.
 */
class Visum_Controller extends Controller
{
    public function __construct(
        private readonly LayananVisum $layanan,
    ) {}

    public function index()
    {
        Gate::authorize('forensik.view');

        return Inertia::render('module/forensik/index', [
            'daftar' => VisumForensik::query()->latest('id')->paginate(25),
        ]);
    }

    public function store(Request $request)
    {
        Gate::authorize('forensik.create');

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'no_identitas' => ['nullable', 'string', 'max:50'],
            'tanggal' => ['required', 'date'],
            'jenis' => ['required', 'in:hidup,mati'],
            'no_surat' => ['nullable', 'string', 'max:40', 'unique:visum_forensiks,no_surat'],
            'hasil' => ['nullable', 'string'],
            'dokter_id' => ['nullable', 'integer', 'min:1'],
        ]);

        try {
            $this->layanan->buat($data);
        } catch (RuntimeException $galat) {
            return back()->with('error', $galat->getMessage());
        }

        return back()->with('success', 'Visum berhasil dibuat.');
    }

    public function finalkan(int $id)
    {
        Gate::authorize('forensik.create');

        try {
            $this->layanan->finalkan(VisumForensik::findOrFail($id));
        } catch (RuntimeException $galat) {
            return back()->with('error', $galat->getMessage());
        }

        return back()->with('success', 'Visum difinalkan dan terkunci.');
    }
}
