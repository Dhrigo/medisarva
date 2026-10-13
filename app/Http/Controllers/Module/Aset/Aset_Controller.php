<?php

namespace App\Http\Controllers\Module\Aset;

use App\Http\Controllers\Controller;
use App\Models\Module\Aset\Aset;
use App\Models\Module\Aset\AsetPindah;
use App\Services\Aset\LayananAset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class Aset_Controller extends Controller
{
    public function __construct(
        private readonly LayananAset $layanan,
    ) {}

    public function index()
    {
        Gate::authorize('inventory.view');

        return Inertia::render('module/aset/index', [
            'daftar' => Aset::query()->latest('id')->paginate(25),
            'asetsPindah' => AsetPindah::query()
                ->with('aset:id,nomor,nama')
                ->latest('id')
                ->limit(50)
                ->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('inventory.view');

        $data = $request->validate([
            'nomor' => ['required', 'string', 'max:30'],
            'nama' => ['required', 'string', 'max:150'],
            'kategori' => ['required', 'string'],
            'harga_beli' => ['numeric', 'min:0'],
            'umur_tahun' => ['nullable', 'integer'],
            'tanggal_terima' => ['nullable', 'date'],
        ]);

        Aset::create($data);

        return redirect()->back();
    }

    public function pindah(Request $request, Aset $aset): RedirectResponse
    {
        Gate::authorize('inventory.view');

        $data = $request->validate([
            'lokasi_baru' => ['required', 'string', 'max:120'],
            'tanggal' => ['nullable', 'date'],
            'catatan' => ['nullable', 'string'],
        ]);

        $this->layanan->pindah(
            $aset,
            $data['lokasi_baru'],
            $data['catatan'] ?? null,
            $data['tanggal'] ?? null,
        );

        return redirect()->back();
    }
}
