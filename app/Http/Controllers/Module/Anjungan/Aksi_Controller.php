<?php

namespace App\Http\Controllers\Module\Anjungan;

use App\Http\Controllers\Controller;
use App\Models\Module\Anjungan\Aksi;
use App\Models\Module\Anjungan\Settingan;
use App\Models\Module\Master\Data\Medis\Poli;
use App\Services\Anjungan\LayananAksi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

/**
 * Papan kendali anjungan mandiri (kiosk): daftar aksi, panggil, batal, selesai.
 */
final class Aksi_Controller extends Controller
{
    public function index(): Response
    {
        Gate::authorize('pasien.view');

        return Inertia::render('module/anjungan/index', [
            'daftar' => Aksi::query()
                ->with('poli:id,nama,kode')
                ->whereDate('tanggal', today())
                ->orderByDesc('id')
                ->paginate(25),
            'polis' => Poli::query()->orderBy('nama')->get(['id', 'nama', 'kode']),
        ]);
    }

    public function store(Request $request, LayananAksi $layanan): RedirectResponse
    {
        Gate::authorize('pasien.view');

        $data = $request->validate([
            'jenis' => ['required', 'in:loket,poli,apotek,lab'],
            'poli_id' => ['nullable', 'exists:polis,id'],
            'no_rm' => ['nullable', 'string', 'max:20'],
            'nama_pasien' => ['nullable', 'string', 'max:120'],
        ]);

        $layanan->daftar($data);

        return redirect()->back()->with('success', 'Panggilan anjungan tersimpan.');
    }

    public function panggil(Aksi $aksi, LayananAksi $layanan): RedirectResponse
    {
        Gate::authorize('pasien.view');

        $layanan->panggil($aksi);

        return redirect()->back()->with('success', 'Antrian dipanggil.');
    }

    public function batal(Aksi $aksi, LayananAksi $layanan): RedirectResponse
    {
        Gate::authorize('pasien.view');

        try {
            $layanan->batalkan($aksi);
        } catch (RuntimeException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('success', 'Panggilan dibatalkan.');
    }

    public function selesai(Aksi $aksi, LayananAksi $layanan): RedirectResponse
    {
        Gate::authorize('pasien.view');

        $layanan->selesaikan($aksi);

        return redirect()->back()->with('success', 'Panggilan selesai.');
    }

    public function settingsUpdate(Request $request): RedirectResponse
    {
        Gate::authorize('settings.update');

        $data = $request->validate([
            'kunci' => ['required', 'string', 'max:60'],
            'nilai' => ['nullable'],
        ]);

        Settingan::updateOrCreate(
            ['kunci' => $data['kunci']],
            ['nilai' => $data['nilai'] ?? null],
        );

        return redirect()->back()->with('success', 'Pengaturan anjungan tersimpan.');
    }
}
