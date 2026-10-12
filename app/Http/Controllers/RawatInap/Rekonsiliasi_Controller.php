<?php

namespace App\Http\Controllers\RawatInap;

use App\Enums\TitikRekonsiliasi;
use App\Http\Controllers\Controller;
use App\Models\Module\Pemdaftaran\Pendaftaran;
use App\Models\Pelayanan\RekonsiliasiObat;
use App\Services\Pelayanan\LayananRekonsiliasiObat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Rekonsiliasi obat tiga titik: admisi, discharge, transfer.
 *
 * Ketiga titik wajib terisi sebelum discharge final — gerbang
 * `periksaKelengkapan` dipanggil dari endpoint pemeriksaan tombol check.
 */
class Rekonsiliasi_Controller extends Controller
{
    public function __construct(
        private readonly LayananRekonsiliasiObat $layanan,
    ) {}

    public function index(Request $request)
    {
        Gate::authorize('rawat_inap.rekonsiliasi');

        $baris = RekonsiliasiObat::query()
            ->with('pendaftaran.pasien:id,nama,no_rm')
            ->when(($pilihan = $request->integer('pendaftaran_id')) > 0, fn ($q) => $q->where('pendaftaran_id', $pilihan))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        $pilihanPendaftaran = Pendaftaran::query()
            ->with('pasien:id,nama,no_rm')
            ->latest('id')
            ->limit(50)
            ->get(['id', 'pasien_id', 'nomor_register']);

        $terpilih = ($pilihan = $request->integer('pendaftaran_id')) > 0
            ? RekonsiliasiObat::query()->where('pendaftaran_id', $pilihan)->get()
            : collect();

        return Inertia::render('module/rawat-inap/rekonsiliasi/index', [
            'baris' => $baris,
            'terpilih' => $terpilih,
            'titik' => array_map(
                fn (TitikRekonsiliasi $t): array => ['value' => $t->value, 'label' => $t->label()],
                TitikRekonsiliasi::cases(),
            ),
            'pendaftarans' => $pilihanPendaftaran,
        ]);
    }

    public function store(Request $request)
    {
        Gate::authorize('rawat_inap.rekonsiliasi');

        $data = $request->validate([
            'pendaftaran_id' => ['required', 'integer', 'exists:pendaftarans,id'],
            'titik' => ['required', 'in:'.implode(',', array_map(fn (TitikRekonsiliasi $t): string => $t->value, TitikRekonsiliasi::cases()))],
            'daftar' => ['required', 'array', 'min:1'],
            'daftar.*.name' => ['required', 'string', 'max:150'],
            'daftar.*.dosis' => ['required', 'string', 'max:120'],
            'daftar.*.rute' => ['required', 'string', 'max:60'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $pendaftaran = Pendaftaran::findOrFail($data['pendaftaran_id']);

        $this->layanan->catat($pendaftaran, TitikRekonsiliasi::from($data['titik']), $data['daftar'], $data['catatan'] ?? null, (int) $request->user()->id);

        return redirect()->back()->with('success', 'Rekonsiliasi pada titik '.$data['titik'].' tersimpan.');
    }
}
