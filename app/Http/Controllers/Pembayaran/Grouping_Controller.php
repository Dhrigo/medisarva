<?php

namespace App\Http\Controllers\Pembayaran;

use App\Http\Controllers\Controller;
use App\Models\Inacbg\Grouping;
use App\Models\Module\Pemdaftaran\Pendaftaran;
use App\Models\Pembayaran\Tagihan;
use App\Services\Inacbg\LayananGroupingInaCbg;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Grouping INA-CBG: kunci diagnosis/grup per tagihan terkunci.
 *
 * Meniru perhitungan segmen Mode1 terverifikasi: tarif katalog selisih
 * total jadi tanggungan pasien. Perintah antarmuka hanya menolong pasiip;
 * mesin Jawabannya: grouping harus dipilih kode CBG resmi BPJS.
 */
class Grouping_Controller extends Controller
{
    public function __construct(
        private readonly LayananGroupingInaCbg $grouper,
    ) {}

    public function index()
    {
        Gate::authorize('inacbg.grouping');

        return Inertia::render('module/pembayaran/grouping/index', [
            'groupings' => Grouping::query()
                ->with('pendaftaran.pasien:id,nama,no_rm', 'tagihan:id,nomor')
                ->latest('id')
                ->paginate(25)
                ->withQueryString(),
            'tagihans' => Tagihan::query()
                ->where('terkunci', true)
                ->with('pendaftarans.pasien:id,nama,no_rm')
                ->latest('id')
                ->limit(50)
                ->get(['id', 'nomor', 'total']),
            'pendaftarans' => Pendaftaran::query()
                ->with('pasien:id,nama,no_rm')
                ->where('final_hasil', true)
                ->latest('id')
                ->limit(50)
                ->get(['id', 'pasien_id', 'nomor_register']),
        ]);
    }

    public function store(Request $request)
    {
        Gate::authorize('inacbg.grouping');

        $data = $request->validate([
            'pembayaran_tagihan_id' => ['required', 'integer', 'exists:pembayaran_tagihans,id'],
            'inacbg' => ['required', 'string', 'max:50'],
            'kelas_rawat' => ['required', 'integer', 'in:1,2,3'],
            'jenis_pelayanan' => ['required', 'integer', 'in:1,2'],
            'regional' => ['nullable', 'string', 'max:10'],
        ]);

        $tagihan = Tagihan::findOrFail($data['pembayaran_tagihan_id']);

        $grouping = $this->grouper->kelompokkan(
            $tagihan,
            $data['inacbg'],
            (int) $data['kelas_rawat'],
            (int) $data['jenis_pelayanan'],
            $data['regional'] ?? null,
            (int) $request->user()->id,
        );

        return redirect()->back()->with('success', sprintf(
            'Grouping %s selesai: tarif %s, tanggungan pasien %s.',
            $grouping->inacbg,
            number_format($grouping->tarif_inacbg, 2),
            number_format($grouping->sisa_pasien, 2),
        ));
    }
}
