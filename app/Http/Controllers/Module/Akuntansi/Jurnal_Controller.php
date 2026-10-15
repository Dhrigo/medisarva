<?php

namespace App\Http\Controllers\Module\Akuntansi;

use App\Http\Controllers\Controller;
use App\Models\Module\Akuntansi\Coa;
use App\Models\Module\Akuntansi\JurnalUmum;
use App\Services\Akuntansi\LayananJurnal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

/**
 * Halaman jurnal umum akuntansi.
 */
final class Jurnal_Controller extends Controller
{
    public function index(): Response
    {
        Gate::authorize('reporting.pendapatan');

        return Inertia::render('module/akuntansi/jurnal/index', [
            'daftar' => JurnalUmum::with('details.coa')
                ->latest('id')
                ->paginate(25),
            'coas' => Coa::query()
                ->orderBy('kode')
                ->get(['id', 'kode', 'nama', 'jenis']),
        ]);
    }

    public function store(Request $request, LayananJurnal $layanan): RedirectResponse
    {
        Gate::authorize('reporting.pendapatan');

        $data = $request->validate([
            'nomor' => ['required', 'string', 'max:40'],
            'tanggal' => ['required', 'date'],
            'keterangan' => ['nullable', 'string', 'max:200'],
            'details' => ['required', 'array', 'min:1'],
            'details.*.coa_id' => ['required', 'exists:akun_coas,id'],
            'details.*.debit' => ['nullable', 'numeric', 'min:0'],
            'details.*.kredit' => ['nullable', 'numeric', 'min:0'],
        ]);

        try {
            $layanan->buat(
                $data['nomor'],
                $data['tanggal'],
                $data['keterangan'] ?? null,
                $data['details'],
            );
        } catch (RuntimeException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()
            ->back()
            ->with('success', 'Jurnal umum tersimpan dan seimbang.');
    }
}
