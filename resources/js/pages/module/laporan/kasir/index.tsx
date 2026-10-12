import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { router, usePage } from '@inertiajs/react';
import { Filter, RotateCcw } from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';

// Layout imports
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';

// -----------------------
// Laporan Faktur Lunas Kasir
// -----------------------
interface KasirRow {
    kode_faktur?: string;
    no_rm?: string;
    no_rawat?: string;
    nama?: string;
    poli?: string;
    dokter?: string;
    penjamin?: string;
    sub_total?: number | string;
    potongan_harga?: number | string;
    administrasi?: number | string;
    materai?: number | string;
    total?: number | string;
    payment_method_1?: string;
    payment_nominal_1?: number | string;
    payment_method_2?: string;
    payment_nominal_2?: number | string;
    payment_method_3?: string;
    payment_nominal_3?: number | string;
    tanggal?: string;
    user_input_name?: string;
}

const formatDatePart = (iso?: string) => {
    if (!iso) return '';
    const parts = String(iso).split('T');
    return parts[0] || '';
};

const formatTimePart = (iso?: string) => {
    if (!iso) return '';
    const parts = String(iso).split('T');
    return (parts[1] || '').slice(0, 5);
};

const formatRupiah = (amount: number) => {
    return 'Rp ' + amount.toLocaleString('id-ID');
};

const truncateText = (text: string | undefined, maxLength: number) => {
    if (!text) return '-';
    return text.length > maxLength ? text.substring(0, maxLength) + '...' : text;
};

const getCsrf = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
// removed print URL
const EXPORT_URL = '/laporan/kasir/export';
const DETAIL_API = '/laporan/kasir-detail/data';
// removed print detail URL

type PageProps = { 
    title: string; 
    kasirData: {
        data: KasirRow[];
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
    };
    poliList?: string[];
    filters?: {
        tanggal_awal?: string;
        tanggal_akhir?: string;
        filter_poli?: string;
        per_page?: number;
    };
};

const LaporanKasir = () => {
    const { props } = usePage<PageProps>();
    const [dateStart, setDateStart] = useState(props.filters?.tanggal_awal || '');
    const [dateEnd, setDateEnd] = useState(props.filters?.tanggal_akhir || '');
    const [filterPoli, setFilterPoli] = useState(props.filters?.filter_poli || '');
    const [perPage, setPerPage] = useState(props.filters?.per_page || 50);
    const [loading, setLoading] = useState(false);
    const [showDetail, setShowDetail] = useState(false);
    const [detailLoading, setDetailLoading] = useState(false);
    const [detailRows, setDetailRows] = useState<any[]>([]);
    const [selectedInvoice, setSelectedInvoice] = useState<string>('');
    const [detailItem, setDetailItem] = useState<KasirRow | null>(null);

    // Data dari backend (sudah paginated)
    const kasirData = useMemo(() => {
        return props?.kasirData || {
            data: [],
            current_page: 1,
            last_page: 1,
            per_page: 50,
            total: 0,
        };
    }, [props]);

    const poliOptions = useMemo(() => {
        return props?.poliList || [];
    }, [props]);

    // Check if any filter is active
    const hasActiveFilter = useMemo(() => {
        return !!(dateStart || dateEnd || filterPoli);
    }, [dateStart, dateEnd, filterPoli]);

    // Function untuk apply filter
    const handleApplyFilter = () => {
        if (!dateStart && !dateEnd && !filterPoli) {
            return;
        }
        
        setLoading(true);
        router.get(
            '/laporan/kasir',
            {
                tanggal_awal: dateStart,
                tanggal_akhir: dateEnd,
                filter_poli: filterPoli,
                per_page: perPage,
            },
            {
                preserveState: true,
                preserveScroll: true,
                onFinish: () => setLoading(false),
            }
        );
    };
    
    // Handle Enter key press
    const handleKeyPress = (e: React.KeyboardEvent) => {
        if (e.key === 'Enter') {
            handleApplyFilter();
        }
    };

    // Server-side pagination
    const currentPage = kasirData.current_page;
    const totalPages = kasirData.last_page;
    const totalItems = kasirData.total;
    const currentPageData = kasirData.data;

    const handlePageChange = (newPage: number) => {
        if (newPage < 1 || newPage > totalPages) return;
        setLoading(true);
        router.get(
            '/laporan/kasir',
            {
                tanggal_awal: dateStart,
                tanggal_akhir: dateEnd,
                filter_poli: filterPoli,
                per_page: perPage,
                page: newPage,
            },
            {
                preserveState: true,
                preserveScroll: true,
                onFinish: () => setLoading(false),
            }
        );
    };

    const handleReset = () => {
        setDateStart('');
        setDateEnd('');
        setFilterPoli('');
        setPerPage(50);
        router.get('/laporan/kasir', {}, { preserveState: false });
    };

    // removed submitPrint

    // removed handlePrint

    const submitExport = () => {
        const csrf = getCsrf();
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = EXPORT_URL;

        const token = document.createElement('input');
        token.type = 'hidden';
        token.name = '_token';
        token.value = csrf;
        form.appendChild(token);

        const start = document.createElement('input');
        start.type = 'hidden';
        start.name = 'tanggal_awal';
        start.value = dateStart;
        form.appendChild(start);

        const end = document.createElement('input');
        end.type = 'hidden';
        end.name = 'tanggal_akhir';
        end.value = dateEnd;
        form.appendChild(end);

        const poli = document.createElement('input');
        poli.type = 'hidden';
        poli.name = 'poli';
        poli.value = filterPoli;
        form.appendChild(poli);

        document.body.appendChild(form);
        form.submit();
        document.body.removeChild(form);
    };
    const handleExport = () => {
        if (!currentPageData.length) return;
        submitExport();
    };

    const loadDetail = async (kode_faktur: string, item: KasirRow) => {
        if (!kode_faktur) return;
        setDetailLoading(true);
        setSelectedInvoice(kode_faktur);
        setDetailItem(item);
        try {
            const res = await fetch(DETAIL_API + '?kode_faktur=' + encodeURIComponent(kode_faktur), {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            });
            const json = await res.json();
            setDetailRows(Array.isArray(json?.data) ? json.data : []);
            setShowDetail(true);
        } catch (e) {
            setDetailRows([]);
            setShowDetail(true);
        } finally {
            setDetailLoading(false);
        }
    };

    const closeDetail = () => {
        setShowDetail(false);
        setDetailItem(null);
        setDetailRows([]);
    };

    // Hitung total item dan total pendapatan dari detail
    const detailTotalItem = detailRows.length;
    const detailTotalPendapatan = detailRows.reduce((sum, d) => sum + (Number(d.total) || 0), 0);

    // removed submitPrintDetail

    // Tidak ada print detail untuk kasir

    // No row detail popup for kasir

    const breadcrumbsLap: BreadcrumbItem[] = [
        { title: 'Laporan', href: '' },
        { title: 'Kasir', href: '' },
    ];

    // Tidak ada aggregate detail pada halaman kasir ini

    return (
        <AppLayout breadcrumbs={breadcrumbsLap}>
            <div className="px-4 py-6 sm:px-6 lg:px-8">
                <Card>
                    <CardHeader>
                        <CardTitle>Laporan Faktur Lunas Kasir</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="mb-4 grid grid-cols-1 gap-4 md:grid-cols-12">
                            <div className="md:col-span-2">
                                <label className="mb-1 block text-sm font-medium">Tanggal Awal</label>
                                <Input
                                    type="date"
                                    value={dateStart}
                                    onChange={(e) => setDateStart(e.target.value)}
                                    onKeyPress={handleKeyPress}
                                    className="dark:[&::-webkit-calendar-picker-indicator]:invert"
                                />
                            </div>
                            <div className="md:col-span-2">
                                <label className="mb-1 block text-sm font-medium">Tanggal Akhir</label>
                                <Input
                                    type="date"
                                    value={dateEnd}
                                    onChange={(e) => setDateEnd(e.target.value)}
                                    onKeyPress={handleKeyPress}
                                    className="dark:[&::-webkit-calendar-picker-indicator]:invert"
                                />
                            </div>
                            <div className="md:col-span-3">
                                <label className="mb-1 block text-sm font-medium">Poli</label>
                                <Select value={filterPoli || 'all'} onValueChange={(value) => setFilterPoli(value === 'all' ? '' : value)}>
                                    <SelectTrigger>
                                        <SelectValue placeholder="-- Semua Poli --" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="all">-- Semua Poli --</SelectItem>
                                        {poliOptions.map((p) => (
                                            <SelectItem key={p} value={p}>
                                                {p}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                            <div className="md:col-span-2">
                                <label className="mb-1 block text-sm font-medium">Jumlah Data</label>
                                <Select value={String(perPage)} onValueChange={(value) => setPerPage(Number(value))}>
                                    <SelectTrigger>
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="10">10</SelectItem>
                                        <SelectItem value="25">25</SelectItem>
                                        <SelectItem value="50">50</SelectItem>
                                        <SelectItem value="100">100</SelectItem>
                                        <SelectItem value="200">200</SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                            <div className="flex items-end justify-end gap-2 md:col-span-3">
                                <Button 
                                    variant="default" 
                                    onClick={handleApplyFilter} 
                                    disabled={loading || (!dateStart && !dateEnd && !filterPoli)} 
                                    title="Terapkan Filter"
                                >
                                    <Filter className="mr-2 h-4 w-4" />
                                    Filter
                                </Button>
                                <Button variant="outline" size="icon" onClick={handleReset} title="Reset">
                                    <RotateCcw className="h-4 w-4" />
                                </Button>
                                <Button variant="outline" onClick={handleExport} disabled={loading || currentPageData.length === 0}>
                                    Export Excel
                                </Button>
                                {/* print removed */}
                            </div>
                        </div>

                        <div className="overflow-x-auto">
                            <table className="w-full border-collapse">
                                <thead>
                                    <tr className="bg-muted">
                                        <th className="p-2 text-center text-sm font-semibold">No</th>
                                        <th className="p-2 text-center text-sm font-semibold">Invoice</th>
                                        <th className="p-2 text-center text-sm font-semibold">No RM</th>
                                        <th className="p-2 text-center text-sm font-semibold">No Rawat</th>
                                        <th className="p-2 text-center text-sm font-semibold">Nama</th>
                                        <th className="p-2 text-center text-sm font-semibold">Poli</th>
                                        <th className="p-2 text-center text-sm font-semibold">Dokter</th>
                                        <th className="p-2 text-center text-sm font-semibold">Penjamin</th>
                                        <th className="p-2 text-center text-sm font-semibold">Total</th>
                                        <th className="p-2 text-center text-sm font-semibold">Pembayaran</th>
                                        <th className="p-2 text-center text-sm font-semibold">Tanggal</th>
                                        <th className="p-2 text-center text-sm font-semibold">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {loading ? (
                                        <tr>
                                            <td colSpan={12} className="p-6 text-center text-muted-foreground">
                                                Memuat data...
                                            </td>
                                        </tr>
                                    ) : !hasActiveFilter ? (
                                        <tr>
                                            <td colSpan={12} className="p-6 text-center text-muted-foreground">
                                                Silakan isi filter untuk menampilkan data
                                            </td>
                                        </tr>
                                    ) : currentPageData.length === 0 ? (
                                        <tr>
                                            <td colSpan={12} className="p-6 text-center text-muted-foreground">
                                                Tidak ada data untuk pilihan ini
                                            </td>
                                        </tr>
                                    ) : (
                                        currentPageData.map((row, idx) => {
                                            // Format pembayaran dari penjamin
                                            const penjaminText = row.penjamin || '-';
                                            let paymentDisplay = '-';
                                            if (penjaminText.toLowerCase().includes('bpjs')) {
                                                paymentDisplay = 'BPJS';
                                            } else if (penjaminText.toLowerCase().includes('umum')) {
                                                paymentDisplay = 'Umum';
                                            } else if (penjaminText.toLowerCase().includes('asuransi')) {
                                                paymentDisplay = 'Asuransi';
                                            } else if (penjaminText !== '-') {
                                                paymentDisplay = penjaminText;
                                            }

                                            return (
                                                <tr key={idx} className="border-b">
                                                    <td className="p-2 text-center text-sm">{(currentPage - 1) * perPage + idx + 1}</td>
                                                    <td className="p-2 text-center text-sm">{row.kode_faktur || '-'}</td>
                                                    <td className="p-2 text-center text-sm">{row.no_rm || '-'}</td>
                                                    <td className="p-2 text-center text-sm">{row.no_rawat || '-'}</td>
                                                    <td className="p-2 text-center text-sm" title={row.nama || '-'}>{truncateText(row.nama, 17)}</td>
                                                    <td className="p-2 text-center text-sm">{row.poli || '-'}</td>
                                                    <td className="p-2 text-center text-sm" title={row.dokter || '-'}>{truncateText(row.dokter, 17)}</td>
                                                    <td className="p-2 text-center text-sm">{row.penjamin || '-'}</td>
                                                    <td className="p-2 text-center text-sm">{formatRupiah(Number(row.total) || 0)}</td>
                                                    <td className="p-2 text-center text-sm">{paymentDisplay}</td>
                                                    <td className="p-2 text-center text-sm">{formatDatePart(row.tanggal) || '-'}</td>
                                                    <td className="p-2 text-center text-sm">
                                                        <Button size="sm" onClick={() => loadDetail(row.kode_faktur || '', row)}>
                                                            Detail
                                                        </Button>
                                                    </td>
                                                </tr>
                                            );
                                        })
                                    )}
                                </tbody>
                            </table>
                        </div>
                        <div className="mt-4 flex items-center justify-between text-sm">
                            <div>
                                Menampilkan {totalItems === 0 ? 0 : (currentPage - 1) * perPage + 1}
                                {' - '}
                                {Math.min(currentPage * perPage, totalItems)} dari {totalItems} data
                            </div>
                            <div className="flex items-center gap-2">
                                <Button variant="outline" size="sm" disabled={currentPage <= 1} onClick={() => handlePageChange(currentPage - 1)}>
                                    Prev
                                </Button>
                                <span>
                                    Halaman {currentPage} / {totalPages}
                                </span>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    disabled={currentPage >= totalPages}
                                    onClick={() => handlePageChange(currentPage + 1)}
                                >
                                    Next
                                </Button>
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <Dialog open={showDetail} onOpenChange={(open) => (open ? setShowDetail(true) : closeDetail())}>
                <DialogContent className="overflow-y-auto sm:max-w-5xl" style={{ maxHeight: '90vh', aspectRatio: '4 / 3' } as any}>
                    <DialogHeader>
                        <DialogTitle>Detail Faktur Lunas Kasir</DialogTitle>
                    </DialogHeader>
                    <div className="space-y-4">
                        {/* Header sections */}
                        <div className="grid grid-cols-1 gap-4 md:grid-cols-3">
                            <div className="rounded-md border p-3">
                                <div className="mb-2 text-xs font-semibold">Data Pasien</div>
                                <div className="grid grid-cols-2 gap-2 text-sm">
                                    <div className="text-muted-foreground">No RM</div>
                                    <div className="font-medium">{detailItem?.no_rm || '-'}</div>
                                    <div className="text-muted-foreground">No Rawat</div>
                                    <div className="font-medium">{detailItem?.no_rawat || '-'}</div>
                                    <div className="text-muted-foreground">Nama</div>
                                    <div className="font-medium">{detailItem?.nama || '-'}</div>
                                </div>
                            </div>
                            <div className="rounded-md border p-3">
                                <div className="mb-2 text-xs font-semibold">Informasi Pelayanan</div>
                                <div className="grid grid-cols-2 gap-2 text-sm">
                                    <div className="text-muted-foreground">Poli</div>
                                    <div className="font-medium">{detailItem?.poli || '-'}</div>
                                    <div className="text-muted-foreground">Dokter</div>
                                    <div className="font-medium">{detailItem?.dokter || '-'}</div>
                                    <div className="text-muted-foreground">Penjamin</div>
                                    <div className="font-medium">{detailItem?.penjamin || '-'}</div>
                                </div>
                            </div>
                            <div className="rounded-md border p-3">
                                <div className="mb-2 text-xs font-semibold">Summary</div>
                                <div className="grid grid-cols-2 gap-2 text-sm">
                                    <div className="text-muted-foreground">Total Item</div>
                                    <div className="font-medium">{detailTotalItem}</div>
                                    <div className="text-muted-foreground">Total Pendapatan</div>
                                    <div className="font-medium">{formatRupiah(detailTotalPendapatan)}</div>
                                </div>
                            </div>
                        </div>

                        {/* Detail tindakan/obat */}
                        <div className="rounded-md border p-3">
                            <div className="mb-2 text-xs font-semibold">Detail Tindakan/Obat</div>
                            <div className="overflow-x-auto">
                                <table className="w-full text-sm">
                                    <thead>
                                        <tr className="bg-muted">
                                            <th className="p-2 text-left">Tindakan/Obat</th>
                                            <th className="p-2 text-center">Qty/Pelaksana</th>
                                            <th className="p-2 text-right">Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {detailRows.length === 0 ? (
                                            <tr>
                                                <td colSpan={3} className="p-2 text-center text-muted-foreground">
                                                    Tidak ada data
                                                </td>
                                            </tr>
                                        ) : (
                                            detailRows.map((d, idx) => (
                                                <tr key={idx} className="border-b">
                                                    <td className="p-2">{d.nama_obat_tindakan || '-'}</td>
                                                    <td className="p-2 text-center">{d.pelaksana || d.qty || '-'}</td>
                                                    <td className="p-2 text-right">{formatRupiah(Number(d.total) || 0)}</td>
                                                </tr>
                                            ))
                                        )}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div className="flex justify-end gap-2">
                        <Button onClick={closeDetail}>Tutup</Button>
                    </div>
                </DialogContent>
            </Dialog>
            {/* print dialog removed */}
        </AppLayout>
    );
};

export default LaporanKasir;
