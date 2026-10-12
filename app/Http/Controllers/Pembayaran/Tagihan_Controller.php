<?php

namespace App\Http\Controllers\Pembayaran;

use App\Exceptions\PembayaranException;
use App\Http\Controllers\Controller;
use App\Models\Pembayaran\Tagihan;
use App\Services\Pembayaran\LayananTagihan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Tagihan: pembuatan, rincian, dan kunci.
 *
 * Gerbang SIMGOS yang dipertahankan: kunjungan wajib final sebelum tagihan
 * dirincikan. Tagihan terkunci tidak dapat diubah sama sekali.
 */
class Tagihan_Controller extends Controller
{
    public function __construct(
        private readonly LayananTagihan $layanan,
    ) {}

    /**
     * Daftar tagihan.
     */
    public function index(Request $request)
    {
        Gate::authorize('tagihan.view');

        $tagihans = Tagihan::query()
            ->with('komponens')
            ->when($request->boolean('terkunci') !== null && $request->has('terkunci'), function ($query) use ($request): void {
                $query->where('terkunci', $request->boolean('terkunci'));
            })
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('module/pembayaran/tagihan/index', [
            'tagihans' => $tagihans,
            'filters' => ['terkunci' => $request->has('terkunci') ? $request->boolean('terkunci') : null],
        ]);
    }

    /**
     * Simpan rincian komponen pada tagihan.
     */
    public function simpanRincian(Request $request, Tagihan $tagihan)
    {
        Gate::authorize('tagihan.create');

        $data = $request->validate([
            'kategori' => [
                'required',
                'in:prosedur_non_bedah,prosedur_bedah,konsultasi,tenaga_ahli,keperawatan,penunjang,radiologi,laboratorium,bank_darah,rehab_medik,akomodasi,akomodasi_intensif,obat,alkes,bmhp,sewa_alat',
            ],
            'total' => ['required', 'numeric', 'min:0'],
        ]);

        try {
            $this->layanan->tambahRincian($tagihan, $data['kategori'], (float) $data['total']);
        } catch (PembayaranException $galat) {
            return back()->with('error', $galat->getMessage());
        }

        return back()->with('success', 'Rincian tagihan diperbarui.');
    }

    /**
     * Kunci tagihan.
     */
    public function kunci(Request $request, Tagihan $tagihan)
    {
        Gate::authorize('tagihan.create');

        $kelipatan = (int) config('pembayaran.pembulatan_kelipatan', 500);

        try {
            $this->layanan->kunci($tagihan, $request->user()->id, $kelipatan);
        } catch (PembayaranException $galat) {
            return back()->with('error', $galat->getMessage());
        }

        return back()->with('success', 'Tagihan dikunci.');
    }
}
