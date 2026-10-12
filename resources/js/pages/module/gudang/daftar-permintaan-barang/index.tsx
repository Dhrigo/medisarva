'use client';

import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import axios from 'axios';
import { AlertCircle, ChevronLeft, ChevronRight, Eye, Search } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';

interface PermintaanBarang {
    id: number;
    kode_request: string;
    kode_klinik: string;
    nama_klinik: string;
    status: string;
    tanggal_input: string;
    user_input_name?: string;
    catatan?: string;
    [key: string]: any;
}

interface PermintaanBarangDetail {
    kode_barang: string;
    nama_barang: string;
    jumlah: number;
    jenis_barang?: string;
    stock_tersedia?: number;
    stok_minimal?: number;
    stok_tersedia_dikurangi_minimal?: number;
    cukup_stok?: boolean;
}

interface PermintaanBarangWithDetails extends PermintaanBarang {
    details?: PermintaanBarangDetail[];
}

interface DaftarObat {
    kode: string;
    nama: string;
    [key: string]: any;
}

interface User {
    id: number;
    name: string;
    email: string;
    [key: string]: any;
}

interface Props {
    title: string;
    permintaan: PermintaanBarang[];
    dabar: DaftarObat[];
    auth?: {
        user: User;
    };
}

export default function DaftarPermintaanBarangIndex({ title, permintaan, dabar, auth }: Props) {
    const [searchTerm, setSearchTerm] = useState('');
    const [showDetailModal, setShowDetailModal] = useState(false);
    const [showReadonlyDetailModal, setShowReadonlyDetailModal] = useState(false);
    const [selectedPermintaan, setSelectedPermintaan] = useState<PermintaanBarangWithDetails | null>(null);
    const [loading, setLoading] = useState(false);

    // State for the new form fields
    const [selectedObat, setSelectedObat] = useState<{ kode: string; nama: string; jenis_barang?: string } | null>(null);
    const [qtyManual, setQtyManual] = useState<number>(1);
    const [manualItems, setManualItems] = useState<
        Array<{ kode_barang: string; nama_barang: string; jumlah: number; jenis_barang?: string; harga_dasar?: number }>
    >([]);
    const [searchObat, setSearchObat] = useState('');
    const [jenisBarang, setJenisBarang] = useState<'obat' | 'alkes' | 'inventaris'>('obat');

    // State for selected rows
    const [selectedRows, setSelectedRows] = useState<string[]>([]);
    const [selectAll, setSelectAll] = useState(false);

    // State for pagination
    const [currentPage, setCurrentPage] = useState(1);
    const itemsPerPage = 10;

    const filteredDabar =
        dabar
            ?.filter((barang) => {
                const q = searchObat.toLowerCase();
                const matchesSearch = barang.nama?.toLowerCase().includes(q) || barang.kode?.toLowerCase().includes(q);
                // Filter based on selected jenis_barang
                const matchesJenisBarang =
                    jenisBarang === 'obat'
                        ? barang.jenis_barang === 'farmasi' || barang.jenis_barang === 'obat'
                        : barang.jenis_barang === jenisBarang;
                return matchesSearch && matchesJenisBarang;
            })
            .slice(0, 5) || [];

    // Helper function to get status label and styling
    const getStatusInfo = (status: number | string) => {
        const statusStr = String(status);
        const baseClass = 'inline-flex items-center justify-center px-2.5 py-0.5 rounded-full text-xs font-medium w-20 min-w-[6rem]';
        switch (statusStr) {
            case '0':
            case 'pending':
                return { label: 'Pending', className: `${baseClass} bg-gray-100 text-gray-800` };
            case '1':
            case 'proses':
                return { label: 'Proses', className: `${baseClass} bg-yellow-100 text-yellow-800` };
            case '2':
            case 'pengiriman':
                return { label: 'Pengiriman', className: `${baseClass} bg-blue-100 text-blue-800` };
            case '3':
            case 'selesai':
                return { label: 'Selesai', className: `${baseClass} bg-green-100 text-green-800` };
            case '4':
            case 'ditolak':
                return { label: 'Ditolak', className: `${baseClass} bg-red-100 text-red-800` };
            default:
                return { label: 'Unknown', className: `${baseClass} bg-gray-100 text-gray-800` };
        }
    };

    const formatDate = (dateString: string) => {
        if (!dateString) return '';
        const date = new Date(dateString);
        return date.toISOString().split('T')[0];
    };

    const isReadonlyStatus = (status: number | string) => {
        const s = String(status);
        return s === '3' || s === 'selesai' || s === '4' || s === 'ditolak';
    };

    const isPengirimanStatus = (status: number | string) => {
        const s = String(status);
        return s === '2' || s === 'pengiriman';
    };

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Dashboard', href: '/dashboard' },
        { title: 'Gudang', href: '/gudang' },
        { title: 'Daftar Permintaan Barang', href: '/gudang/daftar-permintaan-barang' },
    ];

    const moveToRequestForm = async () => {
        if (!selectedPermintaan || selectedRows.length === 0) {
            toast.warning('Pilih setidaknya satu barang untuk dikonfirmasi');
            return;
        }

        const selectedItems = selectedPermintaan.details?.filter((detail) => selectedRows.includes(detail.kode_barang)) || [];

        const itemsWithInsufficientStock = selectedItems.filter((item) => item.cukup_stok === false);
        if (itemsWithInsufficientStock.length > 0) {
            toast.error('Tidak dapat memindahkan barang dengan stok tidak mencukupi');
            return;
        }

        const newManualItems = [...manualItems];

        const itemsWithHargaDasar = [];
        for (const item of selectedItems) {
            try {
                const hargaResponse = await axios.get(`/api/daftar-permintaan-barang/get-harga-dasar/${item.kode_barang}`);
                const hargaDasar = hargaResponse.data.success ? hargaResponse.data.harga_dasar : 0;

                itemsWithHargaDasar.push({
                    ...item,
                    harga_dasar: hargaDasar,
                });
            } catch (error) {
                console.error(`Error fetching harga dasar for ${item.kode_barang}:`, error);
                itemsWithHargaDasar.push({
                    ...item,
                    harga_dasar: 0,
                });
            }
        }

        itemsWithHargaDasar.forEach((item) => {
            const exists = newManualItems.some((manualItem) => manualItem.kode_barang === item.kode_barang);

            if (!exists) {
                newManualItems.push({
                    kode_barang: item.kode_barang,
                    nama_barang: item.nama_barang,
                    jumlah: item.jumlah,
                    jenis_barang: item.jenis_barang,
                    harga_dasar: item.harga_dasar,
                });
            }
        });

        setManualItems(newManualItems);
        setSelectedRows([]);
        setSelectAll(false);

        try {
            setLoading(true);

            const tanggalInput = selectedPermintaan?.tanggal_input || '';

            const response = await axios.post('/gudang/daftar-permintaan-barang/konfirmasi', {
                detail_kode_request: selectedPermintaan.kode_request,
                detail_tanggal: tanggalInput,
            });

            if (response.data.success) {
                toast.success(response.data.message || 'Permintaan berhasil dikonfirmasi');

                setSelectedPermintaan({
                    ...selectedPermintaan,
                    status: '1',
                });
            } else {
                toast.error(response.data.message || 'Gagal mengkonfirmasi permintaan barang');
            }
        } catch (error) {
            toast.error('Terjadi kesalahan saat mengkonfirmasi permintaan barang');
        } finally {
            setLoading(false);
        }
    };

    const addObatManual = () => {
        if (!selectedObat) {
            toast.error('Silakan pilih obat terlebih dahulu');
            return;
        }

        const qty = typeof qtyManual === 'string' ? parseInt(qtyManual) : qtyManual;

        if (isNaN(qty) || qty <= 0) {
            toast.error('Jumlah harus lebih dari 0');
            return;
        }

        const existingItemIndex = manualItems.findIndex((item) => item.kode_barang === selectedObat.kode);

        if (existingItemIndex !== -1) {
            setManualItems((prevItems) => {
                const updatedItems = [...prevItems];
                const existingItem = updatedItems[existingItemIndex];
                const updatedItem = {
                    ...existingItem,
                    jumlah: existingItem.jumlah + qty,
                    jenis_barang: existingItem.jenis_barang || selectedObat?.jenis_barang || jenisBarang || 'obat',
                };
                updatedItems[existingItemIndex] = updatedItem;
                return updatedItems;
            });
            toast.success(`Jumlah ${selectedObat.nama} berhasil ditambahkan`);
        } else {
            const newItem = {
                kode_barang: selectedObat.kode,
                nama_barang: selectedObat.nama,
                jumlah: qty,
                jenis_barang: selectedObat.jenis_barang || 'obat',
                harga_dasar: 0,
            };

            setManualItems([...manualItems, newItem]);
            toast.success(`${selectedObat.nama} berhasil ditambahkan`);
        }

        setSelectedObat(null);
        setQtyManual(1);
    };

    const removeManualItem = (index: number) => {
        setManualItems((prevItems) => prevItems.filter((_, i) => i !== index));
    };

    const kirimPermintaan = async () => {
        if (manualItems.length === 0) {
            toast.error('Silakan tambahkan minimal 1 item');
            return;
        }

        if (!selectedPermintaan) {
            toast.error('Tidak ada permintaan yang dipilih');
            return;
        }

        try {
            setLoading(true);

            const requestData = {
                kode_request: selectedPermintaan.kode_request,
                tanggal_request: selectedPermintaan.tanggal_input,
                nama_klinik: selectedPermintaan.nama_klinik,
                items: manualItems.map((item) => ({
                    kode_obat: item.kode_barang,
                    nama_obat: item.nama_barang,
                    jumlah: item.jumlah,
                    jenis_barang: item.jenis_barang || 'obat',
                    harga_dasar: item.harga_dasar?.toString() || '0',
                })),
            };

            // Get CSRF token from meta tag
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            const response = await axios.post('/api/daftar-permintaan-barang/proses-permintaan', requestData, {
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrfToken,
                },
                withCredentials: true,
            });

            if (response.data.success) {
                toast.success(response.data.message || `Permintaan dengan ${manualItems.length} item berhasil disimpan!`);
                setManualItems([]);
                setShowDetailModal(false);

                window.location.reload();
            } else {
                toast.error(response.data.message || 'Gagal menyimpan permintaan');
            }
        } catch (error: any) {
            toast.error(error.response?.data?.message || 'Terjadi kesalahan saat menyimpan permintaan');
        } finally {
            setLoading(false);
        }
    };

    const handleSelectAll = (e: React.ChangeEvent<HTMLInputElement>) => {
        const isChecked = e.target.checked;
        setSelectAll(isChecked);
        if (isChecked && selectedPermintaan?.details) {
            const allIds = selectedPermintaan.details
                .filter((detail) => detail.cukup_stok !== false)
                .map((detail) => detail.kode_barang);
            setSelectedRows(allIds);
        } else {
            setSelectedRows([]);
        }
    };

    const handleSelectRow = (kodeBarang: string) => {
        setSelectedRows((prev) => {
            const newSelected = prev.includes(kodeBarang) ? prev.filter((id) => id !== kodeBarang) : [...prev, kodeBarang];

            if (selectedPermintaan?.details) {
                setSelectAll(newSelected.length === selectedPermintaan.details.length);
            }

            return newSelected;
        });
    };

    const filteredPermintaan =
        permintaan
            ?.filter((item) => {
                const q = searchTerm.toLowerCase();
                return (
                    item.kode_request?.toLowerCase().includes(q) ||
                    item.kode_klinik?.toLowerCase().includes(q) ||
                    item.nama_klinik?.toLowerCase().includes(q) ||
                    getStatusInfo(item.status).label.toLowerCase().includes(q)
                );
            })
            .sort((a, b) => {
                const statusOrder: { [key: string]: number } = {
                    '0': 0,
                    'pending': 0,
                    '1': 1,
                    'proses': 1,
                    '2': 2,
                    'pengiriman': 2,
                    '3': 3,
                    'selesai': 3,
                    '4': 4,
                    'ditolak': 4,
                };

                const statusA = statusOrder[String(a.status)] ?? 999;
                const statusB = statusOrder[String(b.status)] ?? 999;

                if (statusA !== statusB) {
                    return statusA - statusB;
                }

                const dateA = new Date(a.tanggal_input).getTime();
                const dateB = new Date(b.tanggal_input).getTime();
                return dateB - dateA;
            }) || [];

    const totalPages = Math.ceil(filteredPermintaan.length / itemsPerPage);
    const startIndex = (currentPage - 1) * itemsPerPage;
    const endIndex = startIndex + itemsPerPage;
    const paginatedPermintaan = filteredPermintaan.slice(startIndex, endIndex);

    const handleSearchChange = (value: string) => {
        setSearchTerm(value);
        setCurrentPage(1);
    };

    const fetchPermintaanDetails = async (kodeRequest: string) => {
        try {
            setLoading(true);
            const response = await axios.get(`/api/daftar-permintaan-barang/get-detail/${kodeRequest}`);

            if (response.data.success) {
                const permintaanData = permintaan.find((p) => p.kode_request === kodeRequest);
                if (permintaanData) {
                    setSelectedPermintaan({
                        ...permintaanData,
                        details: response.data.details,
                    });
                    if (isReadonlyStatus(permintaanData.status) || isPengirimanStatus(permintaanData.status)) {
                        setShowReadonlyDetailModal(true);
                    } else {
                        setShowDetailModal(true);
                    }
                }
            } else {
                toast.error(response.data.message || 'Gagal mengambil detail permintaan barang');
            }
        } catch (error) {
            toast.error('Terjadi kesalahan saat mengambil detail permintaan barang');
        } finally {
            setLoading(false);
        }
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <div className="p-6">
                {/* Search Bar */}
                <div className="mb-6">
                    <div className="relative">
                        <Search className="absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 transform text-gray-400" />
                        <Input
                            type="text"
                            placeholder="Cari berdasarkan kode request, kode klinik, nama klinik, atau status..."
                            value={searchTerm}
                            onChange={(e) => handleSearchChange(e.target.value)}
                            className="pl-10"
                        />
                    </div>
                </div>

                {/* Daftar Permintaan Barang */}
                <Card>
                    <CardHeader>
                        <CardTitle>Daftar Permintaan Barang</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>No</TableHead>
                                    <TableHead>Kode Request</TableHead>
                                    <TableHead>Kode Klinik</TableHead>
                                    <TableHead>Nama Klinik</TableHead>
                                    <TableHead>Status</TableHead>
                                    <TableHead>Tanggal Input</TableHead>
                                    <TableHead className="text-right">Aksi</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody className="text-xs">
                                {paginatedPermintaan.length > 0 ? (
                                    paginatedPermintaan.map((item, index) => (
                                        <TableRow key={`${item.id || item.kode_request}-${index}`}>
                                            <TableCell className="text-center">{startIndex + index + 1}</TableCell>
                                            <TableCell>{item.kode_request}</TableCell>
                                            <TableCell>{item.kode_klinik}</TableCell>
                                            <TableCell>{item.nama_klinik}</TableCell>
                                            <TableCell>
                                                <span
                                                    className={`rounded-full px-2 py-1 text-[0.65rem] font-medium ${getStatusInfo(item.status).className}`}
                                                >
                                                    {getStatusInfo(item.status).label}
                                                </span>
                                            </TableCell>
                                            <TableCell>{formatDate(item.tanggal_input)}</TableCell>
                                            <TableCell className="text-right">
                                                <div className="flex gap-2 justify-end">
                                                    <Button
                                                        size="sm"
                                                        variant="outline"
                                                        onClick={() => fetchPermintaanDetails(item.kode_request)}
                                                        disabled={loading}
                                                    >
                                                        <Eye className="mr-1 h-4 w-4" /> Detail
                                                    </Button>
                                                    {String(item.status) === '2' && (
                                                        <Button
                                                            size="sm"
                                                            variant="default"
                                                            onClick={() => window.open(`/gudang/daftar-permintaan-barang/generate-pdf/${item.kode_request}`, '_blank')}
                                                        >
                                                            Print
                                                        </Button>
                                                    )}
                                                </div>
                                            </TableCell>
                                        </TableRow>
                                    ))
                                ) : (
                                    <TableRow key="empty-filtered-permintaan">
                                        <TableCell colSpan={7} className="text-center">
                                            {searchTerm ? 'Tidak ada data yang sesuai dengan pencarian.' : 'Tidak ada data permintaan barang.'}
                                        </TableCell>
                                    </TableRow>
                                )}
                            </TableBody>
                        </Table>

                        {/* Pagination Controls */}
                        {filteredPermintaan.length > 0 && (
                            <div className="mt-4 flex items-center justify-between">
                                <div className="text-sm text-gray-600">
                                    Menampilkan {startIndex + 1} - {Math.min(endIndex, filteredPermintaan.length)} dari {filteredPermintaan.length} data
                                </div>
                                <div className="flex items-center gap-2">
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        onClick={() => setCurrentPage((prev) => Math.max(1, prev - 1))}
                                        disabled={currentPage === 1}
                                    >
                                        <ChevronLeft className="h-4 w-4" />
                                        Sebelumnya
                                    </Button>
                                    <div className="flex items-center gap-1">
                                        {Array.from({ length: totalPages }, (_, i) => i + 1).map((page) => (
                                            <Button
                                                key={page}
                                                variant={currentPage === page ? 'default' : 'outline'}
                                                size="sm"
                                                onClick={() => setCurrentPage(page)}
                                                className="h-8 w-8 p-0"
                                            >
                                                {page}
                                            </Button>
                                        ))}
                                    </div>
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        onClick={() => setCurrentPage((prev) => Math.min(totalPages, prev + 1))}
                                        disabled={currentPage === totalPages}
                                    >
                                        Selanjutnya
                                        <ChevronRight className="h-4 w-4" />
                                    </Button>
                                </div>
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>

            {/* Detail Modal */}
            <Dialog open={showDetailModal} onOpenChange={setShowDetailModal}>
                <DialogContent className="!max-w-8xl flex-col overflow-hidden sm:!max-w-7xl md:!max-w-8xl lg:!max-w-8xl">
                    <DialogHeader>
                        <DialogTitle>Detail Permintaan Barang</DialogTitle>
                        <div className="flex gap-4">
                            <DialogDescription>Kode Request: {selectedPermintaan?.kode_request}</DialogDescription>
                            <DialogDescription>Status: {getStatusInfo(selectedPermintaan?.status ?? '').label}</DialogDescription>
                        </div>
                    </DialogHeader>

                    {selectedPermintaan && (
                        <div className="flex h-full flex-col">
                            {/* Content area */}
                            <div className="-mr-2 flex-1 overflow-y-auto pr-2">
                                <div className="grid grid-cols-1 gap-6 pb-6 lg:grid-cols-2">
                                    {/* Kolom Kiri - Detail Permintaan */}
                                    <div className="space-y-6">
                                        <Card>
                                            <CardHeader>
                                                <CardTitle className="text-lg">Detail Barang</CardTitle>
                                            </CardHeader>
                                            <CardContent>
                                                <div className="max-h-80 overflow-y-auto">
                                                    <Table>
                                                        <TableHeader>
                                                            <TableRow>
                                                                {/* Checkbox Header */}
                                                                {!isReadonlyStatus(selectedPermintaan.status) && (
                                                                    <TableHead className="w-6 text-xs">
                                                                        <input
                                                                            type="checkbox"
                                                                            className="h-4 w-4"
                                                                            checked={selectAll}
                                                                            onChange={handleSelectAll}
                                                                        />
                                                                    </TableHead>
                                                                )}
                                                                <TableHead className="text-xs">Nama Barang</TableHead>
                                                                <TableHead className="text-xs">Jenis Barang</TableHead>
                                                                <TableHead className="text-right text-xs">Jumlah</TableHead>
                                                            </TableRow>
                                                        </TableHeader>
                                                        <TableBody className="text-sm">
                                                            {selectedPermintaan.details && selectedPermintaan.details.length > 0 ? (
                                                                selectedPermintaan.details.map((detail, index) => {
                                                                    const hasInsufficientStock = detail.cukup_stok === false;
                                                                    // Ensure values are numbers
                                                                    const stockTotal = Number(detail.stock_tersedia ?? 0);
                                                                    const stokMinimal = Number(detail.stok_minimal ?? 0);
                                                                    const stockTersedia = Number(detail.stok_tersedia_dikurangi_minimal ?? 0);
                                                                    return (
                                                                        <TableRow
                                                                            key={`${detail.kode_barang}-${index}`}
                                                                            className={hasInsufficientStock ? '' : ''}
                                                                        >
                                                                            {/* Checkbox per row */}
                                                                            {!isReadonlyStatus(selectedPermintaan.status) && (
                                                                                <TableCell>
                                                                                    <input
                                                                                        type="checkbox"
                                                                                        className="h-4 w-4"
                                                                                        checked={selectedRows.includes(detail.kode_barang)}
                                                                                        onChange={() => handleSelectRow(detail.kode_barang)}
                                                                                        disabled={hasInsufficientStock}
                                                                                        title={
                                                                                            hasInsufficientStock
                                                                                                ? 'Stok tidak mencukupi'
                                                                                                : ''
                                                                                        }
                                                                                    />
                                                                                </TableCell>
                                                                            )}
                                                                            <TableCell>
                                                                                <div className="flex items-center gap-2">
                                                                                    <div className="font-medium" title={detail.nama_barang}>
                                                                                        {detail.nama_barang.length > 30
                                                                                            ? `${detail.nama_barang.substring(0, 30)}...`
                                                                                            : detail.nama_barang}
                                                                                    </div>
                                                                                    {hasInsufficientStock && (
                                                                                        <div
                                                                                            className="flex items-center gap-1 text-xs text-red-600"
                                                                                            title="Stok tidak mencukupi"
                                                                                        >
                                                                                            <AlertCircle className="h-4 w-4" />
                                                                                        </div>
                                                                                    )}
                                                                                </div>
                                                                                {hasInsufficientStock && (
                                                                                    <div className="mt-1 text-xs text-red-600">
                                                                                        {stockTotal === stokMinimal ? (
                                                                                            <>Stok tidak mencukupi. Stok saat ini sama dengan stok minimal ({stokMinimal})</>
                                                                                        ) : (
                                                                                            <>Stok tidak mencukupi (Tersedia: {stockTersedia})</>
                                                                                        )}
                                                                                    </div>
                                                                                )}
                                                                            </TableCell>
                                                                            <TableCell>
                                                                                {detail.jenis_barang && (
                                                                                    <span
                                                                                        className={`rounded-full px-2 py-1 text-xs font-medium ${detail.jenis_barang === 'obat' ? 'bg-blue-100 text-blue-800' : detail.jenis_barang === 'alkes' ? 'bg-green-100 text-green-800' : 'bg-purple-100 text-purple-800'}`}
                                                                                    >
                                                                                        {detail.jenis_barang.charAt(0).toUpperCase() +
                                                                                            detail.jenis_barang.slice(1)}
                                                                                    </span>
                                                                                )}
                                                                            </TableCell>
                                                                            <TableCell className="text-right">{detail.jumlah}</TableCell>
                                                                        </TableRow>
                                                                    );
                                                                })
                                                            ) : (
                                                                <TableRow key="empty-details">
                                                                    <TableCell colSpan={4} className="text-center text-sm">
                                                                        Tidak ada detail barang
                                                                    </TableCell>
                                                                </TableRow>
                                                            )}
                                                        </TableBody>
                                                    </Table>
                                                </div>
                                                {!isReadonlyStatus(selectedPermintaan.status) && (
                                                    <div className="mt-4 flex justify-end">
                                                        <Button
                                                            variant="default"
                                                            className="bg-blue-600 hover:bg-blue-700 dark:text-white"
                                                            onClick={moveToRequestForm}
                                                        >
                                                            Pindahkan ke Form Permintaan
                                                        </Button>
                                                    </div>
                                                )}
                                            </CardContent>
                                        </Card>
                                    </div>

                                    {/* Kolom Kanan - Form Permintaan */}
                                    {!isReadonlyStatus(selectedPermintaan.status) && (
                                        <div className="space-y-6">
                                            <Card>
                                                <CardHeader>
                                                    <CardTitle className="text-lg">Form Permintaan Obat</CardTitle>
                                                </CardHeader>
                                                <CardContent>
                                                    <div className="max-h-[400px] overflow-y-auto pr-2 ">
                                                        <div className="space-y-4">
                                                            {/* Hidden inputs */}
                                                            <input
                                                                type="hidden"
                                                                id="nama_klinik_additional"
                                                                name="nama_klinik_additional"
                                                                value={selectedPermintaan.nama_klinik}
                                                            />
                                                            <input
                                                                type="hidden"
                                                                id="kode_request_additional"
                                                                name="kode_request_additional"
                                                                value={selectedPermintaan.kode_request}
                                                            />
                                                            <input
                                                                type="hidden"
                                                                id="tanggal_request_additional"
                                                                name="tanggal_request_additional"
                                                                value={selectedPermintaan.tanggal_input}
                                                            />
                                                        </div>
                                                        <div>
                                                            <label htmlFor="obat_manual" className="mb-1 block text-xs font-medium text-gray-700">
                                                                Obat/Alkes:
                                                            </label>
                                                            <Select
                                                                value={selectedObat?.kode || ''}
                                                                onValueChange={(value) => {
                                                                    const selectedOption = dabar.find((obat) => obat.kode === value);
                                                                    if (selectedOption) {
                                                                        setSelectedObat({
                                                                            kode: selectedOption.kode,
                                                                            nama: selectedOption.nama,
                                                                            jenis_barang:
                                                                                selectedOption.jenis_barang === 'farmasi'
                                                                                    ? 'obat'
                                                                                    : selectedOption.jenis_barang || 'obat', // Map 'farmasi' to 'obat' and default to 'obat' if undefined
                                                                        });
                                                                        // Set the jenisBarang based on the selected item
                                                                        if (
                                                                            selectedOption.jenis_barang === 'farmasi' ||
                                                                            selectedOption.jenis_barang === 'obat'
                                                                        ) {
                                                                            setJenisBarang('obat');
                                                                        } else if (selectedOption.jenis_barang === 'alkes') {
                                                                            setJenisBarang('alkes');
                                                                        } else {
                                                                            setJenisBarang('inventaris');
                                                                        }
                                                                    }
                                                                }}
                                                            >
                                                                <SelectTrigger>
                                                                    <SelectValue placeholder="Pilih Obat" />
                                                                </SelectTrigger>
                                                                <SelectContent>
                                                                    <div className="p-2">
                                                                        <div className="mb-2">
                                                                            <label className="mb-1 block text-xs font-medium text-gray-700">
                                                                                Jenis Barang
                                                                            </label>
                                                                            <Select
                                                                                value={jenisBarang}
                                                                                onValueChange={(value: 'obat' | 'alkes' | 'inventaris') =>
                                                                                    setJenisBarang(value)
                                                                                }
                                                                            >
                                                                                <SelectTrigger>
                                                                                    <SelectValue />
                                                                                </SelectTrigger>
                                                                                <SelectContent>
                                                                                    <SelectItem value="obat">Obat</SelectItem>
                                                                                    <SelectItem value="alkes">Alkes</SelectItem>
                                                                                    <SelectItem value="inventaris">Inventaris</SelectItem>
                                                                                </SelectContent>
                                                                            </Select>
                                                                        </div>
                                                                        <div className="relative">
                                                                            <Search className="absolute top-1/2 left-2 h-4 w-4 -translate-y-1/2 transform text-muted-foreground" />
                                                                            <Input
                                                                                placeholder="Cari obat/alkes berdasarkan kode atau nama..."
                                                                                value={searchObat}
                                                                                onChange={(e) => setSearchObat(e.target.value)}
                                                                                className="mb-2 pl-8"
                                                                            />
                                                                        </div>
                                                                        {searchObat && (
                                                                            <div className="mb-2 flex items-center justify-between">
                                                                                <p className="text-xs text-muted-foreground">
                                                                                    Ditemukan {filteredDabar.length} obat/alkes
                                                                                </p>
                                                                                <Button
                                                                                    type="button"
                                                                                    variant="ghost"
                                                                                    size="sm"
                                                                                    onClick={() => setSearchObat('')}
                                                                                    className="h-6 px-2 text-xs"
                                                                                >
                                                                                    Reset
                                                                                </Button>
                                                                            </div>
                                                                        )}
                                                                    </div>
                                                                    {filteredDabar.length > 0 ? (
                                                                        filteredDabar.map((obat) => (
                                                                            <SelectItem key={obat.kode} value={obat.kode}>
                                                                                <div className="flex flex-col">
                                                                                    <div className="font-medium" title={obat.nama}>
                                                                                        {obat.nama.length > 100
                                                                                            ? `${obat.nama.substring(0, 100)}...`
                                                                                            : obat.nama}
                                                                                    </div>
                                                                                </div>
                                                                            </SelectItem>
                                                                        ))
                                                                    ) : (
                                                                        <div className="p-2 text-center text-muted-foreground">
                                                                            {searchObat ? 'Tidak ada obat/alkes ditemukan' : 'Tidak ada data obat/alkes'}
                                                                        </div>
                                                                    )}
                                                                </SelectContent>
                                                            </Select>
                                                            <div className="mt-1 text-xs text-muted-foreground">
                                                                Total: {dabar.length} obat/alkes
                                                                {searchObat && (
                                                                    <span className="ml-1">(Ditemukan {filteredDabar.length} obat/alkes)</span>
                                                                )}
                                                            </div>
                                                        </div>
                                                        <div className="mt-2">
                                                            <label htmlFor="qty_manual" className="mb-1 block text-xs font-medium text-gray-700">
                                                                Jumlah:
                                                            </label>
                                                            <div className="flex">
                                                                <input
                                                                    type="number"
                                                                    className="flex-1 h-10 rounded-l-md border border-gray-300 px-3 py-2 text-sm"
                                                                    id="qty_manual"
                                                                    name="qty_manual"
                                                                    placeholder="Jumlah"
                                                                    value={qtyManual}
                                                                    onChange={(e) => {
                                                                        const value = e.target.value;
                                                                        if (value === '' || value === '0') {
                                                                            // Allow empty or zero values
                                                                            setQtyManual(value as any);
                                                                        } else {
                                                                            // Parse valid numbers
                                                                            const numValue = parseInt(value);
                                                                            setQtyManual(isNaN(numValue) ? 1 : numValue);
                                                                        }
                                                                    }}
                                                                    min="1"
                                                                />
                                                                <Button
                                                                    className="h-10 flex items-center justify-center rounded-l-none px-3 text-sm"
                                                                    onClick={addObatManual}
                                                                    size="sm"
                                                                >
                                                                    <span className="sr-only">Tambah Obat</span>
                                                                    <span>+</span>
                                                                </Button>
                                                            </div>

                                                            {/* Tabel Item */}
                                                            <div className="mt-4">
                                                                <Table>
                                                                    <TableHeader>
                                                                        <TableRow>
                                                                            <TableHead className="text-center text-xs">Kode Obat</TableHead>
                                                                            <TableHead className="text-center text-xs">Nama Obat</TableHead>
                                                                            <TableHead className="text-center text-xs">Jenis Barang</TableHead>
                                                                            <TableHead className="text-center text-xs">Jumlah</TableHead>
                                                                            <TableHead className="text-center text-xs">Aksi</TableHead>
                                                                        </TableRow>
                                                                    </TableHeader>
                                                                    <TableBody className="text-sm">
                                                                        {manualItems.length > 0 ? (
                                                                            manualItems.map((item, index) => (
                                                                                <TableRow key={`${item.kode_barang}-${index}`}>
                                                                                    <TableCell className="text-center">{item.kode_barang}</TableCell>
                                                                                    <TableCell className="text-center">
                                                                                        <div
                                                                                            className="inline-block max-w-[200px] truncate"
                                                                                            title={item.nama_barang}
                                                                                        >
                                                                                            {item.nama_barang.length > 20
                                                                                                ? `${item.nama_barang.substring(0, 20)}...`
                                                                                                : item.nama_barang}
                                                                                        </div>
                                                                                    </TableCell>
                                                                                    <TableCell className="text-center">
                                                                                        {item.jenis_barang && (
                                                                                            <span
                                                                                                className={`rounded-full px-2 py-1 text-xs font-medium ${item.jenis_barang === 'obat' ? 'bg-blue-100 text-blue-800' : item.jenis_barang === 'alkes' ? 'bg-green-100 text-green-800' : 'bg-purple-100 text-purple-800'}`}
                                                                                            >
                                                                                                {item.jenis_barang.charAt(0).toUpperCase() +
                                                                                                    item.jenis_barang.slice(1)}
                                                                                            </span>
                                                                                        )}
                                                                                    </TableCell>
                                                                                    <TableCell className="text-center">{item.jumlah}</TableCell>

                                                                                    <TableCell className="text-center">
                                                                                        <Button
                                                                                            variant="outline"
                                                                                            size="sm"
                                                                                            onClick={() => removeManualItem(index)}
                                                                                        >
                                                                                            Hapus
                                                                                        </Button>
                                                                                    </TableCell>
                                                                                </TableRow>
                                                                            ))
                                                                        ) : (
                                                                            <TableRow key="empty-manual-items">
                                                                                <TableCell colSpan={5} className="text-center text-sm">
                                                                                    Belum ada item yang ditambahkan
                                                                                </TableCell>
                                                                            </TableRow>
                                                                        )}
                                                                    </TableBody>
                                                                </Table>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </CardContent>
                                            </Card>
                                        </div>
                                    )}
                                </div>
                            </div>

                            {/* Fixed footer with action buttons */}
                            <div className="mt-auto border-t pt-4">
                                <div className="flex items-center justify-between">
                                    <div className="text-xs text-gray-500">
                                        {manualItems.length > 0 && <span>{manualItems.length} item akan ditambahkan</span>}
                                    </div>
                                    <div className="flex gap-2">
                                        {!isReadonlyStatus(selectedPermintaan.status) && (
                                            <Button
                                                className="bg-green-600 hover:bg-green-700"
                                                onClick={kirimPermintaan}
                                                disabled={loading || manualItems.length === 0}
                                                size="sm"
                                            >
                                                {loading ? (
                                                    'Memproses...'
                                                ) : (
                                                    <>
                                                        Simpan Permintaan
                                                    </>
                                                )}
                                            </Button>
                                        )}
                                        <Button variant="outline" onClick={() => setShowDetailModal(false)} size="sm">
                                            Tutup
                                        </Button>
                                        {/* Konfirmasi Permintaan button removed as its functionality is now merged with Pindahkan ke Form Permintaan */}
                                    </div>
                                </div>
                            </div>
                        </div>
                    )}
                </DialogContent>
            </Dialog>

            {/* Readonly Detail Modal for status 2 (pengiriman), 3 (selesai) and 4 (ditolak) */}
            <Dialog open={showReadonlyDetailModal} onOpenChange={setShowReadonlyDetailModal}>
                <DialogContent className="max-h-[85vh] overflow-y-auto sm:max-w-4xl">
                    <DialogHeader>
                        <DialogTitle>
                            {isPengirimanStatus(selectedPermintaan?.status ?? '') ? 'Barang Sedang Dikirim' : 'Detail Barang'}
                        </DialogTitle>
                        <div className="flex gap-4">
                            <DialogDescription>Kode Request: {selectedPermintaan?.kode_request}</DialogDescription>
                            <DialogDescription>Status: {getStatusInfo(selectedPermintaan?.status ?? '').label}</DialogDescription>
                        </div>
                        {isPengirimanStatus(selectedPermintaan?.status ?? '') && (
                            <div className="mt-2 rounded-md bg-blue-50 p-3 text-sm text-blue-800">
                                <p className="font-medium">Informasi Pengiriman</p>
                                <p className="mt-1 text-xs">Berikut adalah daftar barang yang sedang dalam proses pengiriman ke klinik.</p>
                            </div>
                        )}
                    </DialogHeader>

                    {selectedPermintaan && (
                        <div className="space-y-4">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>No</TableHead>
                                        <TableHead>Nama Barang</TableHead>
                                        <TableHead>Jenis Barang</TableHead>
                                        <TableHead className="text-right">Jumlah</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {selectedPermintaan.details && selectedPermintaan.details.length > 0 ? (
                                        selectedPermintaan.details.map((detail, index) => (
                                            <TableRow key={`${detail.kode_barang}-${index}`}>
                                                <TableCell className="text-center">{index + 1}</TableCell>
                                                <TableCell>
                                                    <div className="font-medium" title={detail.nama_barang}>
                                                        {detail.nama_barang}
                                                    </div>
                                                </TableCell>
                                                <TableCell>
                                                    {detail.jenis_barang && (
                                                        <span
                                                            className={`rounded-full px-2 py-1 text-xs font-medium ${detail.jenis_barang === 'obat' ? 'bg-blue-100 text-blue-800' : detail.jenis_barang === 'alkes' ? 'bg-green-100 text-green-800' : 'bg-purple-100 text-purple-800'}`}
                                                        >
                                                            {detail.jenis_barang.charAt(0).toUpperCase() + detail.jenis_barang.slice(1)}
                                                        </span>
                                                    )}
                                                </TableCell>
                                                <TableCell className="text-right">{detail.jumlah}</TableCell>
                                            </TableRow>
                                        ))
                                    ) : (
                                        <TableRow key="empty-readonly-details">
                                            <TableCell colSpan={4} className="text-center">
                                                Tidak ada detail barang
                                            </TableCell>
                                        </TableRow>
                                    )}
                                </TableBody>
                            </Table>

                            <div className="flex justify-end">
                                <Button variant="outline" onClick={() => setShowReadonlyDetailModal(false)} size="sm">
                                    Tutup
                                </Button>
                            </div>
                        </div>
                    )}
                </DialogContent>
            </Dialog>
        </AppLayout>
    );
}
