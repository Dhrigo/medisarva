import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { router, usePage } from '@inertiajs/react';
import { useState } from 'react';

// Layout imports
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';

// -----------------------
// Laporan Kas Harian
// -----------------------
interface KasHarianRow {
    tanggal?: string;
    nama?: string;
    no_rm?: string;
    jenis_perawatan?: string;
    dokter?: string;
    penjamin?: string;
    payment_method_1?: string;
    no_rawat?: string;
    total?: number | string;
    keterangan?: string;
    user_input_name?: string;
}

interface PaginationData {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number;
    to: number;
}

interface Filters {
    tanggal_awal?: string;
    tanggal_akhir?: string;
    penjamin?: string;
    dokter?: string;
    payment_method?: string;
}

const formatDatePart = (iso?: string) => {
    if (!iso) return '';
    const parts = String(iso).split('T');
    return parts[0] || '';
};

const formatRupiah = (amount: number | string) => {
    const num = typeof amount === 'string' ? parseFloat(amount) : amount;
    if (isNaN(num)) return 'Rp 0';
    return 'Rp ' + num.toLocaleString('id-ID');
};

type PageProps = {
    title: string;
    data: KasHarianRow[];
    pagination: PaginationData | null;
    filters: Filters;
    penjaminList: string[];
    dokterList: string[];
    paymentMethodList: string[];
};

const KasHarian = () => {
    const { props } = usePage<PageProps>();
    const [dateStart, setDateStart] = useState(props.filters?.tanggal_awal || '');
    const [dateEnd, setDateEnd] = useState(props.filters?.tanggal_akhir || '');
    const [filterPenjamin, setFilterPenjamin] = useState(props.filters?.penjamin || '');
    const [filterDokter, setFilterDokter] = useState(props.filters?.dokter || '');
    const [filterPaymentMethod, setFilterPaymentMethod] = useState(props.filters?.payment_method || '');

    const handleFilter = () => {
        const params: any = {};
        if (dateStart) params.tanggal_awal = dateStart;
        if (dateEnd) params.tanggal_akhir = dateEnd;
        if (filterPenjamin) params.penjamin = filterPenjamin;
        if (filterDokter) params.dokter = filterDokter;
        if (filterPaymentMethod) params.payment_method = filterPaymentMethod;

        router.get(route('laporan.keuangan.kas-harian'), params, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const handleReset = () => {
        setDateStart('');
        setDateEnd('');
        setFilterPenjamin('');
        setFilterDokter('');
        setFilterPaymentMethod('');
        router.get(route('laporan.keuangan.kas-harian'), {}, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const handlePageChange = (page: number) => {
        const params: any = { page };
        if (dateStart) params.tanggal_awal = dateStart;
        if (dateEnd) params.tanggal_akhir = dateEnd;
        if (filterPenjamin) params.penjamin = filterPenjamin;
        if (filterDokter) params.dokter = filterDokter;
        if (filterPaymentMethod) params.payment_method = filterPaymentMethod;

        router.get(route('laporan.keuangan.kas-harian'), params, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const handleExport = () => {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = route('laporan.keuangan.kas-harian.export');

        // CSRF Token
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const tokenInput = document.createElement('input');
        tokenInput.type = 'hidden';
        tokenInput.name = '_token';
        tokenInput.value = csrfToken;
        form.appendChild(tokenInput);

        // Add filters
        if (dateStart) {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'tanggal_awal';
            input.value = dateStart;
            form.appendChild(input);
        }
        if (dateEnd) {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'tanggal_akhir';
            input.value = dateEnd;
            form.appendChild(input);
        }
        if (filterPenjamin) {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'penjamin';
            input.value = filterPenjamin;
            form.appendChild(input);
        }
        if (filterDokter) {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'dokter';
            input.value = filterDokter;
            form.appendChild(input);
        }
        if (filterPaymentMethod) {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'payment_method';
            input.value = filterPaymentMethod;
            form.appendChild(input);
        }

        document.body.appendChild(form);
        form.submit();
        document.body.removeChild(form);
    };

    const breadcrumbsLap: BreadcrumbItem[] = [
        { title: 'Laporan', href: '' },
        { title: 'Keuangan', href: '' },
        { title: 'Kas Harian', href: '' },
    ];

    const data = Array.isArray(props?.data) ? props.data : [];
    const pagination = props?.pagination;
    const penjaminList = Array.isArray(props?.penjaminList) ? props.penjaminList : [];
    const dokterList = Array.isArray(props?.dokterList) ? props.dokterList : [];
    const paymentMethodList = Array.isArray(props?.paymentMethodList) ? props.paymentMethodList : [];

    return (
        <AppLayout breadcrumbs={breadcrumbsLap}>
            <div className="px-4 py-6 sm:px-6 lg:px-8">
                <Card>
                    <CardHeader>
                        <CardTitle>Laporan Kas Harian</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="mb-4 space-y-4">
                            <div className="grid grid-cols-1 gap-4 md:grid-cols-5">
                                <div>
                                    <label className="mb-1 block text-sm font-medium">Tanggal Awal</label>
                                    <Input
                                        type="date"
                                        value={dateStart}
                                        onChange={(e) => setDateStart(e.target.value)}
                                        className="dark:[&::-webkit-calendar-picker-indicator]:invert"
                                    />
                                </div>
                                <div>
                                    <label className="mb-1 block text-sm font-medium">Tanggal Akhir</label>
                                    <Input
                                        type="date"
                                        value={dateEnd}
                                        onChange={(e) => setDateEnd(e.target.value)}
                                        className="dark:[&::-webkit-calendar-picker-indicator]:invert"
                                    />
                                </div>
                                <div>
                                    <label className="mb-1 block text-sm font-medium">Penjamin</label>
                                    <Select value={filterPenjamin || 'all'} onValueChange={(value) => setFilterPenjamin(value === 'all' ? '' : value)}>
                                        <SelectTrigger>
                                            <SelectValue placeholder="-- Semua --" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="all">-- Semua --</SelectItem>
                                            {penjaminList.map((p) => (
                                                <SelectItem key={p} value={p}>
                                                    {p}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>
                                <div>
                                    <label className="mb-1 block text-sm font-medium">Dokter</label>
                                    <Select value={filterDokter || 'all'} onValueChange={(value) => setFilterDokter(value === 'all' ? '' : value)}>
                                        <SelectTrigger>
                                            <SelectValue placeholder="-- Semua --" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="all">-- Semua --</SelectItem>
                                            {dokterList.map((d) => (
                                                <SelectItem key={d} value={d}>
                                                    {d}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>
                                <div>
                                    <label className="mb-1 block text-sm font-medium">Jenis Pembayaran</label>
                                    <Select value={filterPaymentMethod || 'all'} onValueChange={(value) => setFilterPaymentMethod(value === 'all' ? '' : value)}>
                                        <SelectTrigger>
                                            <SelectValue placeholder="-- Semua --" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="all">-- Semua --</SelectItem>
                                            {paymentMethodList.map((pm) => (
                                                <SelectItem key={pm} value={pm}>
                                                    {pm.charAt(0).toUpperCase() + pm.slice(1)}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>
                            </div>
                            <div className="flex flex-wrap justify-end gap-2">
                                <Button variant="outline" onClick={handleReset}>
                                    Reset
                                </Button>
                                <Button onClick={handleFilter}>
                                    Filter
                                </Button>
                                <Button 
                                    variant="outline" 
                                    onClick={handleExport}
                                    disabled={data.length === 0}
                                >
                                    Export Excel
                                </Button>
                            </div>
                        </div>

                        <div className="overflow-x-auto">
                            <table className="w-full border-collapse">
                                <thead>
                                    <tr className="bg-muted">
                                        <th className="border p-2 text-center text-sm font-semibold">Tanggal</th>
                                        <th className="border p-2 text-center text-sm font-semibold">Nama Pasien</th>
                                        <th className="border p-2 text-center text-sm font-semibold">No. Rekam Medis</th>
                                        <th className="border p-2 text-center text-sm font-semibold">Jenis Layanan</th>
                                        <th className="border p-2 text-center text-sm font-semibold">Dokter Penanggung Jawab</th>
                                        <th className="border p-2 text-center text-sm font-semibold">Penjamin</th>
                                        <th className="border p-2 text-center text-sm font-semibold">Jenis Pembayaran</th>
                                        <th className="border p-2 text-center text-sm font-semibold">No. Kwitansi</th>
                                        <th className="border p-2 text-center text-sm font-semibold">Total Pembayaran</th>
                                        <th className="border p-2 text-center text-sm font-semibold">Keterangan</th>
                                        <th className="border p-2 text-center text-sm font-semibold">Nama Petugas</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {data.length === 0 ? (
                                        <tr>
                                            <td colSpan={11} className="p-6 text-center text-muted-foreground">
                                                {!dateStart && !dateEnd && !filterPenjamin && !filterDokter && !filterPaymentMethod
                                                    ? 'Silakan gunakan filter untuk menampilkan data'
                                                    : 'Tidak ada data untuk pilihan ini'}
                                            </td>
                                        </tr>
                                    ) : (
                                        data.map((row: KasHarianRow, idx: number) => (
                                            <tr key={idx} className="border-b">
                                                <td className="border p-2 text-center text-sm">{formatDatePart(row.tanggal) || '-'}</td>
                                                <td className="border p-2 text-center text-sm">{row.nama || '-'}</td>
                                                <td className="border p-2 text-center text-sm">{row.no_rm || '-'}</td>
                                                <td className="border p-2 text-center text-sm">{row.jenis_perawatan || '-'}</td>
                                                <td className="border p-2 text-center text-sm">{row.dokter || '-'}</td>
                                                <td className="border p-2 text-center text-sm">{row.penjamin || '-'}</td>
                                                <td className="border p-2 text-center text-sm">
                                                    {row.payment_method_1 ? 
                                                        String(row.payment_method_1).charAt(0).toUpperCase() + 
                                                        String(row.payment_method_1).slice(1) 
                                                        : '-'}
                                                </td>
                                                <td className="border p-2 text-center text-sm">{row.no_rawat || '-'}</td>
                                                <td className="border p-2 text-right text-sm">{formatRupiah(row.total || 0)}</td>
                                                <td className="border p-2 text-center text-sm">{row.keterangan || '-'}</td>
                                                <td className="border p-2 text-center text-sm">{row.user_input_name || '-'}</td>
                                            </tr>
                                        ))
                                    )}
                                </tbody>
                            </table>
                        </div>
                        {pagination && (
                            <div className="mt-4 flex items-center justify-between text-sm">
                                <div>
                                    Menampilkan {pagination.from || 0} - {pagination.to || 0} dari {pagination.total} data
                                </div>
                                <div className="flex items-center gap-2">
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        disabled={pagination.current_page <= 1}
                                        onClick={() => handlePageChange(pagination.current_page - 1)}
                                    >
                                        Prev
                                    </Button>
                                    <span>
                                        Halaman {pagination.current_page} / {pagination.last_page}
                                    </span>
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        disabled={pagination.current_page >= pagination.last_page}
                                        onClick={() => handlePageChange(pagination.current_page + 1)}
                                    >
                                        Next
                                    </Button>
                                </div>
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
};

export default KasHarian;
