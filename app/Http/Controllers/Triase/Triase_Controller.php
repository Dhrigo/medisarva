<?php

namespace App\Http\Controllers\Triase;

use App\Exceptions\PelanggaranKeselamatanException;
use App\Http\Controllers\Controller;
use App\Models\Triase\Triase;
use App\Services\Triase\PenilaiSkorVital;
use App\Services\Triase\PenilaiTriase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Triase IGD.
 *
 * Skor GCS dan tingkat triase dihitung server. Tingkat yang dipilih petugas
 * wajib didukung kriteria; bila tidak, penyimpanan ditolak alih-alih
 * menyimpan diam-diam seperti SIMGOS.
 */
class Triase_Controller extends Controller
{
    public function __construct(
        private readonly PenilaiSkorVital $skor,
        private readonly PenilaiTriase $triase,
    ) {}

    /**
     * Daftar triase hari ini.
     */
    public function index(Request $request)
    {
        Gate::authorize('pelayanan.triase');

        $triases = Triase::query()
            ->with(['pasien:id,nama,no_rm', 'pendaftaran:id,nomor_register'])
            ->when($request->string('tingkat')->isNotEmpty(), function ($query) use ($request): void {
                $query->where('tingkat', $request->string('tingkat')->toString());
            })
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('module/igd/triase/index', [
            'triases' => $triases,
            'filters' => ['tingkat' => $request->string('tingkat')->toString()],
        ]);
    }

    /**
     * Simpan triase beserta skornya.
     */
    public function store(Request $request): JsonResponse
    {
        Gate::authorize('pelayanan.triase');

        $data = $request->validate([
            'pendaftaran_id' => ['required', 'integer', 'exists:pendaftarans,id'],
            'gcs_mata' => ['nullable', 'integer', 'min:1', 'max:4'],
            'gcs_verbal' => ['nullable', 'integer', 'min:1', 'max:5'],
            'gcs_motorik' => ['nullable', 'integer', 'min:1', 'max:6'],
            'sistolik' => ['nullable', 'integer', 'min:0', 'max:400'],
            'diastolik' => ['nullable', 'integer', 'min:0', 'max:300'],
            'frek_nafas' => ['nullable', 'integer', 'min:0', 'max:120'],
            'frek_nadi' => ['nullable', 'integer', 'min:0', 'max:300'],
            'suhu' => ['nullable', 'numeric', 'min:20', 'max:45'],
            'saturasi' => ['nullable', 'integer', 'min:0', 'max:100'],
            'skala_nyeri' => ['nullable', 'integer', 'min:0', 'max:10'],
            'tingkat' => ['required', 'in:resusitasi,emergency,urgent,less_urgent,non_urgent,doa'],
            'alasan_tingkat' => ['nullable', 'string', 'max:500'],
            'final' => ['boolean'],
        ]);

        try {
            $gcs = $this->skor->gcs(
                (int) $data['gcs_mata'],
                (int) $data['gcs_verbal'],
                (int) $data['gcs_motorik'],
            );
            $kesadaran = $this->skor->kesadaran($gcs);

            // Tingkat yang dipilih wajib didukung tanda vital.
            $this->triase->pastikanSesuai([
                'sistolik' => $data['sistolik'] ?? null,
                'frek_nafas' => $data['frek_nafas'] ?? null,
                'frek_nadi' => $data['frek_nadi'] ?? null,
                'saturasi' => $data['saturasi'] ?? null,
            ], $data['tingkat']);
        } catch (PelanggaranKeselamatanException $galat) {
            return response()->json([
                'success' => false,
                'message' => $galat->getMessage(),
            ], 422);
        }

        $triase = DB::transaction(function () use ($data, $request, $gcs, $kesadaran): Triase {
            $triase = Triase::create([
                ...$data,
                'gcs' => $gcs,
                'kesadaran' => $kesadaran,
                'dibuat_oleh' => $request->user()->id,
                'final' => (bool) ($data['final'] ?? false),
                'final_oleh' => ($data['final'] ?? false) ? $request->user()->id : null,
                'final_pada' => ($data['final'] ?? false) ? now() : null,
            ]);

            $triase->pasien_id = $triase->pendaftaran->pasien_id;
            $triase->save();

            return $triase;
        });

        return response()->json([
            'success' => true,
            'message' => 'Triase tersimpan.',
            'gcs' => $gcs,
            'kesadaran' => $kesadaran,
            'id' => $triase->id,
        ], 201);
    }

    /**
     * Detail triase.
     */
    public function show(Triase $triase): JsonResponse
    {
        Gate::authorize('pelayanan.triase');

        $triase->load(['pasien:id,nama,no_rm', 'pendaftaran:id,nomor_register']);

        return response()->json(['success' => true, 'triase' => $triase]);
    }
}
