<?php

namespace App\Http\Controllers\Module\Monitor;

use App\Http\Controllers\Controller;
use App\Models\Module\Master\Data\Medis\Poli;
use App\Models\Module\Master\Data\Umum\MonitorLoket;
use Illuminate\Http\Request;
use Inertia\Inertia;

class LoketController extends Controller
{
    /**
     * Display a listing of lokets
     */
    public function index()
    {
        $lokets = MonitorLoket::with(['polis', 'dokter'])
            ->orderBy('kategori')
            ->orderBy('urutan')
            ->get();

        $polis = Poli::orderBy('nama')->get();
        $dokters = \App\Models\Module\SDM\Dokter::orderBy('nama')->get();

        return Inertia::render('module/monitor/loket/index', [
            'lokets' => $lokets,
            'polis' => $polis,
            'dokters' => $dokters,
        ]);
    }

    // ... (create method remains similar, just removed for brevity in replacement if unchanged, but I'll check it)
    public function create()
    {
        $polis = Poli::orderBy('nama')->get();
        $dokters = \App\Models\Module\SDM\Dokter::orderBy('nama')->get();

        return Inertia::render('module/monitor/loket/form', [
            'polis' => $polis,
            'dokters' => $dokters,
            'loket' => null,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'kategori' => 'required|in:pendaftaran,perawat,dokter',
            'poli_ids' => 'nullable|array',
            'poli_ids.*' => 'exists:polis,id', // Validate each ID
            'dokter_id' => 'nullable|exists:dokters,id',
            'urutan' => 'required|integer|min:0',
            'is_active' => 'boolean',
        ]);

        $loket = MonitorLoket::create([
            'nama' => $validated['nama'],
            'kategori' => $validated['kategori'],
            'dokter_id' => $validated['dokter_id'] ?? null,
            'urutan' => $validated['urutan'],
            'is_active' => $validated['is_active'] ?? true,
        ]);

        if (isset($validated['poli_ids'])) {
            $loket->polis()->sync($validated['poli_ids']);
        }

        return redirect()->route('loket.index')
            ->with('success', 'Loket berhasil ditambahkan');
    }

    public function edit(MonitorLoket $loket)
    {
        $polis = Poli::orderBy('nama')->get();
        $dokters = \App\Models\Module\SDM\Dokter::orderBy('nama')->get();

        return Inertia::render('module/monitor/loket/form', [
            'polis' => $polis,
            'dokters' => $dokters,
            'loket' => $loket->load(['polis', 'dokter']),
        ]);
    }

    public function update(Request $request, MonitorLoket $loket)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'kategori' => 'required|in:pendaftaran,perawat,dokter',
            'poli_ids' => 'nullable|array',
            'poli_ids.*' => 'exists:polis,id',
            'dokter_id' => 'nullable|exists:dokters,id',
            'urutan' => 'required|integer|min:0',
            'is_active' => 'boolean',
        ]);

        $loket->update([
            'nama' => $validated['nama'],
            'kategori' => $validated['kategori'],
            'dokter_id' => $validated['dokter_id'] ?? null,
            'urutan' => $validated['urutan'],
            'is_active' => $validated['is_active'] ?? true,
        ]);

        if (isset($validated['poli_ids'])) {
            $loket->polis()->sync($validated['poli_ids']);
        } else {
            // If empty array or not present (and pendaftaran), clear polis
            // Check frontend logic: if not sending poli_ids at all, it might mean no change?
            // Usually form sends empty array if cleared.
            if ($validated['kategori'] === 'pendaftaran') {
                $loket->polis()->sync([]);
            }
        }

        return redirect()->route('loket.index')
            ->with('success', 'Loket berhasil diperbarui');
    }

    /**
     * Remove the specified loket (soft delete via is_active)
     */
    public function destroy(MonitorLoket $loket)
    {
        // Soft delete by setting is_active to false
        $loket->update(['is_active' => false]);

        return redirect()->route('loket.index')
            ->with('success', 'Loket berhasil dinonaktifkan');
    }
}
