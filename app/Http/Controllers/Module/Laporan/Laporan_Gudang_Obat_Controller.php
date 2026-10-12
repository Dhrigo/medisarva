<?php

namespace App\Http\Controllers\Module\Laporan;

use App\Exports\GudangObat\ObatByDiagnosaExport;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;

class Laporan_Gudang_Obat_Controller extends Controller
{
    /**
     * Legacy entry: keep backward-compatibility by delegating to new handler
     */
    public function icd_obat(Request $request)
    {
        return $this->obat_by_diagnosa($request);
    }

    /**
     * JSON endpoint: medications per ICD (with pagination)
     */
    public function icd_obat_medications(Request $request)
    {
        $kode = $request->input('kode_icd10');
        if (! $kode) {
            return response()->json([
                'data' => [],
                'current_page' => 1,
                'last_page' => 1,
                'per_page' => (int) ($request->input('per_page') ?: 25),
                'total' => 0,
            ]);
        }
        $perPage = (int) ($request->input('per_page') ?: 10);
        $search = $request->input('search');
        $dateStart = $request->input('date_start');
        $dateEnd = $request->input('date_end');

        $query = DB::table('pelayanan_soap_dokter_icds as i')
            ->join('pelayanan_soap_dokter_obats as o', 'o.no_rawat', '=', 'i.no_rawat')
            ->where('i.kode_icd10', $kode)
            ->whereNotNull('o.nama_obat')
            ->select([
                DB::raw('o.nama_obat as nama_obat'),
                DB::raw('COUNT(*) as usage_count'),
                DB::raw('COALESCE(SUM(o.jumlah_diberikan), 0) as total_qty'),
                DB::raw('COALESCE(o.satuan_gudang, "-") as satuan'),
            ])
            ->groupBy('o.nama_obat', 'o.satuan_gudang');

        if (! empty($search)) {
            $query->where('o.nama_obat', 'like', "%$search%");
        }
        if (! empty($dateStart)) {
            $query->whereDate('i.created_at', '>=', $dateStart);
        }
        if (! empty($dateEnd)) {
            $query->whereDate('i.created_at', '<=', $dateEnd);
        }

        $paginated = $query->orderByDesc('usage_count')->paginate($perPage);

        return response()->json([
            'data' => $paginated->getCollection()->map(function ($row) {
                return [
                    'nama_obat' => $row->nama_obat,
                    'usage_count' => (int) $row->usage_count,
                    'total_qty' => (int) $row->total_qty,
                    'satuan' => $row->satuan,
                ];
            }),
            'current_page' => $paginated->currentPage(),
            'last_page' => $paginated->lastPage(),
            'per_page' => $paginated->perPage(),
            'total' => $paginated->total(),
        ]);
    }

    /**
     * Export medications per ICD (rows provided by frontend)
     */
    public function export_icd_obat(Request $request)
    {
        $rows = json_decode($request->input('data'), true) ?: [];
        $month = $request->input('month');
        $year = $request->input('year');
        $monthEnd = $request->input('month_end');
        $yearEnd = $request->input('year_end');
        $diagnosa = $request->input('diagnosa');
        $dateStart = $request->input('date_start');
        $dateEnd = $request->input('date_end');

        if ((empty($month) || empty($year)) && ! empty($dateStart)) {
            try {
                $c = Carbon::parse($dateStart);
                $month = $month ?: $c->format('m');
                $year = $year ?: $c->format('Y');
            } catch (\Throwable $e) {
                // ignore parse error, keep placeholders in export
            }
        }
        if ((empty($monthEnd) || empty($yearEnd)) && ! empty($dateEnd)) {
            try {
                $c2 = Carbon::parse($dateEnd);
                $monthEnd = $monthEnd ?: $c2->format('m');
                $yearEnd = $yearEnd ?: $c2->format('Y');
            } catch (\Throwable $e) {
                // ignore parse error, keep placeholders in export
            }
        }

        $headers = ['No', 'Nama Obat', 'Satuan', 'Jumlah'];
        $mapped = [];

        $kodeIcd = $request->input('kode_icd10');
        $medSearch = $request->input('med_search') ?: $request->input('search');

        if ($kodeIcd) {
            // Query ulang data ke database agar export lebih stabil
            $q = DB::table('pelayanan_soap_dokter_icds as i')
                ->join('pelayanan_soap_dokter_obats as o', 'o.no_rawat', '=', 'i.no_rawat')
                ->where('i.kode_icd10', $kodeIcd)
                ->whereNotNull('o.nama_obat')
                ->select([
                    DB::raw('o.nama_obat as nama_obat'),
                    DB::raw('COALESCE(SUM(o.jumlah_diberikan), 0) as total_qty'),
                    DB::raw('COALESCE(o.satuan_gudang, "-") as satuan'),
                    DB::raw('COUNT(*) as usage_count'),
                ])
                ->groupBy('o.nama_obat', 'o.satuan_gudang');

            if (!empty($medSearch)) {
                $q->where('o.nama_obat', 'like', "%$medSearch%");
            }
            if (! empty($dateStart)) {
                $q->whereDate('i.created_at', '>=', $dateStart);
            }
            if (! empty($dateEnd)) {
                $q->whereDate('i.created_at', '<=', $dateEnd);
            }
            
            $results = $q->orderByDesc('usage_count')->get();
            
            foreach ($results as $idx => $r) {
                $mapped[] = [
                    $idx + 1,
                    $r->nama_obat ?? '-',
                    $r->satuan ?? '-',
                    (int) ($r->total_qty ?? 0),
                ];
            }
        } else {
            // Fallback ke data dari request jika kode ICD tidak ada
            foreach ($rows as $idx => $r) {
                $mapped[] = [
                    $idx + 1,
                    $r['nama_obat'] ?? '-',
                    $r['satuan'] ?? '-',
                    (int) ($r['total_qty'] ?? $r['usage_count'] ?? 0),
                ];
            }
        }
        $filename = 'icd_obat_'.now()->format('Ymd_His').'.xlsx';

        return Excel::download(new ObatByDiagnosaExport($headers, $mapped, $month, $year, $diagnosa, $monthEnd, $yearEnd), $filename);
    }

    /**
     * ICD options for searchable dropdown (JSON)
     */
    public function icd_options(Request $request)
    {
        $search = $request->input('search');
        $dateStart = $request->input('date_start');
        $dateEnd = $request->input('date_end');
        $limit = (int) ($request->input('limit') ?: 20);

        $q = DB::table('pelayanan_soap_dokter_icds as i')
            ->join('pendaftarans as p', 'p.nomor_register', '=', 'i.no_rawat')
            ->whereNotNull('i.kode_icd10')
            ->select([
                'i.kode_icd10',
                'i.nama_icd10',
                DB::raw('COUNT(DISTINCT i.no_rawat) as visits'),
            ])
            ->groupBy('i.kode_icd10', 'i.nama_icd10');

        if (! empty($search)) {
            $q->where(function ($w) use ($search) {
                $w->where('i.kode_icd10', 'like', "%$search%")
                    ->orWhere('i.nama_icd10', 'like', "%$search%");
            });
        }
        if (! empty($dateStart)) {
            $q->whereDate('p.tanggal_kujungan', '>=', $dateStart);
        }
        if (! empty($dateEnd)) {
            $q->whereDate('p.tanggal_kujungan', '<=', $dateEnd);
        }

        $items = $q->orderByDesc('visits')->limit($limit)->get()->map(function ($row) {
            return [
                'kode_icd10' => $row->kode_icd10,
                'nama_icd10' => $row->nama_icd10,
            ];
        });

        return response()->json(['data' => $items]);
    }

    public function kartu_stok(Request $request)
    {
        $title = 'Laporan Kartu Stok';
        $frekuensi = $request->input('frekuensi', 'harian');
        $tanggal = $request->input('tanggal');
        $bulan = $request->input('bulan');
        $tahun = $request->input('tahun');
        $namaObat = $request->input('nama_obat');
        $perPage = (int) ($request->input('per_page') ?: 50);
        $shouldLoad = (bool) $request->boolean('load');

        $obatList = DB::table('stok_obat_klinik')
            ->select('nama_obat_alkes')
            ->distinct()
            ->whereNotNull('nama_obat_alkes')
            ->where('nama_obat_alkes', '!=', '')
            ->orderBy('nama_obat_alkes')
            ->limit(500)
            ->pluck('nama_obat_alkes')
            ->toArray();

        if ($shouldLoad) {
            // PEMASUKAN: Pembelian
            $pembelian = DB::table('pembelian_obat_details as pod')
                ->join('pembelians as p', 'p.nomor_faktur', '=', 'pod.nomor_faktur')
                ->select([
                    'p.tgl_pembelian as tanggal',
                    'pod.nama_obat_alkes as nama_obat',
                    'pod.kode_obat_alkes',
                    'pod.batch as kode_batch',
                    'pod.exp as expired_date',
                    DB::raw('CAST(pod.qty as SIGNED) as qty'),
                    DB::raw('"Pembelian" as jenis'),
                    DB::raw('"masuk" as tipe'),
                    DB::raw('p.nomor_faktur as referensi'),
                ])
                ->whereNotNull('p.tgl_pembelian');

            // PEMASUKAN: Permintaan Barang (yang sudah dikonfirmasi)
            $permintaan = DB::table('permintaan_barang_details as pbd')
                ->join('permintaan_barangs as pb', 'pb.kode_request', '=', 'pbd.kode_request')
                ->select([
                    'pb.created_at as tanggal',
                    'pbd.nama_obat_alkes as nama_obat',
                    'pbd.kode_obat_alkes',
                    DB::raw('NULL as kode_batch'),
                    DB::raw('NULL as expired_date'),
                    DB::raw('CAST(pbd.qty as SIGNED) as qty'),
                    DB::raw('"Permintaan Barang" as jenis'),
                    DB::raw('"masuk" as tipe'),
                    DB::raw('pb.kode_request as referensi'),
                ])
                ->where('pb.status', 'Selesai')
                ->whereNotNull('pb.created_at');

            // PENGELUARAN: Stok Apotek (pengambilan dari gudang ke apotek)
            $stokApotek = DB::table('stok_apoteks as sa')
                ->select([
                    'sa.created_at as tanggal',
                    'sa.nama_obat as nama_obat',
                    'sa.kode_obat as kode_obat_alkes',
                    DB::raw('NULL as kode_batch'),
                    'sa.expired as expired_date',
                    DB::raw('CAST(sa.qty as SIGNED) as qty'),
                    DB::raw('"Ke Apotek" as jenis'),
                    DB::raw('"keluar" as tipe'),
                    DB::raw('CONCAT("APT-", sa.id) as referensi'),
                ])
                ->whereNotNull('sa.created_at');

            // PENGELUARAN: Pengeluaran Barang
            $pengeluaran = DB::table('pengeluaran_barang_items as pbi')
                ->join('pengeluaran_barang as pb', 'pb.id', '=', 'pbi.pengeluaran_id')
                ->select([
                    'pb.created_at as tanggal',
                    'pbi.nama_obat_alkes as nama_obat',
                    'pbi.kode_obat_alkes',
                    'pbi.batch as kode_batch',
                    DB::raw('NULL as expired_date'),
                    DB::raw('CAST(pbi.qty as SIGNED) as qty'),
                    DB::raw('CONCAT("Pengeluaran - ", pb.jenis_pengeluaran) as jenis'),
                    DB::raw('"keluar" as tipe'),
                    DB::raw('pb.kode_barang_keluar as referensi'),
                ])
                ->whereNotNull('pb.created_at');

            $query = $pembelian
                ->unionAll($permintaan)
                ->unionAll($stokApotek)
                ->unionAll($pengeluaran);

            $wrappedQuery = DB::table(DB::raw("({$query->toSql()}) as movements"))
                ->mergeBindings($query);

            if (! empty($namaObat)) {
                $wrappedQuery->where('nama_obat', $namaObat);
            }

            if ($frekuensi === 'harian' && ! empty($tanggal)) {
                $wrappedQuery->whereDate('tanggal', $tanggal);
            } elseif ($frekuensi === 'bulanan' && ! empty($bulan) && ! empty($tahun)) {
                $wrappedQuery->whereYear('tanggal', $tahun)
                    ->whereMonth('tanggal', $bulan);
            }

            $currentStock = [];
            if (! empty($namaObat)) {
                $stok = DB::table('stok_obat_klinik')
                    ->where('nama_obat_alkes', $namaObat)
                    ->sum('qty');
                $currentStock[$namaObat] = (int) $stok;
            }

            $paginated = $wrappedQuery->orderBy('tanggal', 'asc')->paginate($perPage);

            $runningBalance = 0;
            $mappedData = $paginated->getCollection()->map(function ($row) use (&$runningBalance) {
                $stokMasuk = $row->tipe === 'masuk' ? (int) $row->qty : 0;
                $stokKeluar = $row->tipe === 'keluar' ? (int) $row->qty : 0;
                $runningBalance += $stokMasuk - $stokKeluar;

                return [
                    'tanggal' => $row->tanggal,
                    'nama_obat' => $row->nama_obat,
                    'kode_batch' => $row->kode_batch ?? '-',
                    'expired_date' => $row->expired_date ?? '-',
                    'jenis' => $row->jenis,
                    'stok_masuk' => $stokMasuk,
                    'stok_keluar' => $stokKeluar,
                    'sisa_stok' => $runningBalance,
                    'referensi' => $row->referensi ?? '-',
                ];
            })->values();

            $payload = [
                'data' => $mappedData,
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
            ];
        } else {
            $payload = [
                'data' => [],
                'current_page' => 1,
                'last_page' => 1,
                'per_page' => $perPage,
                'total' => 0,
            ];
            $currentStock = [];
        }

        return Inertia::render('module/laporan/gudang-obat/kartu-stok/index', [
            'title' => $title,
            'kartuStokData' => $payload,
            'obatList' => $obatList,
            'currentStock' => $currentStock,
            'filters' => [
                'frekuensi' => $frekuensi,
                'tanggal' => $tanggal,
                'bulan' => $bulan,
                'tahun' => $tahun,
                'nama_obat' => $namaObat,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function export_kartu_stok(Request $request)
    {
        $rows = json_decode($request->input('data'), true) ?: [];
        $frekuensi = $request->input('frekuensi');
        $tanggal = $request->input('tanggal');
        $bulan = $request->input('bulan');
        $tahun = $request->input('tahun');
        $namaObat = $request->input('nama_obat');

        $headers = ['No', 'Tanggal', 'Nama Obat', 'Jenis Transaksi', 'Batch', 'Expired', 'Stok Masuk', 'Stok Keluar', 'Sisa Stok', 'Referensi'];
        $mapped = [];
        foreach ($rows as $idx => $r) {
            $mapped[] = [
                $idx + 1,
                $r['tanggal'] ?? '-',
                $r['nama_obat'] ?? '-',
                $r['jenis'] ?? '-',
                $r['kode_batch'] ?? '-',
                $r['expired_date'] ?? '-',
                (int) ($r['stok_masuk'] ?? 0),
                (int) ($r['stok_keluar'] ?? 0),
                (int) ($r['sisa_stok'] ?? 0),
                $r['referensi'] ?? '-',
            ];
        }

        $filename = 'kartu_stok_'.now()->format('Ymd_His').'.xlsx';

        return Excel::download(new \App\Exports\GudangObat\KartuStokExport($headers, $mapped, $frekuensi, $tanggal, $bulan, $tahun, $namaObat), $filename);
    }

    /**
     * New main page: Obat by Diagnosa (lazy loaded)
     */
    public function obat_by_diagnosa(Request $request)
    {
        $title = 'Obat By Diagnosa';
        $search = $request->input('search');
        $perPage = (int) ($request->input('per_page') ?: 50);
        $dateStart = $request->input('date_start');
        $dateEnd = $request->input('date_end');
        $kodeIcd = $request->input('kode_icd10');
        $shouldLoad = (bool) $request->boolean('load');

        if ($shouldLoad) {
            $query = DB::table('pelayanan_soap_dokter_icds as i')
                ->join('pendaftarans as p', 'p.nomor_register', '=', 'i.no_rawat')
                ->select([
                    'i.kode_icd10',
                    'i.nama_icd10',
                    DB::raw('COUNT(DISTINCT i.no_rawat) as visits'),
                    DB::raw('COUNT(DISTINCT p.nomor_rm) as patients'),
                ])
                ->whereNotNull('i.kode_icd10')
                ->groupBy('i.kode_icd10', 'i.nama_icd10');

            if (! empty($search)) {
                $query->where(function ($q) use ($search) {
                    $q->where('i.kode_icd10', 'like', "%$search%")
                        ->orWhere('i.nama_icd10', 'like', "%$search%");
                });
            }
            if (! empty($kodeIcd)) {
                $query->where('i.kode_icd10', $kodeIcd);
            }
            if (! empty($dateStart)) {
                $query->whereDate('p.tanggal_kujungan', '>=', $dateStart);
            }
            if (! empty($dateEnd)) {
                $query->whereDate('p.tanggal_kujungan', '<=', $dateEnd);
            }

            $paginated = $query->orderByDesc('visits')->paginate($perPage);

            $payload = [
                'data' => $paginated->getCollection()->map(function ($row) {
                    return [
                        'kode_icd10' => $row->kode_icd10,
                        'nama_icd10' => $row->nama_icd10,
                        'visits' => (int) $row->visits,
                        'patients' => (int) $row->patients,
                    ];
                })->values(),
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
            ];
        } else {
            $payload = [
                'data' => [],
                'current_page' => 1,
                'last_page' => 1,
                'per_page' => $perPage,
                'total' => 0,
            ];
        }

        return Inertia::render('module/laporan/gudang-obat/obat-by-diagnosa/index', [
            'title' => $title,
            'icdObatData' => $payload,
            'filters' => [
                'search' => $search,
                'date_start' => $dateStart,
                'date_end' => $dateEnd,
                'per_page' => $perPage,
            ],
        ]);
    }

    /**
     * Wrappers for new route names
     */
    public function obat_by_diagnosa_medications(Request $request)
    {
        return $this->icd_obat_medications($request);
    }

    public function export_obat_by_diagnosa(Request $request)
    {
        return $this->export_icd_obat($request);
    }

    public function penerimaan_obat(Request $request)
    {
        $title = 'Laporan Penerimaan Obat';
        $bulan = $request->input('bulan');
        $tahun = $request->input('tahun');
        $perPage = (int) ($request->input('per_page') ?: 50);
        $shouldLoad = (bool) $request->boolean('load');

        if ($shouldLoad && ! empty($bulan) && ! empty($tahun)) {
            $pembelianQuery = DB::table('pembelian_details as pd')
                ->join('pembelians as p', 'pd.nomor_faktur', '=', 'p.nomor_faktur')
                ->select([
                    'p.tanggal_terima_barang as tanggal_terima',
                    'pd.nama_obat_alkes as nama_obat',
                    DB::raw("'unit' as satuan"),
                    'pd.batch as kode_batch',
                    'pd.qty as jumlah',
                    'pd.harga_satuan',
                    DB::raw('(pd.qty * pd.harga_satuan) as total_harga'),
                    'p.supplier as nama_supplier',
                    'p.nomor_faktur as no_faktur',
                    'pd.exp as expired_date',
                ])
                ->whereYear('p.tanggal_terima_barang', $tahun)
                ->whereMonth('p.tanggal_terima_barang', $bulan);

            $permintaanQuery = DB::table('permintaan_barang_details as pbd')
                ->join('permintaan_barangs as pb', 'pbd.kode_request', '=', 'pb.kode_request')
                ->select([
                    'pb.tanggal_input as tanggal_terima',
                    'pbd.nama_obat_alkes as nama_obat',
                    DB::raw("'unit' as satuan"),
                    DB::raw("'-' as kode_batch"),
                    'pbd.qty as jumlah',
                    DB::raw('0 as harga_satuan'),
                    DB::raw('0 as total_harga'),
                    'pb.nama_klinik as nama_supplier',
                    'pb.kode_request as no_faktur',
                    DB::raw("'-' as expired_date"),
                ])
                ->where('pbd.jenis_barang', 'obat')
                ->where('pb.status', 'Selesai')
                ->whereYear('pb.tanggal_input', $tahun)
                ->whereMonth('pb.tanggal_input', $bulan);

            $query = $pembelianQuery->unionAll($permintaanQuery);

            $wrappedQuery = DB::table(DB::raw("({$query->toSql()}) as combined"))
                ->mergeBindings($query)
                ->orderBy('tanggal_terima', 'desc');

            $paginated = $wrappedQuery->paginate($perPage);

            $payload = [
                'data' => $paginated->getCollection()->map(function ($row) {
                    return [
                        'tanggal_terima' => $row->tanggal_terima,
                        'nama_obat' => $row->nama_obat,
                        'satuan' => $row->satuan,
                        'kode_batch' => $row->kode_batch ?? '-',
                        'jumlah' => (int) $row->jumlah,
                        'harga_satuan' => (float) $row->harga_satuan,
                        'total_harga' => (float) $row->total_harga,
                        'nama_supplier' => $row->nama_supplier,
                        'no_faktur' => $row->no_faktur,
                        'expired_date' => $row->expired_date ?? '-',
                    ];
                })->values(),
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
            ];
        } else {
            $payload = [
                'data' => [],
                'current_page' => 1,
                'last_page' => 1,
                'per_page' => $perPage,
                'total' => 0,
            ];
        }

        return Inertia::render('module/laporan/gudang-obat/penerimaan-obat/index', [
            'title' => $title,
            'penerimaanData' => $payload,
            'filters' => [
                'bulan' => $bulan,
                'tahun' => $tahun,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function export_penerimaan_obat(Request $request)
    {
        $bulan = $request->input('bulan');
        $tahun = $request->input('tahun');

        $pembelianQuery = DB::table('pembelian_details as pd')
            ->join('pembelians as p', 'pd.nomor_faktur', '=', 'p.nomor_faktur')
            ->select([
                'p.tanggal_terima_barang as tanggal_terima',
                'pd.nama_obat_alkes as nama_obat',
                DB::raw("'unit' as satuan"),
                'pd.batch as kode_batch',
                'pd.qty as jumlah',
                'pd.harga_satuan',
                DB::raw('(pd.qty * pd.harga_satuan) as total_harga'),
                'p.supplier as nama_supplier',
                'p.nomor_faktur as no_faktur',
                'pd.exp as expired_date',
            ]);

        if (! empty($tahun)) {
            $pembelianQuery->whereYear('p.tanggal_terima_barang', $tahun);
        }
        if (! empty($bulan)) {
            $pembelianQuery->whereMonth('p.tanggal_terima_barang', $bulan);
        }

        $permintaanQuery = DB::table('permintaan_barang_details as pbd')
            ->join('permintaan_barangs as pb', 'pbd.kode_request', '=', 'pb.kode_request')
            ->select([
                'pb.tanggal_input as tanggal_terima',
                'pbd.nama_obat_alkes as nama_obat',
                DB::raw("'unit' as satuan"),
                DB::raw("'-' as kode_batch"),
                'pbd.qty as jumlah',
                DB::raw('0 as harga_satuan'),
                DB::raw('0 as total_harga'),
                'pb.nama_klinik as nama_supplier',
                'pb.kode_request as no_faktur',
                DB::raw("'-' as expired_date"),
            ])
            ->where('pbd.jenis_barang', 'obat')
            ->where('pb.status', 'Selesai');

        if (! empty($tahun)) {
            $permintaanQuery->whereYear('pb.tanggal_input', $tahun);
        }
        if (! empty($bulan)) {
            $permintaanQuery->whereMonth('pb.tanggal_input', $bulan);
        }

        $results = $pembelianQuery->unionAll($permintaanQuery)
            ->orderBy('tanggal_terima', 'desc')
            ->get();

        $headers = ['Tanggal Terima', 'Nama Obat', 'Satuan', 'Kode Batch', 'Jumlah', 'Harga Satuan', 'Total Harga', 'Nama Supplier', 'No. Faktur'];
        $mapped = [];
        foreach ($results as $row) {
            $mapped[] = [
                $row->tanggal_terima ?? '-',
                $row->nama_obat ?? '-',
                $row->satuan ?? '-',
                $row->kode_batch ?? '-',
                (int) ($row->jumlah ?? 0),
                (float) ($row->harga_satuan ?? 0),
                (float) ($row->total_harga ?? 0),
                $row->nama_supplier ?? '-',
                $row->no_faktur ?? '-',
            ];
        }

        $filename = 'penerimaan_obat_'.now()->format('Ymd_His').'.xlsx';

        return Excel::download(new \App\Exports\GudangObat\PenerimaanObatExport($headers, $mapped, $bulan, $tahun), $filename);
    }

    public function top_10(Request $request)
    {
        $title = 'Top 10 Obat Keluar';
        $bulan = $request->input('bulan');
        $tahun = $request->input('tahun');
        $perPage = (int) ($request->input('per_page') ?: 50);
        $shouldLoad = (bool) $request->boolean('load');

        if ($shouldLoad && ! empty($bulan) && ! empty($tahun)) {
            $query = DB::table('pelayanan_soap_dokter_obats')
                ->select([
                    'nama_obat',
                    'satuan_gudang',
                    DB::raw('SUM(CAST(jumlah_diberikan as SIGNED)) as total_jumlah'),
                ])
                ->whereNotNull('nama_obat')
                ->whereNotNull('jumlah_diberikan')
                ->whereYear('created_at', $tahun)
                ->whereMonth('created_at', $bulan)
                ->groupBy('nama_obat', 'satuan_gudang')
                ->orderByDesc('total_jumlah');

            $paginated = $query->paginate($perPage);

            $payload = [
                'data' => $paginated->getCollection()->map(function ($row, $index) use ($paginated) {
                    return [
                        'no' => ($paginated->currentPage() - 1) * $paginated->perPage() + $index + 1,
                        'nama_obat' => $row->nama_obat,
                        'satuan' => $row->satuan_gudang ?? '-',
                        'jumlah' => (int) $row->total_jumlah,
                    ];
                })->values(),
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
            ];
        } else {
            $payload = [
                'data' => [],
                'current_page' => 1,
                'last_page' => 1,
                'per_page' => $perPage,
                'total' => 0,
            ];
        }

        return Inertia::render('module/laporan/gudang-obat/top-10/index', [
            'title' => $title,
            'top10Data' => $payload,
            'filters' => [
                'bulan' => $bulan,
                'tahun' => $tahun,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function export_top_10(Request $request)
    {
        $bulan = $request->input('bulan');
        $tahun = $request->input('tahun');

        $query = DB::table('pelayanan_soap_dokter_obats')
            ->select([
                'nama_obat',
                'satuan_gudang',
                DB::raw('SUM(CAST(jumlah_diberikan as SIGNED)) as total_jumlah'),
            ])
            ->whereNotNull('nama_obat')
            ->whereNotNull('jumlah_diberikan');

        if (! empty($tahun)) {
            $query->whereYear('created_at', $tahun);
        }
        if (! empty($bulan)) {
            $query->whereMonth('created_at', $bulan);
        }

        $results = $query->groupBy('nama_obat', 'satuan_gudang')
            ->orderByDesc('total_jumlah')
            ->get();

        $headers = ['No', 'Nama Obat', 'Satuan', 'Jumlah'];
        $mapped = [];
        foreach ($results as $index => $row) {
            $mapped[] = [
                $index + 1,
                $row->nama_obat ?? '-',
                $row->satuan_gudang ?? '-',
                (int) ($row->total_jumlah ?? 0),
            ];
        }

        $filename = 'top_10_obat_'.now()->format('Ymd_His').'.xlsx';

        return Excel::download(new \App\Exports\GudangObat\Top10ObatExport($headers, $mapped, $bulan, $tahun), $filename);
    }

    public function retur_rusak(Request $request)
    {
        $title = 'Laporan Retur / Obat Rusak / Obat Kadaluarsa';
        $bulan = $request->input('bulan');
        $tahun = $request->input('tahun');
        $perPage = (int) ($request->input('per_page') ?: 50);
        $shouldLoad = (bool) $request->boolean('load');

        if ($shouldLoad && ! empty($bulan) && ! empty($tahun)) {
            $query = DB::table('pengeluaran_barang_items as pbi')
                ->join('pengeluaran_barang as pb', 'pbi.pengeluaran_id', '=', 'pb.id')
                ->select([
                    'pb.tanggal_return as tanggal_retur',
                    'pbi.nama_obat_alkes as nama_obat',
                    DB::raw("'unit' as satuan"),
                    'pbi.batch as kode_batch',
                    'pbi.qty as jumlah',
                    'pb.jenis_pengeluaran as keterangan',
                ])
                ->whereYear('pb.tanggal_return', $tahun)
                ->whereMonth('pb.tanggal_return', $bulan)
                ->whereIn('pb.jenis_pengeluaran', ['Retur', 'Rusak', 'Kadaluarsa'])
                ->orderBy('pb.tanggal_return', 'desc');

            $paginated = $query->paginate($perPage);

            $payload = [
                'data' => $paginated->getCollection()->map(function ($row) {
                    return [
                        'tanggal_retur' => $row->tanggal_retur,
                        'nama_obat' => $row->nama_obat,
                        'satuan' => $row->satuan,
                        'kode_batch' => $row->kode_batch ?? '-',
                        'jumlah' => (int) $row->jumlah,
                        'keterangan' => $row->keterangan,
                    ];
                })->values(),
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
            ];
        } else {
            $payload = [
                'data' => [],
                'current_page' => 1,
                'last_page' => 1,
                'per_page' => $perPage,
                'total' => 0,
            ];
        }

        return Inertia::render('module/laporan/gudang-obat/retur-rusak/index', [
            'title' => $title,
            'returData' => $payload,
            'filters' => [
                'bulan' => $bulan,
                'tahun' => $tahun,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function export_retur_rusak(Request $request)
    {
        $bulan = $request->input('bulan');
        $tahun = $request->input('tahun');

        $query = DB::table('pengeluaran_barang_items as pbi')
            ->join('pengeluaran_barang as pb', 'pbi.pengeluaran_id', '=', 'pb.id')
            ->select([
                'pb.tanggal_return as tanggal_retur',
                'pbi.nama_obat_alkes as nama_obat',
                DB::raw("'unit' as satuan"),
                'pbi.batch as kode_batch',
                'pbi.qty as jumlah',
                'pb.jenis_pengeluaran as keterangan',
            ])
            ->whereIn('pb.jenis_pengeluaran', ['Retur', 'Rusak', 'Kadaluarsa']);

        if (! empty($tahun)) {
            $query->whereYear('pb.tanggal_return', $tahun);
        }
        if (! empty($bulan)) {
            $query->whereMonth('pb.tanggal_return', $bulan);
        }

        $results = $query->orderBy('pb.tanggal_return', 'desc')->get();

        $headers = ['Tanggal Retur', 'Nama Obat', 'Satuan', 'Kode Batch', 'Jumlah', 'Keterangan'];
        $mapped = [];
        foreach ($results as $row) {
            $mapped[] = [
                $row->tanggal_retur ?? '-',
                $row->nama_obat ?? '-',
                $row->satuan ?? '-',
                $row->kode_batch ?? '-',
                (int) ($row->jumlah ?? 0),
                $row->keterangan ?? '-',
            ];
        }

        $filename = 'retur_rusak_kadaluarsa_'.now()->format('Ymd_His').'.xlsx';

        return Excel::download(new \App\Exports\GudangObat\ReturRusakExport($headers, $mapped, $bulan, $tahun), $filename);
    }
}
