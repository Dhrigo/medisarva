'use client';

import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog, DialogContent, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import AppLayout from '@/layouts/app-layout';
import { Head, router } from '@inertiajs/react';
import { Eye, Plus, Search } from 'lucide-react';
import React from 'react';
import { toast } from 'sonner';

type AnyRecord = Record<string, any>;

interface StokApotekAgg {
    kode_obat: string;
    nama_obat: string;
    total_stok: number;
    satuan: string;
}

interface StokApotekItem {
    id: number;
    kode_obat: string;
    nama_obat: string;
    qty: number;
    satuan: string;
    expired: string | null;
}

interface Props {
    stok_apotek: StokApotekItem[];
    stok_obat_klinik: AnyRecord[];
    flash?: {
        success?: string;
        error?: string;
    };
}

const formatDate = (dateString: string | null) => {
    if (!dateString) return '-';
    const date = new Date(dateString);
    return date.toLocaleDateString('id-ID', { day: '2-digit', month: '2-digit', year: 'numeric' });
};

export default function StokApotekIndex({ stok_apotek, stok_obat_klinik, flash }: Props) {
    // Handle flash messages
    React.useEffect(() => {
        if (flash?.success) {
            toast.success(flash.success);
        }
        if (flash?.error) {
            toast.error(flash.error);
        }
    }, [flash]);
    const [searchQuery, setSearchQuery] = React.useState('');

    // Modal state for adding stock
    const [showAddModal, setShowAddModal] = React.useState(false);
    const [selectedObat, setSelectedObat] = React.useState('');
    const [qty, setQty] = React.useState<number | ''>('');
    const [satuan, setSatuan] = React.useState('');
    const [isSubmitting, setIsSubmitting] = React.useState(false);
    const [searchObat, setSearchObat] = React.useState('');
    const [availableSatuan, setAvailableSatuan] = React.useState<string[]>([]);

    // Modal state for detail view
    const [isDetailModalOpen, setIsDetailModalOpen] = React.useState(false);
    const [selectedItem, setSelectedItem] = React.useState<{ kode: string; nama: string; satuan: string } | null>(null);
    const [detailData, setDetailData] = React.useState<StokApotekItem[]>([]);

    const breadcrumbs = [
        { title: 'Dashboard', href: '/dashboard' },
        { title: 'Apotek', href: '/apotek' },
        { title: 'Stok Apotek', href: '/apotek/stok-apotek' },
    ];

    // Aggregate data by kode_obat
    const aggregatedData = React.useMemo(() => {
        const grouped = new Map<string, StokApotekAgg>();

        (stok_apotek || []).forEach((item: StokApotekItem) => {
            const key = item.kode_obat;
            const qty = Number(item.qty) || 0;

            if (grouped.has(key)) {
                const existing = grouped.get(key)!;
                existing.total_stok += qty;
            } else {
                grouped.set(key, {
                    kode_obat: item.kode_obat,
                    nama_obat: item.nama_obat,
                    total_stok: qty,
                    satuan: item.satuan,
                });
            }
        });

        return Array.from(grouped.values());
    }, [stok_apotek]);

    // Filter aggregated data based on search query
    const filteredData = React.useMemo(() => {
        if (!searchQuery.trim()) return aggregatedData;

        const search = searchQuery.toLowerCase();
        return aggregatedData.filter((item) => {
            const kodeObat = String(item?.kode_obat || '').toLowerCase();
            const namaObat = String(item?.nama_obat || '').toLowerCase();

            return kodeObat.includes(search) || namaObat.includes(search);
        });
    }, [aggregatedData, searchQuery]);

    const handleOpenDetail = (kode: string, nama: string, satuan: string) => {
        if (!Array.isArray(stok_apotek)) {
            toast.error('Data detail tidak tersedia');
            return;
        }

        const filteredItems = stok_apotek.filter((item) => item.kode_obat === kode);

        setSelectedItem({ kode, nama, satuan });
        setDetailData(filteredItems);
        setIsDetailModalOpen(true);
    };

    const handleCloseDetailModal = () => {
        setIsDetailModalOpen(false);
        setSelectedItem(null);
        setDetailData([]);
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Stok Apotek" />
            <div className="space-y-6 p-6">
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between">
                        <CardTitle>Data Stok Apotek</CardTitle>
                        <div className="flex items-center gap-2">
                            <Button onClick={() => setShowAddModal(true)}>
                                <Plus className="mr-2 h-4 w-4" />
                                Tambah Stok
                            </Button>
                            <div className="relative">
                                <Search className="absolute left-2 top-2.5 h-4 w-4 text-gray-400" />
                                <Input
                                    placeholder="Cari obat..."
                                    value={searchQuery}
                                    onChange={(e) => setSearchQuery(e.target.value)}
                                    className="w-64 pl-8"
                                />
                            </div>
                        </div>
                    </CardHeader>

                    <CardContent>
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead className="w-16">No</TableHead>
                                    <TableHead>Kode</TableHead>
                                    <TableHead>Nama Obat</TableHead>
                                    <TableHead className="text-right">Total Stok</TableHead>
                                    <TableHead className="text-center">Satuan</TableHead>
                                    <TableHead className="w-48 text-right">Aksi</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {filteredData.length > 0 ? (
                                    filteredData.map((item, index) => (
                                        <TableRow key={item.kode_obat}>
                                            <TableCell>{index + 1}</TableCell>
                                            <TableCell>{item.kode_obat}</TableCell>
                                            <TableCell>{item.nama_obat}</TableCell>
                                            <TableCell className="text-right">{item.total_stok}</TableCell>
                                            <TableCell className="text-center">{item.satuan || '-'}</TableCell>
                                            <TableCell className="space-x-2 text-right">
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() => handleOpenDetail(item.kode_obat, item.nama_obat, item.satuan)}
                                                >
                                                    <Eye className="mr-1 h-4 w-4" /> Detail
                                                </Button>
                                            </TableCell>
                                        </TableRow>
                                    ))
                                ) : (
                                    <TableRow>
                                        <TableCell colSpan={6} className="text-center">
                                            {searchQuery ? 'Tidak ada data yang sesuai dengan pencarian' : 'Tidak ada data stok apotek.'}
                                        </TableCell>
                                    </TableRow>
                                )}
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>

                {/* Modal Tambah Stok */}
                <Dialog open={showAddModal} onOpenChange={(open) => {
                    setShowAddModal(open);
                    if (!open) {
                        setSelectedObat('');
                        setQty('');
                        setSatuan('');
                        setSearchObat('');
                        setAvailableSatuan([]);
                    }
                }}>
                    <DialogContent className="max-w-md">
                        <DialogHeader>
                            <DialogTitle>Tambah Stok Apotek</DialogTitle>
                        </DialogHeader>
                        <div className="space-y-4 py-4">
                            <div className="space-y-2">
                                <Label htmlFor="obat">Pilih Obat</Label>
                                <Select
                                    value={selectedObat}
                                    onValueChange={(value) => {
                                        setSelectedObat(value);
                                        // Auto-fill satuan dari daftar barang
                                        const obat = (stok_obat_klinik || []).find((item: AnyRecord) =>
                                            item.kode_obat_alkes === value
                                        );
                                        if (obat) {
                                            // Ambil satuan terkecil dengan prioritas: satuan_kecil > satuan_sedang > satuan_besar > satuan
                                            const satuanTerkecil = obat.satuan_kecil || obat.satuan_sedang || obat.satuan_besar || obat.satuan || '';

                                            setAvailableSatuan(satuanTerkecil ? [satuanTerkecil] : []);
                                            setSatuan(satuanTerkecil);
                                        }
                                    }}
                                    onOpenChange={(open) => {
                                        // Reset search hanya saat dropdown dibuka
                                        if (open) {
                                            setSearchObat('');
                                        }
                                    }}
                                >
                                    <SelectTrigger id="obat">
                                        <SelectValue placeholder="-- Pilih Obat --" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <div className="sticky top-0 z-10  border-b p-2">
                                            <div className="relative">
                                                <Search className="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                                                <Input
                                                    placeholder="Cari nama obat..."
                                                    value={searchObat}
                                                    onChange={(e) => setSearchObat(e.target.value)}
                                                    className="pl-10 h-9"
                                                    onClick={(e) => e.stopPropagation()}
                                                    onKeyDown={(e) => e.stopPropagation()}
                                                />
                                            </div>
                                        </div>
                                        <div className="max-h-[300px] overflow-y-auto">
                                            {(() => {
                                                // Filter berdasarkan pencarian
                                                let filtered = (stok_obat_klinik || []).filter((item: AnyRecord) => {
                                                    if (!searchObat.trim()) return true;
                                                    const search = searchObat.toLowerCase();
                                                    const nama = String(item.nama_obat_alkes || '').toLowerCase();
                                                    const kode = String(item.kode_obat_alkes || '').toLowerCase();
                                                    return nama.includes(search) || kode.includes(search);
                                                });

                                                // Jika ada obat yang dipilih, pastikan obat tersebut ada di list
                                                if (selectedObat) {
                                                    const selectedItem = (stok_obat_klinik || []).find((item: AnyRecord) =>
                                                        item.kode_obat_alkes === selectedObat
                                                    );
                                                    if (selectedItem && !filtered.find((item: AnyRecord) => item.kode_obat_alkes === selectedObat)) {
                                                        filtered = [selectedItem, ...filtered];
                                                    }
                                                }

                                                // Batasi hanya 5 data
                                                const limited = filtered.slice(0, 5);

                                                if (limited.length === 0) {
                                                    return (
                                                        <div className="py-6 text-center text-sm text-muted-foreground">
                                                            Tidak ada obat ditemukan
                                                        </div>
                                                    );
                                                }

                                                return (
                                                    <>
                                                        {limited.map((item: AnyRecord) => (
                                                            <SelectItem key={item.kode_obat_alkes} value={item.kode_obat_alkes}>
                                                                {item.nama_obat_alkes} (Stok: {item.total_stok})
                                                            </SelectItem>
                                                        ))}
                                                        {filtered.length > 5 && (
                                                            <div className="py-2 text-center text-xs text-muted-foreground border-t">
                                                                Menampilkan 5 dari {filtered.length} hasil. Gunakan pencarian untuk mempersempit.
                                                            </div>
                                                        )}
                                                    </>
                                                );
                                            })()}
                                        </div>
                                    </SelectContent>
                                </Select>
                            </div>

                            <div className="space-y-2">
                                <Label htmlFor="qty">Jumlah</Label>
                                <Input
                                    id="qty"
                                    type="number"
                                    min="1"
                                    value={qty}
                                    onChange={(e) => setQty(e.target.value === '' ? '' : Number(e.target.value))}
                                    placeholder="Masukkan jumlah"
                                />
                            </div>

                            <div className="space-y-2">
                                <Label htmlFor="satuan">Satuan</Label>
                                <Input
                                    id="satuan"
                                    value={satuan}
                                    placeholder="Pilih obat terlebih dahulu"
                                    readOnly
                                    className="bg-muted"
                                />
                            </div>

                            {selectedObat && (
                                <div className="rounded-md bg-blue-50 p-3 text-sm">
                                    <p className="font-medium text-blue-900">Informasi:</p>
                                    <p className="text-blue-700">
                                        Stok akan diambil dari gudang klinik berdasarkan FEFO (First Expired First Out)
                                    </p>
                                </div>
                            )}
                        </div>
                        <DialogFooter>
                            <Button variant="outline" onClick={() => setShowAddModal(false)} disabled={isSubmitting}>
                                Batal
                            </Button>
                            <Button onClick={handleTambahStok} disabled={isSubmitting || !selectedObat || !qty || !satuan}>
                                {isSubmitting ? 'Menyimpan...' : 'Simpan'}
                            </Button>
                        </DialogFooter>
                    </DialogContent>
                </Dialog>

                {/* Modal Detail Batch */}
                <Dialog open={isDetailModalOpen} onOpenChange={setIsDetailModalOpen}>
                    <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-4xl">
                        <DialogHeader>
                            <DialogTitle className="text-xl font-bold text-gray-800 dark:text-white">
                                {selectedItem ? `${selectedItem.kode} - ${selectedItem.nama}` : ''}
                            </DialogTitle>
                        </DialogHeader>

                        <div className="mb-4">
                            <p className="text-lg font-semibold">
                                Total Stok:{' '}
                                <span className="text-blue-600">
                                    {detailData.reduce((total, item) => {
                                        const qty = Number(item.qty) || 0;
                                        return total + qty;
                                    }, 0)}
                                </span>
                                {selectedItem?.satuan && ` ${selectedItem.satuan}`}
                            </p>
                        </div>

                        <div className="overflow-x-auto">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead className="text-center">No</TableHead>
                                        <TableHead className="text-center">Tanggal Expired</TableHead>
                                        <TableHead className="text-center">Stok</TableHead>
                                        <TableHead className="text-center">Satuan</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {detailData.map((item, index) => {
                                        const tanggalExpired = item.expired ? new Date(item.expired).toLocaleDateString('id-ID') : '-';
                                        const qty = Number(item.qty) || 0;

                                        return (
                                            <TableRow key={item.id}>
                                                <TableCell className="text-center">{index + 1}</TableCell>
                                                <TableCell className="text-center">{tanggalExpired}</TableCell>
                                                <TableCell className="text-center">{qty}</TableCell>
                                                <TableCell className="text-center">{item.satuan || '-'}</TableCell>
                                            </TableRow>
                                        );
                                    })}
                                </TableBody>
                            </Table>
                        </div>
                    </DialogContent>
                </Dialog>
            </div>
        </AppLayout>
    );

    async function handleTambahStok() {
        if (!selectedObat || !qty || !satuan) return;

        setIsSubmitting(true);

        const obat = (stok_obat_klinik || []).find((item: AnyRecord) =>
            item.kode_obat_alkes === selectedObat
        );

        router.post('/apotek/stok-apotek', {
            kode_obat: selectedObat,
            nama_obat: obat?.nama_obat_alkes || '',
            qty: qty,
            satuan: satuan,
        }, {
            preserveScroll: true,
            onSuccess: () => {
                setShowAddModal(false);
                setSelectedObat('');
                setQty('');
                setSatuan('');
                setAvailableSatuan([]);
            },
            onError: (errors) => {
                const errorMessage = Object.values(errors)[0] as string || 'Gagal menambahkan stok';
                toast.error(errorMessage);
            },
            onFinish: () => {
                setIsSubmitting(false);
            },
        });
    }
}
