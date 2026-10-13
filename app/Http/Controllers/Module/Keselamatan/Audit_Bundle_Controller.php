<?php

namespace App\Http\Controllers\Module\Keselamatan;

use App\Http\Controllers\Controller;
use App\Models\Module\Keselamatan\AuditBundle;
use App\Models\Module\Keselamatan\AuditBundleHasil;
use App\Services\Keselamatan\LayananAuditBundle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Halaman audit bundle keselamatan pasien (12 paket Kemenkes).
 */
final class Audit_Bundle_Controller extends Controller
{
    public function index(Request $request): Response
    {
        $this->bolehLihat();

        $daftar = AuditBundle::query()
            ->with('items')
            ->where('aktif', true)
            ->orderBy('nama')
            ->get([
                'id', 'nama', 'kode', 'deskripsi',
            ]);

        $hasils = AuditBundleHasil::query()
            ->with('bundle:id,nama,kode')
            ->when($request->filled('bundle_id'), fn ($q) => $q->where('audit_bundle_id', $request->integer('bundle_id')))
            ->latest('tanggal')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('module/keamanan/audit/index', [
            'daftar' => $daftar,
            'hasils' => $hasils->through(fn ($h) => [
                'id' => $h->id,
                'bundle' => $h->bundle?->nama,
                'kode' => $h->bundle?->kode,
                'tanggal' => $h->tanggal->format('d-m-Y'),
                'lokasi' => $h->lokasi,
                'nomor_register' => $h->nomor_register,
                'skor_persen' => $h->skor_persen,
                'catatan' => $h->catatan,
            ]),
            'filter' => [
                'bundle_id' => $request->integer('bundle_id'),
            ],
        ]);
    }

    public function store(Request $request, LayananAuditBundle $layanan): RedirectResponse
    {
        $this->bolehLihat();

        $data = $request->validate([
            'audit_bundle_id' => ['required', 'integer', 'exists:audit_bundles,id'],
            'tanggal' => ['required', 'date'],
            'lokasi' => ['nullable', 'string', 'max:120'],
            'nomor_register' => ['nullable', 'string', 'max:60'],
            'catatan' => ['nullable', 'string', 'max:2000'],
            'jawaban' => ['required', 'array', 'min:1'],
            'jawaban.*.item_id' => ['required', 'integer'],
            'jawaban.*.ya' => ['required', 'boolean'],
            'jawaban.*.tidak_aplikabel' => ['nullable', 'boolean'],
        ]);

        $bundle = AuditBundle::findOrFail($data['audit_bundle_id']);

        $layanan->simpan(
            $bundle,
            $data['tanggal'],
            $data['jawaban'],
            $data['lokasi'] ?? null,
            $data['nomor_register'] ?? null,
            $data['catatan'] ?? null,
            auth()->id(),
        );

        return redirect()
            ->back()
            ->with('success', 'Audit keselamatan tersimpan dengan skor dari server.');
    }

    private function bolehLihat(): void
    {
        abort_if(
            ! auth()->user()?->hasIzin('audit_keselamatan.view'),
            403,
            'Tanpa izin audit_keselamatan.view.',
        );
    }
}
