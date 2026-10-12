import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { router } from '@inertiajs/react';
import { useMemo, useState, useEffect } from 'react';

interface DataBarangKeluarItem {
    id: number;
    kode_request: string;
    nama_klinik: string;
    tanggal_request: string;
    kode_obat_alkes: string;
    nama_obat_alkes: string;
    harga_dasar: number;
    qty: number;
    tanggal_terima_obat: string;
    expired: string | null;
    user_input_name?: string;
    [key: string]: any;
}

interface GroupedData {
    kode_request: string;
    nama_klinik: string;
    tanggal_request: string;
    total_items: number;
    items: DataBarangKeluarItem[];
}

interface Pagination {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
}

interface Filters {
    search: string;
    per_page: number;
}

interface Props {
    title: string;
    dataBarangKeluar: DataBarangKeluarItem[];
    pagination: Pagination;
    filters: Filters;
}

export default function DataBarangKeluarIndex({ title, dataBarangKeluar, pagination, filters }: Props) {
    const [searchTerm, setSearchTerm] = useState(filters.search || '');
    const [perPage, setPerPage] = useState(filters.per_page || 10);
    const [selectedGroup, setSelectedGroup] = useState<GroupedData | null>(null);
    const [isDetailOpen, setIsDetailOpen] = useState(false);

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Dashboard', href: '/dashboard' },
        { title: 'Gudang', href: '/gudang' },
        { title: 'Data Barang Keluar', href: '/gudang/data-barang-keluar' },
    ];

    const formatDate = (dateString: string) => {
        if (!dateString) return '';
        const date = new Date(dateString);
        return date.toISOString().split('T')[0];
    };

    const formatCurrency = (value: number) => {
        if (!value) return 'Rp 0';
        return new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            minimumFractionDigits: 0,
        }).format(value);
    };

    // Group data by kode_request
    const groupedData = useMemo(() => {
        const groups: { [key: string]: GroupedData } = {};

        dataBarangKeluar?.forEach((item) => {
            if (!groups[item.kode_request]) {
                groups[item.kode_request] = {
                    kode_request: item.kode_request,
                    nama_klinik: item.nama_klinik,
                    tanggal_request: item.tanggal_request,
                    total_items: 0,
                    items: [],
                };
            }
            groups[item.kode_request].items.push(item);
            groups[item.kode_request].total_items = groups[item.kode_request].items.length;
        });

        return Object.values(groups);
    }, [dataBarangKeluar]);

    // Handle search with debounce
    useEffect(() => {
        const timer = setTimeout(() => {
            router.get(
                '/gudang/data-barang-keluar',
                { search: searchTerm, per_page: perPage, page: 1 },
                { preserveState: true, preserveScroll: true }
            );
        }, 500);

        return () => clearTimeout(timer);
    }, [searchTerm]);

    const handlePerPageChange = (value: string) => {
        const newPerPage = parseInt(value);
        setPerPage(newPerPage);
        router.get(
            '/gudang/data-barang-keluar',
            { search: searchTerm, per_page: newPerPage, page: 1 },
            { preserveState: true, preserveScroll: true }
        );
    };

    const handlePageChange = (page: number) => {
        router.get(
            '/gudang/data-barang-keluar',
            { search: searchTerm, per_page: perPage, page },
            { preserveState: true, preserveScroll: true }
        );
    };

    const openDetail = (group: GroupedData) => {
        setSelectedGroup(group);
        setIsDetailOpen(true);
    };

    const closeDetail = () => {
        setIsDetailOpen(false);
        setSelectedGroup(null);
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <div className="px-4 py-6 sm:px-6 lg:px-8">
                <Card>
                    <CardHeader>
                        <CardTitle>Data Barang Keluar</CardTitle>
                    </CardHeader>
                    <CardContent>
                        {/* Search and Per Page Selector */}
                        <div className="mb-4 flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                            <div className="flex-1">
                                <Input
                                    type="text"
                                    placeholder="Cari berdasarkan kode request atau nama klinik..."
                                    value={searchTerm}
                                    onChange={(e) => setSearchTerm(e.target.value)}
                                />
                            </div>
                            <div className="flex items-center gap-2">
                                <label className="text-sm font-medium">Tampilkan:</label>
                                <Select value={perPage.toString()} onValueChange={handlePerPageChange}>
                                    <SelectTrigger className="w-[100px]">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="10">10</SelectItem>
                                        <SelectItem value="20">20</SelectItem>
                                        <SelectItem value="50">50</SelectItem>
                                        <SelectItem value="100">100</SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>

                        <div className="overflow-x-auto">
                            <table className="w-full border-collapse">
                                <thead>
                                    <tr className="bg-muted">
                                        <th className="p-2 text-center text-sm font-semibold">No</th>
                                        <th className="p-2 text-center text-sm font-semibold">Kode Request</th>
                                        <th className="p-2 text-center text-sm font-semibold">Nama Klinik</th>
                                        <th className="p-2 text-center text-sm font-semibold">Tanggal Request</th>
                                        <th className="p-2 text-center text-sm font-semibold">Total Items</th>
                                        <th className="p-2 text-center text-sm font-semibold">Detail</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {groupedData.length > 0 ? (
                                        groupedData.map((group, idx) => {
                                            const rowNumber = (pagination.from || 0) + idx;
                                            return (
                                                <tr key={group.kode_request} className="border-b">
                                                    <td className="p-2 text-center text-sm">{rowNumber}</td>
                                                    <td className="p-2 text-center text-sm">{group.kode_request}</td>
                                                    <td className="p-2 text-center text-sm">{group.nama_klinik}</td>
                                                    <td className="p-2 text-center text-sm">{formatDate(group.tanggal_request)}</td>
                                                    <td className="p-2 text-center text-sm">{group.total_items}</td>
                                                    <td className="p-2 text-center text-sm">
                                                        <Button variant="outline" size="sm" onClick={() => openDetail(group)}>
                                                            Detail
                                                        </Button>
                                                    </td>
                                                </tr>
                                            );
                                        })
                                    ) : (
                                        <tr>
                                            <td colSpan={6} className="p-6 text-center text-muted-foreground">
                                                {searchTerm ? 'Tidak ada data yang sesuai dengan pencarian.' : 'Tidak ada data barang keluar.'}
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>

                        {/* Pagination */}
                        {pagination.total > 0 && (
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

            {/* Modal Detail */}
            <Dialog open={isDetailOpen} onOpenChange={(open) => (open ? setIsDetailOpen(true) : closeDetail())}>
                <DialogContent className="overflow-y-auto sm:max-w-5xl" style={{ maxHeight: '90vh' } as any}>
                    <DialogHeader>
                        <DialogTitle>Detail Barang Keluar</DialogTitle>
                    </DialogHeader>
                    <div className="space-y-4">
                        <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div className="rounded-md border p-3">
                                <div className="mb-2 text-xs font-semibold">Informasi Request</div>
                                <div className="grid grid-cols-2 gap-2 text-sm">
                                    <div className="text-muted-foreground">Kode Request</div>
                                    <div className="font-medium">{selectedGroup?.kode_request || '-'}</div>
                                    <div className="text-muted-foreground">Nama Klinik</div>
                                    <div className="font-medium">{selectedGroup?.nama_klinik || '-'}</div>
                                    <div className="text-muted-foreground">Tanggal Request</div>
                                    <div className="font-medium">{formatDate(selectedGroup?.tanggal_request || '') || '-'}</div>
                                    <div className="text-muted-foreground">Total Items</div>
                                    <div className="font-medium">{selectedGroup?.total_items || 0}</div>
                                </div>
                            </div>
                        </div>

                        <div className="rounded-md border">
                            <div className="border-b p-3">
                                <div className="text-sm font-semibold">Detail Barang</div>
                            </div>
                            <div className="overflow-x-auto p-3">
                                <table className="w-full border-collapse">
                                    <thead>
                                        <tr className="bg-muted">
                                            <th className="p-2 text-center text-sm font-semibold">No</th>
                                            <th className="p-2 text-center text-sm font-semibold">Kode Obat/Alkes</th>
                                            <th className="p-2 text-center text-sm font-semibold">Nama Obat/Alkes</th>
                                            <th className="p-2 text-center text-sm font-semibold">Harga Dasar</th>
                                            <th className="p-2 text-center text-sm font-semibold">Qty</th>
                                            <th className="p-2 text-center text-sm font-semibold">Tanggal Terima</th>
                                            <th className="p-2 text-center text-sm font-semibold">Expired</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {selectedGroup?.items && selectedGroup.items.length > 0 ? (
                                            selectedGroup.items.map((item, idx) => (
                                                <tr key={idx} className="border-b">
                                                    <td className="p-2 text-center text-sm">{idx + 1}</td>
                                                    <td className="p-2 text-center text-sm">{item.kode_obat_alkes || '-'}</td>
                                                    <td className="p-2 text-left text-sm">{item.nama_obat_alkes || '-'}</td>
                                                    <td className="p-2 text-right text-sm">{formatCurrency(item.harga_dasar)}</td>
                                                    <td className="p-2 text-center text-sm">{item.qty || 0}</td>
                                                    <td className="p-2 text-center text-sm">{formatDate(item.tanggal_terima_obat) || '-'}</td>
                                                    <td className="p-2 text-center text-sm">
                                                        {item.expired ? (
                                                            <span
                                                                className={`rounded-full px-2 py-1 text-xs font-medium ${new Date(item.expired) < new Date()
                                                                        ? 'bg-red-100 text-red-800'
                                                                        : 'bg-green-100 text-green-800'
                                                                    }`}
                                                            >
                                                                {formatDate(item.expired)}
                                                            </span>
                                                        ) : (
                                                            '-'
                                                        )}
                                                    </td>
                                                </tr>
                                            ))
                                        ) : (
                                            <tr>
                                                <td colSpan={7} className="p-6 text-center text-muted-foreground">
                                                    Tidak ada detail barang
                                                </td>
                                            </tr>
                                        )}
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div className="flex justify-end">
                            <Button variant="outline" onClick={closeDetail}>
                                Tutup
                            </Button>
                        </div>
                    </div>
                </DialogContent>
            </Dialog>
        </AppLayout>
    );
}
