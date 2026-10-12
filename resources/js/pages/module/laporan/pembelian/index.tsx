import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import AppLayout from '@/layouts/app-layout';
import { router, usePage } from '@inertiajs/react';
import { Filter, RotateCcw } from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';

type BreadcrumbItem = { title: string; href: string };

interface PembelianRow {
    jenis_pembelian?: string;
    jenis_pembelian_formatted?: string;
    nomor_faktur?: string;
    supplier?: string;
    supplier_short?: string;
    tanggal_terima_barang?: string;
    tanggal_faktur?: string;
    tanggal_jatuh_tempo?: string;
    sub_total?: string | number;
    sub_total_formatted?: string;
    total_diskon?: string | number;
    total_diskon_formatted?: string;
    ppn_total?: string | number;
    ppn_total_formatted?: string;
    total?: string | number;
    total_formatted?: string;
    materai?: string | number;
    materai_formatted?: string;
    koreksi?: string | number;
    penerima_barang?: string;
    tgl_pembelian?: string;
    created_at?: string;
}

type PageProps = { 
    title: string; 
    pembelianData: {
        data: PembelianRow[];
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
    };
    jenisList?: string[];
    supplierList?: string[];
    filters?: {
        tanggal_awal?: string;
        tanggal_akhir?: string;
        filter_jenis?: string;
        filter_supplier?: string;
        per_page?: number;
    };
};

const formatDatePart = (iso?: string) => {
    if (!iso) return '';
    const parts = String(iso).split('T');
    return parts[0] || '';
};

const LaporanPembelian = () => {
    const { props } = usePage<PageProps>();
    const [dateStart, setDateStart] = useState(props.filters?.tanggal_awal || '');
    const [dateEnd, setDateEnd] = useState(props.filters?.tanggal_akhir || '');
    const [filterJenis, setFilterJenis] = useState(props.filters?.filter_jenis || '');
    const [filterSupplier, setFilterSupplier] = useState(props.filters?.filter_supplier || '');
    const [perPage, setPerPage] = useState(props.filters?.per_page || 10);
    const [loading, setLoading] = useState(false);

    // Data dari backend (sudah paginated)
    const pembelianData = useMemo(() => {
        return props?.pembelianData || {
            data: [],
            current_page: 1,
            last_page: 1,
            per_page: 10,
            total: 0,
        };
    }, [props]);

    const jenisOptions = useMemo(() => {
        return props?.jenisList || [];
    }, [props]);
    
    const supplierOptions = useMemo(() => {
        return props?.supplierList || [];
    }, [props]);

    // Check if any filter is active
    const hasActiveFilter = useMemo(() => {
        return !!(dateStart || dateEnd || filterJenis || filterSupplier);
    }, [dateStart, dateEnd, filterJenis, filterSupplier]);

    // Server-side pagination
    const currentPage = pembelianData.current_page;
    const totalPages = pembelianData.last_page;
    const totalItems = pembelianData.total;
    const currentPageData = pembelianData.data;

    // Function untuk apply filter
    const handleApplyFilter = () => {
        if (!dateStart && !dateEnd && !filterJenis && !filterSupplier) {
            return;
        }
        
        setLoading(true);
        router.get(
            '/laporan/pembelian',
            {
                tanggal_awal: dateStart,
                tanggal_akhir: dateEnd,
                filter_jenis: filterJenis,
                filter_supplier: filterSupplier,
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

    const handlePageChange = (newPage: number) => {
        if (newPage < 1 || newPage > totalPages) return;
        setLoading(true);
        router.get(
            '/laporan/pembelian',
            {
                tanggal_awal: dateStart,
                tanggal_akhir: dateEnd,
                filter_jenis: filterJenis,
                filter_supplier: filterSupplier,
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
        setFilterJenis('');
        setFilterSupplier('');
        setPerPage(10);
        router.get('/laporan/pembelian', {}, { preserveState: false });
    };

    const breadcrumbsLap: BreadcrumbItem[] = [
        { title: 'Laporan', href: '' },
        { title: 'Pembelian', href: '' },
    ];

    const getCsrf = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    // removed print URL
    const EXPORT_URL = '/laporan/pembelian/export';

    // removed submitPrint

    const submitExport = () => {
        if (!currentPageData.length) return;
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

        const jenis = document.createElement('input');
        jenis.type = 'hidden';
        jenis.name = 'jenis';
        jenis.value = filterJenis;
        form.appendChild(jenis);

        const supplier = document.createElement('input');
        supplier.type = 'hidden';
        supplier.name = 'supplier';
        supplier.value = filterSupplier;
        form.appendChild(supplier);

        document.body.appendChild(form);
        form.submit();
        document.body.removeChild(form);
    };

    return (
        <AppLayout breadcrumbs={breadcrumbsLap}>
            <div className="px-4 py-6 sm:px-6 lg:px-8">
                <Card>
                    <CardHeader>
                        <CardTitle>Laporan Pembelian</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="mb-4 space-y-4">
                            <div className="grid grid-cols-1 gap-4 md:grid-cols-12">
                                <div className="md:col-span-3">
                                    <label className="mb-1 block text-sm font-medium">Tanggal Awal</label>
                                    <Input
                                        type="date"
                                        value={dateStart}
                                        onChange={(e) => setDateStart(e.target.value)}
                                        onKeyPress={handleKeyPress}
                                        className="dark:[&::-webkit-calendar-picker-indicator]:invert"
                                    />
                                </div>
                                <div className="md:col-span-3">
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
                                    <label className="mb-1 block text-sm font-medium">Jenis</label>
                                    <Select value={filterJenis || 'all'} onValueChange={(value) => setFilterJenis(value === 'all' ? '' : value)}>
                                        <SelectTrigger>
                                            <SelectValue placeholder="Semua Jenis" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="all">Semua Jenis</SelectItem>
                                            {jenisOptions.map((j) => (
                                                <SelectItem key={j} value={j}>
                                                    {j}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>
                                <div className="md:col-span-3">
                                    <label className="mb-1 block text-sm font-medium">Supplier</label>
                                    <Select value={filterSupplier || 'all'} onValueChange={(value) => setFilterSupplier(value === 'all' ? '' : value)}>
                                        <SelectTrigger>
                                            <SelectValue placeholder="Semua Supplier" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="all">Semua Supplier</SelectItem>
                                            {supplierOptions.map((s) => (
                                                <SelectItem key={s} value={s}>
                                                    {s}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>
                            </div>
                            <div className="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
                                <div className="w-full md:w-48">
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
                                <div className="flex flex-wrap gap-2">
                                    <Button 
                                        variant="default" 
                                        onClick={handleApplyFilter} 
                                        disabled={loading || (!dateStart && !dateEnd && !filterJenis && !filterSupplier)} 
                                        title="Terapkan Filter"
                                    >
                                        <Filter className="mr-2 h-4 w-4" />
                                        Filter
                                    </Button>
                                    <Button variant="outline" size="icon" onClick={handleReset} title="Reset">
                                        <RotateCcw className="h-4 w-4" />
                                    </Button>
                                    <Button variant="outline" onClick={submitExport} disabled={loading || currentPageData.length === 0}>
                                        Export Excel
                                    </Button>
                                </div>
                            </div>
                        </div>

                        <div className="overflow-x-auto">
                            <table className="w-full border-collapse">
                                <thead>
                                    <tr className="bg-muted">
                                        <th className="p-2 text-center text-sm font-semibold">No</th>
                                        <th className="p-2 text-center text-sm font-semibold">Faktur</th>
                                        <th className="p-2 text-center text-sm font-semibold">Jenis</th>
                                        <th className="p-2 text-center text-sm font-semibold">Supplier</th>
                                        <th className="p-2 text-center text-sm font-semibold">Sub Total</th>
                                        <th className="p-2 text-center text-sm font-semibold">Diskon</th>
                                        <th className="p-2 text-center text-sm font-semibold">PPN</th>
                                        <th className="p-2 text-center text-sm font-semibold">Materai</th>
                                        <th className="p-2 text-center text-sm font-semibold">Total</th>
                                        <th className="p-2 text-center text-sm font-semibold">Tanggal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {loading ? (
                                        <tr>
                                            <td colSpan={10} className="p-6 text-center text-muted-foreground">
                                                Memuat data...
                                            </td>
                                        </tr>
                                    ) : !hasActiveFilter ? (
                                        <tr>
                                            <td colSpan={10} className="p-6 text-center text-muted-foreground">
                                                Silakan isi filter untuk menampilkan data
                                            </td>
                                        </tr>
                                    ) : totalItems === 0 ? (
                                        <tr>
                                            <td colSpan={10} className="p-6 text-center text-muted-foreground">
                                                Tidak ada data untuk pilihan ini
                                            </td>
                                        </tr>
                                    ) : (
                                        currentPageData.map((row, idx) => (
                                            <tr key={idx} className="border-b">
                                                <td className="p-2 text-center text-sm">{(currentPage - 1) * perPage + idx + 1}</td>
                                                <td className="p-2 text-center text-sm">{row.nomor_faktur || '-'}</td>
                                                <td className="p-2 text-center text-sm">{row.jenis_pembelian_formatted || '-'}</td>
                                                <td className="p-2 text-center text-sm" title={row.supplier || '-'}>{row.supplier_short || '-'}</td>
                                                <td className="p-2 text-right text-sm">{row.sub_total_formatted || '-'}</td>
                                                <td className="p-2 text-right text-sm">{row.total_diskon_formatted || '-'}</td>
                                                <td className="p-2 text-right text-sm">{row.ppn_total_formatted || '-'}</td>
                                                <td className="p-2 text-right text-sm">{row.materai_formatted || '-'}</td>
                                                <td className="p-2 text-right text-sm">{row.total_formatted || '-'}</td>
                                                <td className="p-2 text-center text-sm">
                                                    {formatDatePart(row.tgl_pembelian || row.created_at) || '-'}
                                                </td>
                                            </tr>
                                        ))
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
        </AppLayout>
    );
};

export default LaporanPembelian;
