<?php

namespace App\Http\Controllers\Module\Apotek;

use App\Http\Controllers\Controller;
use App\Models\Module\Apotek\Apotek;
use App\Models\Module\Apotek\Apotek_Prebayar;
use App\Models\Module\Apotek\Status_Monitor_Apotek;
use App\Models\Module\Apotek\Stok_Apotek;
use App\Models\Module\Apotek\Stok_Terbuka;
use App\Models\Module\Master\Data\Gudang\Daftar_Barang;
use App\Models\Module\Master\Data\Gudang\Daftar_Harga_Jual_Klinik;
use App\Models\Module\Master\Data\Gudang\Satuan_Barang;
use App\Models\Module\Master\Data\Gudang\Setting_Harga_Jual;
use App\Models\Module\Master\Data\Gudang\Setting_Harga_Jual_Utama;
use App\Models\Module\Master\Data\Medis\Poli;
use App\Models\Module\Master\Data\Umum\Penjamin;
use App\Models\Module\Pelayanan\Pelayanan_Soap_Bidan;
use App\Models\Module\Pelayanan\Pelayanan_Soap_Bidan_Obat;
use App\Models\Module\Pelayanan\Pelayanan_Soap_Dokter;
use App\Models\Module\Pelayanan\Pelayanan_Soap_Dokter_Obat;
use App\Models\Module\SDM\Dokter;
use App\Models\Settings\Web_Setting;
use App\Services\Apotek\PenarikHargaJual;
use App\Traits\AtomicLock;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class Apotek_Controller extends Controller
{
    use AtomicLock;

    private function getTanggalMulaiFromSetting(): string
    {
        $today = Carbon::today();
        $setting = Setting_Harga_Jual_Utama::first();
        $jumlah = (int) ($setting->setting_waktu ?? 0);
        $satuan = strtolower(trim((string) ($setting->satuan_waktu ?? '')));

        if ($jumlah > 0) {
            if ($satuan === 'minggu') {
                return $today->copy()->subWeeks($jumlah)->toDateString();
            } elseif ($satuan === 'bulan') {
                return $today->copy()->subMonths($jumlah)->toDateString();
            } elseif ($satuan === 'tahun') {
                return $today->copy()->subYears($jumlah)->toDateString();
            }
        }

        return $today->copy()->subMonths(3)->toDateString();
    }

    public function index()
    {
        $title = 'Apotek';
        $dokter = Dokter::with('namauser')->get();
        $poli = Poli::all();
        $penjamin = Penjamin::all();
        $embalase = Setting_Harga_Jual::value('embalase_poin');

        // Ambil stok dari Stok_Apotek - hanya obat yang ada di stok apotek
        $today = now()->toDateString();

        // Optimasi: Agregasi stok per kode_obat menggunakan SQL GROUP BY untuk menghindari N+1 query
        $stokApotekData = Stok_Apotek::select(
            'kode_obat',
            'nama_obat',
            'satuan',
            DB::raw('SUM(qty) as total_qty'),
            DB::raw('MIN(id) as first_id')
        )
            ->where('qty', '>', 0)
            ->whereDate('expired', '>=', $today)
            ->groupBy('kode_obat', 'nama_obat', 'satuan')
            ->get();

        $kodeObatList = $stokApotekData->pluck('kode_obat');

        // Optimasi: Ambil semua stok_minimal sekaligus dari daftar_barang
        $stokMinimalMap = Daftar_Barang::whereIn('kode', $kodeObatList)
            ->pluck('stok_minimal', 'kode');

        $stok = $stokApotekData->map(function ($row) use ($stokMinimalMap) {
            $totalStock = (int) $row->total_qty;
            $stokMinimal = (int) ($stokMinimalMap[$row->kode_obat] ?? 0);
            $availableStock = max(0, $totalStock - $stokMinimal);

            return (object) [
                'id' => $row->first_id,
                'kode_obat' => $row->kode_obat,
                'nama_obat' => $row->nama_obat,
                'satuan' => $row->satuan,
                'kode_obat_alkes' => $row->kode_obat,
                'nama_obat_alkes' => $row->nama_obat,
                'stock_total' => $totalStock,
                'total_stok' => $totalStock,
                'total_stok' => $totalStock,
                'stok_minimal' => $stokMinimal,
                'stok_tersedia' => $availableStock,
            ];
        });

        // Ambil daftar obat hanya yang ada di stok_apotek
        $obat = Daftar_Barang::whereIn('kode', $kodeObatList)->get();

        $satuan = Satuan_Barang::all();

        // Get stok terbuka data
        $stok_terbuka = Stok_Terbuka::orderBy('created_at', 'desc')->get();

        return Inertia::render('module/apotek/index', compact('title', 'dokter', 'poli', 'penjamin', 'embalase', 'stok', 'obat', 'satuan', 'stok_terbuka'));
    }

    public function searchPasien(Request $request): JsonResponse
    {
        $search = $request->input('search', '');
        $dateFrom = $request->input('date_from', '');
        $dateTo = $request->input('date_to', '');
        $page = max(1, (int) $request->input('page', 1));
        $tanggalMulai = $this->getTanggalMulaiFromSetting();

        $query = Pelayanan_Soap_Dokter::select([
            'id', 'no_rawat', 'nomor_rm', 'nama', 'seks', 'penjamin', 'status_apotek',
        ])
            ->with([
                'resep:no_rawat,nama_obat,jumlah_diberikan,satuan_gudang,instruksi,signa,penggunaan,penanda,racikan_id,nama_racikan',
                'pendaftaran:nomor_register,poli_id,dokter_id,tanggal_kujungan',
                'pendaftaran.dokter:id,nama',
                'pendaftaran.poli:id,nama',
                'pasien:no_rm,alamat',
            ])
            ->where('status_apotek', '=', '0')
            ->whereDate('created_at', '>=', $tanggalMulai)
            ->whereHas('resep', function ($q) {
                $q->whereNotNull('nama_obat');
            });

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('nomor_rm', 'like', "%{$search}%")
                    ->orWhere('no_rawat', 'like', "%{$search}%");
            });
        }

        if ($dateFrom !== '') {
            $query->whereHas('pendaftaran', fn ($q) => $q->whereDate('tanggal_kujungan', '>=', $dateFrom));
        }

        if ($dateTo !== '') {
            $query->whereHas('pendaftaran', fn ($q) => $q->whereDate('tanggal_kujungan', '<=', $dateTo));
        }

        $paginated = $query->orderByDesc('created_at')->paginate(10, ['*'], 'page', $page);

        $paginated->getCollection()->each(function ($soap) {
            if ($soap->relationLoaded('resep')) {
                $col = $soap->resep;
                $soap->setRelation('resep_items', $col);
                $soap->setRelation('resep', $col->first());
            }
        });

        return response()->json([
            'data' => $paginated->items(),
            'current_page' => $paginated->currentPage(),
            'last_page' => $paginated->lastPage(),
            'total' => $paginated->total(),
            'per_page' => $paginated->perPage(),
        ]);
    }

    public function stokTerbukaBhpIndex()
    {
        $stok_terbuka = Stok_Terbuka::orderBy('created_at', 'desc')->get();

        $obat = Daftar_Barang::all();

        return Inertia::render('module/apotek/stok-terbuka-bhp/index', [
            'stok_terbuka' => $stok_terbuka,
            'obat' => $obat,
        ]);
    }

    public function getKodeFaktur()
    {
        try {
            $last = Apotek::orderByDesc('id')->first();
            $lastNumber = 1;
            if ($last && preg_match('/(\d+)$/', $last->kode_faktur, $m)) {
                $lastNumber = ((int) $m[1]) + 1;
            }
            $datePart = now()->format('Ymd');
            $numberPart = str_pad($lastNumber, 5, '0', STR_PAD_LEFT);

            return response()->json(['kode' => "RSP-$datePart-$numberPart"]);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Gagal generate kode faktur', 'error' => $e->getMessage()], 500);
        }
    }

    public function getBeliBebas()
    {
        $last = Apotek::where('no_rm', 'like', 'BBS-%')->orderByDesc('id')->first();
        $lastNumber = 1;
        if ($last && preg_match('/BBS-(\d+)/', $last->no_rm, $m)) {
            $lastNumber = ((int) $m[1]) + 1;
        }
        $noRm = 'BBS-'.str_pad($lastNumber, 4, '0', STR_PAD_LEFT);

        return response()->json(['no_rm' => $noRm]);
    }

    public function getKodeFakturBeliBebas()
    {
        $datePart = now()->format('Ymd');
        $last = Apotek::where('kode_faktur', 'regexp', '-[0-9]{5}$')->orderByDesc('id')->first();
        $lastNumber = 1;
        if ($last && preg_match('/-(\d{5})$/', $last->kode_faktur, $m)) {
            $lastNumber = ((int) $m[1]) + 1;
        }
        $numberPart = str_pad($lastNumber, 5, '0', STR_PAD_LEFT);

        return response()->json(['kode_faktur' => "BBS-$datePart-$numberPart"]);
    }

    public function getKodeObat(Request $request)
    {
        $nama = $request->input('nama');
        $penjamin = strtoupper($request->input('penjamin', 'UMUM'));

        $today = Carbon::today()->toDateString();
        $mulai = $this->getTanggalMulaiFromSetting();

        $data = Daftar_Harga_Jual_Klinik::where('nama_obat_alkes', $nama)
            ->whereBetween('tanggal_obat_masuk', [$mulai, $today])
            ->first();
        $query = Daftar_Harga_Jual_Klinik::where('nama_obat_alkes', $nama)
            ->whereBetween('tanggal_obat_masuk', [$mulai, $today]);

        if ($penjamin === 'BPJS') {
            $harga = $query->max('harga_jual_1');
        } elseif ($penjamin === 'ASURANSI') {
            $harga = $query->max('harga_jual_2');
        } else {
            $harga = $query->max('harga_jual_3');
        }

        // Margin per penjamin (master farmasi): menaikkan harga bila penjamin
        // fakultati ayant atur SK margin. Pengembalian ikut membawa jejak.
        $penjaminId = Penjamin::query()
            ->where('nama', 'like', '%'.$penjamin.'%')->value('id');

        $hasil = app(PenarikHargaJual::class)->hargaAkhir(
            $harga !== null ? (float) $harga : null,
            $penjaminId,
        );

        return response()->json([
            'kode' => $data->kode_obat_alkes ?? null,
            'harga' => $hasil['harga'],
            'sumber_harga' => $hasil['sumber'],
            'nomor_sk_margin' => $hasil['nomor_sk'],
            'tanggal_sk_margin' => $hasil['tanggal_sk'],
        ]);
    }

    public function hargaBebas(Request $request)
    {
        $kode = $request->input('kode');
        $today = Carbon::today()->toDateString();
        $mulai = $this->getTanggalMulaiFromSetting();
        $penjamin = strtoupper($request->input('penjamin', 'UMUM'));
        if ($penjamin === 'BPJS') {
            $harga = Daftar_Harga_Jual_Klinik::where('kode_obat_alkes', $kode)
                ->whereBetween('tanggal_obat_masuk', [$mulai, $today])
                ->max('harga_jual_1');
        } elseif ($penjamin === 'ASURANSI') {
            $harga = Daftar_Harga_Jual_Klinik::where('kode_obat_alkes', $kode)
                ->whereBetween('tanggal_obat_masuk', [$mulai, $today])
                ->max('harga_jual_2');
        } else {
            $harga = Daftar_Harga_Jual_Klinik::where('kode_obat_alkes', $kode)
                ->whereBetween('tanggal_obat_masuk', [$mulai, $today])
                ->max('harga_jual_3');
        }

        return response()->json(['harga' => $harga]);
    }

    public function apotekadd(Request $request)
    {
        try {
            $validated = $request->validate([
                'no_rawat' => 'nullable|string',
                'no_rm' => 'required|string',
                'nama' => 'required|string',
                'alamat' => 'nullable|string',
                'resep' => 'required|string',
                'faktur_apotek' => 'required|string|unique:apoteks,kode_faktur',
                'dokter' => 'nullable|string',
                'poli' => 'nullable|string',
                'penjamin' => 'required|string',
                'nilai_embis_input' => 'nullable|string',
                'sub_total_hidden' => 'required|string',
                'embalase_total_hidden' => 'nullable|string',
                'total_hidden' => 'required|string',
                'note_apotek' => 'nullable|string',
                'tabel_apotek_harga_hidden' => 'required|string',
            ]);

            return $this->runAtomic('apotek-add:'.$validated['faktur_apotek'], function () use ($validated) {
                if (Apotek::where('kode_faktur', $validated['faktur_apotek'])->exists()) {
                    return back()->withErrors(['faktur_apotek' => 'Transaksi sudah pernah dilakukan.']);
                }

                $header = Apotek::create([
                    'kode_faktur' => $validated['faktur_apotek'],
                    'no_rm' => $validated['no_rm'],
                    'no_rawat' => $validated['no_rawat'] ?? null,
                    'nama' => $validated['nama'],
                    'alamat' => $validated['alamat'] ?? null,
                    'tanggal' => now()->toDateString(),
                    'jenis_resep' => $validated['resep'],
                    'jenis_rawat' => 'RAWAT JALAN',
                    'poli' => $validated['poli'] ?? null,
                    'dokter' => $validated['dokter'] ?? null,
                    'penjamin' => $validated['penjamin'],
                    'embalase_poin' => $validated['nilai_embis_input'] ?? 0,
                    'sub_total' => $validated['sub_total_hidden'] ?? 0,
                    'embis_total' => $validated['embalase_total_hidden'] ?? 0,
                    'total' => $validated['total_hidden'] ?? 0,
                    'note_apotek' => $validated['note_apotek'] ?? null,
                    'status_kasir' => 0,
                ]);

                $details = json_decode($validated['tabel_apotek_harga_hidden'], true) ?: [];
                foreach ($details as $detail) {
                    Apotek_Prebayar::create([
                        'kode_faktur' => $validated['faktur_apotek'],
                        'no_rm' => $validated['no_rm'],
                        'nama' => $validated['nama'],
                        'tanggal' => now()->toDateString(),
                        'nama_obat_alkes' => $detail['nama'] ?? '-',
                        'kode_obat_alkes' => $detail['kode'] ?? '-',
                        'harga' => $detail['harga'] ?? 0,
                        'qty' => $detail['qty'] ?? 0,
                        'total' => $detail['total'] ?? 0,
                    ]);

                    $qtyToDeduct = (int) ($detail['qty'] ?? 0);
                    $kode = $detail['kode'] ?? '';
                    if ($qtyToDeduct > 0 && $kode) {
                        $today = now()->toDateString();
                        $stokList = Stok_Apotek::where('kode_obat', $kode)
                            ->where('qty', '>', 0)
                            ->whereDate('expired', '>=', $today)
                            ->orderBy('expired', 'asc')
                            ->get();
                        foreach ($stokList as $stok) {
                            if ($qtyToDeduct <= 0) {
                                break;
                            }
                            $available = (int) ($stok->qty ?? 0);
                            $deduct = min($available, $qtyToDeduct);
                            if ($deduct > 0) {
                                $stok->qty = $available - $deduct;
                                $stok->save();
                                $qtyToDeduct -= $deduct;
                            }
                        }
                    }
                }

                if (! empty($validated['no_rawat'])) {
                    Pelayanan_Soap_Dokter::where('no_rawat', $validated['no_rawat'])->update(['status_apotek' => '1']);
                    Pelayanan_Soap_Bidan::where('no_rawat', $validated['no_rawat'])->update(['status_apotek' => '1']);
                }

                return back()->with('success', 'Data berhasil disimpan. Silakan verifikasi di kasir sebelum pengambilan obat.');
            });
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        } catch (\Exception $e) {
            return back()->withErrors(['message' => 'Terjadi kesalahan: '.$e->getMessage()])->withInput();
        }
    }

    // Stok Terbuka Methods
    public function stokTerbukaStore(Request $request)
    {
        try {
            $validated = $request->validate([
                'kode_obat' => 'required|string',
                'nama_obat' => 'required|string',
                'volume' => 'required|numeric|min:0',
                'satuan' => 'required|string',
            ]);

            DB::beginTransaction();

            $barang = Daftar_Barang::where('kode', $validated['kode_obat'])->first();

            if (! $barang) {
                DB::rollBack();

                return response()->json([
                    'status' => 'error',
                    'message' => 'Data barang tidak ditemukan',
                ], 400);
            }

            $deductQty = 1;
            $satuanInput = strtolower($validated['satuan']);

            if ($barang->satuan_sedang && strtolower($barang->satuan_sedang) === $satuanInput) {
                if ($barang->nilai_satuan_sedang && $barang->nilai_satuan_sedang > 0) {
                    $deductQty = (int) $barang->nilai_satuan_sedang;
                }
            } elseif ($barang->satuan_besar && strtolower($barang->satuan_besar) === $satuanInput) {
                if ($barang->nilai_satuan_besar && $barang->nilai_satuan_besar > 0) {
                    $deductQty = (int) $barang->nilai_satuan_besar;
                }
            }

            $stokMinimal = $barang ? (int) ($barang->stok_minimal ?? 0) : 0;

            $today = now()->toDateString();
            $totalStock = Stok_Apotek::where('kode_obat', $validated['kode_obat'])
                ->where('qty', '>', 0)
                ->whereDate('expired', '>=', $today)
                ->sum('qty');

            $totalStock = (int) $totalStock;
            $availableStock = max(0, $totalStock - $stokMinimal);

            if ($availableStock < $deductQty) {
                DB::rollBack();

                return response()->json([
                    'status' => 'error',
                    'message' => "Stok tidak mencukupi. Stok tersedia: {$availableStock}, Dibutuhkan: {$deductQty}, Stok minimal: {$stokMinimal}",
                ], 400);
            }

            $stokList = Stok_Apotek::where('kode_obat', $validated['kode_obat'])
                ->where('qty', '>', 0)
                ->whereDate('expired', '>=', $today)
                ->orderBy('expired', 'asc') // Ambil yang expired paling dekat
                ->orderBy('id', 'asc') // Jika expired sama, ambil yang masuk lebih dulu
                ->get();

            if ($stokList->isEmpty()) {
                DB::rollBack();

                return response()->json([
                    'status' => 'error',
                    'message' => 'Stok obat tidak tersedia atau sudah habis',
                ], 400);
            }

            // Deduct stock using FEFO
            $remainingQty = $deductQty;
            $latestExpired = null;

            foreach ($stokList as $stok) {
                if ($remainingQty <= 0) {
                    break;
                }

                $available = (int) $stok->qty;
                $toDeduct = min($available, $remainingQty);

                if ($toDeduct > 0) {
                    $stok->qty = $available - $toDeduct;
                    $stok->save();
                    $remainingQty -= $toDeduct;

                    if ($latestExpired === null) {
                        $latestExpired = $stok->expired;
                    }
                }
            }

            if ($remainingQty > 0) {
                DB::rollBack();

                return response()->json([
                    'status' => 'error',
                    'message' => "Stok tidak mencukupi. Dibutuhkan: {$deductQty}, Tersedia: ".($deductQty - $remainingQty),
                ], 400);
            }

            $stokTerbuka = Stok_Terbuka::create([
                'kode_obat' => $validated['kode_obat'],
                'nama_obat' => $validated['nama_obat'],
                'volume' => $validated['volume'],
                'ukuran' => $validated['volume'],
                'satuan' => $validated['satuan'],
                'tanggal_kadaluarsa' => $latestExpired,
            ]);

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Stok terbuka berhasil ditambahkan',
                'data' => $stokTerbuka,
            ]);
        } catch (ValidationException $e) {
            DB::rollBack();

            return response()->json(['status' => 'error', 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json(['status' => 'error', 'message' => 'Terjadi kesalahan: '.$e->getMessage()], 500);
        }
    }

    public function stokTerbukaUpdate(Request $request, $id)
    {
        try {
            $validated = $request->validate([
                'volume' => 'required|numeric|min:0',
                'ukuran' => 'required|numeric|min:0',
                'satuan' => 'required|string',
                'tanggal_kadaluarsa' => 'required|date',
            ]);

            $stokTerbuka = Stok_Terbuka::findOrFail($id);
            $stokTerbuka->update($validated);

            return response()->json([
                'status' => 'success',
                'message' => 'Stok terbuka berhasil diperbarui',
                'data' => $stokTerbuka,
            ]);
        } catch (ValidationException $e) {
            return response()->json(['status' => 'error', 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => 'Terjadi kesalahan: '.$e->getMessage()], 500);
        }
    }

    public function stokTerbukaIsiUlang(Request $request, $id)
    {
        try {
            $validated = $request->validate([
                'volume' => 'nullable|numeric|min:0',
            ]);

            DB::beginTransaction();

            $stokTerbuka = Stok_Terbuka::findOrFail($id);

            $volumeToSet = $stokTerbuka->ukuran;

            $barang = Daftar_Barang::where('kode', $stokTerbuka->kode_obat)->first();
            $stokMinimal = $barang ? (int) ($barang->stok_minimal ?? 0) : 0;

            $today = now()->toDateString();
            $totalStock = Stok_Apotek::where('kode_obat', $stokTerbuka->kode_obat)
                ->where('qty', '>', 0)
                ->whereDate('expired', '>=', $today)
                ->sum('qty');

            $totalStock = (int) $totalStock;
            $availableStock = max(0, $totalStock - $stokMinimal);

            if ($availableStock > 0) {
                $stok = Stok_Apotek::where('kode_obat', $stokTerbuka->kode_obat)
                    ->where('qty', '>', 0)
                    ->whereDate('expired', '>=', $today)
                    ->orderBy('expired', 'asc') // Ambil yang expired paling dekat
                    ->orderBy('id', 'asc') // Jika expired sama, ambil yang masuk lebih dulu
                    ->first();

                if ($stok) {
                    $stok->qty = $stok->qty - 1;
                    $stok->save();

                    $stokTerbuka->volume = $volumeToSet;
                    $stokTerbuka->tanggal_kadaluarsa = $stok->expired;
                    $stokTerbuka->save();

                    DB::commit();

                    return response()->json([
                        'status' => 'success',
                        'message' => 'Stok terbuka berhasil diisi ulang',
                        'data' => $stokTerbuka,
                    ]);
                }
            }

            $stokTerbuka->volume = 0;
            $stokTerbuka->save();

            DB::commit();

            $message = $totalStock <= $stokMinimal
                ? "Stok sudah mencapai batas minimal ({$stokMinimal}). Volume diset ke 0."
                : 'Stok obat habis. Volume diset ke 0.';

            return response()->json([
                'status' => 'warning',
                'message' => $message,
                'data' => $stokTerbuka,
            ]);
        } catch (ValidationException $e) {
            DB::rollBack();

            return response()->json(['status' => 'error', 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json(['status' => 'error', 'message' => 'Terjadi kesalahan: '.$e->getMessage()], 500);
        }
    }

    public function stokTerbukaDestroy($id)
    {
        try {
            $stokTerbuka = Stok_Terbuka::findOrFail($id);
            $stokTerbuka->delete();

            return response()->json([
                'status' => 'success',
                'message' => 'Stok terbuka berhasil dihapus',
            ]);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => 'Terjadi kesalahan: '.$e->getMessage()], 500);
        }
    }

    public function printResep(Request $request)
    {
        try {
            $no_rawat = $request->input('no_rawat');

            $namaKlinik = Web_Setting::value('nama') ?? 'Klinik';
            $alamatKlinik = Web_Setting::value('alamat') ?? '';
            $profileImage = Web_Setting::value('profile_image');
            if (! empty($profileImage)) {
                $logoPath = 'setting/'.ltrim($profileImage, '/\\');
                if (! file_exists(public_path($logoPath))) {
                    $logoPath = 'profile/default.png';
                }
            } else {
                $logoPath = 'profile/default.png';
            }

            $dokterNama = '-';
            $poliNama = '-';
            $tglPeriksa = Carbon::now()->format('d-m-Y');
            $pasienNama = '-';
            $umur_ymd = '-';
            $obats = collect();
            $noBpjs = null;

            if (! empty($no_rawat)) {
                // Try to fetch from Pelayanan_Soap_Dokter first
                $soap = Pelayanan_Soap_Dokter::with(['pendaftaran.dokter.namauser', 'pendaftaran.poli', 'pasien.desa', 'pasien.kecamatan'])
                    ->where('no_rawat', $no_rawat)
                    ->first();

                // If not found in dokter, try bidan
                if (! $soap) {
                    $soap = Pelayanan_Soap_Bidan::with(['pendaftaran.dokter.namauser', 'pendaftaran.poli', 'pasien.desa', 'pasien.kecamatan'])
                        ->where('no_rawat', $no_rawat)
                        ->first();
                }

                if ($soap) {
                    $dokterNama = optional(optional(optional($soap->pendaftaran)->dokter)->namauser)->name
                        ?? (optional(optional($soap->pendaftaran)->dokter)->nama ?? ($soap->dokter ?? '-'));
                    $poliNama = optional(optional($soap->pendaftaran)->poli)->nama ?? ($soap->poli ?? '-');
                    $tglPeriksa = ($soap->updated_at ?? $soap->created_at) ? Carbon::parse($soap->updated_at ?? $soap->created_at)->format('d-m-Y') : $tglPeriksa;
                    $pasienNama = optional($soap->pasien)->nama ?? ($soap->nama ?? '-');
                    $noBpjs = optional($soap->pasien)->no_bpjs ?? null;

                    $alamatParts = [];
                    if ($soap->pasien) {
                        if (! empty($soap->pasien->alamat)) {
                            $alamatParts[] = $soap->pasien->alamat;
                        }
                        if (! empty($soap->pasien->rt) || ! empty($soap->pasien->rw)) {
                            $rt = $soap->pasien->rt ?? '-';
                            $rw = $soap->pasien->rw ?? '-';
                            $alamatParts[] = "RT {$rt}/RW {$rw}";
                        }
                        if ($soap->pasien->desa) {
                            $alamatParts[] = 'Kel. '.$soap->pasien->desa->name;
                        }
                        if ($soap->pasien->kecamatan) {
                            $alamatParts[] = 'Kec. '.$soap->pasien->kecamatan->name;
                        }
                    }
                    $alamatPasien = ! empty($alamatParts) ? implode(', ', $alamatParts) : '-';
                    $noHpPasien = optional($soap->pasien)->telepon ?? '-';

                    $tglLahir = optional($soap->pasien)->tanggal_lahir ?? ($soap->tanggal_lahir ?? null);
                    if (! empty($tglLahir)) {
                        $diff = Carbon::parse($tglLahir)->diff(Carbon::now());
                        $umur_ymd = $diff->y.'Y '.$diff->m.'M '.$diff->d.'D';
                    }
                }

                $select = [
                    'nama_obat',
                    'jumlah_diberikan',
                    'instruksi',
                    'signa',
                    'satuan_gudang',
                    'satuan_signa',
                    'penggunaan',
                    'dtd',
                    'dtd_mode',
                    'signa_deskriptif',
                    'signa_frekuensi_obat',
                    'signa_frekuensi_hari',
                    'signa_dosis',
                    'signa_durasi',
                    'signa_durasi_satuan',
                ];
                if (Schema::hasColumn('pelayanan_soap_dokter_obats', 'racikan_id')) {
                    $select[] = 'racikan_id';
                }
                if (Schema::hasColumn('pelayanan_soap_dokter_obats', 'nama_racikan')) {
                    $select[] = 'nama_racikan';
                }
                if (Schema::hasColumn('pelayanan_soap_dokter_obats', 'dtd_satuan')) {
                    $select[] = 'dtd_satuan';
                }

                // Try to fetch obat from dokter first
                $obats = Pelayanan_Soap_Dokter_Obat::where('no_rawat', $no_rawat)
                    ->orderBy('id', 'asc')
                    ->select($select)
                    ->get();

                // If not found in dokter obat, try bidan obat
                if ($obats->isEmpty()) {
                    $obats = Pelayanan_Soap_Bidan_Obat::where('no_rawat', $no_rawat)
                        ->orderBy('id', 'asc')
                        ->select($select)
                        ->get();
                }

                if ($obats->isEmpty()) {
                    $resepData = $request->input('data', []);
                    $obats = collect($resepData)->map(function ($row) {
                        if (is_array($row)) {
                            return [
                                'nama_obat' => $row['nama_obat'] ?? ($row['nama'] ?? '-'),
                                'jumlah_diberikan' => $row['qty'] ?? ($row['jumlah'] ?? '-'),
                                'instruksi' => $row['instruksi'] ?? '',
                                'signa' => $row['signa'] ?? ($row['aturan_pakai'] ?? ''),
                                'satuan_signa' => $row['satuan'] ?? ($row['satuan_signa'] ?? ''),
                                'satuan_gudang' => $row['satuan_gudang'] ?? '',
                                'penggunaan' => $row['penggunaan'] ?? ($row['jumlah_dosis'] ?? ''),
                                'dtd' => $row['dtd'] ?? '',
                                'dtd_mode' => $row['iter'] ?? ($row['dtd_mode'] ?? ''),
                                'racikan_id' => $row['racikan_id'] ?? null,
                                'nama_racikan' => $row['nama_racikan'] ?? null,
                            ];
                        }

                        if (is_string($row)) {
                            $parts = array_map('trim', explode('|', $row));
                            $left = $parts[0] ?? '';
                            $instruksi = $parts[1] ?? '';
                            $signaPenggunaan = $parts[2] ?? '';

                            $namaObat = $left;
                            $jumlah = '';
                            $satuan = '';
                            if (preg_match('/^(.*)\s+(\d+(?:[\.,]\d+)?)\s+(\S+)\s*$/u', $left, $m)) {
                                $namaObat = trim($m[1]);
                                $jumlah = str_replace(',', '.', $m[2]);
                                $satuan = $m[3];
                            }

                            $signa = '';
                            $penggunaan = '';
                            if ($signaPenggunaan !== '') {
                                $sp = preg_split('/\s+/', $signaPenggunaan, 2);
                                $signa = trim($sp[0] ?? '');
                                $penggunaan = trim($sp[1] ?? '');
                            }

                            return [
                                'nama_obat' => $namaObat ?: '-',
                                'jumlah_diberikan' => $jumlah !== '' ? $jumlah : '-',
                                'instruksi' => $instruksi,
                                'signa' => $signa,
                                'satuan_signa' => $satuan,
                                'satuan_gudang' => '',
                                'penggunaan' => $penggunaan,
                                'dtd' => '',
                                'dtd_mode' => '',
                                'racikan_id' => null,
                                'nama_racikan' => null,
                            ];
                        }

                        return [
                            'nama_obat' => '-',
                            'jumlah_diberikan' => '-',
                            'instruksi' => '',
                            'signa' => '',
                            'satuan_signa' => '',
                            'satuan_gudang' => '',
                            'penggunaan' => '',
                            'dtd' => '',
                            'dtd_mode' => '',
                            'racikan_id' => null,
                            'nama_racikan' => null,
                        ];
                    });
                }
            } else {
                $resepData = $request->input('data', []);
                $obats = collect($resepData)->map(function ($row) {
                    if (is_array($row)) {
                        return [
                            'nama_obat' => $row['nama_obat'] ?? ($row['nama'] ?? '-'),
                            'jumlah_diberikan' => $row['qty'] ?? ($row['jumlah'] ?? '-'),
                            'instruksi' => $row['instruksi'] ?? '',
                            'signa' => $row['signa'] ?? ($row['aturan_pakai'] ?? ''),
                            'satuan_signa' => $row['satuan'] ?? ($row['satuan_signa'] ?? ''),
                            'satuan_gudang' => $row['satuan_gudang'] ?? '',
                            'penggunaan' => $row['penggunaan'] ?? ($row['jumlah_dosis'] ?? ''),
                            'dtd' => $row['dtd'] ?? '',
                            'dtd_mode' => $row['iter'] ?? ($row['dtd_mode'] ?? ''),
                            'racikan_id' => $row['racikan_id'] ?? null,
                            'nama_racikan' => $row['nama_racikan'] ?? null,
                        ];
                    }

                    if (is_string($row)) {
                        $parts = array_map('trim', explode('|', $row));
                        $left = $parts[0] ?? '';
                        $instruksi = $parts[1] ?? '';
                        $signaPenggunaan = $parts[2] ?? '';

                        $namaObat = $left;
                        $jumlah = '';
                        $satuan = '';
                        if (preg_match('/^(.*)\s+(\d+(?:[\.,]\d+)?)\s+(\S+)\s*$/u', $left, $m)) {
                            $namaObat = trim($m[1]);
                            $jumlah = str_replace(',', '.', $m[2]);
                            $satuan = $m[3];
                        }

                        $signa = '';
                        $penggunaan = '';
                        if ($signaPenggunaan !== '') {
                            $sp = preg_split('/\s+/', $signaPenggunaan, 2);
                            $signa = trim($sp[0] ?? '');
                            $penggunaan = trim($sp[1] ?? '');
                        }

                        return [
                            'nama_obat' => $namaObat ?: '-',
                            'jumlah_diberikan' => $jumlah !== '' ? $jumlah : '-',
                            'instruksi' => $instruksi,
                            'signa' => $signa,
                            'satuan_signa' => $satuan,
                            'satuan_gudang' => '',
                            'penggunaan' => $penggunaan,
                            'dtd' => '',
                            'dtd_mode' => '',
                            'racikan_id' => $row['racikan_id'] ?? null,
                            'nama_racikan' => $row['nama_racikan'] ?? null,
                        ];
                    }
                });

                $dokterNama = $request->input('dokter', $dokterNama);
                $poliNama = $request->input('poli', $poliNama);
                $pasienNama = $request->input('nama_pasien', $pasienNama);
                $umur_ymd = $request->input('umur_ymd', $umur_ymd);
            }

            $dokterNama = (trim((string) $dokterNama) === '' || trim((string) $dokterNama) === '-') ? (string) $request->input('dokter', $dokterNama) : $dokterNama;
            $poliNama = (trim((string) $poliNama) === '' || trim((string) $poliNama) === '-') ? (string) $request->input('poli', $poliNama) : $poliNama;
            $pasienNama = (trim((string) $pasienNama) === '' || trim((string) $pasienNama) === '-') ? (string) $request->input('nama_pasien', $pasienNama) : $pasienNama;
            $tglPeriksa = (trim((string) $tglPeriksa) === '' || trim((string) $tglPeriksa) === '-') ? (string) $request->input('tanggal', $tglPeriksa) : $tglPeriksa;
            $umur_ymd = (trim((string) $umur_ymd) === '' || trim((string) $umur_ymd) === '-') ? (string) $request->input('umur_ymd', $umur_ymd) : $umur_ymd;

            $namaKlinik = trim((string) $namaKlinik) !== '' ? $namaKlinik : (string) $request->input('nama_klinik', 'Klinik');
            $alamatKlinik = trim((string) $alamatKlinik) !== '' ? $alamatKlinik : (string) $request->input('alamat_klinik', '');

            $autoPrint = filter_var($request->query('auto_print', 'false'), FILTER_VALIDATE_BOOLEAN);

            $data = [
                'namaKlinik' => $namaKlinik,
                'alamatKlinik' => $alamatKlinik,
                'logoPath' => $logoPath,
                'dokter_pemeriksa' => $dokterNama,
                'poli' => $poliNama,
                'tanggal_periksa' => $tglPeriksa,
                'no_rawat' => $no_rawat,
                'no_bpjs' => $noBpjs,
                'nama_pasien' => $pasienNama,
                'umur_ymd' => $umur_ymd,
                'alamat_pasien' => $alamatPasien ?? '-',
                'no_hp_pasien' => $noHpPasien ?? '-',
                'obats' => $obats,
                'auto_print' => $autoPrint,
            ];

            $pdf = Pdf::loadView('pdf.copy_resep', $data)->setPaper('a5', 'portrait');
            $tanggal = date('Ymd');
            // Sanitize filename safe chars but keep spaces if possible, or just strict sanitize
            // Users usually prefer readable names. Let's just strip illegal chars.
            $safePasienNama = str_replace(['/', '\\', ':', '*', '?', '"', '<', '>', '|'], '', $pasienNama);

            return $pdf->stream('Copy Resep - '.$tanggal.' - '.$safePasienNama.'.pdf');
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Gagal mencetak resep: '.$e->getMessage(),
            ], 500);
        }
    }

    public function setActivePatient(Request $request)
    {
        try {
            $no_rawat = $request->input('no_rawat');
            $signature = $request->input('signature');
            $statements = $request->input('statements');

            if ($no_rawat) {
                Status_Monitor_Apotek::updateOrCreate(
                    ['id' => 1],
                    [
                        'no_rawat' => $no_rawat,
                        'signature' => $signature,
                        'statements' => $statements,
                    ]
                );
            } else {
                Status_Monitor_Apotek::where('id', 1)->update([
                    'no_rawat' => null,
                    'signature' => null,
                    'statements' => null,
                ]);
            }

            return response()->json(['status' => 'success']);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function copyResepViewer(Request $request)
    {
        $title = 'Copy Resep Viewer';
        $no_rawat = $request->query('no_rawat');

        // Queue mode: fetch active patient or latest if no_rawat not provided
        if (! $no_rawat) {
            // Priority 1: Check active patient set by operator in DB
            $statusMonitor = Status_Monitor_Apotek::find(1);
            $cachedNoRawat = $statusMonitor ? $statusMonitor->no_rawat : null;

            if ($cachedNoRawat) {
                $no_rawat = $cachedNoRawat;
            } else {
                // Priority 2: Get the most recent patient from today's transactions
                // Check both dokter and bidan
                $soapDokter = Pelayanan_Soap_Dokter::with([
                    'resep',
                    'pendaftaran',
                    'pendaftaran.dokter',
                    'pendaftaran.dokter.namauser',
                    'pendaftaran.poli',
                    'pasien',
                    'pasien.desa',
                    'pasien.kecamatan',
                ])
                    ->whereDate('created_at', today())
                    ->orderBy('created_at', 'desc')
                    ->first();

                $soapBidan = Pelayanan_Soap_Bidan::with([
                    'resep',
                    'pendaftaran',
                    'pendaftaran.dokter',
                    'pendaftaran.dokter.namauser',
                    'pendaftaran.poli',
                    'pasien',
                    'pasien.desa',
                    'pasien.kecamatan',
                ])
                    ->whereDate('created_at', today())
                    ->orderBy('created_at', 'desc')
                    ->first();

                // Get the most recent between dokter and bidan
                $soap = null;
                if ($soapDokter && $soapBidan) {
                    $soap = $soapDokter->created_at->greaterThan($soapBidan->created_at) ? $soapDokter : $soapBidan;
                } elseif ($soapDokter) {
                    $soap = $soapDokter;
                } elseif ($soapBidan) {
                    $soap = $soapBidan;
                }

                if (! $soap) {
                    // No patients today, show empty state
                    return Inertia::render('module/apotek/copy-resep-viewer', compact('title'));
                }

                $no_rawat = $soap->no_rawat;
            }
        }

        // Fetch specific patient by no_rawat
        // Try dokter first, then bidan
        $soap = Pelayanan_Soap_Dokter::with([
            'resep',
            'pendaftaran',
            'pendaftaran.dokter',
            'pendaftaran.dokter.namauser',
            'pendaftaran.poli',
            'pasien',
            'pasien.desa',
            'pasien.kecamatan',
        ])
            ->where('no_rawat', $no_rawat)
            ->first();

        if (! $soap) {
            $soap = Pelayanan_Soap_Bidan::with([
                'resep',
                'pendaftaran',
                'pendaftaran.dokter',
                'pendaftaran.dokter.namauser',
                'pendaftaran.poli',
                'pasien',
                'pasien.desa',
                'pasien.kecamatan',
            ])
                ->where('no_rawat', $no_rawat)
                ->first();
        }

        if (! $soap) {
            // If cached patient not found (deleted?), fallback or show 404.
            // Better to just show empty or redirect if it was checking cache.
            // For now, let's just return empty state or 404.
            // But abort(404) stops polling. Better to render with null patient or error message.
            // However, existing code aborts. Let's stick to consistent behavior but safer for polling.
            if (! $request->query('no_rawat')) {
                // If it came from DB and failed, maybe clear it?
                Status_Monitor_Apotek::where('id', 1)->update(['no_rawat' => null]);
            }

            // Use empty state instead of 404 to allow polling
            return Inertia::render('module/apotek/copy-resep-viewer', compact('title'));
        }

        // Get obat data
        $select = [
            'nama_obat',
            'jumlah_diberikan',
            'instruksi',
            'signa',
            'satuan_gudang',
            'satuan_signa',
            'penggunaan',
        ];

        // Try to fetch obat from dokter first, then bidan
        $obats = Pelayanan_Soap_Dokter_Obat::where('no_rawat', $no_rawat)
            ->orderBy('id', 'asc')
            ->select($select)
            ->get();

        if ($obats->isEmpty()) {
            $obats = Pelayanan_Soap_Bidan_Obat::where('no_rawat', $no_rawat)
                ->orderBy('id', 'asc')
                ->select($select)
                ->get();
        }

        // Patient info
        $alamatParts = [];
        if ($soap->pasien) {
            if (! empty($soap->pasien->alamat)) {
                $alamatParts[] = $soap->pasien->alamat;
            }
            if (! empty($soap->pasien->rt) || ! empty($soap->pasien->rw)) {
                $rt = $soap->pasien->rt ?? '-';
                $rw = $soap->pasien->rw ?? '-';
                $alamatParts[] = "RT {$rt}/RW {$rw}";
            }
            if ($soap->pasien->desa) {
                $alamatParts[] = 'Kel. '.$soap->pasien->desa->name;
            }
            if ($soap->pasien->kecamatan) {
                $alamatParts[] = 'Kec. '.$soap->pasien->kecamatan->name;
            }
        }
        $alamatPasien = ! empty($alamatParts) ? implode(', ', $alamatParts) : '-';

        $patient = [
            'no_rawat' => $soap->no_rawat,
            'nama' => optional($soap->pasien)->nama ?? $soap->nama ?? '-',
            'no_rm' => optional($soap->pasien)->nomor_rm ?? '-',
            'alamat' => $alamatPasien,
            'telepon' => optional($soap->pasien)->telepon ?? '-',
            'tanggal_lahir' => optional($soap->pasien)->tanggal_lahir ?? null,
            'dokter' => optional(optional(optional($soap->pendaftaran)->dokter)->namauser)->name
                ?? optional(optional($soap->pendaftaran)->dokter)->nama
                ?? $soap->dokter
                ?? '-',
            'poli' => optional(optional($soap->pendaftaran)->poli)->nama ?? $soap->poli ?? '-',
            'created_at' => $soap->created_at ? $soap->created_at->format('d-m-Y H:i') : '-',
            'obats' => $obats,
        ];

        // Add saved signature and statements from DB
        $statusMonitor = Status_Monitor_Apotek::find(1);
        if ($statusMonitor && $statusMonitor->no_rawat === $no_rawat) {
            $patient['signature'] = $statusMonitor->signature;
            $patient['statements'] = $statusMonitor->statements;
        }

        return Inertia::render('module/apotek/copy-resep-viewer', compact('title', 'patient'));
    }

    public function generatePdfWithSignature(Request $request)
    {
        try {
            $validated = $request->validate([
                'no_rawat' => 'required|string',
                'checked_statements' => 'nullable|array',
                'signature_base64' => 'nullable|string',
            ]);

            $no_rawat = $validated['no_rawat'];
            $checkedStatements = $validated['checked_statements'] ?? null;
            $signatureBase64 = $validated['signature_base64'] ?? null;

            // If signature or statements are missing from request, try to fetch from DB
            if (empty($signatureBase64) || empty($checkedStatements)) {
                $statusMonitor = Status_Monitor_Apotek::find(1);
                if ($statusMonitor && $statusMonitor->no_rawat === $no_rawat) {
                    if (empty($signatureBase64)) {
                        $signatureBase64 = $statusMonitor->signature;
                    }
                    if (empty($checkedStatements)) {
                        $checkedStatements = $statusMonitor->statements;
                    }
                }
            }

            // Ensure checkedStatements is an array
            if (empty($checkedStatements)) {
                $checkedStatements = [];
            }

            // Reuse existing logic from printResep
            $namaKlinik = Web_Setting::value('nama') ?? 'Klinik';
            $alamatKlinik = Web_Setting::value('alamat') ?? '';
            $profileImage = Web_Setting::value('profile_image');

            if (! empty($profileImage)) {
                $logoPath = 'setting/'.ltrim($profileImage, '/\\');
                if (! file_exists(public_path($logoPath))) {
                    $logoPath = 'profile/default.png';
                }
            } else {
                $logoPath = 'profile/default.png';
            }

            $dokterNama = '-';
            $poliNama = '-';
            $tglPeriksa = Carbon::now()->format('d-m-Y');
            $pasienNama = '-';
            $umur_ymd = '-';
            $obats = collect();
            $noBpjs = null;
            $alamatPasien = '-';
            $noHpPasien = '-';

            if (! empty($no_rawat)) {
                // Try dokter first, then bidan
                $soap = Pelayanan_Soap_Dokter::with(['pendaftaran.dokter.namauser', 'pendaftaran.poli', 'pasien.desa', 'pasien.kecamatan'])
                    ->where('no_rawat', $no_rawat)
                    ->first();

                if (! $soap) {
                    $soap = Pelayanan_Soap_Bidan::with(['pendaftaran.dokter.namauser', 'pendaftaran.poli', 'pasien.desa', 'pasien.kecamatan'])
                        ->where('no_rawat', $no_rawat)
                        ->first();
                }

                if (! $soap) {
                    return response()->json(['error' => 'Data resep tidak ditemukan'], 404);
                }

                $dokterNama = optional(optional(optional($soap->pendaftaran)->dokter)->namauser)->name
                    ?? (optional(optional($soap->pendaftaran)->dokter)->nama ?? ($soap->dokter ?? '-'));
                $poliNama = optional(optional($soap->pendaftaran)->poli)->nama ?? ($soap->poli ?? '-');
                $tglPeriksa = ($soap->updated_at ?? $soap->created_at) ? Carbon::parse($soap->updated_at ?? $soap->created_at)->format('d-m-Y') : $tglPeriksa;
                $pasienNama = optional($soap->pasien)->nama ?? ($soap->nama ?? '-');
                $noBpjs = optional($soap->pasien)->no_bpjs ?? null;

                $alamatParts = [];
                if ($soap->pasien) {
                    if (! empty($soap->pasien->alamat)) {
                        $alamatParts[] = $soap->pasien->alamat;
                    }
                    if (! empty($soap->pasien->rt) || ! empty($soap->pasien->rw)) {
                        $rt = $soap->pasien->rt ?? '-';
                        $rw = $soap->pasien->rw ?? '-';
                        $alamatParts[] = "RT {$rt}/RW {$rw}";
                    }
                    if ($soap->pasien->desa) {
                        $alamatParts[] = 'Kel. '.$soap->pasien->desa->name;
                    }
                    if ($soap->pasien->kecamatan) {
                        $alamatParts[] = 'Kec. '.$soap->pasien->kecamatan->name;
                    }
                }
                $alamatPasien = ! empty($alamatParts) ? implode(', ', $alamatParts) : '-';
                $noHpPasien = optional($soap->pasien)->telepon ?? '-';

                $tglLahir = optional($soap->pasien)->tanggal_lahir ?? ($soap->tanggal_lahir ?? null);
                if (! empty($tglLahir)) {
                    $diff = Carbon::parse($tglLahir)->diff(Carbon::now());
                    $umur_ymd = $diff->y.'Y '.$diff->m.'M '.$diff->d.'D';
                }

                // Get obat data
                $select = [
                    'nama_obat',
                    'jumlah_diberikan',
                    'instruksi',
                    'signa',
                    'satuan_gudang',
                    'satuan_signa',
                    'penggunaan',
                    'dtd',
                    'dtd_mode',
                    'signa_deskriptif',
                    'signa_frekuensi_obat',
                    'signa_frekuensi_hari',
                    'signa_dosis',
                    'signa_durasi',
                    'signa_durasi_satuan',
                ];
                if (Schema::hasColumn('pelayanan_soap_dokter_obats', 'racikan_id')) {
                    $select[] = 'racikan_id';
                }
                if (Schema::hasColumn('pelayanan_soap_dokter_obats', 'nama_racikan')) {
                    $select[] = 'nama_racikan';
                }
                if (Schema::hasColumn('pelayanan_soap_dokter_obats', 'dtd_satuan')) {
                    $select[] = 'dtd_satuan';
                }

                // Try to fetch obat from dokter first, then bidan
                $obats = Pelayanan_Soap_Dokter_Obat::where('no_rawat', $no_rawat)
                    ->orderBy('id', 'asc')
                    ->select($select)
                    ->get();

                if ($obats->isEmpty()) {
                    $obats = Pelayanan_Soap_Bidan_Obat::where('no_rawat', $no_rawat)
                        ->orderBy('id', 'asc')
                        ->select($select)
                        ->get();
                }
            }

            // Prepare data for PDF with signature and checkbox
            $data = [
                'namaKlinik' => $namaKlinik,
                'alamatKlinik' => $alamatKlinik,
                'logoPath' => $logoPath,
                'dokter_pemeriksa' => $dokterNama, // Mapped to blade variable
                'poli' => $poliNama, // Mapped to blade variable
                'tanggal_periksa' => $tglPeriksa, // Mapped to blade variable
                'nama_pasien' => $pasienNama, // Mapped to blade variable
                'umur_ymd' => $umur_ymd,
                'obats' => $obats,
                'alamat_pasien' => $alamatPasien, // Mapped to blade variable
                'no_hp_pasien' => $noHpPasien, // Mapped to blade variable
                'no_bpjs' => $noBpjs,
                'no_rawat' => $no_rawat, // Added for blade check
            ];

            // Add signature and checkbox data
            $data['checked_statements'] = $checkedStatements;
            $data['signature_base64'] = $signatureBase64;

            $pdf = Pdf::loadView('pdf.copy_resep', $data);
            $safePasienNama = str_replace(['/', '\\', ':', '*', '?', '"', '<', '>', '|'], '', $pasienNama);
            $fileName = 'Copy Resep - '.Carbon::now()->format('Ymd')." - {$safePasienNama}.pdf";

            return $pdf->download($fileName);

        } catch (\Exception $e) {
            Log::error('Error generating PDF with signature: '.$e->getMessage());

            return response()->json(['error' => 'Gagal generate PDF'], 500);
        }
    }
}
