<?php

namespace App\Http\Controllers\Module\Master\Data\Medis;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Module\Integrasi\BPJS\Pcare_Controller;
use App\Models\Module\Master\Data\Medis\Spesialis;
use App\Models\Module\Master\Data\Medis\Subspesialis;
use Illuminate\Http\Request;
use Inertia\Inertia;

class Subspesialis_Controller extends Controller
{
    public function index()
    {
        $subspesialis = Subspesialis::with('spesialis')->get();
        $spesialis = Spesialis::all();

        return Inertia::render('module/master/medis/subspesialis/index', [
            'subspesialis' => $subspesialis,
            'spesialis' => $spesialis,
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama' => 'required|string|max:255',
            'kode' => 'required|string|max:255',
            'kode_rujukan' => 'required|string|max:255',
            'id_spesialis' => 'required|exists:spesialis,id',
        ]);

        Subspesialis::create($request->all());

        return redirect()->back()->with('success', 'Data Subspesialis berhasil ditambahkan');
    }

    public function update(Request $request, Subspesialis $subspesialis)
    {
        $request->validate([
            'nama' => 'required|string|max:255',
            'kode' => 'required|string|max:255',
            'kode_rujukan' => 'required|string|max:255',
            'id_spesialis' => 'required|exists:spesialis,id',
        ]);

        $subspesialis->update($request->all());

        return redirect()->back()->with('success', 'Data Subspesialis berhasil diubah');
    }

    public function destroy(Subspesialis $subspesialis)
    {
        $subspesialis->delete();

        return redirect()->back()->with('success', 'Data Subspesialis berhasil dihapus');
    }

    public function getBySpesialis($spesialisId)
    {
        $subspesialis = Subspesialis::where('id_spesialis', $spesialisId)->get();

        return response()->json($subspesialis);
    }

    public function sync($kode)
    {
        try {
            // Cari spesialis berdasarkan kode
            $spesialis = Spesialis::where('kode', $kode)->first();

            if (! $spesialis) {
                return redirect()->back()->withErrors(['msg' => "Spesialis dengan kode {$kode} tidak ditemukan. Silakan sinkronisasi spesialis terlebih dahulu."]);
            }

            // Call ke controller PCare untuk ambil data subspesialis
            $pcareController = new Pcare_Controller;
            $response = $pcareController->get_sub_spesialis($kode);

            // Ambil status code dan content
            $statusCode = $response->getStatusCode();
            $data = json_decode($response->getContent(), true);

            // Validasi status code
            if ($statusCode !== 200) {
                $errorMsg = $data['message'] ?? 'Gagal mengambil data dari BPJS';

                return redirect()->back()->withErrors(['msg' => $errorMsg]);
            }

            // Validasi response status
            if (($data['status'] ?? '') !== 'success') {
                $errorMsg = $data['message'] ?? 'Response BPJS tidak valid';

                return redirect()->back()->withErrors(['msg' => $errorMsg]);
            }

            // Validasi data array
            if (! isset($data['data']) || ! is_array($data['data'])) {
                return redirect()->back()->withErrors(['msg' => 'Data subspesialis tidak valid dari BPJS']);
            }

            // Validasi data tidak kosong
            if (empty($data['data'])) {
                return redirect()->back()->withErrors(['msg' => 'Data subspesialis kosong dari BPJS']);
            }

            $totalSynced = 0;
            $errors = [];

            foreach ($data['data'] as $index => $item) {
                try {
                    if (empty($item['kode']) || empty($item['nama'])) {
                        $errors[] = "Item #{$index}: kode atau nama kosong";

                        continue;
                    }

                    Subspesialis::updateOrCreate(
                        ['kode' => $item['kode']],
                        [
                            'nama' => $item['nama'],
                            'kode_rujukan' => $item['poli_rujuk'] ?? null,
                            'id_spesialis' => $spesialis->id,  // Gunakan ID dari database, bukan kode
                        ]
                    );
                    $totalSynced++;
                } catch (\Exception $e) {
                    $errors[] = "Item #{$index} (kode: {$item['kode']}): {$e->getMessage()}";
                }
            }

            if ($totalSynced > 0) {
                $message = "Sinkronisasi subspesialis berhasil. {$totalSynced} data berhasil disinkronkan.";
                if (! empty($errors)) {
                    $message .= ' '.count($errors).' item gagal.';
                }

                return redirect()->back()->with('success', $message);
            } else {
                $errorMsg = 'Tidak ada data subspesialis yang valid untuk disinkronkan';
                if (! empty($errors)) {
                    $errorMsg .= '. Error: '.implode('; ', array_slice($errors, 0, 3));
                }

                return redirect()->back()->withErrors(['msg' => $errorMsg]);
            }

        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['msg' => 'Gagal sinkronisasi: '.$e->getMessage()]);
        }
    }
}
