<?php

namespace App\Http\Controllers\Module\Kasir;

use App\Http\Controllers\Controller;
use App\Models\Module\Apotek\Apotek;
use App\Models\Module\Apotek\Apotek_Prebayar;
use App\Models\Module\Kasir\Kasir;
use App\Models\Module\Kasir\Kasir_Detail;
use App\Models\Module\Master\Data\Medis\Kategori_Tindakan;
use App\Models\Module\Master\Data\Medis\Tindakan;
use App\Models\Module\Master\Data\Umum\Asuransi;
use App\Models\Module\Master\Data\Umum\Bank;
use App\Models\Module\Master\Data\Umum\Penjamin;
use App\Models\Module\Pelayanan\Pelayanan_Rujukan;
use App\Models\Module\Pelayanan\Pelayanan_Soap_Dokter_Tindakan;
use App\Models\Module\Pemdaftaran\Pendaftaran;
use App\Models\Settings\Web_Setting;
use App\Traits\AtomicLock;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class Kasir_Controller extends Controller
{
    use AtomicLock;

    public function index(Request $request)
    {
        $title = 'Kasir';

        $perPage = $request->input('per_page', 10);
        $searchRM = $request->input('search_rm', '');
        $startDate = $request->input('start_date', '');
        $endDate = $request->input('end_date', '');

        // Prefiks kode faktur kasir: TND-{tanggal}-{nomor urut 4 digit}
        $tanggal = now()->format('Ymd');

        // Fetch apotek data (prescriptions)
        $apotekQuery = Apotek::with(['detail_obat', 'data_soap.pasien', 'data_soap.pendaftaran.poli', 'data_soap.pendaftaran.dokter.namauser'])
            ->where('status_kasir', 0);

        if ($searchRM) {
            $apotekQuery->where('no_rm', 'LIKE', "%{$searchRM}%");
        }

        if ($startDate) {
            $apotekQuery->where('tanggal', '>=', $startDate);
        }

        if ($endDate) {
            $apotekQuery->where('tanggal', '<=', $endDate);
        }

        $apotekData = $apotekQuery->get();

        // 1. Query tindakan with filters
        // Tindakan muncul di kasir jika:
        // 1. Tidak ada obat sama sekali (tidak ada resep), ATAU
        // 2. Ada obat tapi sudah selesai di apotek (status_apotek = 1)
        // Optimasi: Tambahkan filter jenis_pelaksana is not null dan eager load status
        $tindakanQuery = Pelayanan_Soap_Dokter_Tindakan::where('status_kasir', 0)
            ->whereNotNull('jenis_pelaksana')
            ->whereNotNull('jenis_pelaksana')
            ->where(function ($query) {
                $query->whereDoesntHave('data_soap.resep')
                    ->orWhereHas('data_soap', function ($q) {
                        $q->where('status_apotek', 1);
                    });
            });

        if ($searchRM) {
            $tindakanQuery->whereHas('data_soap.pasien', function ($q) use ($searchRM) {
                $q->where('no_rm', 'LIKE', "%{$searchRM}%")
                    ->orWhere('nama', 'LIKE', "%{$searchRM}%");
            });
        }

        if ($startDate) {
            $tindakanQuery->where('created_at', '>=', $startDate);
        }

        if ($endDate) {
            $tindakanQuery->where('created_at', '<=', $endDate.' 23:59:59');
        }

        // 2. Query apotek (pembelian bebas)
        $apotekQuery = Apotek::where('status_kasir', 0)
            ->whereNull('no_rawat');

        if ($searchRM) {
            $apotekQuery->where(function ($q) use ($searchRM) {
                $q->where('no_rm', 'like', "%$searchRM%")
                    ->orWhere('nama', 'like', "%$searchRM%");
            });
        }

        // Optimasi: Gunakan pagination di level database untuk performa yang lebih baik
        // Mengingat unique('no_rawat') dibutuhkan, kita gunakan groupBy di query
        $tindakanPaginated = $tindakanQuery
            ->select('no_rawat', DB::raw('MIN(id) as id')) // Ambil satu ID per no_rawat untuk relasi
            ->groupBy('no_rawat')
            ->orderBy('id', 'desc')
            ->paginate($perPage, ['*'], 'tindakan_page');

        // Fetch full models for the paginated items to get relations
        $noRawats = collect($tindakanPaginated->items())->pluck('no_rawat')->all();
        $tindakanItems = Pelayanan_Soap_Dokter_Tindakan::whereIn('no_rawat', $noRawats)
            ->where('status_kasir', 0)
            ->with(['data_soap.pendaftaran.poli', 'data_soap.pendaftaran.dokter.namauser', 'data_soap.pasien'])
            ->get();

        // Unique by no_rawat after fetching with relations
        $tindakanItems = $tindakanItems->unique('no_rawat')->values();

        // Optimasi: Ambil semua data rujukan sekaligus untuk menghindari N+1 query
        $rujukanData = Pelayanan_Rujukan::whereIn('nomor_register', $noRawats)
            ->get()
            ->keyBy('nomor_register')
            ->toArray();

        // Optimasi: Ambil semua data kasir (faktur) sekaligus untuk menghindari N+1 query
        $existingKasirs = Kasir::whereIn('no_rawat', $noRawats)
            ->get()
            ->keyBy('no_rawat');

        // Get latest faktur number for display/generation
        $latestFaktur = Kasir::where('kode_faktur', 'LIKE', "TND-{$tanggal}-%")
            ->orderBy('kode_faktur', 'desc')
            ->first();

        $lastNumber = 0;
        if ($latestFaktur) {
            $lastNumber = (int) substr($latestFaktur->kode_faktur, -4);
        }

        $kodeFakturMap = [];

        // Assign kode faktur to items
        foreach ($tindakanItems as $item) {
            $existing = $existingKasirs->get($item->no_rawat);
            if ($existing) {
                $item->kode_faktur = $existing->kode_faktur;
            } else {
                if (! isset($kodeFakturMap[$item->no_rawat])) {
                    $lastNumber++;
                    $newNumber = str_pad($lastNumber, 4, '0', STR_PAD_LEFT);
                    $kodeFakturMap[$item->no_rawat] = "TND-{$tanggal}-{$newNumber}";
                }
                $item->kode_faktur = $kodeFakturMap[$item->no_rawat];
            }
        }

        // Map back to format expected by frontend
        $tindakanItemsData = $tindakanItems->map(function ($t) {
            return [
                'id' => $t->id,
                'no_rawat' => $t->no_rawat,
                'nomor_rm' => $t->nomor_rm,
                'nama' => $t->nama,
                'penjamin' => $t->penjamin,
                'poli' => optional(optional(optional($t->data_soap)->pendaftaran)->poli)->nama ?? '-',
                'dokter' => optional(optional(optional(optional($t->data_soap)->pendaftaran)->dokter)->namauser)->name ?? '-',
                'tanggal' => $t->created_at ? $t->created_at->format('d-m-Y') : '-',
                'status_apotek' => optional($t->data_soap)->status_apotek,
                'kode_faktur' => $t->kode_faktur,
            ];
        });

        // Total per faktur = jumlah harga layanan pada kunjungan (status_kasir 0).
        $totalPerFaktur = DB::table('pelayanan_soap_dokter_tindakans')
            ->select('no_rawat', DB::raw('COALESCE(SUM(harga), 0) as total'))
            ->whereIn('no_rawat', $noRawats)
            ->where('status_kasir', 0)
            ->groupBy('no_rawat')
            ->pluck('total', 'no_rawat');

        $tindakanItemsData = $tindakanItemsData->map(function ($item) use ($totalPerFaktur): array {
            $item['total'] = (float) ($totalPerFaktur[$item['no_rawat']] ?? 0);

            return $item;
        })->values();

        // Halaman Kasir membaca props `kasirData` (bukan `tindakan`) untuk
        // tabel transaksi; sebelumnya props tidak pernah dikirim sehingga
        // halaman crash bila membaca kasirData.data.
        $kasirData = [
            'data' => $tindakanItemsData,
            'current_page' => $tindakanPaginated->currentPage(),
            'per_page' => $perPage,
            'from' => $tindakanPaginated->firstItem(),
            'to' => $tindakanPaginated->lastItem(),
            'total' => $tindakanPaginated->total(),
            'last_page' => $tindakanPaginated->lastPage(),
        ];

        // Get apotek data (pembelian bebas) - limited for performance
        $apotekData = $apotekQuery->orderBy('created_at', 'desc')->get();

        return Inertia::render('module/kasir/index', [
            'title' => $title,
            'kasirData' => $kasirData,
            'apotek' => $apotekData,
            'tindakan' => $tindakanPaginated->setCollection($tindakanItemsData),
            'rujukanData' => $rujukanData,
            'filters' => [
                'per_page' => $perPage,
                'search_rm' => $searchRM,
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
        ]);
    }

    public function kasirPembayaran(Request $request, $kode_faktur)
    {
        $title = 'Detail Pembayaran Kasir';
        $no_rawat = $request->query('no_rawat');
        $apotek = Apotek::with(['data_soap.pendaftaran.poli', 'data_soap.pendaftaran.dokter.namauser', 'data_soap.pasien', 'detail_obat'])->where('kode_faktur', $kode_faktur)->first();
        $tindakan = Pelayanan_Soap_Dokter_Tindakan::with(['data_soap.pendaftaran.poli', 'data_soap.pendaftaran.dokter.namauser', 'data_soap.pasien'])->where('no_rawat', $no_rawat)->first();

        $apotekTabel = Apotek_Prebayar::where('kode_faktur', $kode_faktur)->get();
        $tindakanTabel = Pelayanan_Soap_Dokter_Tindakan::with('data_soap')->where('no_rawat', $no_rawat)->whereNotNull('jenis_pelaksana')->get();

        $penjamin = Penjamin::all();
        $kategori = Kategori_Tindakan::select('id', 'nama')->get();
        $tindakanList = Tindakan::select('id', 'nama', 'kategori as perawatan_kategori_id', 'tarif_perawat', 'tarif_dokter')->get();
        $tindakanTambahan = [
            'perawatan_kategori' => $kategori,
            'perawatan_tindakan' => $tindakanList,
        ];

        $bank = Bank::all();
        $asuransi = Asuransi::all();

        return Inertia::render('module/kasir/pembayaran/index', compact('title', 'no_rawat', 'kode_faktur', 'apotek', 'apotekTabel', 'tindakan', 'tindakanTabel', 'penjamin', 'tindakanTambahan', 'bank', 'asuransi'));
    }

    public function kasiradd(Request $request)
    {
        try {
            $validated = $request->validate([
                'data_hidden' => 'nullable|string',
                'kode_faktur_hidden' => 'required|string',
                'no_rawat_hidden' => 'nullable|string',
                'no_rm' => 'required|string',
                'nama' => 'required|string',
                'sex' => 'nullable|string',
                'usia' => 'nullable|string',
                'alamat' => 'nullable|string',
                'poli' => 'required|string',
                'dokter' => 'nullable|string',
                'jenis_perawatan' => 'required|string',
                'penjamin' => 'required|string',
                'sub_total' => 'required|string',
                'potongan_harga' => 'nullable|string',
                'administrasi' => 'nullable|string',
                'materai' => 'nullable|string',
                'total' => 'required|string',
                'tagihan' => 'required|string',
                'kurang_dibayar' => 'required|string',
                'payment_method_1' => 'required|string',
                'payment_nominal_1' => 'required|string',
                'payment_type_1' => 'nullable|string',
                'payment_ref_1' => 'nullable|string',
                'payment_method_2' => 'nullable|string',
                'payment_nominal_2' => 'nullable|string',
                'payment_type_2' => 'nullable|string',
                'payment_ref_2' => 'nullable|string',
                'payment_method_3' => 'nullable|string',
                'payment_nominal_3' => 'nullable|string',
                'payment_type_3' => 'nullable|string',
                'payment_ref_3' => 'nullable|string',
            ], [
                'kode_faktur_hidden' => 'Kode Faktur',
                'no_faktur_hidden' => 'No Rawat',
                'no_rm' => 'No RM',
                'nama' => 'Nama Pasien',
                'sex' => 'Jenis Kelamin',
                'usia' => 'Usia',
                'alamat' => 'Alamat',
                'poli' => 'Poli',
                'dokter' => 'Dokter',
                'jenis_perawatan' => 'Jenis Perawatan',
                'penjamin' => 'Penjamin',
                'sub_total' => 'Subtotal',
                'potongan_harga' => 'Potongan Harga',
                'administrasi' => 'Administrasi',
                'materai' => 'Materai',
                'total' => 'Total',
                'tagihan' => 'Tagihan',
                'kurang_dibayar' => 'Kurang Dibayar',
                'payment_method_1' => 'Metode Pembayaran 1',
                'payment_nominal_1' => 'Nominal Pembayaran 1',
                'payment_type_1' => 'Tipe Pembayaran 1',
                'payment_ref_1' => 'Referensi Pembayaran 1',
                'payment_method_2' => 'Metode Pembayaran 2',
                'payment_nominal_2' => 'Nominal Pembayaran 2',
                'payment_type_2' => 'Tipe Pembayaran 2',
                'payment_ref_2' => 'Referensi Pembayaran 2',
                'payment_method_3' => 'Metode Pembayaran 3',
                'payment_nominal_3' => 'Nominal Pembayaran 3',
                'payment_type_3' => 'Tipe Pembayaran 3',
                'payment_ref_3' => 'Referensi Pembayaran 3',
            ]);

            if (! empty($validated['no_rawat_hidden'])) {
                $kunjungan = Pendaftaran::where('nomor_register', $validated['no_rawat_hidden'])->firstOrFail();

                // Gerbang SIMGOS masihAdaKunjunganBlmFinal: pembayaran tidak boleh
                // terjadi bila kunjungan masih terbuka, karena rincian bisa saja
                // bertambah setelah uang diterima.
                if (! (bool) $kunjungan->final_hasil) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Kunjungan belum difinal. Pembayaran ditolak sampai kunjungan selesai.',
                    ], 405);
                }
            }

            return $this->runAtomic('kasir-add:'.$validated['kode_faktur_hidden'], function () use ($validated, $request) {
                $kasir = Kasir::create([
                    'kode_faktur' => $validated['kode_faktur_hidden'],
                    'no_rawat' => $validated['no_rawat_hidden'] ?? null,
                    'no_rm' => $validated['no_rm'],
                    'nama' => $validated['nama'],
                    'sex' => $validated['sex'] ?? null,
                    'usia' => $validated['usia'] ?? null,
                    'alamat' => $validated['alamat'] ?? null,
                    'poli' => $validated['poli'],
                    'dokter' => $validated['dokter'] ?? null,
                    'jenis_perawatan' => $validated['jenis_perawatan'],
                    'penjamin' => $validated['penjamin'],
                    'tanggal' => now()->format('Y-m-d'),
                    'sub_total' => $validated['sub_total'],
                    'potongan_harga' => $validated['potongan_harga'] ?? '0',
                    'administrasi' => $validated['administrasi'] ?? '0',
                    'materai' => $validated['materai'] ?? '0',
                    'total' => $validated['total'],
                    'tagihan' => $validated['tagihan'],
                    'kembalian' => $validated['kurang_dibayar'],

                    'payment_method_1' => $validated['payment_method_1'],
                    'payment_nominal_1' => $validated['payment_nominal_1'],
                    'payment_type_1' => $validated['payment_type_1'] ?? null,
                    'payment_ref_1' => $validated['payment_ref_1'] ?? null,

                    'payment_method_2' => $validated['payment_method_2'] ?? null,
                    'payment_nominal_2' => $validated['payment_nominal_2'] ?? null,
                    'payment_type_2' => $validated['payment_type_2'] ?? null,
                    'payment_ref_2' => $validated['payment_ref_2'] ?? null,

                    'payment_method_3' => $validated['payment_method_3'] ?? null,
                    'payment_nominal_3' => $validated['payment_nominal_3'] ?? null,
                    'payment_type_3' => $validated['payment_type_3'] ?? null,
                    'payment_ref_3' => $validated['payment_ref_3'] ?? null,
                ]);

                $dataDetail = json_decode($request->data_hidden, true);

                if (! empty($dataDetail['tindakan'])) {
                    foreach ($dataDetail['tindakan'] as $t) {
                        Kasir_Detail::create([
                            'kode_faktur' => $request->kode_faktur_hidden,
                            'no_rawat' => $request->no_rawat_hidden ?? null,
                            'no_rm' => $request->no_rm,
                            'nama_obat_tindakan' => $t['jenis_tindakan'],
                            'harga_obat_tindakan' => $t['harga'],
                            'pelaksana' => $t['jenis_pelaksana'],
                            'qty' => 1,
                            'subtotal' => $t['harga'],
                            'total' => $t['total'],
                            'tanggal' => $t['tanggal'],
                        ]);
                    }
                }

                if (! empty($dataDetail['apotek'])) {
                    foreach ($dataDetail['apotek'] as $a) {
                        Kasir_Detail::create([
                            'kode_faktur' => $request->kode_faktur_hidden,
                            'no_rawat' => $request->no_rawat_hidden ?? null,
                            'no_rm' => $request->no_rm,
                            'nama_obat_tindakan' => $a['nama_obat_alkes'],
                            'harga_obat_tindakan' => $a['harga'],
                            'qty' => $a['qty'],
                            'subtotal' => $a['harga'] * $a['qty'],
                            'total' => $a['total'],
                            'tanggal' => $a['tanggal'],
                        ]);
                    }
                }

                if (! empty($dataDetail['diskon'])) {
                    foreach ($dataDetail['diskon'] as $d) {
                        Kasir_Detail::create([
                            'kode_faktur' => $request->kode_faktur_hidden,
                            'no_rawat' => $request->no_rawat_hidden ?? null,
                            'no_rm' => $request->no_rm,
                            'nama_diskon' => $d['nama'],
                            'harga_diskon' => abs($d['harga']),
                            'qty' => 1,
                            'subtotal' => abs($d['harga']),
                            'total' => abs($d['nilai']),
                            'tanggal' => $d['tanggal'],
                        ]);
                    }
                }

                $updateApotek = Apotek::where('kode_faktur', $request->kode_faktur_hidden)->first();

                if ($updateApotek) {
                    $updateApotek->status_kasir = 1;
                    $updateApotek->save();
                }

                $updateTindakan = Pelayanan_Soap_Dokter_Tindakan::where('no_rawat', $request->no_rawat_hidden)->get();

                if ($updateTindakan->isNotEmpty()) {
                    foreach ($updateTindakan as $item) {
                        $item->status_kasir = 1;
                        $item->save();
                    }
                }

                return response()->json([
                    'status' => 'success',
                    'message' => 'Pembayaran kasir berhasil dilakukan.',
                    'data' => $kasir,
                ]);
            });
        } catch (ValidationException $e) {
            return response()->json([
                'status' => 'error',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Terjadi kesalahan: '.$e->getMessage(),
            ], 500);
        }
    }

    public function previewData(Request $request)
    {
        try {
            $no_rawat = $request->input('no_rawat');

            if (! $no_rawat) {
                return response()->json(['error' => 'No rawat is required'], 400);
            }

            $tindakan = Tindakan::where('no_rawat', $no_rawat)->get();

            if ($tindakan->isEmpty()) {
                return response()->json([]);
            }

            $formattedData = $tindakan->map(function ($item) {
                return [
                    'jenis_tindakan' => $item->jenis_tindakan ?? '-',
                    'harga' => $item->harga ?? 0,
                    'jenis_pelaksana' => $item->jenis_pelaksana ?? '-',
                ];
            });

            return response()->json($formattedData);
        } catch (\Exception $e) {
            \Log::error('Error in previewData: '.$e->getMessage());

            return response()->json(['error' => 'Terjadi kesalahan saat mengambil data'], 500);
        }
    }

    public function generatePdf($kode_faktur)
    {
        $kasir = Kasir::with('details')->where('kode_faktur', $kode_faktur)->firstOrFail();

        $detailLunas = $kasir->details->map(function ($detail) {
            $nama = $detail->nama_obat_tindakan ?? $detail->nama_diskon ?? '-';
            $harga = $detail->harga_obat_tindakan ?? $detail->harga_diskon ?? 0;
            $qtyPelaksana = $detail->pelaksana ?? $detail->qty ?? 1;
            $total = $detail->total ?? ($detail->subtotal ?? 0);

            return (object) [
                'nama_obat_tindakan' => $nama,
                'harga_obat_tindakan' => $harga,
                'qty_pelaksana' => $qtyPelaksana,
                'total' => $total,
            ];
        });
        $kasir->setRelation('detail_lunas', $detailLunas);

        $namaKlinik = Web_Setting::value('nama');
        $alamatKlinik = Web_Setting::value('alamat');

        $pdf = Pdf::loadView('pdf.kasir_bill', compact('kasir', 'namaKlinik', 'alamatKlinik'))->setPaper('a5', 'landscape');

        return $pdf->stream('kasir_'.$kode_faktur.'.pdf');
    }
}
