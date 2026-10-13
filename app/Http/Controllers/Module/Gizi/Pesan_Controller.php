<?php

namespace App\Http\Controllers\Module\Gizi;

use App\Http\Controllers\Controller;
use App\Models\Module\Gizi\MenuMakan;
use App\Models\Module\Gizi\PesanMakan;
use App\Services\Gizi\LayananPesanGizi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class Pesan_Controller extends Controller
{
    public function __construct(
        private readonly LayananPesanGizi $layanan,
    ) {}

    public function index()
    {
        Gate::authorize('master_data.view');

        return Inertia::render('module/gizi/index', [
            'menus' => MenuMakan::query()->orderBy('nama')->get(['id', 'nama', 'hari', 'jenis', 'harga']),
            'haris' => ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu'],
            'daftar' => PesanMakan::query()
                ->with('menu:id,nama,hari')
                ->whereDate('tanggal', today())
                ->orderBy('id')
                ->paginate(25),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('master_data.view');

        $data = $request->validate([
            'pasien' => ['nullable', 'string', 'max:150'],
            'label' => ['nullable', 'string', 'max:120'],
            'menu_id' => ['nullable', 'exists:gizi_menu_makans,id'],
            'jumlah' => ['integer', 'min:1'],
            'tanggal' => ['required', 'date'],
            'catatan' => ['nullable', 'string'],
        ]);

        $this->layanan->pesan($data + ['jumlah' => $data['jumlah'] ?? 1], $request->user()?->id);

        return redirect()->back();
    }
}
