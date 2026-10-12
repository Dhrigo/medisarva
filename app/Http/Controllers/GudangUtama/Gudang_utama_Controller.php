<?php

namespace App\Http\Controllers\GudangUtama;

use App\Http\Controllers\Controller;
use App\Models\Module\Gudang\Permintaan_Barang;
use App\Models\Module\Gudang\Permintaan_Barang_Detail;
use App\Models\Module\Gudang\Stok_Barang;
use App\Models\Module\Gudang\Stok_Inventaris;
use App\Models\Module\Master\Data\Gudang\Daftar_Barang;
use App\Models\Module\Master\Data\Gudang\Setting_Harga_Jual_Utama;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class Gudang_utama_Controller extends Controller
{
    /**
     * Get stok barang dari gudang utama (lokal atau eksternal)
     * Endpoint ini sudah dilindungi oleh middleware ValidateGudangUtamaApiKey
     */
    public function getStok($kode_obat, Request $request)
    {
        try {
            $gudangUtamaAktif = \DB::table('web_settings')
                ->value('is_gudangutama_active');

            if ($gudangUtamaAktif) {

                // Ambil semua stok dengan kode obat yang sama
                $stoks = \DB::table('stok_barangs')
                    ->where('kode_obat_alkes', $kode_obat)
                    ->get();

                if ($stoks->isNotEmpty()) {
                    $totalStok = $stoks->sum('qty');

                    $nearestExpired = $stoks->filter(function ($item) {
                        return ! is_null($item->expired);
                    })->min('expired');

                    $firstStok = $stoks->first();

                    return response()->json([
                        'success' => true,
                        'data' => [
                            'kode_obat' => $firstStok->kode_obat_alkes,
                            'nama_obat' => $firstStok->nama_obat_alkes,
                            'stok' => $totalStok,
                            'expired' => $nearestExpired,
                            'satuan' => $firstStok->satuan ?? null,
                            'sumber' => 'lokal',
                        ],
                    ]);
                }

                return response()->json([
                    'success' => false,
                    'error' => 'Data stok tidak ditemukan',
                    'sumber' => 'lokal',
                ], 404);
            }

            return $this->fetchFromExternal("/api/gudang-utama/stok/{$kode_obat}");

        } catch (\Exception $e) {
            \Log::error('Error saat mengambil data stok: '.$e->getMessage());
            \Log::error($e->getTraceAsString());

            return response()->json([
                'success' => false,
                'error' => 'Tidak dapat terhubung ke server gudang utama',
                'message' => $e->getMessage(),
                'sumber' => ($gudangUtamaAktif ?? true) ? 'lokal' : 'eksternal',
            ], 500);
        }
    }

    /**
     * Get harga dasar barang dari gudang utama
     */
    // Method untuk sinkronisasi manual - hanya sync harga jual, tidak embalase

    public function getHargaJual()
    {
        try {
            $settingUtama = Setting_Harga_Jual_Utama::first();

            if (! $settingUtama) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak ada harga di gudang utama',
                ], 404);
            }

            return response()->json([
                'success' => true,
                'message' => 'Data harga jual berhasil diambil dari Gudang Utama',
                'data' => $settingUtama,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil data harga: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get informasi lengkap barang dari gudang utama
     */
    public function getInfoBarang($kode_obat, Request $request)
    {
        try {
            $gudangUtamaAktif = \DB::table('web_settings')
                ->value('is_gudangutama_active');

            if ($gudangUtamaAktif) {

                $barang = \DB::table('daftar_barangs as db')
                    ->leftJoin('stok_barangs as sb', 'db.kode_obat_alkes', '=', 'sb.kode_obat_alkes')
                    ->where('db.kode_obat_alkes', $kode_obat)
                    ->select(
                        'db.kode_obat_alkes',
                        'db.nama_obat_alkes',
                        'db.harga_dasar',
                        'db.harga_jual',
                        'db.satuan',
                        'db.jenis',
                        'sb.qty as stok',
                        'sb.expired'
                    )
                    ->first();

                if ($barang) {
                    return response()->json([
                        'success' => true,
                        'data' => [
                            'kode_obat' => $barang->kode_obat_alkes,
                            'nama_obat' => $barang->nama_obat_alkes,
                            'harga_dasar' => $barang->harga_dasar ?? 0,
                            'harga_jual' => $barang->harga_jual ?? 0,
                            'satuan' => $barang->satuan,
                            'jenis' => $barang->jenis,
                            'stok' => $barang->stok ?? 0,
                            'expired' => $barang->expired,
                            'sumber' => 'lokal',
                        ],
                    ]);
                }

                return response()->json([
                    'success' => false,
                    'error' => 'Data barang tidak ditemukan',
                    'sumber' => 'lokal',
                ], 404);
            }

            return $this->fetchFromExternal("/api/gudang-utama/info-barang/{$kode_obat}");

        } catch (\Exception $e) {
            \Log::error('Error saat mengambil info barang: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'error' => 'Tidak dapat mengambil data barang',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Sync stok dari gudang utama ke klinik
     */
    public function syncStok(Request $request)
    {
        try {
            $gudangUtamaAktif = \DB::table('web_settings')
                ->value('is_gudangutama_active');

            if (! $gudangUtamaAktif) {
                return response()->json([
                    'success' => false,
                    'error' => 'Sync hanya bisa dilakukan dari gudang utama',
                ], 400);
            }

            $validated = $request->validate([
                'items' => 'required|array',
                'items.*.kode_obat' => 'required|string',
                'items.*.qty' => 'required|numeric|min:0',
            ]);

            \DB::beginTransaction();

            $synced = [];
            $errors = [];

            foreach ($validated['items'] as $item) {
                try {
                    $stok = \DB::table('stok_barangs')
                        ->where('kode_obat_alkes', $item['kode_obat'])
                        ->first();

                    if ($stok) {
                        \DB::table('stok_barangs')
                            ->where('kode_obat_alkes', $item['kode_obat'])
                            ->update([
                                'qty' => $item['qty'],
                                'updated_at' => now(),
                            ]);

                        $synced[] = $item['kode_obat'];
                    } else {
                        $errors[] = [
                            'kode_obat' => $item['kode_obat'],
                            'error' => 'Barang tidak ditemukan',
                        ];
                    }
                } catch (\Exception $e) {
                    $errors[] = [
                        'kode_obat' => $item['kode_obat'],
                        'error' => $e->getMessage(),
                    ];
                }
            }

            \DB::commit();

            return response()->json([
                'success' => true,
                'data' => [
                    'synced' => $synced,
                    'errors' => $errors,
                    'total_synced' => count($synced),
                    'total_errors' => count($errors),
                ],
            ]);

        } catch (\Exception $e) {
            \DB::rollBack();
            \Log::error('Error saat sync stok: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'error' => 'Gagal melakukan sync stok',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Update stok barang di gudang utama
     */
    public function updateStok(Request $request)
    {
        try {
            $gudangUtamaAktif = \DB::table('web_settings')
                ->value('is_gudangutama_active');

            if (! $gudangUtamaAktif) {
                return response()->json([
                    'success' => false,
                    'error' => 'Update stok hanya bisa dilakukan di gudang utama',
                ], 400);
            }

            $validated = $request->validate([
                'kode_obat' => 'required|string',
                'qty' => 'required|numeric',
                'type' => 'required|in:add,subtract,set',
                'keterangan' => 'nullable|string',
            ]);

            \DB::beginTransaction();

            $stok = \DB::table('stok_barangs')
                ->where('kode_obat_alkes', $validated['kode_obat'])
                ->first();

            if (! $stok) {
                return response()->json([
                    'success' => false,
                    'error' => 'Barang tidak ditemukan',
                ], 404);
            }

            $newQty = $stok->qty;

            switch ($validated['type']) {
                case 'add':
                    $newQty += $validated['qty'];
                    break;
                case 'subtract':
                    $newQty -= $validated['qty'];
                    if ($newQty < 0) {
                        throw new \Exception('Stok tidak mencukupi');
                    }
                    break;
                case 'set':
                    $newQty = $validated['qty'];
                    break;
            }

            \DB::table('stok_barangs')
                ->where('kode_obat_alkes', $validated['kode_obat'])
                ->update([
                    'qty' => $newQty,
                    'updated_at' => now(),
                ]);

            \DB::commit();

            return response()->json([
                'success' => true,
                'data' => [
                    'kode_obat' => $validated['kode_obat'],
                    'old_qty' => $stok->qty,
                    'new_qty' => $newQty,
                    'type' => $validated['type'],
                ],
            ]);

        } catch (\Exception $e) {
            \DB::rollBack();
            \Log::error('Error saat update stok: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'error' => 'Gagal update stok',
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Helper method untuk fetch data dari API eksternal
     */
    private function fetchFromExternal($endpoint)
    {
        $apiKey = env('GUDANG_API_KEY', null);
        $baseUrl = env('GUDANG_UTAMA_URL', 'http://100.106.124.18:80');
        $url = $baseUrl.$endpoint;

        $httpRequest = Http::withHeaders([
            'Authorization' => "Bearer {$apiKey}",
            'Accept' => 'application/json',
        ])
            ->timeout(10);

        // Nonaktifkan verifikasi SSL hanya di development
        if (app()->environment('local') || app()->environment('development')) {
            $httpRequest = $httpRequest->withoutVerifying();
        }

        $response = $httpRequest->get($url);

        if ($response->successful()) {
            $data = $response->json();
            if (isset($data['data']) && is_array($data['data'])) {
                $data['data']['sumber'] = 'eksternal';
            }

            return response()->json($data);
        }

        return response()->json([
            'success' => false,
            'error' => 'Gagal mengambil data dari gudang utama',
            'status' => $response->status(),
            'sumber' => 'eksternal',
        ], $response->status());
    }

    public function permintaan_barang(Request $request)
    {
        // Jika method bukan POST, return error
        if ($request->method() !== 'POST') {

            return response()->json([
                'success' => false,
                'message' => 'Method not allowed. Expected POST, got '.$request->method(),
                'method_received' => $request->method(),
                'method_expected' => 'POST',
            ], 405);
        }

        try {
            $validatedData = $request->validate([
                'kode_request' => 'required|unique:permintaan_barangs,kode_request',
                'kode_klinik' => 'required',
                'nama_klinik' => 'required',
                'status' => 'required|integer|between:0,2',
                'items' => 'required|array|min:1',
                'items.*.kode_barang' => 'required',
                'items.*.nama_barang' => 'required',
                'items.*.jumlah' => 'required|integer|min:1',
                'items.*.jenis_barang' => 'required|in:obat,alkes,inventaris',
            ]);

            $permintaanBarang = Permintaan_Barang::create([
                'kode_request' => $validatedData['kode_request'],
                'kode_klinik' => $validatedData['kode_klinik'],
                'nama_klinik' => $validatedData['nama_klinik'],
                'status' => $validatedData['status'],
                'tanggal_input' => now(),
            ]);

            foreach ($validatedData['items'] as $index => $item) {
                try {
                    Permintaan_Barang_Detail::create([
                        'kode_request' => $validatedData['kode_request'],
                        'kode_obat_alkes' => $item['kode_barang'],
                        'nama_obat_alkes' => $item['nama_barang'],
                        'qty' => $item['jumlah'],
                        'jenis_barang' => $item['jenis_barang'],
                    ]);
                } catch (\Exception $e) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Gagal menyimpan item ke-'.($index + 1).': '.$e->getMessage(),
                    ], 500);
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Permintaan barang berhasil dibuat',
                'data' => [
                    'kode_request' => $validatedData['kode_request'],
                    'kode_klinik' => $validatedData['kode_klinik'],
                    'nama_klinik' => $validatedData['nama_klinik'],
                    'status' => $validatedData['status'],
                    'tanggal_input' => now(),
                    'items' => $validatedData['items'],
                ],
            ], 201);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menyimpan permintaan barang: '.$e->getMessage(),
            ], 500);
        }
    }

    public function updateStatusPermintaan(Request $request)
    {
        try {
            $validated = $request->validate([
                'kode_request' => 'required|string',
                'status' => 'required|integer|in:3,4',
                'items' => 'nullable|array',
                'items.*.kode_obat_alkes' => 'nullable|string',
                'items.*.kode_obat' => 'nullable|string',
                'items.*.qty' => 'required_with:items|integer|min:1',
                'items.*.jenis_barang' => 'required_with:items|in:obat,alkes,inventaris',
                'items.*.nama_obat_alkes' => 'nullable|string',
                'items.*.tanggal_terima_obat' => 'nullable|string',
                'items.*.expired' => 'nullable|string',
                'items.*.harga_dasar' => 'nullable|integer',
            ]);

            $kodeRequest = $validated['kode_request'];
            $status = (int) $validated['status'];
            $items = $validated['items'] ?? [];

            $permintaan = Permintaan_Barang::where('kode_request', $kodeRequest)->first();

            if (! $permintaan) {
                return response()->json([
                    'success' => false,
                    'message' => 'Permintaan tidak ditemukan di gudang utama',
                ], 404);
            }

            $oldStatus = $permintaan->status;

            if ($status === 3) {
                $permintaan->update(['status' => 3]);

                return response()->json([
                    'success' => true,
                    'message' => 'Status permintaan diperbarui menjadi diterima',
                    'data' => [
                        'kode_request' => $permintaan->kode_request,
                        'status' => $permintaan->status,
                    ],
                ]);
            } elseif ($status === 4) {
                foreach ($items as $item) {
                    $kodeObat = $item['kode_obat_alkes'] ?? $item['kode_obat'] ?? null;
                    $qty = (int) $item['qty'];
                    $jenisBarang = $item['jenis_barang'];
                    $namaObat = $item['nama_obat_alkes'] ?? null;
                    $tanggalTerima = $item['tanggal_terima_obat'] ?? now();
                    $expired = $item['expired'] ?? null;
                    $hargaDasar = $item['harga_dasar'] ?? 0;

                    if (! $kodeObat) {
                        \Log::error('Gudang utama: kode obat tidak ditemukan dalam item');

                        continue;
                    }

                    if ($qty <= 0) {
                        continue;
                    }

                    if ($jenisBarang === 'inventaris') {
                        Stok_Inventaris::create([
                            'kode_barang' => $kodeObat,
                            'nama_barang' => $namaObat,
                            'qty_barang' => $qty,
                            'tanggal_pembelian' => $tanggalTerima,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    } else {
                        Stok_Barang::create([
                            'kode_obat_alkes' => $kodeObat,
                            'nama_obat_alkes' => $namaObat,
                            'qty' => $qty,
                            'tanggal_terima_obat' => $tanggalTerima,
                            'expired' => $expired,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }

                // Update status permintaan menjadi 4 (ditolak)
                $permintaan->update(['status' => 4]);

                return response()->json([
                    'success' => true,
                    'message' => 'Stok berhasil dikembalikan dan status permintaan diperbarui menjadi ditolak',
                    'data' => [
                        'kode_request' => $permintaan->kode_request,
                        'status' => $permintaan->status,
                    ],
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Status tidak valid',
            ], 400);
        } catch (\Throwable $e) {
            \Log::error('Gudang utama: updateStatusPermintaan error: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Gagal memperbarui status permintaan',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get semua data daftar barang
     * Endpoint untuk mengambil semua data dari tabel daftar_barang
     */
    public function getDaftarBarang()
    {
        try {
            $gudangUtamaAktif = \DB::table('web_settings')
                ->value('is_gudangutama_active');

            if ($gudangUtamaAktif) {

                $daftarBarang = Daftar_Barang::with('stokObatKlinik')
                    ->orderBy('nama', 'asc')
                    ->get();

                return response()->json([
                    'success' => true,
                    'message' => 'Data daftar barang berhasil diambil',
                    'data' => $daftarBarang,
                    'total' => $daftarBarang->count(),
                    'sumber' => 'lokal',
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Gudang utama tidak aktif',
                'data' => [],
                'total' => 0,
            ], 400);

        } catch (\Exception $e) {
            \Log::error('Error saat mengambil data daftar barang: '.$e->getMessage());
            \Log::error($e->getTraceAsString());

            return response()->json([
                'success' => false,
                'error' => 'Tidak dapat mengambil data daftar barang',
                'message' => $e->getMessage(),
                'sumber' => ($gudangUtamaAktif ?? true) ? 'lokal' : 'eksternal',
            ], 500);
        }
    }
}
