<?php

namespace App\Http\Controllers\Penelitian;

use App\Http\Controllers\Controller;
use App\Models\Penelitian\Penelitian;
use App\Services\Penelitian\LayananPenelitian;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use RuntimeException;

/**
 * Usulan penelitian dan alur statusnya.
 */
class Penelitian_Controller extends Controller
{
    public function __construct(
        private readonly LayananPenelitian $layanan,
    ) {}

    public function index()
    {
        Gate::authorize('penelitian.view');

        return Inertia::render('module/penelitian/index', [
            'penelitians' => Penelitian::query()->latest('id')->paginate(25),
        ]);
    }

    public function store(Request $request)
    {
        Gate::authorize('penelitian.create');

        $data = $request->validate([
            'judul' => ['required', 'string', 'max:200'],
            'ketua_id' => ['nullable', 'integer'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date'],
            'catatan' => ['nullable', 'string'],
        ]);

        $this->layanan->buat($data);

        return back()->with('success', 'Penelitian berhasil dibuat.');
    }

    public function ubahStatus(Request $request, int $id)
    {
        Gate::authorize('penelitian.create');

        $data = $request->validate([
            'status' => ['required', 'in:draft,berjalan,selesai'],
            'tanggal_selesai' => ['nullable', 'date'],
        ]);

        $penelitian = Penelitian::findOrFail($id);

        if (filled($data['tanggal_selesai'] ?? null)) {
            $penelitian->tanggal_selesai = $data['tanggal_selesai'];
            $penelitian->save();
        }

        try {
            $this->layanan->ubahStatus($penelitian->refresh(), $data['status']);
        } catch (RuntimeException $galat) {
            return back()->with('error', $galat->getMessage());
        }

        return back()->with('success', 'Status penelitian berhasil diubah.');
    }
}
