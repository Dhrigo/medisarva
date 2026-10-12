<?php

namespace App\Http\Controllers\Module\Gudang;

use App\Http\Controllers\Controller;
use App\Models\Module\Gudang\Data_Barang_Keluar;
use App\Models\Module\Gudang\Permintaan_Barang;
use App\Models\Module\Gudang\Permintaan_Barang_Detail;
use App\Models\Module\Gudang\Permintaan_Barang_Konfirmasi;
use App\Models\Module\Gudang\Stok_Barang;
use App\Models\Module\Gudang\Stok_Inventaris;
use App\Models\Module\Master\Data\Gudang\Daftar_Barang;
use App\Models\Module\Master\Data\Gudang\Daftar_Harga_Jual;
use App\Models\Module\Master\Data\Gudang\Setting_Harga_Jual_Utama;
use App\Models\Settings\Web_Setting;
use App\Services\PermintaanBarangWebSocketService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class Daftar_Permintaan_Barang_Controller extends Controller
{
    protected $webSocketService;

    public function __construct(PermintaanBarangWebSocketService $webSocketService)
    {
        $this->webSocketService = $webSocketService;
    }

    /**
     * Get clinic URL based on clinic code from environment variables
     */
    private function getKlinikUrl($kodeKlinik)
    {
        $envKey = 'KLINIK_'.strtoupper($kodeKlinik);

        $url = env($envKey, env('KLINIK_URL', null));
        
        if (!$url) {
            Log::error("URL untuk klinik {$kodeKlinik} tidak ditemukan di environment. Env key: {$envKey}");
        }

        return $url;
    }

    /**
     * KONSEP BARU: Hanya Master yang dapat mengakses daftar permintaan
     */
    public function index(Request $request)
    {
        $webSetting = Web_Setting::first();
        if (! $webSetting || $webSetting->is_gudangutama_active != 1) {
            return Inertia::render('errors/unauthorized', [
                'title' => 'Akses Ditolak',
                'message' => 'Hanya Master Gudang yang dapat mengakses halaman ini!',
            ]);
        }

        $title = 'Master Gudang - Daftar Permintaan Barang';

        $permintaan = Permintaan_Barang::select('kode_request', 'tanggal_input', 'nama_klinik', 'kode_klinik', 'status')
            ->orderBy('tanggal_input', 'desc')
            ->get();

        $dabar = Daftar_Barang::all();

        $data_kirim = Permintaan_Barang_Konfirmasi::select('kode_request', 'tanggal_request', 'nama_klinik')
            ->orderBy('tanggal_request', 'desc')
            ->get();

        return Inertia::render('module/gudang/daftar-permintaan-barang/index', [
            'title' => $title,
            'permintaan' => $permintaan,
            'dabar' => $dabar,
            'isMaster' => true,
            'webSetting' => $webSetting,
        ]);
    }

    /**
     * KONSEP BARU: Hanya Master yang dapat mengkonfirmasi permintaan
     */
    public function konfirmasi(Request $request)
    {
        $webSetting = Web_Setting::first();
        if (! $webSetting || $webSetting->is_gudangutama_active != 1) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya Master Gudang yang dapat mengkonfirmasi permintaan!',
            ], 403);
        }

        $request->validate([
            'detail_kode_request' => 'required|string',
            'detail_tanggal' => 'required|string',
        ]);

        try {
            $found = Permintaan_Barang::where('kode_request', $request->input('detail_kode_request'))
                ->where('tanggal_input', $request->input('detail_tanggal'))
                ->first();

            if (! $found) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data tidak valid atau tidak ditemukan!',
                ], 404);
            }

            $found->update([
                'status' => 1,
            ]);
            $notifyKlinik = ['called' => false];

            if ($found->kode_klinik !== $webSetting->kode_klinik) {
                try {
                    $apiKey = env('GUDANG_API_KEY', 'tes');
                    $baseUrl = $this->getKlinikUrl($found->kode_klinik);

                    if (! $baseUrl) {
                        throw new \Exception("URL untuk klinik {$found->kode_klinik} tidak ditemukan di environment");
                    }



                    $apiKey = trim($apiKey);
                    $url = rtrim($baseUrl, '/').'/api/gudang-klinik/konfirmasi-permintaan';

                    $payload = [
                        'kode_request' => $found->kode_request,
                        'tanggal_input' => $found->tanggal_input,
                        'kode_klinik' => $found->kode_klinik,
                        'nama_klinik' => $found->nama_klinik,
                    ];

                    $httpRequest = Http::withHeaders([
                        'X-Gudang-API-Key' => $apiKey,
                        'Accept' => 'application/json',
                        'Content-Type' => 'application/json',
                    ])
                        ->timeout(15);

                    if (app()->environment('local') || app()->environment('development')) {
                        $httpRequest = $httpRequest->withoutVerifying();
                    }

                    $response = $httpRequest->post($url, $payload);

                    $notifyKlinik['called'] = true;
                    $notifyKlinik['url'] = $url;
                    $notifyKlinik['status'] = $response->status();
                    $notifyKlinik['success'] = $response->successful();

                    if (!$response->successful()) {
                        Log::error('Konfirmasi ke Klinik gagal', [
                            'kode_request' => $found->kode_request,
                            'status' => $response->status(),
                            'response' => $response->body(),
                            'url' => $url,
                        ]);
                    }
                } catch (\Exception $apiException) {
                    Log::error('Error saat mengirim konfirmasi ke Klinik', [
                        'kode_request' => $found->kode_request,
                        'error' => $apiException->getMessage(),
                        'url' => $url ?? 'unknown',
                    ]);
                    $notifyKlinik['error'] = $apiException->getMessage();
                }
            } else {
                // Jika sama, tidak perlu mengirim notifikasi karena permintaan dari klinik yang sama

                $notifyKlinik['skipped'] = true;
                $notifyKlinik['reason'] = 'Kode klinik sama dengan web_setting, tidak perlu notifikasi eksternal';
            }

            return response()->json([
                'success' => true,
                'message' => 'Permintaan berhasil dikonfirmasi',
                'data' => $found,
                'notify_klinik' => $notifyKlinik,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat konfirmasi data!',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get harga dasar obat dari daftar_harga_juals
     */
    public function getHargaDasar($kode_obat)
    {
        try {
            $tanggalHariIni = Carbon::today();
            $settingUtama = Setting_Harga_Jual_Utama::first();
            $jumlahWaktu = (int) ($settingUtama->setting_waktu ?? 0);
            $satuanWaktu = strtolower(trim((string) ($settingUtama->satuan_waktu ?? '')));

            $tanggalMulai = null;
            if ($jumlahWaktu > 0) {
                if ($satuanWaktu === 'minggu') {
                    $tanggalMulai = $tanggalHariIni->copy()->subWeeks($jumlahWaktu);
                } elseif ($satuanWaktu === 'bulan') {
                    $tanggalMulai = $tanggalHariIni->copy()->subMonths($jumlahWaktu);
                } elseif ($satuanWaktu === 'tahun') {
                    $tanggalMulai = $tanggalHariIni->copy()->subYears($jumlahWaktu);
                }
            }

            if ($tanggalMulai === null) {
                $tanggalMulai = $tanggalHariIni->copy()->subMonths(3);
            }

            $harga = Daftar_Harga_Jual::where('kode_obat_alkes', $kode_obat)
                ->where('jenis', 'utama')
                ->whereBetween('tanggal_obat_masuk', [$tanggalMulai, $tanggalHariIni])
                ->max('harga_dasar');

            return response()->json([
                'success' => true,
                'harga_dasar' => $harga,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * KONSEP BARU: Hanya Master yang dapat melihat detail permintaan
     */
    public function getDetail($kode_request)
    {
        try {
            $webSetting = Web_Setting::first();
            if (! $webSetting || $webSetting->is_gudangutama_active != 1) {
                return response()->json([
                    'success' => false,
                    'message' => 'Hanya Master Gudang yang dapat melihat detail permintaan!',
                ], 403);
            }


            $details = collect();

            if (! empty($kode_request)) {
                $permintaan = Permintaan_Barang::where('kode_request', $kode_request)->first();

                if ($permintaan && $permintaan->status == 2) {

                    
                    $details = Data_Barang_Keluar::where('kode_request', $kode_request)
                        ->select('kode_obat_alkes', 'nama_obat_alkes', 'qty')
                        ->get();

                    $details = $details->map(function ($item) {
                        $barang = Daftar_Barang::where('kode', $item->kode_obat_alkes)->first();
                        $jenisBarang = $barang ? ($barang->jenis_barang ?? 'obat') : 'obat';

                        return [
                            'kode_barang' => $item->kode_obat_alkes,
                            'nama_barang' => $item->nama_obat_alkes,
                            'jumlah' => (int) $item->qty,
                            'jenis_barang' => $jenisBarang,
                            'stock_tersedia' => null,
                            'stok_minimal' => null,
                            'stok_tersedia_dikurangi_minimal' => null,
                            'cukup_stok' => true,
                        ];
                    });
                } else {
                    $details = Permintaan_Barang_Detail::where('kode_request', $kode_request)
                        ->select('kode_obat_alkes', 'nama_obat_alkes', 'qty', 'jenis_barang')
                        ->get();

                    $details = $details->map(function ($item) {
                        $barang = Daftar_Barang::where('kode', $item->kode_obat_alkes)->first();
                        $stokMinimal = $barang ? (int) ($barang->stok_minimal ?? 0) : 0;

                        if ($item->jenis_barang === 'inventaris') {
                            $totalStock = Stok_Inventaris::where('kode_barang', $item->kode_obat_alkes)
                                ->where('qty_barang', '>', 0)
                                ->sum('qty_barang');
                        } else {
                            $totalStock = Stok_Barang::where('kode_obat_alkes', $item->kode_obat_alkes)
                                ->where('qty', '>', 0)
                                ->sum('qty');
                        }

                        $totalStock = (int) $totalStock;
                        $stokMinimal = (int) $stokMinimal;

                        $availableStock = max(0, $totalStock - $stokMinimal);

                        return [
                            'kode_barang' => $item->kode_obat_alkes,
                            'nama_barang' => $item->nama_obat_alkes,
                            'jumlah' => (int) $item->qty,
                            'jenis_barang' => $item->jenis_barang,
                            'stock_tersedia' => $totalStock,
                            'stok_minimal' => $stokMinimal,
                            'stok_tersedia_dikurangi_minimal' => $availableStock,
                            'cukup_stok' => $availableStock >= (int) $item->qty,
                        ];
                    });
                }
            }

            return response()->json([
                'success' => true,
                'details' => $details,
                'isMaster' => true,
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching details for kode_request: '.$kode_request.' - '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil detail data!',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * KONSEP BARU: Hanya Master yang dapat memproses permintaan dan mengurangi stok
     */
    public function prosesPermintaan(Request $request)
    {
        $webSetting = Web_Setting::first();
        if (! $webSetting || $webSetting->is_gudangutama_active != 1) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya Master Gudang yang dapat memproses permintaan!',
            ], 403);
        }

        try {
            $items = $request->input('items');
            $kodeRequest = $request->input('kode_request');
            $tanggalRequest = $request->input('tanggal_request');
            $namaKlinik = $request->input('nama_klinik');

            if (empty($items) || ! is_array($items)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data item tidak valid atau kosong!',
                ], 400);
            }

            $found = Permintaan_Barang::where('kode_request', $kodeRequest)
                ->where('tanggal_input', $tanggalRequest)
                ->first();

            if (! $found) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data tidak valid atau tidak ditemukan!',
                ], 404);
            }

            // Use database transaction to ensure data consistency
            return DB::transaction(function () use ($items, $kodeRequest, $tanggalRequest, $namaKlinik, $found) {
                foreach ($items as $item) {
                    $kodeObat = $item['kode_obat'];
                    $jumlahDibutuhkan = intval($item['jumlah']);
                    $jenisBarang = $item['jenis_barang'] ?? 'obat';

                    if ($jumlahDibutuhkan <= 0) {
                        continue;
                    }

                    $barang = Daftar_Barang::where('kode', $kodeObat)->first();
                    $stokMinimal = $barang ? (int) ($barang->stok_minimal ?? 0) : 0;

                    if ($jenisBarang === 'inventaris') {
                        $query = Stok_Inventaris::where('kode_barang', $kodeObat)
                            ->where('qty_barang', '>', 0);
                        $stokList = $query->get();
                        $totalTersedia = $stokList->sum('qty_barang');
                    } else {
                        $query = Stok_Barang::where('kode_obat_alkes', $kodeObat)
                            ->where('qty', '>', 0)
                            ->orderBy('tanggal_terima_obat', 'asc');
                        $stokList = $query->get();
                        $totalTersedia = $stokList->sum('qty');
                    }

                    $availableStock = max(0, $totalTersedia - $stokMinimal);

                    if ($availableStock < $jumlahDibutuhkan) {
                        $jenisBarangLabel = $jenisBarang === 'inventaris' ? 'inventaris' : 'obat/alkes';

                        return response()->json([
                            'success' => false,
                            'message' => "Stok tidak cukup untuk {$jenisBarangLabel} dengan kode {$kodeObat}. Dibutuhkan: {$jumlahDibutuhkan}, tersedia (dikurangi stok minimal): {$availableStock}",
                        ], 422);
                    }
                }

                $found->update([
                    'status' => 2,
                ]);

                // Broadcast WebSocket event untuk memberitahu client bahwa permintaan sedang diproses
                $this->webSocketService->broadcastKonfirmasi([
                    'kode_request' => $kodeRequest,
                    'kode_klinik' => $found->kode_klinik,
                    'nama_klinik' => $namaKlinik,
                    'status' => 2,
                    'tanggal_request' => $tanggalRequest,
                    'source' => 'master_processing',
                ]);

                $processedItems = [];

                foreach ($items as $item) {
                    $kodeObat = $item['kode_obat'];
                    $jumlahDibutuhkan = intval($item['jumlah']);
                    $jenisBarang = $item['jenis_barang'] ?? 'obat';

                    $hargaDasarRaw = $item['harga_dasar'];
                    $hargaDasar = intval(str_replace(['Rp', '.', ' '], '', $hargaDasarRaw));

                    if ($jumlahDibutuhkan <= 0) {
                        continue;
                    }

                    if ($jenisBarang === 'inventaris') {
                        $query = Stok_Inventaris::where('kode_barang', $kodeObat)
                            ->where('qty_barang', '>', 0);
                        $stokList = $query->get();

                        foreach ($stokList as $stok) {
                            if ($jumlahDibutuhkan <= 0) {
                                break;
                            }

                            $ambil = min($stok->qty_barang, $jumlahDibutuhkan);

                            $stok->qty_barang -= $ambil;
                            $stok->save();

                            $jumlahDibutuhkan -= $ambil;

                            Data_Barang_Keluar::create([
                                'kode_request' => $kodeRequest,
                                'nama_klinik' => $namaKlinik,
                                'tanggal_request' => $tanggalRequest,
                                'kode_obat_alkes' => $kodeObat,
                                'nama_obat_alkes' => $stok->nama_barang,
                                'harga_dasar' => $hargaDasar,
                                'qty' => $ambil,
                                'tanggal_terima_obat' => $stok->tanggal_pembelian,
                                'expired' => null,
                            ]);

                            Permintaan_Barang_Konfirmasi::create([
                                'kode_request' => $kodeRequest,
                                'nama_klinik' => $namaKlinik,
                                'tanggal_request' => $tanggalRequest,
                                'kode_obat_alkes' => $kodeObat,
                                'nama_obat_alkes' => $stok->nama_barang,
                                'harga_dasar' => $hargaDasar,
                                'qty' => $ambil,
                                'jenis_barang' => $jenisBarang,
                                'tanggal_terima_obat' => $stok->tanggal_pembelian,
                                'expired' => null,
                            ]);

                            $processedItems[] = [
                                'kode_obat' => $kodeObat,
                                'nama_obat_alkes' => $stok->nama_barang,
                                'jumlah' => $ambil,
                                'jenis_barang' => $jenisBarang,
                                'harga_dasar' => $hargaDasar,
                                'tanggal_terima_obat' => $stok->tanggal_pembelian,
                                'expired' => null,
                            ];
                        }
                    } else {
                        $query = Stok_Barang::where('kode_obat_alkes', $kodeObat)
                            ->where('qty', '>', 0)
                            ->orderBy('tanggal_terima_obat', 'asc');
                        $stokList = $query->get();

                        foreach ($stokList as $stok) {
                            if ($jumlahDibutuhkan <= 0) {
                                break;
                            }

                            $ambil = min($stok->qty, $jumlahDibutuhkan);

                            $stok->qty -= $ambil;
                            $stok->save();

                            $jumlahDibutuhkan -= $ambil;

                            Data_Barang_Keluar::create([
                                'kode_request' => $kodeRequest,
                                'nama_klinik' => $namaKlinik,
                                'tanggal_request' => $tanggalRequest,
                                'kode_obat_alkes' => $kodeObat,
                                'nama_obat_alkes' => $stok->nama_obat_alkes,
                                'harga_dasar' => $hargaDasar,
                                'qty' => $ambil,
                                'tanggal_terima_obat' => $stok->tanggal_terima_obat,
                                'expired' => $stok->expired,
                            ]);

                            Permintaan_Barang_Konfirmasi::create([
                                'kode_request' => $kodeRequest,
                                'nama_klinik' => $namaKlinik,
                                'tanggal_request' => $tanggalRequest,
                                'kode_obat_alkes' => $kodeObat,
                                'nama_obat_alkes' => $stok->nama_obat_alkes,
                                'harga_dasar' => $hargaDasar,
                                'qty' => $ambil,
                                'jenis_barang' => $jenisBarang,
                                'tanggal_terima_obat' => $stok->tanggal_terima_obat,
                                'expired' => $stok->expired,
                            ]);

                            $processedItems[] = [
                                'kode_obat' => $kodeObat,
                                'nama_obat_alkes' => $stok->nama_obat_alkes,
                                'jumlah' => $ambil,
                                'jenis_barang' => $jenisBarang,
                                'harga_dasar' => $hargaDasar,
                                'tanggal_terima_obat' => $stok->tanggal_terima_obat,
                                'expired' => $stok->expired,
                            ];
                        }
                    }
                }

                // Broadcast WebSocket event untuk memberitahu client bahwa barang sudah diproses
                $this->webSocketService->broadcastPengiriman([
                    'kode_request' => $kodeRequest,
                    'kode_klinik' => $found->kode_klinik,
                    'nama_klinik' => $namaKlinik,
                    'status' => 2,
                    'tanggal_request' => $tanggalRequest,
                    'items' => $items,
                    'source' => 'master_processed',
                ]);

                // Kirim data ke API klinik
                try {
                    $apiKey = env('GUDANG_API_KEY', 'tes');
                    $baseUrl = $this->getKlinikUrl($found->kode_klinik);

                    if (! $baseUrl) {
                        throw new \Exception("URL untuk klinik {$found->kode_klinik} tidak ditemukan di environment");
                    }
                    
                    // Log untuk debugging

                    
                    // Trim whitespace dari API key
                    $apiKey = trim($apiKey);

                    $url = "{$baseUrl}/api/gudang-klinik/proses-permintaan-klinik";

                    $httpRequest = Http::withHeaders([
                        'X-Gudang-API-Key' => "{$apiKey}",
                        'Accept' => 'application/json',
                        'Content-Type' => 'application/json',
                    ])
                        ->timeout(15);

                    if (app()->environment('local') || app()->environment('development')) {
                        $httpRequest = $httpRequest->withoutVerifying();
                    }

                    $apiResponse = $httpRequest->post($url, [
                        'items' => $processedItems,
                        'kode_request' => $kodeRequest,
                        'tanggal_request' => $tanggalRequest,
                        'nama_klinik' => $namaKlinik,
                    ]);

                    if (!$apiResponse->successful()) {
                        Log::error('Gagal mengirim data ke API klinik', [
                            'kode_request' => $kodeRequest,
                            'status' => $apiResponse->status(),
                            'response' => $apiResponse->body(),
                            'url' => $url,
                        ]);
                    }
                } catch (\Exception $apiException) {
                    Log::error('Error saat mengirim data ke API klinik', [
                        'kode_request' => $kodeRequest,
                        'error' => $apiException->getMessage(),
                        'url' => $url ?? 'unknown',
                    ]);
                }

                return response()->json([
                    'success' => true,
                    'message' => 'Permintaan berhasil diproses dan client telah diberitahu!',
                    'data' => $kodeRequest,
                ], 201);
            });
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat memproses permintaan!',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function generatePdf($kodeRequest)
    {
        $data = Permintaan_Barang_Konfirmasi::where('kode_request', $kodeRequest)->get();

        $data_sendiri = Permintaan_Barang_Konfirmasi::where('kode_request', $kodeRequest)
            ->select('kode_request', 'nama_klinik', 'tanggal_request')
            ->first();

        $total_invoice = $data->count();

        $webSetting = Web_Setting::first();

        $profileImage = \App\Models\Settings\Web_Setting::value('profile_image');
        if (! empty($profileImage)) {
            $logoPath = 'setting/'.ltrim($profileImage, '/\\');
            if (! file_exists(public_path($logoPath))) {
                $logoPath = 'profile/default.png';
            }
        } else {
            $logoPath = 'profile/default.png';
        }

        $viewData = compact('data', 'data_sendiri', 'total_invoice', 'logoPath', 'webSetting');
        $pdf = Pdf::loadView('pdf.faktur_pengiriman', $viewData)->setPaper('a4', 'landscape');

        return $pdf->stream('faktur_pengiriman_'.$kodeRequest.'.pdf');
    }

    public function getStok($kode_obat, Request $request)
    {
        try {
            $gudangUtamaAktif = \DB::table('web_settings')
                ->value('is_gudangutama_active');

            $apiKey = env('GUDANG_API_KEY', 'tes');
            $baseUrl = env('GUDANG_UTAMA_URL', 'http://100.106.124.18:80');
            
            // Log untuk debugging API key

            
            // Trim whitespace dari API key
            $apiKey = trim($apiKey);
            
            // Bersihkan karakter tidak terlihat di awal dan akhir
            $apiKey = trim($apiKey);
            
            // Debugging tambahan untuk memastikan API key

            
            // Jika gudang utama tidak aktif (gudang_utama = 0), ambil dari API gudang utama eksternal
            if (!$gudangUtamaAktif && $apiKey && $baseUrl) {

                
                $url = "{$baseUrl}/api/gudang-utama/stok/{$kode_obat}";
                
                // Gunakan format header kedua (X-Gudang-API-Key) yang benar

                
                $httpRequest = Http::withHeaders([
                    'X-Gudang-API-Key' => "{$apiKey}",
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json',
                ])
                    ->timeout(15);

                // Nonaktifkan verifikasi SSL hanya di development
                if (app()->environment('local') || app()->environment('development')) {
                    $httpRequest = $httpRequest->withoutVerifying();
                }

                $response = $httpRequest->get($url);

                if ($response->successful()) {
                    return $response->json();
                }
                
                // Log error jika API gagal
                \Log::error("API gudang utama eksternal gagal: " . $response->status());
                \Log::error("Response body: " . $response->body());
                \Log::error("Request headers: X-Gudang-API-Key " . substr($apiKey, 0, 10) . '...');
                \Log::error("Request URL: " . $url);
                
                // Jika error otentikasi, jangan lanjut ke fallback lokal
                if ($response->status() == 401 || $response->status() == 403) {
                    return response()->json([
                        'success' => false,
                        'error' => 'Unauthorized',
                        'message' => 'API key tidak valid untuk mengakses gudang utama. Status: '.$response->status(),
                        'sumber' => 'eksternal',
                    ], 401);
                }
            }

            // Jika gudang utama aktif (gudang_utama = 1) atau API eksternal gagal, ambil dari database lokal

            $stok = Stok_Barang::where('kode_obat_alkes', $kode_obat)->first();

            if ($stok) {
                return response()->json([
                    'success' => true,
                    'data' => [
                        'kode_obat' => $stok->kode_obat_alkes,
                        'nama_obat' => $stok->nama_obat_alkes,
                        'stok' => $stok->qty,
                        'expired' => $stok->expired,
                        'satuan' => $stok->satuan ?? null,
                        'sumber' => 'lokal',
                    ],
                ]);
            }

            return response()->json([
                'success' => false,
                'error' => 'Data stok tidak ditemukan',
                'sumber' => 'lokal',
            ], 404);

        } catch (\Exception $e) {
            \Log::error('Error saat mengambil data stok: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'error' => 'Tidak dapat terhubung ke server gudang',
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
