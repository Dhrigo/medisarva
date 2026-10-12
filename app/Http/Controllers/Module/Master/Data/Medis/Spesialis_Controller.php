<?php

namespace App\Http\Controllers\Module\Master\Data\Medis;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Module\Integrasi\BPJS\Pcare_Controller;
use App\Models\Module\Master\Data\Medis\Spesialis;
use Illuminate\Http\Request;
use Inertia\Inertia;

class Spesialis_Controller extends Controller
{
    public function index()
    {
        return Inertia::render('module/master/medis/spesialis/index', [
            'spesialis' => Spesialis::with('subspesialis')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'nama' => 'required|string|max:255',
            'kode' => 'required|string|max:255',
        ]);
        Spesialis::create($request->all());

        return redirect()->back()->with('success', 'Data Spesialis berhasil ditambahkan');
    }

    public function update(Request $request, Spesialis $spesialis)
    {
        $request->validate([
            'nama' => 'required|string|max:255',
            'kode' => 'required|string|max:255',
        ]);
        $spesialis->update($request->all());

        return redirect()->back()->with('success', 'Data Spesialis berhasil diubah');
    }

    public function destroy(Spesialis $spesialis)
    {
        $spesialis->delete();

        return redirect()->back()->with('success', 'Data Spesialis berhasil dihapus');
    }

    public function getSubspesialis($spesialisId)
    {
        $spesialis = Spesialis::with('subspesialis')->findOrFail($spesialisId);

        return response()->json($spesialis->subspesialis);
    }

    public function sync()
    {
        try {
            // Call ke controller PCare untuk ambil data spesialis
            $pcareController = new Pcare_Controller;
            $response = $pcareController->get_spesialis();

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
                return redirect()->back()->withErrors(['msg' => 'Data spesialis tidak valid dari BPJS']);
            }

            // Validasi data tidak kosong
            if (empty($data['data'])) {
                return redirect()->back()->withErrors(['msg' => 'Data spesialis kosong dari BPJS']);
            }

            $totalSynced = 0;
            $errors = [];

            foreach ($data['data'] as $index => $item) {
                try {
                    if (empty($item['kode']) || empty($item['nama'])) {
                        $errors[] = "Item #{$index}: kode atau nama kosong";

                        continue;
                    }

                    Spesialis::updateOrCreate(
                        ['kode' => $item['kode']],
                        ['nama' => $item['nama']]
                    );
                    $totalSynced++;
                } catch (\Exception $e) {
                    $errors[] = "Item #{$index} (kode: {$item['kode']}): {$e->getMessage()}";
                }
            }

            if ($totalSynced > 0) {
                $message = "Sinkronisasi spesialis berhasil. {$totalSynced} data berhasil disinkronkan.";
                if (! empty($errors)) {
                    $message .= ' '.count($errors).' item gagal.';
                }

                return redirect()->back()->with('success', $message);
            } else {
                $errorMsg = 'Tidak ada data spesialis yang valid untuk disinkronkan';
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
