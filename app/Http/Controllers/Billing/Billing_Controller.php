<?php

namespace App\Http\Controllers\Billing;

use App\Exceptions\RawatInapException;
use App\Http\Controllers\Controller;
use App\Models\Billing\BillingGabungan;
use App\Services\Billing\LayananBilling;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Gabungan billing rawat inap.
 */
class Billing_Controller extends Controller
{
    public function __construct(
        private readonly LayananBilling $layanan,
    ) {}

    /**
     * Daftar hasil gabungan billing.
     */
    public function index(Request $request)
    {
        Gate::authorize('billing.view');

        $daftar = BillingGabungan::query()
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('module/billing/index', [
            'daftar' => $daftar,
        ]);
    }

    /**
     * Gabung komponen billing satu periode perawatan.
     */
    public function store(Request $request)
    {
        Gate::authorize('billing.gabung');

        $data = $request->validate([
            'pendaftaran_id' => ['required', 'integer'],
            'pasien_id' => ['nullable', 'integer'],
            'tanggal_masuk' => ['required', 'date'],
            'tanggal_keluar' => ['nullable', 'date', 'after_or_equal:tanggal_masuk'],
            'nama_ruang' => ['nullable', 'string', 'max:100'],
            'kelas' => ['nullable', 'string', 'max:10'],
            'total_visite' => ['nullable', 'numeric', 'min:0'],
            'total_tindakan' => ['nullable', 'numeric', 'min:0'],
            'total_obat' => ['nullable', 'numeric', 'min:0'],
        ]);

        try {
            $this->layanan->gabung($data, $request->user()?->id);
        } catch (RawatInapException $galat) {
            return back()->with('error', $galat->getMessage());
        }

        return back()->with('success', 'Billing berhasil digabung.');
    }

    /**
     * Kunci hasil gabungan agar tidak berubah lagi.
     */
    public function kunci(Request $request, BillingGabungan $billing)
    {
        Gate::authorize('billing.kunci');

        try {
            $this->layanan->kunci($billing);
        } catch (RawatInapException $galat) {
            return back()->with('error', $galat->getMessage());
        }

        return back()->with('success', 'Billing dikunci.');
    }
}
