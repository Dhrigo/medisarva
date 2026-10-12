<?php

namespace App\Http\Controllers\Module\Master\Data\Gudang;

use App\Http\Controllers\Controller;
use App\Models\Module\Master\Data\Gudang\Daftar_Barang;
use App\Models\Module\Master\Data\Gudang\Kategori_Barang;
use App\Models\Module\Master\Data\Gudang\Satuan_Barang;
use App\Services\DaftarObatSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;

class Daftar_Barang_Controller extends Controller
{
    protected $syncService;

    public function __construct(DaftarObatSyncService $syncService)
    {
        $this->syncService = $syncService;
    }

    public function index()
    {
        $daftarBarang = Daftar_Barang::latest()->get();
        $satuanBarangs = Satuan_Barang::orderBy('nama')->get(['id', 'nama']);
        $kategoriBarangs = Kategori_Barang::orderBy('nama')->get(['id', 'nama']);

        // Transform data untuk menampilkan nama yang sesuai berdasarkan jenis
        $daftarBarang = $daftarBarang->map(function ($item) {
            // Untuk inventaris, gunakan deskripsi sebagai nama dagang
            if ($item->jenis_barang === 'inventaris') {
                $item->nama_dagang = $item->deskripsi;
            } else {
                // Untuk obat/alkes, gunakan nama_dagang atau merek
                $item->nama_dagang = $item->nama_dagang ?? $item->merek ?? '-';
            }

            return $item;
        });

        return Inertia::render('module/master/gudang/daftar-barang/index', [
            'daftarBarang' => $daftarBarang,
            'satuanBarangs' => $satuanBarangs,
            'kategoriBarangs' => $kategoriBarangs,
        ]);
    }

    // JSON list for frontend selects
    public function list()
    {
        $items = Daftar_Barang::orderBy('nama')->get([
            'id',
            'kode',
            'nama',
            'nama_dagang',
            'satuan_kecil',
            'nilai_satuan_kecil',
            'satuan_sedang',
            'nilai_satuan_sedang',
            'satuan_besar',
            'nilai_satuan_besar',
        ]);

        return response()->json([
            'success' => true,
            'data' => $items,
        ]);
    }

    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'nama' => 'required|string|max:255',
                'jenis_barang' => 'required|string|in:farmasi,alkes,inventaris',
                'jenis_inventaris' => 'nullable|string|in:Elektronik,Non-Elektronik',
                'jenis_obat' => 'nullable|string|in:Reguler,Khusus,Darurat',
                'jenis_generik' => 'nullable|string|in:Non-Generic,Generic Polos,Branded Generic',
                'jenis_formularium' => 'nullable|string|in:Formularium,Non-Formularium',
                'bentuk_obat' => 'nullable|string|in:padat,cair,gas',
                'bhp' => 'nullable|boolean',
                'stok_minimal' => 'nullable|integer|min:0',
            ]);

            $data = $validated;

            // Auto-generate code if not provided
            if (empty($request->kode) && ! empty($request->jenis_barang)) {
                $data['kode'] = $this->generateKode($request->jenis_barang);
            }

            if ($request->jenis_barang === 'inventaris') {
                $data += $request->only([
                    'deskripsi',
                    'jenis_inventaris',
                    'satuan',
                    'penyimpanan',
                    'gudang_kategori',
                    'bentuk_obat',
                    'stok_minimal',
                ]);
            } else {
                // For farmasi and alkes
                $data += $request->only([
                    'jenis_formularium',
                    'kfa_kode',
                    'nama_industri',
                    'nama_dagang',
                    'merek',
                    'satuan_kecil',
                    'nilai_satuan_kecil',
                    'satuan_sedang',
                    'nilai_satuan_sedang',
                    'satuan_besar',
                    'nilai_satuan_besar',
                    'penyimpanan',
                    'barcode',
                    'gudang_kategori',
                    'jenis_obat',
                    'jenis_generik',
                    'bentuk_obat',
                    'bhp',
                    'stok_minimal',
                ]);

                // Do not enforce default 1; allow null if not provided

                // Handle merek based on jenis_generik
                if (($data['jenis_generik'] ?? '') === 'Non-Generic') {
                    $data['merek'] = '-';
                }
            }

            $barang = Daftar_Barang::create($data);

            // Note: Sync to Redis is now manual trigger only via Sinkron button

            return Redirect::back()->with('success', 'Data berhasil ditambahkan');
        } catch (\Illuminate\Validation\ValidationException $e) {
            return Redirect::back()
                ->withErrors($e->errors())
                ->withInput();
        } catch (\Exception $e) {
            Log::error('Error creating daftar barang: '.$e->getMessage());

            return Redirect::back()
                ->with('error', 'Terjadi kesalahan saat menyimpan data: '.$e->getMessage())
                ->withInput();
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $validated = $request->validate([
                'nama' => 'required|string|max:255',
                'jenis_barang' => 'required|string|in:farmasi,alkes,inventaris',
                'jenis_inventaris' => 'nullable|string|in:Elektronik,Non-Elektronik',
                'jenis_obat' => 'nullable|string|in:Reguler,Khusus,Darurat',
                'jenis_generik' => 'nullable|string|in:Non-Generic,Generic Polos,Branded Generic',
                'jenis_formularium' => 'nullable|string|in:Formularium,Non-Formularium',
                'bentuk_obat' => 'nullable|string|in:padat,cair,gas',
                'bhp' => 'nullable|boolean',
                'stok_minimal' => 'nullable|integer|min:0',
            ]);

            $barang = Daftar_Barang::findOrFail($id);

            $updateData = $validated;

            if ($request->jenis_barang === 'inventaris') {
                $updateData += $request->only([
                    'deskripsi',
                    'jenis_inventaris',
                    'satuan',
                    'penyimpanan',
                    'gudang_kategori',
                    'bentuk_obat',
                    'stok_minimal',
                ]);
            } else {
                // For farmasi and alkes
                $updateData += $request->only([
                    'kode',
                    'jenis_formularium',
                    'kfa_kode',
                    'nama_industri',
                    'nama_dagang',
                    'merek',
                    'satuan_kecil',
                    'nilai_satuan_kecil',
                    'satuan_sedang',
                    'nilai_satuan_sedang',
                    'satuan_besar',
                    'nilai_satuan_besar',
                    'penyimpanan',
                    'barcode',
                    'gudang_kategori',
                    'jenis_obat',
                    'jenis_generik',
                    'bentuk_obat',
                    'bhp',
                    'stok_minimal',
                ]);

                // Do not enforce default 1; allow null if not provided

                // Handle merek based on jenis_generik
                if (($updateData['jenis_generik'] ?? '') === 'Non-Generic') {
                    $updateData['merek'] = '-';
                }
            }

            $barang->update($updateData);

            // Note: Sync to Redis is now manual trigger only via Sinkron button

            return Redirect::back()->with('success', 'Data berhasil diperbarui');
        } catch (\Illuminate\Validation\ValidationException $e) {
            return Redirect::back()
                ->withErrors($e->errors())
                ->withInput();
        } catch (\Exception $e) {
            Log::error('Error updating daftar barang: '.$e->getMessage());

            return Redirect::back()
                ->with('error', 'Terjadi kesalahan saat memperbarui data: '.$e->getMessage())
                ->withInput();
        }
    }

    public function destroy($id)
    {
        $barang = Daftar_Barang::findOrFail($id);

        // Note: Sync to Redis is now manual trigger only via Sinkron button

        $barang->delete();

        return Redirect::back()->with('success', 'Barang berhasil dihapus');
    }

    /**
     * Get sync status
     */
    public function getSyncStatus()
    {
        try {
            $status = $this->syncService->getSyncStatus();

            return response()->json([
                'success' => true,
                'data' => $status,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get sync status: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Apply actions from Redis (Non-master only)
     */
    public function applySync()
    {
        try {
            $appliedCount = $this->syncService->applyActionsFromRedis();

            return response()->json([
                'success' => true,
                'message' => "Applied {$appliedCount} actions from Redis",
                'applied_count' => $appliedCount,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to apply sync: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Sync all data to Redis (Master only)
     * This will SEND data from master to Redis for slaves to consume
     */
    public function syncAllToRedis()
    {
        try {
            if (! $this->syncService->isMaster()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Only master can sync data to Redis',
                ], 403);
            }

            // Get all daftar barang data
            $allBarang = Daftar_Barang::all();
            $syncedCount = 0;

            // Clear only actions log to start fresh
            // Records will be updated/overwritten automatically by hset
            $this->syncService->clearActionsLog();

            // Sync all data to Redis
            foreach ($allBarang as $barang) {
                $this->syncService->syncToRedis($barang, 'create');
                $syncedCount++;
            }

            // Force Redis to persist data immediately
            $this->syncService->flushRedis();

            // Small delay to ensure Redis has written all data
            usleep(100000); // 100ms delay

            return response()->json([
                'success' => true,
                'message' => "Synced {$syncedCount} records to Redis successfully",
                'synced_count' => $syncedCount,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to sync data to Redis: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Clear Redis data (Master only)
     */
    public function clearSync()
    {
        try {
            if (! $this->syncService->isMaster()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Only master can clear sync data',
                ], 403);
            }

            $this->syncService->clearRedisData();

            return response()->json([
                'success' => true,
                'message' => 'Redis sync data cleared successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to clear sync data: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get data from Redis (Non-master only)
     */
    public function getFromRedis()
    {
        try {
            $data = $this->syncService->getFromRedis();

            return response()->json([
                'success' => true,
                'data' => $data,
                'count' => count($data),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get data from Redis: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get recent actions from Redis (Non-master only)
     */
    public function getRecentActions(Request $request)
    {
        try {
            $limit = $request->get('limit', 100);
            $actions = $this->syncService->getRecentActions($limit);

            return response()->json([
                'success' => true,
                'data' => $actions,
                'count' => count($actions),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get recent actions: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Generate automatic code based on jenis_barang
     */
    private function generateKode(string $jenisBarang): string
    {
        $prefix = match ($jenisBarang) {
            'alkes' => 'ALK',
            'farmasi' => 'OBT',
            'inventaris' => 'INV',
            default => 'UNK'
        };

        // Get the last record with the same prefix
        $lastRecord = Daftar_Barang::where('kode', 'like', $prefix.'-%')
            ->orderBy('kode', 'desc')
            ->first();

        if (! $lastRecord || ! preg_match('/^'.$prefix.'-(\d{4})$/', $lastRecord->kode, $match)) {
            $nextNumber = 1;
        } else {
            $nextNumber = (int) $match[1] + 1;
        }

        return $prefix.'-'.str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Sync daftar barang dari gudang utama
     * Jika gudang utama aktif: ambil langsung dari tabel lokal
     * Jika gudang utama tidak aktif: request melalui API eksternal dan simpan ke database lokal
     */
    public function syncDaftarBarang()
    {
        try {
            // Cek status gudang utama
            $gudangUtamaAktif = \DB::table('web_settings')
                ->value('is_gudangutama_active');

            // Jika gudang utama aktif, ambil langsung dari tabel lokal
            if ($gudangUtamaAktif) {
                return response()->json([
                    'success' => true,
                    'message' => 'Gudang utama aktif, tidak perlu sinkronisasi',
                ]);
            }

            // Jika gudang utama tidak aktif, ambil dari API eksternal
            // Ambil konfigurasi gudang utama
            $apiKey = env('GUDANG_API_KEY');
            $gudangUtamaUrl = env('GUDANG_UTAMA_URL');

            if (! $apiKey || ! $gudangUtamaUrl) {
                return response()->json([
                    'success' => false,
                    'message' => 'Konfigurasi GUDANG_API_KEY atau GUDANG_UTAMA_URL tidak ditemukan',
                ], 500);
            }

            // Request ke API gudang utama
            $httpRequest = Http::withHeaders([
                'Authorization' => "Bearer {$apiKey}",
                'Accept' => 'application/json',
            ])->timeout(30);

            // Nonaktifkan verifikasi SSL di development
            if (app()->environment('local') || app()->environment('development')) {
                $httpRequest = $httpRequest->withoutVerifying();
            }

            $response = $httpRequest->get("{$gudangUtamaUrl}/api/gudang-utama/daftar-barang");

            if (! $response->successful()) {
                Log::error('Gagal mengambil data dari gudang utama', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return response()->json([
                    'success' => false,
                    'message' => 'Gagal mengambil data dari gudang utama',
                    'status' => $response->status(),
                ], $response->status());
            }

            $responseData = $response->json();

            if (! isset($responseData['success']) || ! $responseData['success']) {
                return response()->json([
                    'success' => false,
                    'message' => 'Response dari gudang utama tidak valid',
                ], 500);
            }

            $daftarBarang = $responseData['data'] ?? [];

            if (empty($daftarBarang)) {
                return response()->json([
                    'success' => true,
                    'message' => 'Tidak ada data untuk disinkronkan',
                    'synced' => 0,
                    'created' => 0,
                    'updated' => 0,
                ]);
            }

            \DB::beginTransaction();

            $syncedCount = 0;
            $createdCount = 0;
            $updatedCount = 0;

            foreach ($daftarBarang as $item) {
                try {
                    // Cari berdasarkan kode
                    $existingBarang = Daftar_Barang::where('kode', $item['kode'])->first();

                    $barangData = [
                        'kode' => $item['kode'],
                        'nama' => $item['nama'],
                        'jenis_barang' => $item['jenis_barang'] ?? null,
                        'nama_dagang' => $item['nama_dagang'] ?? null,
                        'deskripsi' => $item['deskripsi'] ?? null,
                        'jenis_inventaris' => $item['jenis_inventaris'] ?? null,
                        'satuan' => $item['satuan'] ?? null,
                        'jenis_formularium' => $item['jenis_formularium'] ?? null,
                        'kfa_kode' => $item['kfa_kode'] ?? null,
                        'nama_industri' => $item['nama_industri'] ?? null,
                        'merek' => $item['merek'] ?? null,
                        'satuan_kecil' => $item['satuan_kecil'] ?? null,
                        'nilai_satuan_kecil' => $item['nilai_satuan_kecil'] ?? null,
                        'satuan_sedang' => $item['satuan_sedang'] ?? null,
                        'nilai_satuan_sedang' => $item['nilai_satuan_sedang'] ?? null,
                        'satuan_besar' => $item['satuan_besar'] ?? null,
                        'nilai_satuan_besar' => $item['nilai_satuan_besar'] ?? null,
                        'penyimpanan' => $item['penyimpanan'] ?? null,
                        'barcode' => $item['barcode'] ?? null,
                        'gudang_kategori' => $item['gudang_kategori'] ?? null,
                        'jenis_obat' => $item['jenis_obat'] ?? null,
                        'jenis_generik' => $item['jenis_generik'] ?? null,
                        'bentuk_obat' => $item['bentuk_obat'] ?? null,
                        'bhp' => $item['bhp'] ?? null,
                        'stok_minimal' => $item['stok_minimal'] ?? null,
                    ];

                    if ($existingBarang) {
                        // Update existing
                        $existingBarang->update($barangData);
                        $updatedCount++;
                    } else {
                        // Create new
                        Daftar_Barang::create($barangData);
                        $createdCount++;
                    }

                    $syncedCount++;
                } catch (\Exception $e) {
                    Log::error('Error saat sync item: '.$e->getMessage(), [
                        'kode' => $item['kode'] ?? 'unknown',
                        'error' => $e->getMessage(),
                    ]);

                    continue;
                }
            }

            \DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Sinkronisasi daftar barang berhasil dari API eksternal',
                'synced' => $syncedCount,
                'created' => $createdCount,
                'updated' => $updatedCount,
                'sumber' => 'eksternal',
            ]);

        } catch (\Exception $e) {
            \DB::rollBack();
            Log::error('Error saat sync daftar barang: '.$e->getMessage());
            Log::error($e->getTraceAsString());

            return response()->json([
                'success' => false,
                'message' => 'Gagal melakukan sinkronisasi: '.$e->getMessage(),
            ], 500);
        }
    }
}
