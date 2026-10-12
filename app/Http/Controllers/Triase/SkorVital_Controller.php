<?php

namespace App\Http\Controllers\Triase;

use App\Exceptions\PelanggaranKeselamatanException;
use App\Http\Controllers\Controller;
use App\Services\Triase\PenilaiSkorVital;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Perhitungan skor tanda vital.
 *
 * Semua skor dihitung server agar petugas tidak dapat mengisi GCS atau EWSS
 * yang tidak konsisten dengan komponennya. Ini memperbaiki temuan SIMGOS yang
 * membiarkan skor diisi manual tanpa pemeriksaan.
 */
class SkorVital_Controller extends Controller
{
    public function __construct(
        private readonly PenilaiSkorVital $penilai,
    ) {}

    /**
     * Hitung GCS beserta tingkat kesadarannya.
     */
    public function gcs(Request $request): JsonResponse
    {
        Gate::authorize('pelayanan.view');

        $data = $request->validate([
            'mata' => ['required', 'integer', 'min:1', 'max:4'],
            'verbal' => ['required', 'integer', 'min:1', 'max:5'],
            'motorik' => ['required', 'integer', 'min:1', 'max:6'],
        ]);

        try {
            $skor = $this->penilai->gcs(
                (int) $data['mata'],
                (int) $data['verbal'],
                (int) $data['motorik'],
            );
        } catch (PelanggaranKeselamatanException $galat) {
            return response()->json([
                'success' => false,
                'message' => $galat->getMessage(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'gcs' => $skor,
            'kesadaran' => $this->penilai->kesadaran($skor),
        ]);
    }

    /**
     * Interpretasi EWSS atau PEWSS.
     */
    public function interpretasi(Request $request): JsonResponse
    {
        Gate::authorize('pelayanan.view');

        $data = $request->validate([
            'ewss' => ['required', 'integer', 'min:0', 'max:8'],
            'pewss' => ['required', 'integer', 'min:0', 'max:8'],
        ]);

        try {
            $hasil = $this->penilai->interpretasi(
                (int) $data['ewss'],
                (int) $data['pewss'],
            );
        } catch (PelanggaranKeselamatanException $galat) {
            return response()->json([
                'success' => false,
                'message' => $galat->getMessage(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'interpretasi' => $hasil,
        ]);
    }
}
