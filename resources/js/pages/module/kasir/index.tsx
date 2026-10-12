import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { RadioGroup, RadioGroupItem } from '@/components/ui/radio-group';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { Head, router } from '@inertiajs/react';
import React from 'react';
import { Printer, Search, Calendar, ChevronLeft, ChevronRight } from 'lucide-react';
import { toast, Toaster } from 'sonner';

type AnyRecord = Record<string, any>;

interface PaginatedData {
    data: AnyRecord[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number;
    to: number;
}

interface Props {
    title: string;
    kasirData: PaginatedData;
    rujukanData: Record<string, AnyRecord>;
    filters: {
        per_page: number;
        search_rm: string;
        start_date: string;
        end_date: string;
    };
}

const formatCurrency = (n: number | string) => {
    const num = typeof n === 'string' ? Number(n || 0) : Number(n || 0);
    return `Rp ${num.toLocaleString('id-ID')}`;
};

export default function KasirIndex({ title, kasirData, rujukanData = {}, filters }: Props) {
    const [previewRows, setPreviewRows] = React.useState<Array<{ nama: string; harga: number; qty: number | string; subtotal: number }>>([]);
    const [activeKey, setActiveKey] = React.useState<string | null>(null);
    const [showDetailModal, setShowDetailModal] = React.useState(false);
    const [detailTitle, setDetailTitle] = React.useState('Detail');
    const [searchRM, setSearchRM] = React.useState(filters.search_rm || '');
    const [startDate, setStartDate] = React.useState(filters.start_date || '');
    const [endDate, setEndDate] = React.useState(filters.end_date || '');
    const [perPage, setPerPage] = React.useState(filters.per_page || 10);

    const [showRujukanModal, setShowRujukanModal] = React.useState(false);
    const [jenisRujukan, setJenisRujukan] = React.useState<'rujuk' | 'rujuk_balik'>('rujuk');
    const [selectedRow, setSelectedRow] = React.useState<AnyRecord | null>(null);

    const csrfToken = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content || '';

    const openDetailModalApotek = (row: AnyRecord) => {
        const key = `apotek:${row.kode_faktur}`;
        setActiveKey(key);
        setDetailTitle(`Detail Faktur ${row.kode_faktur || ''}`);
        const rows: Array<{ nama: string; harga: number; qty: number | string; subtotal: number }> = [];

        const detailTindakan = row?.detail_tindakan || [];
        for (const item of detailTindakan) {
            let hargaList: number[] = [];
            if (typeof item.harga === 'string' && item.harga.includes(',')) {
                hargaList = item.harga.split(',').map((h: string) => parseInt(h.trim(), 10));
            } else {
                hargaList = [parseInt(String(item.harga || 0), 10)];
            }
            const totalHarga = hargaList.reduce((sum: number, v: number) => sum + (Number.isFinite(v) ? v : 0), 0);
            rows.push({
                nama: item.Jenis_tindakan || item.jenis_tindakan || '-',
                harga: totalHarga,
                qty: item.jenis_pelaksana || '-',
                subtotal: totalHarga,
            });
        }

        const detailObat = row?.detail_obat || [];
        for (const item of detailObat) {
            const harga = Number(item.harga || 0);
            const qty = Number(item.qty || 0);
            const subtotal = Number(item.total || harga * qty);
            rows.push({ nama: item.nama_obat_alkes || '-', harga, qty, subtotal });
        }

        setPreviewRows(rows);
        setShowDetailModal(true);
    };

    const openDetailModalTindakan = async (row: AnyRecord) => {
        const key = `tindakan:${row.no_rawat}`;
        setActiveKey(key);
        setDetailTitle(`Detail Tindakan ${row.no_rawat || ''}`);
        try {
            const res = await fetch('/api/kasir/previewData', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                body: JSON.stringify({ no_rawat: row.no_rawat }),
            });
            const data: AnyRecord[] = await res.json();
            const rows: Array<{ nama: string; harga: number; qty: number | string; subtotal: number }> = [];
            for (const item of data || []) {
                let hargaList: number[] = [];
                if (typeof item.harga === 'string' && item.harga.includes(',')) {
                    hargaList = item.harga.split(',').map((h: string) => parseInt(h.trim(), 10));
                } else {
                    hargaList = [parseInt(String(item.harga || 0), 10)];
                }
                const totalHarga = hargaList.reduce((sum: number, v: number) => sum + (Number.isFinite(v) ? v : 0), 0);
                rows.push({ nama: item.jenis_tindakan || '-', harga: totalHarga, qty: item.jenis_pelaksana || '-', subtotal: totalHarga });
            }
            setPreviewRows(rows);
            setShowDetailModal(true);
        } catch (e) {
            setPreviewRows([]);
        }
    };

    const computeApotekGrandTotal = (row: AnyRecord) => {
        const base = Number(row.total || 0);
        const detailTindakan = row?.detail_tindakan || [];
        let totalTindakan = 0;
        for (const t of detailTindakan) {
            const hargaList = String(t.harga || '0')
                .split(',')
                .map((h: string) => parseInt(h.trim(), 10));
            totalTindakan += hargaList.reduce((s: number, v: number) => s + (Number.isFinite(v) ? v : 0), 0);
        }
        return base + totalTindakan;
    };

    // Handle filter changes with debounce
    const handleFilterChange = React.useCallback(() => {
        router.get(
            '/kasir',
            {
                search_rm: searchRM,
                start_date: startDate,
                end_date: endDate,
                per_page: perPage,
            },
            {
                preserveState: true,
                preserveScroll: true,
            }
        );
    }, [searchRM, startDate, endDate, perPage]);

    // Debounce filter changes
    React.useEffect(() => {
        const timer = setTimeout(() => {
            handleFilterChange();
        }, 500);
        return () => clearTimeout(timer);
    }, [searchRM, startDate, endDate]);

    // Handle per page change immediately
    React.useEffect(() => {
        if (perPage !== filters.per_page) {
            handleFilterChange();
        }
    }, [perPage]);

    const handlePageChange = (page: number) => {
        router.get(
            '/kasir',
            {
                search_rm: searchRM,
                start_date: startDate,
                end_date: endDate,
                per_page: perPage,
                page: page,
            },
            {
                preserveState: true,
                preserveScroll: true,
            }
        );
    };

    const printSuratRujuk = (row: AnyRecord) => {
        try {
            const no_rawat = row?.no_rawat || row?.nomor_register || '';
            const rujukan = rujukanData[no_rawat];

            if (!rujukan) {
                toast.error('Tidak ada data rujukan untuk pasien ini');
                return;
            }

            setSelectedRow(row);
            setJenisRujukan('rujuk');
            setShowRujukanModal(true);
        } catch (error) {
            console.error('Print setup error:', error);
            toast.error('Gagal menyiapkan dokumen untuk dicetak');
        }
    };

    const handlePrintRujukan = () => {
        if (!selectedRow) return;

        try {
            const no_rawat = selectedRow?.no_rawat || selectedRow?.nomor_register || '';

            // Tentukan URL berdasarkan jenis rujukan yang dipilih
            const rujukUrl = jenisRujukan === 'rujuk'
                ? `/pelayanan/soap-dokter/rujukan/cetak/${no_rawat}`
                : `/pelayanan/soap-dokter/rujukan/cetak-balik/${no_rawat}`;

            setShowRujukanModal(false);

            const iframe = document.createElement('iframe');
            iframe.style.position = 'absolute';
            iframe.style.left = '-9999px';
            iframe.style.top = '-9999px';
            iframe.style.width = '0';
            iframe.style.height = '0';
            iframe.style.border = 'none';

            document.body.appendChild(iframe);

            iframe.onload = () => {
                try {
                    setTimeout(() => {
                        iframe.contentWindow?.focus();
                        iframe.contentWindow?.print();

                        let printCompleted = false;

                        const cleanup = () => {
                            if (!printCompleted && document.body.contains(iframe)) {
                                printCompleted = true;
                                setTimeout(() => {
                                    if (document.body.contains(iframe)) {
                                        document.body.removeChild(iframe);
                                    }
                                }, 2000); // Tunggu 2 detik setelah print
                            }
                        };

                        // Event listener untuk mendeteksi print dialog
                        iframe.contentWindow?.addEventListener('afterprint', cleanup);

                        setTimeout(() => {
                            if (!printCompleted) {
                                cleanup();
                            }
                        }, 5000); // Fallback setelah 5 detik
                    }, 1000);
                } catch (e) {
                    console.error('Print error:', e);
                    if (document.body.contains(iframe)) {
                        document.body.removeChild(iframe);
                    }
                }
            };

            iframe.onerror = () => {
                console.error('Failed to load print document');
                if (document.body.contains(iframe)) {
                    document.body.removeChild(iframe);
                }
                toast.error('Gagal memuat dokumen untuk dicetak');
            };

            iframe.src = rujukUrl;
        } catch (error) {
            console.error('Print setup error:', error);
            toast.error('Gagal menyiapkan dokumen untuk dicetak');
        }
    };

    return (
        <AppLayout
            breadcrumbs={[
                { title: 'Dashboard', href: '/dashboard' },
                { title: 'Kasir', href: '/kasir' },
            ]}
        >
            <Head title={title || 'Kasir'} />
            <div className="space-y-6 p-6">
                <Card>
                    <CardHeader>
                        <CardTitle>Pendataan Faktur Masuk Kasir</CardTitle>
                    </CardHeader>
                    <CardContent>
                        {/* Filter Section */}
                        <div className="mb-6 grid grid-cols-1 gap-4 md:grid-cols-4">
                            <div className="space-y-2">
                                <label className="text-sm font-medium flex items-center gap-2">
                                    <Search className="h-4 w-4" />
                                    Cari No RM
                                </label>
                                <Input
                                    type="text"
                                    placeholder="Masukkan No RM..."
                                    value={searchRM}
                                    onChange={(e) => setSearchRM(e.target.value)}
                                    className="w-full"
                                />
                            </div>
                            <div className="space-y-2">
                                <label className="text-sm font-medium flex items-center gap-2">
                                    <Calendar className="h-4 w-4" />
                                    Tanggal Mulai
                                </label>
                                <Input
                                    type="date"
                                    value={startDate}
                                    onChange={(e) => setStartDate(e.target.value)}
                                    className="w-full dark:[&::-webkit-calendar-picker-indicator]:invert"
                                />
                            </div>
                            <div className="space-y-2">
                                <label className="text-sm font-medium flex items-center gap-2">
                                    <Calendar className="h-4 w-4" />
                                    Tanggal Akhir
                                </label>
                                <Input
                                    type="date"
                                    value={endDate}
                                    onChange={(e) => setEndDate(e.target.value)}
                                    className="w-full dark:[&::-webkit-calendar-picker-indicator]:invert"
                                />
                            </div>
                        </div>
                        <div className="grid grid-cols-1 gap-4 md:grid-cols-12">
                            <div className="md:col-span-12">
                                <div className="overflow-auto">
                                    <Table>
                                        <TableHeader>
                                            <TableRow>
                                                <TableHead className="text-center">No</TableHead>
                                                <TableHead className="text-center">Kode Faktur</TableHead>
                                                <TableHead className="text-center">No RM</TableHead>
                                                <TableHead className="text-center">Nama</TableHead>
                                                <TableHead className="text-center">Poli</TableHead>
                                                <TableHead className="text-center">Total</TableHead>
                                                <TableHead className="text-center">Tanggal</TableHead>
                                                <TableHead className="text-center">Pilihan</TableHead>
                                            </TableRow>
                                        </TableHeader>
                                        <TableBody>
                                            {(kasirData.data || []).map((item: AnyRecord, idx: number) => {
                                                const no = (kasirData.current_page - 1) * kasirData.per_page + idx + 1;
                                                const active = activeKey === `kasir:${item.kode_faktur}`;

                                                return (
                                                    <TableRow key={`kasir-${item.kode_faktur}-${idx}`} className={active ? 'bg-muted/40' : ''}>
                                                        <TableCell className="text-center">{no}</TableCell>
                                                        <TableCell className="text-center">{item.kode_faktur}</TableCell>
                                                        <TableCell className="text-center">{item.no_rm}</TableCell>
                                                        <TableCell className="text-center">{item.nama}</TableCell>
                                                        <TableCell className="text-center">{item.poli?.nama || '-'}</TableCell>
                                                        <TableCell className="text-center">{formatCurrency(item.total || 0)}</TableCell>
                                                        <TableCell className="text-center">{item.tanggal}</TableCell>
                                                        <TableCell className="text-center">
                                                            <div className="flex flex-col gap-1">
                                                                <div className="flex gap-1 justify-center">
                                                                    <Button size="sm">
                                                                        <a
                                                                            href={`/kasir/pembayaran/${encodeURIComponent(item.kode_faktur || '')}?no_rawat=${encodeURIComponent(item.no_rawat || '')}`}
                                                                        >
                                                                            Bayar
                                                                        </a>
                                                                    </Button>
                                                                </div>
                                                                {/* Button Print Surat Rujuk jika ada data rujukan */}
                                                                {(() => {
                                                                    const no_rawat = item?.no_rawat || '';
                                                                    const hasRujukan = rujukanData[no_rawat];
                                                                    return hasRujukan ? (
                                                                        <div className="flex justify-center items-center w-full">
                                                                            <Button
                                                                                size="sm"
                                                                                variant="outline"
                                                                                className="text-green-600 hover:bg-green-50"
                                                                                onClick={() => printSuratRujuk(item)}
                                                                            >
                                                                                <Printer className="mr-1 h-3 w-3" />
                                                                                Print Rujuk
                                                                            </Button>
                                                                        </div>
                                                                    ) : null;
                                                                })()}
                                                            </div>
                                                        </TableCell>
                                                    </TableRow>
                                                );
                                            })}
                                        </TableBody>
                                    </Table>
                                </div>

                                {/* Pagination Controls */}
                                <div className="mt-4 flex items-center justify-between">
                                    <div className="text-sm text-muted-foreground">
                                        Menampilkan {kasirData.from || 0} - {kasirData.to || 0} dari {kasirData.total} data
                                    </div>
                                    <div className="flex items-end gap-2">
                                        <div className="">
                                            <label className="text-sm font-medium">Data per halaman</label>
                                            <Select value={String(perPage)} onValueChange={(value) => setPerPage(Number(value))}>
                                                <SelectTrigger>
                                                    <SelectValue placeholder="Pilih jumlah" />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    <SelectItem value="5">5</SelectItem>
                                                    <SelectItem value="10">10</SelectItem>
                                                    <SelectItem value="25">25</SelectItem>
                                                    <SelectItem value="50">50</SelectItem>
                                                    <SelectItem value="100">100</SelectItem>
                                                </SelectContent>
                                            </Select>
                                        </div>
                                        <div className="flex gap-2">
                                            {kasirData.last_page > 1 && (
                                                <div className="flex items-center gap-1">
                                                    <Button
                                                        variant="outline"
                                                        size="sm"
                                                        onClick={() => handlePageChange(kasirData.current_page - 1)}
                                                        disabled={kasirData.current_page === 1}
                                                    >
                                                        <ChevronLeft className="h-4 w-4" />
                                                    </Button>
                                                    <span className="text-sm px-2">
                                                        {kasirData.current_page} / {kasirData.last_page}
                                                    </span>
                                                    <Button
                                                        variant="outline"
                                                        size="sm"
                                                        onClick={() => handlePageChange(kasirData.current_page + 1)}
                                                        disabled={kasirData.current_page === kasirData.last_page}
                                                    >
                                                        <ChevronRight className="h-4 w-4" />
                                                    </Button>
                                                </div>
                                            )}
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {/* Right preview removed in favor of modal */}
                        </div>
                    </CardContent>
                </Card>
                <Dialog open={showDetailModal} onOpenChange={setShowDetailModal}>
                    <DialogContent className="max-w-3xl sm:max-w-5xl">
                        <DialogHeader>
                            <DialogTitle>{detailTitle}</DialogTitle>
                        </DialogHeader>
                        <div className="max-h-[70vh] overflow-auto">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Nama</TableHead>
                                        <TableHead>Harga</TableHead>
                                        <TableHead>Qty</TableHead>
                                        <TableHead>SubTot</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {previewRows.length ? (
                                        previewRows.map((r, idx) => (
                                            <TableRow key={idx}>
                                                <TableCell>{r.nama}</TableCell>
                                                <TableCell>{formatCurrency(r.harga)}</TableCell>
                                                <TableCell>{r.qty}</TableCell>
                                                <TableCell>{formatCurrency(r.subtotal)}</TableCell>
                                            </TableRow>
                                        ))
                                    ) : (
                                        <TableRow>
                                            <TableCell colSpan={4} className="text-center text-muted-foreground">
                                                Belum ada data
                                            </TableCell>
                                        </TableRow>
                                    )}
                                </TableBody>
                            </Table>
                        </div>
                    </DialogContent>
                </Dialog>

                {/* Modal Pilihan Jenis Rujukan */}
                <Dialog open={showRujukanModal} onOpenChange={setShowRujukanModal}>
                    <DialogContent className="sm:max-w-md">
                        <DialogHeader>
                            <DialogTitle>Pilih Jenis Surat Rujukan</DialogTitle>
                        </DialogHeader>
                        <div className="space-y-4 py-4">
                            <RadioGroup value={jenisRujukan} onValueChange={(value) => setJenisRujukan(value as 'rujuk' | 'rujuk_balik')}>
                                <div className="flex items-center space-x-2">
                                    <RadioGroupItem value="rujuk" id="rujuk" />
                                    <Label htmlFor="rujuk" className="cursor-pointer">
                                        Surat Rujuk
                                    </Label>
                                </div>
                                <div className="flex items-center space-x-2">
                                    <RadioGroupItem value="rujuk_balik" id="rujuk_balik" />
                                    <Label htmlFor="rujuk_balik" className="cursor-pointer">
                                        Surat Rujuk + Rujuk Balik
                                    </Label>
                                </div>
                            </RadioGroup>
                        </div>
                        <div className="flex justify-end gap-2">
                            <Button variant="outline" onClick={() => setShowRujukanModal(false)}>
                                Batal
                            </Button>
                            <Button onClick={handlePrintRujukan} className="bg-green-600 hover:bg-green-700">
                                <Printer className="mr-2 h-4 w-4" />
                                Print
                            </Button>
                        </div>
                    </DialogContent>
                </Dialog>
            </div>
            <Toaster position="top-right" />
        </AppLayout>
    );
}
