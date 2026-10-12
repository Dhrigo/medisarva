<?php

namespace App\Http\Controllers\Module\Gudang;

use App\Http\Controllers\Controller;
use App\Models\Module\Gudang\PengeluaranBarang;
use App\Models\Module\Gudang\PengeluaranBarangItem;
use App\Models\Module\Master\Data\Gudang\Daftar_Barang;
use App\Models\Module\Master\Data\Gudang\Satuan_Barang;
use App\Models\Module\Master\Data\Gudang\Supplier;
use App\Models\Module\Pembelian\Pembelian;
use App\Models\Module\Pembelian\PembelianInventarisDetail;
use App\Models\Module\Pembelian\PembelianObatDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class Pengeluaran_Barang_Controller extends Controller
{
    public function index()
    {
        $title = 'Pengeluaran Barang';
        $suppliers = Supplier::orderBy('nama')->get(['id', 'kode', 'nama', 'nama_pic', 'telepon_pic']);
        $barangs = Daftar_Barang::all();
        $satuan = Satuan_Barang::all();

        // Get batch data from both tables
        $batchObat = PembelianObatDetail::all();
        $batchInventaris = PembelianInventarisDetail::all();
        $batch = $batchObat->concat($batchInventaris);

        return Inertia::render('module/gudang/pengeluaran-barang/index', compact('title', 'suppliers', 'barangs', 'satuan', 'batch'));
    }

    public function store(Request $request)
    {
        try {
            $data = $request->validate([
                'jenis_pengeluaran' => 'required|in:return,tidak_terduga,return_utama,tidak_terduga_utama',
                'supplier_id' => 'nullable|string',
                'keterangan' => 'nullable|string',
                'tanggal_return' => 'required|date',
                'kode_barang_keluar' => 'required|string',
                'nama_pemeriksa' => 'required|string',
                'nama_approver' => 'required|string',
                'pembelian_id' => 'nullable|string',
                'retur_items' => 'nullable|array',
                'retur_items.*.kode' => 'required_with:retur_items|string',
                'retur_items.*.nama' => 'required_with:retur_items|string',
                'retur_items.*.batch' => 'nullable|string',
                'retur_items.*.qty' => 'required_with:retur_items|numeric|min:1',
                'barang_items' => 'nullable|array',
                'barang_items.*.barang_id' => 'required_with:barang_items|string',
                'barang_items.*.qty' => 'required_with:barang_items|numeric|min:1',
            ], [
                'jenis_pengeluaran.required' => 'Pilih jenis pengeluaran',
                'tanggal_return.required' => 'Tanggal return wajib diisi',
                'kode_barang_keluar.required' => 'Kode barang keluar wajib diisi',
                'nama_pemeriksa.required' => 'Nama yang memeriksa wajib diisi',
                'nama_approver.required' => 'Nama yang approve wajib diisi',
            ]);

            // Supplier diperlukan hanya untuk jenis return
            if (($data['jenis_pengeluaran'] === 'return' || $data['jenis_pengeluaran'] === 'return_utama') && empty($data['supplier_id'])) {
                throw ValidationException::withMessages([
                    'supplier_id' => ['Pilih supplier untuk retur'],
                ]);
            }

            $record = DB::transaction(function () use ($data) {
                $pengeluaran = PengeluaranBarang::create([
                    'jenis_pengeluaran' => $data['jenis_pengeluaran'],
                    'supplier_id' => $data['supplier_id'] ?? null,
                    'keterangan' => $data['keterangan'] ?? null,
                    'tanggal_return' => $data['tanggal_return'],
                    'kode_barang_keluar' => $data['kode_barang_keluar'],
                    'nama_pemeriksa' => $data['nama_pemeriksa'],
                    'nama_approver' => $data['nama_approver'],
                    'pembelian_id' => $data['pembelian_id'] ?? null,
                ]);

                if (($data['jenis_pengeluaran'] === 'return' || $data['jenis_pengeluaran'] === 'return_utama') && ! empty($data['retur_items'])) {
                    foreach ($data['retur_items'] as $item) {
                        if (isset($item['qty']) && $item['qty'] > 0) {
                            PengeluaranBarangItem::create([
                                'pengeluaran_id' => $pengeluaran->id,
                                'kode_obat_alkes' => $item['kode'] ?? '',
                                'nama_obat_alkes' => $item['nama'] ?? '',
                                'batch' => $item['batch'] ?? null,
                                'qty' => $item['qty'],
                            ]);

                            if ($data['jenis_pengeluaran'] === 'return_utama') {
                                if (strpos($item['kode'], 'FIP') === 0) {
                                    $stokInventaris = \App\Models\Module\Gudang\Stok_Inventaris::where('kode_barang', $item['kode'])
                                        ->where('no_seri', $item['batch'])
                                        ->first();
                                    if ($stokInventaris) {
                                        $newQty = max(0, $stokInventaris->qty_barang - $item['qty']);
                                        $stokInventaris->update(['qty_barang' => $newQty]);
                                    } else {
                                        \Illuminate\Support\Facades\Log::error('Stok inventaris tidak ditemukan', [
                                            'kode_barang' => $item['kode'],
                                            'no_seri' => $item['batch'],
                                        ]);
                                    }
                                } else {
                                    $stokBarang = \App\Models\Module\Gudang\Stok_Barang::where('kode_obat_alkes', $item['kode'])
                                        ->where('nomor_seri', $item['batch'])
                                        ->first();
                                    if ($stokBarang) {
                                        $newQty = max(0, $stokBarang->qty - $item['qty']);
                                        $stokBarang->update(['qty' => $newQty]);
                                    } else {
                                        \Illuminate\Support\Facades\Log::error('Stok barang tidak ditemukan', [
                                            'kode_obat_alkes' => $item['kode'],
                                            'nomor_seri' => $item['batch'],
                                        ]);
                                    }
                                }
                            } else {
                                if (strpos($item['kode'], 'FIP') === 0) {
                                    $stokInventarisKlinik = \App\Models\Module\Gudang\Stok_Inventaris_Klinik::where('kode_barang', $item['kode'])
                                        ->where('no_seri', $item['batch'])
                                        ->first();
                                    if ($stokInventarisKlinik) {
                                        $newQty = max(0, $stokInventarisKlinik->qty_barang - $item['qty']);
                                        $stokInventarisKlinik->update(['qty_barang' => $newQty]);
                                    } else {
                                        \Illuminate\Support\Facades\Log::error('Stok inventaris klinik tidak ditemukan', [
                                            'kode_barang' => $item['kode'],
                                            'no_seri' => $item['batch'],
                                        ]);
                                    }
                                } else {
                                    $stokObatKlinik = \App\Models\Module\Gudang\Stok_Obat_Klinik::where('kode_obat_alkes', $item['kode'])
                                        ->first();
                                    if ($stokObatKlinik) {
                                        $newQty = max(0, $stokObatKlinik->qty - $item['qty']);
                                        $stokObatKlinik->update(['qty' => $newQty]);
                                    } else {
                                        \Illuminate\Support\Facades\Log::error('Stok obat klinik tidak ditemukan', [
                                            'kode_obat_alkes' => $item['kode']
                                        ]);
                                    }
                                }
                            }
                        }
                    }
                } elseif (($data['jenis_pengeluaran'] === 'tidak_terduga' || $data['jenis_pengeluaran'] === 'tidak_terduga_utama') && ! empty($data['barang_items'])) {
                    foreach ($data['barang_items'] as $item) {
                        if (isset($item['qty']) && $item['qty'] > 0) {
                            $obatDetail = PembelianObatDetail::find($item['barang_id']);
                            if ($obatDetail) {
                                PengeluaranBarangItem::create([
                                    'pengeluaran_id' => $pengeluaran->id,
                                    'kode_obat_alkes' => $obatDetail->kode_obat_alkes ?? '',
                                    'nama_obat_alkes' => $obatDetail->nama_obat_alkes ?? '',
                                    'batch' => $obatDetail->batch ?? null,
                                    'qty' => $item['qty'],
                                ]);

                                if ($data['jenis_pengeluaran'] === 'tidak_terduga_utama') {
                                    $stokBarang = \App\Models\Module\Gudang\Stok_Barang::where('kode_obat_alkes', $obatDetail->kode_obat_alkes)
                                        ->where('nomor_seri', $obatDetail->batch)
                                        ->first();
                                    if ($stokBarang) {
                                        $newQty = max(0, $stokBarang->qty - $item['qty']);
                                        $stokBarang->update(['qty' => $newQty]);
                                    } else {
                                        \Illuminate\Support\Facades\Log::error('Stok barang tidak ditemukan (tidak terduga)', [
                                            'kode_obat_alkes' => $obatDetail->kode_obat_alkes,
                                            'nomor_seri' => $obatDetail->batch,
                                        ]);
                                    }
                                } else {
                                    $stokObatKlinik = \App\Models\Module\Gudang\Stok_Obat_Klinik::where('kode_obat_alkes', $obatDetail->kode_obat_alkes)
                                        ->first();
                                    if ($stokObatKlinik) {
                                        $newQty = max(0, $stokObatKlinik->qty - $item['qty']);
                                        $stokObatKlinik->update(['qty' => $newQty]);
                                    } else {
                                        \Illuminate\Support\Facades\Log::error('Stok obat klinik tidak ditemukan (tidak terduga)', [
                                            'kode_obat_alkes' => $obatDetail->kode_obat_alkes
                                        ]);
                                    }
                                }
                            } else {
                                $inventarisDetail = PembelianInventarisDetail::find($item['barang_id']);
                                if ($inventarisDetail) {
                                    PengeluaranBarangItem::create([
                                        'pengeluaran_id' => $pengeluaran->id,
                                        'kode_obat_alkes' => $inventarisDetail->kode_barang ?? $inventarisDetail->kode ?? '',
                                        'nama_obat_alkes' => $inventarisDetail->nama_barang ?? '',
                                        'batch' => $inventarisDetail->batch ?? null,
                                        'qty' => $item['qty'],
                                    ]);

                                    if ($data['jenis_pengeluaran'] === 'tidak_terduga_utama') {
                                        $stokInventaris = \App\Models\Module\Gudang\Stok_Inventaris::where('kode_barang', $inventarisDetail->kode_barang)
                                            ->where('no_seri', $inventarisDetail->batch)
                                            ->first();
                                        if ($stokInventaris) {
                                            $newQty = max(0, $stokInventaris->qty_barang - $item['qty']);
                                            $stokInventaris->update(['qty_barang' => $newQty]);
                                        } else {
                                            \Illuminate\Support\Facades\Log::error('Stok inventaris tidak ditemukan (tidak terduga)', [
                                                'kode_barang' => $inventarisDetail->kode_barang,
                                                'no_seri' => $inventarisDetail->batch,
                                            ]);
                                        }
                                    } else {
                                        $stokInventarisKlinik = \App\Models\Module\Gudang\Stok_Inventaris_Klinik::where('kode_barang', $inventarisDetail->kode_barang)
                                            ->where('no_seri', $inventarisDetail->batch)
                                            ->first();
                                        if ($stokInventarisKlinik) {
                                            $newQty = max(0, $stokInventarisKlinik->qty_barang - $item['qty']);
                                            $stokInventarisKlinik->update(['qty_barang' => $newQty]);
                                        } else {
                                            \Illuminate\Support\Facades\Log::error('Stok inventaris klinik tidak ditemukan (tidak terduga)', [
                                                'kode_barang' => $inventarisDetail->kode_barang,
                                                'no_seri' => $inventarisDetail->batch,
                                            ]);
                                        }
                                    }
                                }
                            }
                        }
                    }
                }

                return $pengeluaran;
            });

            return redirect()
                ->back()
                ->with('success', 'Pengeluaran barang berhasil disimpan');
        } catch (ValidationException $e) {
            return redirect()->back()->withErrors($e->errors())->with('error', 'Validasi gagal');
        } catch (\Throwable $e) {
            Log::error($e);

            return redirect()->back()->with('error', 'Terjadi kesalahan saat menyimpan');
        }
    }

    // GENERATE KODE PENGELUARAN BARANG
    public function generateKode(Request $request)
    {
        try {
            $jenis = (string) $request->input('jenis_pengeluaran');
            $today = date('Ymd');

            if ($jenis === 'return' || $jenis === 'return_utama') {
                $prefix = 'RTR-'.$today.'-';
                $jenis_filter = ['return', 'return_utama'];
            } else {
                $prefix = 'BKTD-'.$today.'-';
                $jenis_filter = ['tidak_terduga', 'tidak_terduga_utama'];
            }

            $last = PengeluaranBarang::where('kode_barang_keluar', 'LIKE', $prefix.'%')
                ->whereDate('created_at', '=', date('Y-m-d'))
                ->whereIn('jenis_pengeluaran', $jenis_filter)
                ->latest('kode_barang_keluar')
                ->first();

            if ($last) {
                if ($jenis === 'return' || $jenis === 'return_utama') {
                    preg_match('/RTR-\d{8}-(\d{5})$/', $last->kode_barang_keluar, $matches);
                } else {
                    preg_match('/BKTD-\d{8}-(\d{5})$/', $last->kode_barang_keluar, $matches);
                }
                $nextNumber = isset($matches[1]) ? (int) $matches[1] + 1 : 1;
            } else {
                $nextNumber = 1;
            }

            $nextKode = $prefix.str_pad($nextNumber, 5, '0', STR_PAD_LEFT);

            return response()->json([
                'success' => true,
                'kode' => $nextKode,
                'jenis_pengeluaran' => $jenis,
            ], 200);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat menghasilkan kode pengeluaran.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function getPembelians(Request $request)
    {
        try {
            $pembelians = Pembelian::orderByDesc('tanggal_faktur')
                ->get(['id', 'nomor_faktur', 'supplier', 'tanggal_faktur']);

            return response()->json([
                'success' => true,
                'data' => $pembelians,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error fetching pembelians: '.$e->getMessage(),
            ], 500);
        }
    }

    public function getPembelianDetails(Request $request)
    {
        try {
            $obat_details = PembelianObatDetail::orderBy('nomor_faktur')
                ->get(['nomor_faktur', 'kode_obat_alkes', 'nama_obat_alkes', 'qty', 'exp', 'batch']);

            $inventaris_details = PembelianInventarisDetail::orderBy('kode')
                ->get(['kode as nomor_faktur', 'kode_barang as kode_obat_alkes', 'nama_barang as nama_obat_alkes', 'qty_barang as qty', 'masa_akhir_penggunaan as exp', 'batch']);

            // Merge both collections
            $pembelian_details = $obat_details->concat($inventaris_details);

            return response()->json([
                'success' => true,
                'data' => $pembelian_details,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error fetching pembelian details: '.$e->getMessage(),
            ], 500);
        }
    }
}
