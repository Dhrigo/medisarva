<?php

namespace App\Http\Controllers\Module\Gudang;

use App\Http\Controllers\Controller;
use App\Models\Module\Gudang\Permintaan_Barang;
use App\Models\Module\Gudang\Permintaan_Barang_Detail;
use App\Models\Module\Gudang\Permintaan_Barang_Konfirmasi;
use App\Models\Module\Gudang\Stok_Barang;
use App\Models\Module\Gudang\Stok_Inventaris;
use App\Models\Module\Gudang\Stok_Inventaris_Klinik;
use App\Models\Module\Gudang\Stok_Obat_Klinik;
use App\Models\Module\Master\Data\Gudang\Daftar_Barang;
use App\Models\Module\Master\Data\Gudang\Daftar_Harga_Jual_Klinik;
use App\Models\Module\Master\Data\Gudang\Setting_Harga_Jual;
use App\Models\Settings\Web_Setting;
use App\Services\PermintaanBarangWebSocketService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class Permintaan_Barang_Controller extends Controller
{
    protected $webSocketService;

    public function __construct(PermintaanBarangWebSocketService $webSocketService)
    {
        $this->webSocketService = $webSocketService;
    }

    public function index()
    {
        $title = 'Request Stok Obat Alkes';

        $dabar = Daftar_Barang::all();

        $webSetting = Web_Setting::first();
        $kodeKlinik = $webSetting->kode_klinik ?? '';
        $namaKlinik = $webSetting->nama ?? '';

        if ($webSetting && $webSetting->is_gudangutama_active == 1) {
            $title = 'Master Gudang - Request Stok Obat Alkes';

            $request = Permintaan_Barang::select('kode_request', 'tanggal_input', 'nama_klinik', 'kode_klinik', 'status')
                ->where('kode_request', 'like', $kodeKlinik.'%')
                ->orderBy('tanggal_input', 'desc')
                ->get();

            $data_kirim = Permintaan_Barang_Konfirmasi::select('kode_request', 'tanggal_request', 'nama_klinik')
                ->where('kode_request', 'like', $kodeKlinik.'%')
                ->orderBy('tanggal_request', 'desc')
                ->get();
        } elseif ($webSetting && $webSetting->is_gudangutama_active == 0) {
            $title = 'Client - Request Stok Obat Alkes';

            $request = Permintaan_Barang::select('kode_request', 'tanggal_input', 'nama_klinik', 'kode_klinik', 'status')
                ->where('kode_request', 'like', $kodeKlinik.'%')
                ->orderBy('tanggal_input', 'desc')
                ->get();

            $data_kirim = Permintaan_Barang_Konfirmasi::select('kode_request', 'tanggal_request', 'nama_klinik')
                ->where('kode_request', 'like', $kodeKlinik.'%')
                ->orderBy('tanggal_request', 'desc')
                ->get();
        } else {
            $request = collect();
            $data_kirim = collect();
        }

        return Inertia::render('module/gudang/permintaan-barang/index', [
            'title' => $title,
            'dabar' => $dabar,
            'request' => $request,
            'data_kirim' => $data_kirim,
            'webSetting' => $webSetting,
            'isMaster' => $webSetting && $webSetting->is_gudangutama_active == 1,
        ]);
    }

    public function store(Request $request)
    {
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

            $gudangUtamaAktif = \DB::table('web_settings')
                ->value('is_gudangutama_active');

            if ($gudangUtamaAktif) {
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
                        return redirect()->back()->with([
                            'error' => 'Gagal menyimpan item ke-'.($index + 1).': '.$e->getMessage(),
                        ]);
                    }
                }

                $this->webSocketService->broadcastPermintaanBaru([
                    'kode_request' => $validatedData['kode_request'],
                    'kode_klinik' => $validatedData['kode_klinik'],
                    'nama_klinik' => $validatedData['nama_klinik'],
                    'status' => $validatedData['status'],
                    'tanggal_input' => now(),
                    'items' => $validatedData['items'],
                    'source' => 'client_request',
                ]);

                return redirect()->back()->with([
                    'success' => 'Permintaan barang berhasil dibuat dan dikirim ke Master Gudang!',
                ]);
            } else {
                $apiKey = env('GUDANG_API_KEY', null);
                $baseUrl = env('GUDANG_UTAMA_URL', 'http://100.106.124.18:80');

                if (! $apiKey || ! $baseUrl) {
                    return redirect()->back()->with([
                        'error' => 'Konfigurasi API gudang utama tidak ditemukan!',
                    ]);
                }

                $url = "{$baseUrl}/api/gudang-utama/permintaan-barang";

                \Log::info("Mengirim permintaan barang ke API gudang utama: {$url}");
                \Log::info('Mengirim data: '.json_encode($validatedData));
                \Log::info('Menggunakan API key: '.substr($apiKey, 0, 10).'...');
                \Log::info("Base URL: {$baseUrl}");

                // Cek apakah URL mengarah ke diri sendiri (rekursi)
                $currentUrl = request()->getSchemeAndHttpHost();
                if (trim($baseUrl, '/') === trim($currentUrl, '/')) {
                    \Log::error("Rekursi terdeteksi! Base URL mengarah ke diri sendiri: {$baseUrl}");

                    return redirect()->back()->with([
                        'error' => 'Konfigurasi URL gudang utama salah. Tidak boleh mengarah ke sistem ini sendiri!',
                    ]);
                }

                // Tambahkan pengecekan redirect
                $httpRequest = Http::withHeaders([
                    'X-Gudang-API-Key' => "{$apiKey}",
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json',
                ])
                    ->withOptions([
                        'allow_redirects' => [
                            'max' => 5,
                            'strict' => true,
                            'referer' => true,
                            'protocols' => ['http', 'https'],
                            'track_redirects' => true,
                        ],
                    ])
                    ->timeout(15);

                if (app()->environment('local') || app()->environment('development')) {
                    $httpRequest = $httpRequest->withoutVerifying();
                }

                $response = $httpRequest->post(trim($url), $validatedData);

                // Cek apakah terjadi redirect
                if ($response->status() >= 300 && $response->status() < 400) {
                    $redirectUrl = $response->header('Location');
                    if ($redirectUrl) {
                        $response = $httpRequest->post($redirectUrl, $validatedData);
                    }
                }

                if ($response->successful()) {
                    $responseData = $response->json();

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
                            \Log::error('Gagal menyimpan item lokal ke-'.($index + 1).': '.$e->getMessage());
                        }
                    }

                    return redirect()->back()->with([
                        'success' => 'Permintaan barang berhasil dikirim ke gudang utama!',
                    ]);
                } else {
                    \Log::error('Gagal mengirim permintaan barang ke API gudang utama. Status: '.$response->status().', Body: '.$response->body());

                    if ($response->status() == 405) {
                        \Log::error('Method not allowed. Kemungkinan rekursi atau konflik route.');

                        return redirect()->back()->with([
                            'error' => 'Gagal mengirim permintaan barang ke gudang utama. Kemungkinan konfigurasi URL salah atau terjadi rekursi.',
                        ]);
                    }

                    return redirect()->back()->with([
                        'error' => 'Gagal mengirim permintaan barang ke gudang utama. Status: '.$response->status(),
                    ]);
                }
            }
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->errors())->with([
                'error' => 'Permintaan barang gagal dibuat!',
            ]);
        } catch (\Exception $e) {
            \Log::error('Error saat menyimpan permintaan barang: '.$e->getMessage());

            return redirect()->back()->with([
                'error' => 'Terjadi kesalahan saat menyimpan permintaan barang: '.$e->getMessage(),
            ]);
        }
    }

    /**
     * Get detail of a specific permintaan barang.
     *
     * @param  string  $kode_request
     * @return JsonResponse
     */
    public function getDetail($kode_request)
    {
        try {
            $webSetting = Web_Setting::first();

            if ($webSetting && $webSetting->is_gudangutama_active == 1) {
                $details = Permintaan_Barang_Detail::where('kode_request', $kode_request)
                    ->select(
                        'kode_obat_alkes as kode_barang',
                        'nama_obat_alkes as nama_barang',
                        'qty as jumlah',
                        'jenis_barang'
                    )
                    ->get();

                return response()->json([
                    'success' => true,
                    'kode_request' => $kode_request,
                    'details' => $details,
                    'isMaster' => true,
                ]);
            } elseif ($webSetting && $webSetting->is_gudangutama_active == 0) {
                $permintaan = Permintaan_Barang::where('kode_request', $kode_request)
                    ->where('kode_klinik', $webSetting->kode_klinik)
                    ->first();

                if (! $permintaan) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Anda hanya dapat melihat detail permintaan Anda sendiri!',
                    ], 403);
                }

                $details = Permintaan_Barang_Detail::where('kode_request', $kode_request)
                    ->select(
                        'kode_obat_alkes as kode_barang',
                        'nama_obat_alkes as nama_barang',
                        'qty as jumlah',
                        'jenis_barang'
                    )
                    ->get();

                return response()->json([
                    'success' => true,
                    'kode_request' => $kode_request,
                    'details' => $details,
                    'isMaster' => false,
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Pengaturan sistem tidak valid!',
                ], 404);
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil detail permintaan barang! '.$e->getMessage(),
            ], 500);
        }
    }

    // API Get Last Kode Request
    public function getLastKode()
    {
        $webSetting = Web_Setting::first();

        if (! $webSetting || empty($webSetting->kode_klinik)) {
            return response()->json([
                'success' => false,
                'message' => 'Kode klinik belum diatur. Silakan atur kode klinik terlebih dahulu di pengaturan web.',
            ], 400);
        }

        $kodeKlinik = $webSetting->kode_klinik;
        $tanggal = now()->format('Ymd');

        $last = Permintaan_Barang::where('kode_klinik', $kodeKlinik)
            ->where('kode_request', 'like', "{$kodeKlinik}-{$tanggal}-%")
            ->orderByDesc('kode_request')
            ->first();

        $lastNumber = $last ? (int) substr($last->kode_request, -5) : 0;
        $nextNumber = $lastNumber + 1;
        $kodeBaru = $kodeKlinik.'-'.$tanggal.'-'.str_pad($nextNumber, 5, '0', STR_PAD_LEFT);

        return response()->json([
            'success' => true,
            'kode_request' => $kodeBaru,
        ]);
    }

    /**
     * Get detail of a specific permintaan barang konfirmasi.
     *
     * @param  string  $kodeRequest
     * @return JsonResponse
     */
    public function getDetailKonfirmasi($kodeRequest)
    {
        try {
            $webSetting = Web_Setting::first();

            if ($webSetting && $webSetting->is_gudangutama_active == 1) {
                $details = Permintaan_Barang_Konfirmasi::where('kode_request', $kodeRequest)
                    ->get();
            } elseif ($webSetting && $webSetting->is_gudangutama_active == 0) {
                $details = Permintaan_Barang_Konfirmasi::where('kode_request', $kodeRequest)
                    ->where('nama_klinik', $webSetting->nama)
                    ->get();
            } else {
                $details = collect();
            }

            return response()->json([
                'success' => true,
                'details' => $details,
                'isMaster' => $webSetting && $webSetting->is_gudangutama_active == 1,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil detail konfirmasi: '.$e->getMessage(),
                'details' => [],
            ], 500);
        }
    }

    public function terimaData(Request $request)
    {
        try {
            $kodeRequest = $request->input('kode_request');
            $items = $request->input('items');

            if (empty($kodeRequest) || empty($items) || ! is_array($items)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data tidak valid!',
                ], 400);
            }

            $webSetting = Web_Setting::first();

            return DB::transaction(function () use ($kodeRequest, $items) {
                $permintaan = Permintaan_Barang::where('kode_request', $kodeRequest)->first();

                if (! $permintaan) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Data permintaan tidak ditemukan!',
                    ], 404);
                }

                $itemIds = collect($items)
                    ->map(function ($i) {
                        return is_array($i) ? ($i['id'] ?? null) : null;
                    })
                    ->filter()
                    ->values();

                $konfirmasiQuery = Permintaan_Barang_Konfirmasi::where('kode_request', $kodeRequest);
                $konfirmasiToProcess = $itemIds->isNotEmpty()
                    ? $konfirmasiQuery->whereIn('id', $itemIds)->get()
                    : $konfirmasiQuery->get();

                foreach ($konfirmasiToProcess as $konfirmasi) {
                    $jenisBarang = $konfirmasi->jenis_barang ?? 'obat';
                    $kodeObatAlkes = $konfirmasi->kode_obat_alkes;
                    $namaObatAlkes = $konfirmasi->nama_obat_alkes;
                    $qty = $konfirmasi->qty ?? 0;
                    $expired = $konfirmasi->expired ?? null;

                    if ($qty <= 0) {
                        continue;
                    }

                    if ($jenisBarang === 'inventaris') {
                        Stok_Inventaris_Klinik::create([
                            'kode_pembelian' => $kodeRequest,
                            'kode_barang' => $kodeObatAlkes,
                            'nama_barang' => $namaObatAlkes,
                            'kategori_barang' => 'inventaris',
                            'jenis_barang' => 'inventaris',
                            'qty_barang' => $qty,
                            'harga_barang' => '0',
                            'tanggal_pembelian' => now()->toDateString(),
                            'detail_barang' => 'Pembelian inventaris',
                        ]);
                    } else {
                        Stok_Obat_Klinik::create([
                            'kode_klinik' => $permintaan->kode_klinik,
                            'nama_klinik' => $permintaan->nama_klinik,
                            'kode_obat_alkes' => $kodeObatAlkes,
                            'nama_obat_alkes' => $namaObatAlkes,
                            'qty' => $qty,
                            'tanggal_terima_obat' => now(),
                            'expired' => $expired,
                            'kode_request' => $kodeRequest,
                        ]);
                    }
                }

                $permintaan->update([
                    'status' => 3,
                ]);

                // KONSEP BARU: Broadcast WebSocket event untuk memberitahu master & anggota grup
                $this->webSocketService->broadcastPenerimaan([
                    'kode_request' => $kodeRequest,
                    'kode_klinik' => $permintaan->kode_klinik,
                    'nama_klinik' => $permintaan->nama_klinik,
                    'status' => 3,
                    'items' => $items,
                    'tanggal_terima' => now(),
                    'source' => 'client_receipt',
                ]);

                try {
                    $apiKey = trim((string) env('GUDANG_API_KEY', 'tes'));
                    $gudangUrl = env('GUDANG_UTAMA_URL', 'http://100.106.124.18:82');
                    $statusUrl = rtrim($gudangUrl, '/').'/api/gudang-utama/update-status-permintaan';

                    $statusPayload = [
                        'kode_request' => $kodeRequest,
                        'status' => 3, // 3 = diterima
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

                    $statusResp = $httpRequest->post($statusUrl, $statusPayload);

                } catch (\Throwable $ex) {
                    \Log::error('Client: exception update status ke gudang utama: '.$ex->getMessage());
                }

                $setting = Setting_Harga_Jual::first();

                foreach ($items as $item) {
                    if (($item['jenis_barang'] ?? 'obat') === 'inventaris') {
                        continue;
                    }

                    $harga_dasar = $item['harga_dasar'] ?? 0;

                    $harga_jual_1 = $harga_dasar + ($harga_dasar * ($setting->harga_jual_1 / 100));
                    $harga_jual_2 = $harga_dasar + ($harga_dasar * ($setting->harga_jual_2 / 100));
                    $harga_jual_3 = $harga_dasar + ($harga_dasar * ($setting->harga_jual_3 / 100));

                    Daftar_Harga_Jual_Klinik::create([
                        'kode_obat_alkes' => $item['kode_obat_alkes'],
                        'nama_obat_alkes' => $item['nama_obat_alkes'],
                        'harga_dasar' => $harga_dasar,
                        'harga_jual_1' => $harga_jual_1,
                        'harga_jual_2' => $harga_jual_2,
                        'harga_jual_3' => $harga_jual_3,
                        'diskon' => 0,
                        'ppn' => 0,
                        'tanggal_obat_masuk' => Carbon::now()->toDateString(),
                        'jenis' => 'klinik',
                    ]);
                }

                if ($itemIds->isNotEmpty()) {
                    Permintaan_Barang_Konfirmasi::where('kode_request', $kodeRequest)
                        ->whereIn('id', $itemIds)
                        ->delete();
                } else {
                    Permintaan_Barang_Konfirmasi::where('kode_request', $kodeRequest)->delete();
                }

                $remaining = Permintaan_Barang_Konfirmasi::where('kode_request', $kodeRequest)->count();
                if ($remaining === 0) {
                    $permintaan->update(['status' => 3]);
                }

                return response()->json([
                    'success' => true,
                    'message' => 'Data berhasil diterima dan disimpan!',
                ], 200);
            });
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menyimpan data!',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function tolakData(Request $request, $id = null)
    {
        try {
            $webSetting = Web_Setting::first();
            $isGudangUtama = $webSetting && $webSetting->is_gudangutama_active == 1;

            if ($id) {
                $data = Permintaan_Barang_Konfirmasi::where('id', $id)->first();

                if (! $data) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Data tidak ditemukan.',
                    ], 404);
                }

                if ($isGudangUtama) {
                    if (isset($data->jenis_barang) && $data->jenis_barang === 'inventaris') {
                        Stok_Inventaris::insert([
                            'kode_pembelian' => $data->kode_request ?? 'REJECT-'.now()->format('YmdHis'),
                            'kode_barang' => $data->kode_obat_alkes,
                            'nama_barang' => $data->nama_obat_alkes,
                            'kategori_barang' => $data->kategori_barang ?? 'inventaris',
                            'jenis_barang' => $data->jenis_barang ?? 'inventaris',
                            'qty_barang' => $data->qty,
                            'harga_barang' => $data->harga_dasar ?? '0',
                            'masa_akhir_penggunaan' => $data->expired ?? now()->addYear()->format('Y-m-d'),
                            'tanggal_pembelian' => now()->format('Y-m-d'),
                            'detail_barang' => 'Barang ditolak dari permintaan '.($data->kode_request ?? ''),
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    } else {
                        Stok_Barang::insert([
                            'kode_obat_alkes' => $data->kode_obat_alkes,
                            'nama_obat_alkes' => $data->nama_obat_alkes,
                            'qty' => $data->qty,
                            'tanggal_terima_obat' => $data->tanggal_terima_obat,
                            'expired' => $data->expired,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }

                    Permintaan_Barang_Konfirmasi::where('id', $id)->delete();

                    Permintaan_Barang::where('kode_request', $data->kode_request)
                        ->update(['status' => 4]);
                } else {
                    try {
                        $apiKey = trim((string) env('GUDANG_API_KEY', 'tes'));
                        $gudangUrl = env('GUDANG_UTAMA_URL', 'http://100.106.124.18:82');
                        $statusUrl = rtrim($gudangUrl, '/').'/api/gudang-utama/update-status-permintaan';
                        $statusPayload = [
                            'kode_request' => $data->kode_request,
                            'status' => 4, // 4 = ditolak
                            'items' => [$data],
                        ];

                        $httpRequest = Http::withHeaders([
                            'X-Gudang-API-Key' => $apiKey,
                            'Accept' => 'application/json',
                            'Content-Type' => 'application/json',
                        ])
                            ->timeout(15);

                        // Nonaktifkan verifikasi SSL hanya di development
                        if (app()->environment('local') || app()->environment('development')) {
                            $httpRequest = $httpRequest->withoutVerifying();
                        }

                        $statusResp = $httpRequest->post($statusUrl, $statusPayload);

                        Permintaan_Barang_Konfirmasi::where('id', $id)->delete();

                        Permintaan_Barang::where('kode_request', $data->kode_request)
                            ->update(['status' => 4]);
                    } catch (\Throwable $ex) {
                        \Log::error('Client: exception update status penolakan ke gudang utama: '.$ex->getMessage());

                        return response()->json([
                            'success' => false,
                            'message' => 'Gagal mengirim pengembalian stok ke gudang utama: '.$ex->getMessage(),
                        ], 500);
                    }
                }
            } else {
                $kode_request = $request->input('kode_request');
                $items = $request->input('items', []);

                if (! $kode_request) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Kode request tidak ditemukan.',
                    ], 400);
                }

                $itemIds = collect($items)
                    ->map(function ($i) {
                        return is_array($i) ? ($i['id'] ?? null) : null;
                    })
                    ->filter()
                    ->values();

                $datasQuery = Permintaan_Barang_Konfirmasi::where('kode_request', $kode_request);
                if ($itemIds->isNotEmpty()) {
                    $datasQuery->whereIn('id', $itemIds->all());
                }
                $datas = $datasQuery->get();

                if ($datas->isEmpty()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Data tidak ditemukan.',
                    ], 404);
                }

                if ($isGudangUtama) {
                    foreach ($datas as $data) {
                        if (isset($data->jenis_barang) && $data->jenis_barang === 'inventaris') {
                            Stok_Inventaris::insert([
                                'kode_pembelian' => $data->kode_request ?? 'REJECT-'.now()->format('YmdHis'),
                                'kode_barang' => $data->kode_obat_alkes,
                                'nama_barang' => $data->nama_obat_alkes,
                                'kategori_barang' => $data->kategori_barang ?? 'inventaris',
                                'jenis_barang' => $data->jenis_barang ?? 'inventaris',
                                'qty_barang' => $data->qty,
                                'harga_barang' => $data->harga_dasar ?? '0',
                                'masa_akhir_penggunaan' => $data->expired ?? now()->addYear()->format('Y-m-d'),
                                'tanggal_pembelian' => now()->format('Y-m-d'),
                                'detail_barang' => 'Barang ditolak dari permintaan '.($data->kode_request ?? ''),
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                        } else {
                            Stok_Barang::insert([
                                'kode_obat_alkes' => $data->kode_obat_alkes,
                                'nama_obat_alkes' => $data->nama_obat_alkes,
                                'qty' => $data->qty,
                                'tanggal_terima_obat' => $data->tanggal_terima_obat,
                                'expired' => $data->expired,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                        }
                    }

                    if ($itemIds->isNotEmpty()) {
                        Permintaan_Barang_Konfirmasi::where('kode_request', $kode_request)
                            ->whereIn('id', $itemIds->all())
                            ->delete();
                    } else {
                        Permintaan_Barang_Konfirmasi::where('kode_request', $kode_request)->delete();
                    }

                    Permintaan_Barang::where('kode_request', $kode_request)
                        ->update(['status' => 4]);
                } else {
                    try {
                        $apiKey = trim((string) env('GUDANG_API_KEY', 'tes'));
                        $gudangUrl = env('GUDANG_UTAMA_URL', 'http://100.106.124.18:82');
                        $statusUrl = rtrim($gudangUrl, '/').'/api/gudang-utama/update-status-permintaan';

                        $statusPayload = [
                            'kode_request' => $kode_request,
                            'status' => 4, // 4 = ditolak
                            'items' => $items,
                        ];

                        $httpRequest = Http::withHeaders([
                            'X-Gudang-API-Key' => $apiKey,
                            'Accept' => 'application/json',
                            'Content-Type' => 'application/json',
                        ])
                            ->timeout(15);

                        // Nonaktifkan verifikasi SSL hanya di development
                        if (app()->environment('local') || app()->environment('development')) {
                            $httpRequest = $httpRequest->withoutVerifying();
                        }

                        $statusResp = $httpRequest->post($statusUrl, $statusPayload);

                        if ($itemIds->isNotEmpty()) {
                            Permintaan_Barang_Konfirmasi::where('kode_request', $kode_request)
                                ->whereIn('id', $itemIds->all())
                                ->delete();
                        } else {
                            Permintaan_Barang_Konfirmasi::where('kode_request', $kode_request)->delete();
                        }

                        Permintaan_Barang::where('kode_request', $kode_request)
                            ->update(['status' => 4]);
                    } catch (\Throwable $ex) {
                        \Log::error('Client: exception update status penolakan ke gudang utama: '.$ex->getMessage());

                        return response()->json([
                            'success' => false,
                            'message' => 'Gagal mengirim pengembalian stok ke gudang utama: '.$ex->getMessage(),
                        ], 500);
                    }
                }
            }

            $message = $isGudangUtama
                ? 'Stok berhasil dikembalikan ke gudang lokal.'
                : 'Stok berhasil dikembalikan ke gudang utama.';

            return response()->json([
                'success' => true,
                'message' => $message,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Terima satu item konfirmasi (per item)
     */
    public function terimaItem(Request $request)
    {
        try {
            $kodeRequest = $request->input('kode_request');
            $item = $request->input('item');

            if (empty($kodeRequest) || empty($item) || ! is_array($item)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data tidak valid!',
                ], 400);
            }

            return DB::transaction(function () use ($kodeRequest, $item) {
                $permintaan = Permintaan_Barang::where('kode_request', $kodeRequest)->first();
                if (! $permintaan) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Data permintaan tidak ditemukan!',
                    ], 404);
                }

                $konfirmasi = null;
                if (isset($item['id'])) {
                    $konfirmasi = Permintaan_Barang_Konfirmasi::where('id', $item['id'])
                        ->where('kode_request', $kodeRequest)
                        ->first();
                }

                $jenisBarang = $konfirmasi->jenis_barang ?? ($item['jenis_barang'] ?? 'obat');
                $kodeObatAlkes = $konfirmasi->kode_obat_alkes ?? ($item['kode_obat_alkes'] ?? null);
                $namaObatAlkes = $konfirmasi->nama_obat_alkes ?? ($item['nama_obat_alkes'] ?? null);
                $qty = $konfirmasi->qty ?? ($item['qty'] ?? 0);
                $expired = $konfirmasi->expired ?? ($item['expired'] ?? null);

                if ($qty <= 0 || ! $kodeObatAlkes || ! $namaObatAlkes) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Data item tidak valid',
                    ], 400);
                }

                if ($jenisBarang === 'inventaris') {
                    Stok_Inventaris_Klinik::create([
                        'kode_pembelian' => $kodeRequest,
                        'kode_barang' => $kodeObatAlkes,
                        'nama_barang' => $namaObatAlkes,
                        'kategori_barang' => 'inventaris',
                        'jenis_barang' => 'inventaris',
                        'qty_barang' => $qty,
                        'harga_barang' => '0',
                        'tanggal_pembelian' => now()->toDateString(),
                        'detail_barang' => 'Pembelian inventaris',
                    ]);
                } else {
                    Stok_Obat_Klinik::create([
                        'kode_klinik' => $permintaan->kode_klinik,
                        'nama_klinik' => $permintaan->nama_klinik,
                        'kode_obat_alkes' => $kodeObatAlkes,
                        'nama_obat_alkes' => $namaObatAlkes,
                        'qty' => $qty,
                        'tanggal_terima_obat' => now(),
                        'expired' => $expired,
                        'kode_request' => $kodeRequest,
                    ]);

                    $setting = Setting_Harga_Jual::first();
                    $harga_dasar = $item['harga_dasar'] ?? 0;
                    $harga_jual_1 = $harga_dasar + ($harga_dasar * (($setting->harga_jual_1 ?? 0) / 100));
                    $harga_jual_2 = $harga_dasar + ($harga_dasar * (($setting->harga_jual_2 ?? 0) / 100));
                    $harga_jual_3 = $harga_dasar + ($harga_dasar * (($setting->harga_jual_3 ?? 0) / 100));

                    Daftar_Harga_Jual_Klinik::create([
                        'kode_obat_alkes' => $kodeObatAlkes,
                        'nama_obat_alkes' => $namaObatAlkes,
                        'harga_dasar' => $harga_dasar,
                        'harga_jual_1' => $harga_jual_1,
                        'harga_jual_2' => $harga_jual_2,
                        'harga_jual_3' => $harga_jual_3,
                        'diskon' => 0,
                        'ppn' => 0,
                        'tanggal_obat_masuk' => Carbon::now()->toDateString(),
                        'jenis' => 'klinik',
                    ]);
                }

                if ($konfirmasi) {
                    $konfirmasi->delete();
                }

                $remaining = Permintaan_Barang_Konfirmasi::where('kode_request', $kodeRequest)->count();
                if ($remaining === 0) {
                    $permintaan->update(['status' => 3]);
                    try {
                        $apiKey = trim((string) env('GUDANG_API_KEY', 'tes'));
                        $gudangUrl = env('GUDANG_UTAMA_URL', 'http://100.106.124.18:82');
                        $statusUrl = rtrim($gudangUrl, '/').'/api/gudang-utama/update-status-permintaan';
                        $statusPayload = [
                            'kode_request' => $kodeRequest,
                            'status' => 3, // 3 = diterima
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

                        $statusResp = $httpRequest->post($statusUrl, $statusPayload);

                    } catch (\Throwable $ex) {
                        \Log::error('Client: exception update status ke gudang utama: '.$ex->getMessage());
                    }
                }

                return response()->json([
                    'success' => true,
                    'message' => 'Item berhasil diterima',
                ]);
            });
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menerima item',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Tolak satu item konfirmasi (per item)
     */
    public function tolakItem(Request $request)
    {
        try {
            $item = $request->input('item');
            $id = is_array($item) ? ($item['id'] ?? null) : null;
            if (! $id) {
                return response()->json([
                    'success' => false,
                    'message' => 'ID item tidak ditemukan.',
                ], 400);
            }

            return $this->tolakData($request, $id);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menolak item',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * KONSEP BARU: Master dapat mengirim konfirmasi ke client
     */
    public function kirimKonfirmasi(Request $request)
    {
        try {
            $webSetting = Web_Setting::first();
            if (! $webSetting || $webSetting->is_gudangutama_active != 1) {
                return response()->json([
                    'success' => false,
                    'message' => 'Hanya Master Gudang yang dapat mengirim konfirmasi!',
                ], 403);
            }

            $kodeRequest = $request->input('kode_request');
            $items = $request->input('items');
            $status = $request->input('status', 1); // 1: dikonfirmasi, 2: ditolak

            if (empty($kodeRequest) || empty($items) || ! is_array($items)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data tidak valid!',
                ], 400);
            }

            $permintaan = Permintaan_Barang::where('kode_request', $kodeRequest)->first();

            if (! $permintaan) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data permintaan tidak ditemukan!',
                ], 404);
            }

            $permintaan->update(['status' => $status]);

            foreach ($items as $item) {
                Permintaan_Barang_Konfirmasi::create([
                    'kode_request' => $kodeRequest,
                    'kode_klinik' => $permintaan->kode_klinik,
                    'nama_klinik' => $permintaan->nama_klinik,
                    'tanggal_request' => now(),
                    'kode_obat_alkes' => $item['kode_obat_alkes'],
                    'nama_obat_alkes' => $item['nama_obat_alkes'],
                    'qty' => $item['qty'],
                    'jenis_barang' => $item['jenis_barang'],
                    'status_konfirmasi' => $status,
                ]);
            }

            // Broadcast WebSocket event untuk memberitahu client
            $this->webSocketService->broadcastKonfirmasi([
                'kode_request' => $kodeRequest,
                'kode_klinik' => $permintaan->kode_klinik,
                'nama_klinik' => $permintaan->nama_klinik,
                'status' => $status,
                'items' => $items,
                'tanggal_konfirmasi' => now(),
                'source' => 'master_confirmation',
            ]);

            return response()->json([
                'success' => true,
                'message' => $status == 1 ? 'Konfirmasi berhasil dikirim ke client!' : 'Penolakan berhasil dikirim ke client!',
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengirim konfirmasi!',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
