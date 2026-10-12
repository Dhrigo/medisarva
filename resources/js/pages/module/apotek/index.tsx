import { Button } from '@/components/ui/button';
import { SafeButton } from '@/components/SafeButton';
import { Calendar } from '@/components/ui/calendar';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Command, CommandEmpty, CommandGroup, CommandInput, CommandItem, CommandList } from '@/components/ui/command';
import { Dialog, DialogContent, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Separator } from '@/components/ui/separator';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import AppLayout from '@/layouts/app-layout';
import { Head, router } from '@inertiajs/react';
import { CalendarIcon, Check, ChevronLeft, ChevronRight, ChevronsUpDown, Edit, FileText, Plus, RefreshCw, Search, XCircle } from 'lucide-react';
import React from 'react';
import { toast } from 'sonner';
import { cn } from '@/lib/utils';
import { ResepObatDisplay } from '@/components/resep-obat-display';

type AnyRecord = Record<string, any>;

interface Props {
    title: string;
    dokter: AnyRecord[];
    poli: AnyRecord[];
    penjamin: AnyRecord[];
    embalase: number | null;
    stok: AnyRecord[];
    obat: AnyRecord[];
    satuan: AnyRecord[];
    stok_terbuka: AnyRecord[];
}

const formatCurrency = (n: number) => `Rp ${Number(n || 0).toLocaleString('id-ID')}`;
const formatGender = (v: any) => {
    const val = String(v ?? '').trim();
    if (val === '1') return 'Laki-laki';
    if (val === '2') return 'Perempuan';
    return val || '-';
};

export default function ApotekIndex({ title, dokter, poli, penjamin, embalase, stok, obat, satuan, stok_terbuka }: Props) {
    const [step, setStep] = React.useState<1 | 2>(1);
    const [showCariPasien, setShowCariPasien] = React.useState(false);
    const [showSuccessDialog, setShowSuccessDialog] = React.useState(false);
    const [showResepModal, setShowResepModal] = React.useState(false);

    // Server-side paginated patient search state
    const [patients, setPatients] = React.useState<AnyRecord[]>([]);
    const [patientPage, setPatientPage] = React.useState(1);
    const [patientTotalPages, setPatientTotalPages] = React.useState(1);
    const [patientTotal, setPatientTotal] = React.useState(0);
    const [isLoadingPatients, setIsLoadingPatients] = React.useState(false);
    const [loading, setLoading] = React.useState(false);
    const [searchPatient, setSearchPatient] = React.useState('');
    const [currentPage, setCurrentPage] = React.useState(1);
    const itemsPerPage = 10;
    const [dateFrom, setDateFrom] = React.useState<Date | undefined>(undefined);
    const [dateTo, setDateTo] = React.useState<Date | undefined>(undefined);
    const searchDebounceRef = React.useRef<ReturnType<typeof setTimeout> | null>(null);

    const fetchPatients = React.useCallback((page: number, search: string, from?: Date, to?: Date) => {
        setIsLoadingPatients(true);
        const params = new URLSearchParams({ page: String(page) });
        if (search.trim()) params.set('search', search.trim());
        if (from) params.set('date_from', from.toISOString().split('T')[0]);
        if (to) params.set('date_to', to.toISOString().split('T')[0]);
        fetch(`/apotek/pasien?${params}`)
            .then((r) => r.json())
            .then((json) => {
                setPatients(json.data ?? []);
                setPatientPage(json.current_page ?? 1);
                setPatientTotalPages(json.last_page ?? 1);
                setPatientTotal(json.total ?? 0);
            })
            .catch(() => setPatients([]))
            .finally(() => setIsLoadingPatients(false));
    }, []);

    React.useEffect(() => {
        if (showCariPasien) {
            fetchPatients(1, '', undefined, undefined);
        }
    }, [showCariPasien, fetchPatients]);


    // Step 1 form state
    const [noRawat, setNoRawat] = React.useState('');
    const [noRm, setNoRm] = React.useState('');
    const [nama, setNama] = React.useState('');
    const [alamat, setAlamat] = React.useState('');
    const [resep, setResep] = React.useState<'RESEP' | 'BELI BEBAS' | ''>('');
    const [fakturApotek, setFakturApotek] = React.useState('');
    const [dokterValue, setDokterValue] = React.useState('');
    const [poliValue, setPoliValue] = React.useState('');
    const [penjaminValue, setPenjaminValue] = React.useState('');

    // Step 2 state
    const [barangTambahan, setBarangTambahan] = React.useState('');
    const [barangTambahanNama, setBarangTambahanNama] = React.useState('');
    const [qtyTambahan, setQtyTambahan] = React.useState<number | ''>('');
    const [hargaTambahan, setHargaTambahan] = React.useState<number | ''>('');
    const [items, setItems] = React.useState<Array<{ nama: string; kode: string; harga: number; qty: number; total: number }>>([]);
    const [resepData, setResepData] = React.useState<
        Array<{ nama_obat: string; jumlah: number; satuan_gudang: string; instruksi: string; signa: string; penggunaan: string; penanda?: string; racikan_id?: string | null; nama_racikan?: string }>
    >([]);
    const [selectedResepItems, setSelectedResepItems] = React.useState<number[]>([]); // Keep as placeholder/state to avoid breakages in other callbacks
    const [selectedRowIndex, setSelectedRowIndex] = React.useState<number | null>(null);
    const [checkedStatements, setCheckedStatements] = React.useState<string[]>([]);
    const [openObatCombobox, setOpenObatCombobox] = React.useState(false);
    const [searchObat, setSearchObat] = React.useState('');
    const parseQuantity = (value: any): number => {
        if (value == null) return 0;
        if (typeof value === 'number') return isFinite(value) ? value : 0;
        const str = String(value).trim();
        // Replace comma decimal separators and extract first number
        const normalized = str.replace(/,/g, '.');
        const match = normalized.match(/\d+(?:\.\d+)?/);
        if (!match) return 0;
        const num = Number(match[0]);
        return isNaN(num) ? 0 : num;
    };

    const getJumlahFromResep = (r: AnyRecord): number => {
        const raw = r?.jumlah ?? r?.jumlah_diberikan ?? r?.qty ?? r?.jumlah_obat ?? r?.jumlahResep ?? r?.jml ?? r?.quantity;
        const parsed = parseQuantity(raw);
        return parsed > 0 ? parsed : 1;
    };

    const breadcrumbs = [
        { title: 'Dashboard', href: '/dashboard' },
        { title: 'Apotek', href: '/apotek' },
    ];


    const handlePilihPasien = async (row: AnyRecord) => {
        setNoRawat(row?.no_rawat || '');
        setNoRm(row?.nomor_rm || '');
        setNama(row?.nama || '');
        setAlamat(row?.pasien?.alamat || '');
        setDokterValue(String(row?.pendaftaran?.dokter?.id || row?.pendaftaran?.dokter_id || ''));
        setPoliValue(row?.pendaftaran?.poli?.nama || '');
        const pj = row?.penjamin || '';
        setPenjaminValue(pj);
        setResep('RESEP');
        generateFaktur();

        try {
            const resepArray = Array.isArray(row?.resep_items) ? row.resep_items : row?.resep ? [row.resep] : [];

            const cleaned = (resepArray || [])
                .filter((r: AnyRecord) => r && r.nama_obat)
                .map((r: AnyRecord) => {
                    const jumlah = getJumlahFromResep(r);
                    const satuan = r?.satuan_gudang || r?.satuan || '';
                    const mapped = {
                        nama_obat: r?.nama_obat || '',
                        jumlah,
                        satuan_gudang: satuan,
                        instruksi: r?.instruksi || '',
                        signa: r?.signa || '',
                        penggunaan: r?.penggunaan || '',
                        penanda: r?.penanda || '',
                        racikan_id: r?.racikan_id || null,
                        nama_racikan: r?.nama_racikan || '',
                    };
                    return mapped;
                });



            // Auto-load resep data to items (no need to manually transfer)
            const itemsFromResep = cleaned.map((r: AnyRecord) => ({
                nama: r.nama_obat,
                kode: r.nama_obat, // Use nama as kode for resep items
                harga: 0, // Will be calculated from backend
                qty: r.jumlah,
                total: 0,
            }));

            setResepData(cleaned);

            // Process items with price and code lookup (Auto-Transfer Logic)
            const processedItems = await Promise.all(cleaned.map(async (resep: AnyRecord) => {
                let kode = '';
                let harga = 0;
                const normalizedPenjamin = String(row?.penjamin || '').trim().toUpperCase(); // Use raw row penjamin

                // 1. Try to get code from API
                try {
                    const res = await fetch('/api/apotek/kodeObat', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                        body: JSON.stringify({ nama: resep.nama_obat, penjamin: normalizedPenjamin }),
                    });
                    const data = await res.json();
                    if (data?.kode) kode = data.kode;
                    if (data?.harga) harga = Number(data.harga);
                } catch (e) {
                    console.error('Error fetching kodeObat:', e);
                }

                // 2. Fallback: Search in local obat/stok arrays if code missing
                if (!kode) {
                    const namaLower = String(resep.nama_obat || '').trim().toLowerCase();
                    const found = (obat || []).find((s: AnyRecord) => {
                        const nm = String(s?.nama || s?.nama_obat_alkes || s?.nama_barang || '').trim().toLowerCase();
                        return nm === namaLower;
                    }) || (stok || []).find((s: AnyRecord) => {
                        const nm = String(s?.nama_obat_alkes || s?.nama_barang || s?.nama || '').trim().toLowerCase();
                        return nm === namaLower;
                    });

                    if (found) {
                        kode = String(found?.kode || found?.kode_obat_alkes || found?.kode_barang || '');
                    }
                }

                // 3. Fallback: Fetch price if still 0
                if (kode && harga <= 0) {
                    try {
                        const hargaRes = await fetch('/api/apotek/hargaBebas', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                            body: JSON.stringify({ kode, penjamin: normalizedPenjamin }),
                        });
                        const hargaJson = await hargaRes.json();
                        if (hargaJson?.harga != null) {
                            harga = Number(hargaJson.harga);
                        }
                    } catch (err) {
                        console.warn('[Apotek] hargaBebas fetch failed', err);
                    }
                }

                const qty = resep.jumlah || 0;
                // Note: getJumlahFromResep logic assumes generic quantity field, here we use resep.jumlah directly from cleaned data

                return {
                    nama: resep.nama_obat,
                    kode: kode || resep.nama_obat, // Fallback to name if no code
                    harga: harga,
                    qty: qty,
                    total: qty * harga,
                };
            }));

            setItems(processedItems);
        } catch (err) {
            console.error('Error auto-loading resep:', err);
            setResepData([]);
            setItems([]);
        }

        // Reset selected resep items
        setSelectedResepItems([]);

        setShowCariPasien(false);
        setSearchPatient('');
        setCurrentPage(1);

        // Set active patient for viewer
        try {
            fetch('/apotek/set-active-patient', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({ no_rawat: row?.no_rawat })
            });
        } catch (e) {
            console.error('Failed to set active patient', e);
        }
    };

    const csrfToken = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content || '';

    const generateFaktur = async () => {
        try {
            const res = await fetch('/api/apotek/kodeFaktur', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                body: JSON.stringify({}),
            });
            const data = await res.json();
            if (data?.kode) setFakturApotek(data.kode);
        } catch { }
    };

    const handleAuto = async () => {
        setNama('Beli Bebas / APS');
        setResep('BELI BEBAS');
        setPoliValue('APS');
        setPenjaminValue('UMUM');
        try {
            const [noRmRes, fakturRes] = await Promise.all([fetch('/api/apotek/BeliBebas'), fetch('/api/apotek/KodeFakturBeliBebas')]);
            const noRmJson = await noRmRes.json();
            const fakturJson = await fakturRes.json();
            if (noRmJson?.no_rm) setNoRm(noRmJson.no_rm);
            if (fakturJson?.kode_faktur) setFakturApotek(fakturJson.kode_faktur);
        } catch { }
    };

    const onChangeBarangTambahan = async (value: string) => {
        setBarangTambahan(value);
        // Look in obat array (master list) first, then fallback to stok
        const found = (obat || []).find((s: AnyRecord) => String(s.kode || s.kode_obat_alkes || s.kode_barang || s.id) === value)
            || (stok || []).find((s: AnyRecord) => String(s.kode_obat_alkes || s.kode_barang || s.kode || s.id) === value);
        setBarangTambahanNama(found?.nama || found?.nama_obat_alkes || found?.nama_barang || '');
        const kode = found?.kode || found?.kode_obat_alkes || found?.kode_barang;
        if (!kode || !penjaminValue) return;
        try {
            const res = await fetch('/api/apotek/hargaBebas', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                body: JSON.stringify({ kode, penjamin: penjaminValue }),
            });
            const data = await res.json();
            if (data?.harga != null) setHargaTambahan(Number(data.harga));
        } catch { }
    };

    const handleTambahItem = async () => {
        const kode = barangTambahan;
        const nama = barangTambahanNama;
        const qty = Number(qtyTambahan || 0);
        const harga = Number(hargaTambahan || 0);
        if (!kode || !nama || qty <= 0 || harga <= 0) return;

        let finalKode = kode;
        if (!finalKode && nama) {
            try {
                const res = await fetch('/api/apotek/kodeObat', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                    body: JSON.stringify({ nama, penjamin: penjaminValue }),
                });
                const data = await res.json();
                if (data?.kode) finalKode = data.kode;
                if (data?.harga && !hargaTambahan) setHargaTambahan(Number(data.harga));
            } catch { }
        }

        // Validate stock availability
        const stokItem = (stok || []).find((s: AnyRecord) =>
            (s.kode_obat_alkes || s.kode_barang || s.kode) === finalKode
        );

        if (stokItem) {
            const stockTotal = Number(stokItem.stock_total ?? stokItem.qty ?? 0);
            const stokMinimal = Number(stokItem.stok_minimal ?? 0);
            const stokTersedia = Number(stokItem.stok_tersedia ?? (stockTotal - stokMinimal));

            // Calculate total qty including existing items
            const existingQty = items.reduce((sum, item) => {
                if (item.kode === finalKode) {
                    return sum + Number(item.qty || 0);
                }
                return sum;
            }, 0);

            const totalQtyNeeded = existingQty + qty;

            if (stokTersedia < totalQtyNeeded) {
                if (stockTotal === stokMinimal) {
                    toast.error(`Stok tidak mencukupi untuk ${nama}. Stok saat ini sama dengan stok minimal (${stokMinimal})`);
                } else {
                    toast.error(`Stok tidak mencukupi untuk ${nama}. Dibutuhkan: ${totalQtyNeeded}, Tersedia: ${stokTersedia}`);
                }
                return;
            }
        }

        setItems((prev) => {
            const existingItemIndex = prev.findIndex((item) => item.kode === finalKode);
            if (existingItemIndex !== -1) {
                // If item exists, add quantities and recalculate total
                const existingItem = prev[existingItemIndex];
                const newQty = existingItem.qty + qty;
                const newTotal = newQty * harga;
                const updatedItems = [...prev];
                updatedItems[existingItemIndex] = {
                    ...existingItem,
                    qty: newQty,
                    total: newTotal,
                };
                return updatedItems;
            } else {
                // If item doesn't exist, add new item
                const totalItem = qty * harga;
                return [...prev, { nama, kode: finalKode, harga, qty, total: totalItem }];
            }
        });

        setBarangTambahan('');
        setBarangTambahanNama('');
        setQtyTambahan('');
    };

    const handleHapusItem = () => {
        if (selectedRowIndex == null) return;
        setItems((prev) => prev.filter((_, idx) => idx !== selectedRowIndex));
        setSelectedRowIndex(null);
    };

    const handleResepItemSelect = (index: number, checked: boolean) => {
        if (checked) {
            setSelectedResepItems((prev) => Array.from(new Set([...prev, index])));
        } else {
            setSelectedResepItems((prev) => prev.filter((i) => i !== index));
        }
    };


    const handleCheckboxChange = (stmtId: string, checked: boolean) => {
        if (checked) {
            setCheckedStatements(prev => [...prev, stmtId]);
        } else {
            setCheckedStatements(prev => prev.filter(id => id !== stmtId));
        }
    };

    const handleToggleAllCheckboxes = () => {
        const allStatements = ['stmt1', 'stmt2', 'stmt3', 'stmt4', 'stmt5', 'stmt6', 'stmt7', 'stmt8'];

        if (checkedStatements.length === allStatements.length) {
            // If all are checked, uncheck all
            setCheckedStatements([]);
        } else {
            // Check all
            setCheckedStatements(allStatements);
        }
    };

    const handleDownloadPdfWithSignature = async () => {
        if (!noRawat) {
            toast.error('No rawat tidak tersedia');
            return;
        }

        // Removed localStorage check as per new workflow (signature saved in DB)
        // Backend will check Status_Monitor_Apotek if signature is missing in request

        /*
        // Optional: Check if statements are checked locally or just send what is known
        if (checkedStatements.length === 0) {
            toast.error('Silakan centang minimal 1 pernyataan'); // This validation might also need to be relaxed if statements are in DB
            // return; // Let user proceed, maybe they want to print what's in DB
        }
        */

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

            const response = await fetch('/api/apotek/generate-pdf-with-signature', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken || '',
                },
                body: JSON.stringify({
                    no_rawat: noRawat,
                    checked_statements: checkedStatements,
                    // signature_base64: signatureBase64, // No longer sending local signature
                }),
            });

            if (!response.ok) {
                const errorData = await response.json();
                throw new Error(errorData.error || 'PDF generation failed');
            }

            const blob = await response.blob();
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;

            const date = new Date();
            const yyyy = date.getFullYear();
            const mm = String(date.getMonth() + 1).padStart(2, '0');
            const dd = String(date.getDate()).padStart(2, '0');
            const dateStr = `${yyyy}${mm}${dd}`;
            const safeNama = nama.replace(/[\\/:*?"<>|]/g, '');

            a.download = `Copy Resep - ${dateStr} - ${safeNama}.pdf`;
            a.click();
            window.URL.revokeObjectURL(url);

            toast.success('PDF berhasil diunduh');
        } catch (error) {
            console.error('Error downloading PDF:', error);
            toast.error(error instanceof Error ? error.message : 'Gagal mengunduh PDF');
        }
    };

    const handleSelesai = () => {
        if (!penjaminValue || !fakturApotek || items.length === 0 || !nama || !noRm || !resep) {
            toast.error('Mohon lengkapi semua data yang diperlukan');
            return;
        }

        const selectedDoctor = (dokter || []).find((d: AnyRecord) => String(d.id) === String(dokterValue));

        // Calculate totals dynamically from items
        const subtotal = items.reduce((sum, it) => sum + (it.total || 0), 0);
        // Embalase logic removed/simplified as requested by workflow simplification
        const embalaseTotal = 0;
        const total = subtotal + embalaseTotal;

        const payload = {
            no_rawat: noRawat,
            no_rm: noRm,
            nama,
            alamat,
            resep,
            faktur_apotek: fakturApotek,
            dokter: selectedDoctor?.namauser?.name || selectedDoctor?.nama || '',
            poli: poliValue,
            penjamin: penjaminValue,
            nilai_embis_input: "0",
            sub_total_hidden: String(subtotal),
            embalase_total_hidden: String(embalaseTotal),
            total_hidden: String(total),
            note_apotek: '',
            tabel_apotek_harga_hidden: JSON.stringify(items),
        };

        router.post('/apotek/add', payload, {
            onStart: () => setLoading(true),
            onFinish: () => setLoading(false),
            onSuccess: () => {
                setShowSuccessDialog(true);
                setStep(1);
                // Reset all form fields
                setNoRawat('');
                setNoRm('');
                setNama('');
                setAlamat('');
                setResep('');
                setFakturApotek('');
                setDokterValue('');
                setPoliValue('');
                setPenjaminValue('');
                setItems([]);
                setHargaTambahan('');
                setQtyTambahan('');
                setBarangTambahan('');
                setBarangTambahanNama('');
                setSelectedRowIndex(null);
            },
            onError: (errors) => {
                console.error('Error saat menyimpan data apotek:', errors);
                toast.error(errors?.message || 'Terjadi kesalahan saat menyimpan data apotek');
            },
        });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={title || 'Apotek'} />
            <div className="space-y-6 p-6">
                {/* Step 1: Data Pasien */}
                {step === 1 && (
                    <Card>
                        <CardHeader>
                            <div className="flex items-center justify-between">
                                <CardTitle>Data Pasien</CardTitle>
                                <div className="flex gap-2">
                                    <Button onClick={() => setShowCariPasien(true)}>Cari Pasien</Button>
                                    <Button
                                        onClick={() => window.open(`/apotek/copy-resep-viewer`, '_blank')}
                                        variant="secondary"
                                    >
                                        <FileText className="mr-2 h-4 w-4" />
                                        Copy Resep Viewer
                                    </Button>
                                </div>
                            </div>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            <div className="grid grid-cols-12 items-center gap-3">
                                <Label className="col-span-12 md:col-span-2">No. Rawat</Label>
                                <div className="col-span-12 md:col-span-10">
                                    <Input value={noRawat} onChange={(e) => setNoRawat(e.target.value)} disabled={resep === 'BELI BEBAS'} />
                                </div>
                            </div>

                            <div className="grid grid-cols-12 items-center gap-3">
                                <Label className="col-span-12 md:col-span-2">No. RM</Label>
                                <div className="col-span-6 md:col-span-4">
                                    <Input value={noRm} onChange={(e) => setNoRm(e.target.value)} />
                                </div>
                                <div className="col-span-6 flex items-center gap-2 md:col-span-6">
                                    <Button variant="secondary" onClick={handleAuto}>
                                        Auto
                                    </Button>
                                    <span className="text-sm text-muted-foreground">Opsi Auto untuk penjualan obat langsung</span>
                                </div>
                            </div>

                            <div className="grid grid-cols-12 items-center gap-3">
                                <Label className="col-span-12 md:col-span-2">Nama</Label>
                                <div className="col-span-12 md:col-span-10">
                                    <Input value={nama} onChange={(e) => setNama(e.target.value)} />
                                </div>
                            </div>

                            <div className="grid grid-cols-12 items-center gap-3">
                                <Label className="col-span-12 md:col-span-2">Alamat</Label>
                                <div className="col-span-12 md:col-span-10">
                                    <Input value={alamat} onChange={(e) => setAlamat(e.target.value)} disabled={resep === 'BELI BEBAS'} />
                                </div>
                            </div>

                            <div className="grid grid-cols-12 items-center gap-3">
                                <Label className="col-span-12 md:col-span-2">Resep</Label>
                                <div className="col-span-6 md:col-span-2">
                                    <Select
                                        value={resep}
                                        onValueChange={(v: any) => {
                                            setResep(v);
                                            if (v === 'RESEP') {
                                                generateFaktur();
                                            } else {
                                                setFakturApotek('');
                                            }
                                        }}
                                    >
                                        <SelectTrigger>
                                            <SelectValue placeholder="Pilih" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="RESEP">RESEP</SelectItem>
                                            <SelectItem value="BELI BEBAS">BELI BEBAS</SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>
                                <div className="col-span-6 md:col-span-2">
                                    <Input placeholder="Faktur" value={fakturApotek} readOnly />
                                </div>
                                <Label className="col-span-12 md:col-span-1">Dokter</Label>
                                <div className="col-span-12 md:col-span-5">
                                    <Select value={dokterValue} onValueChange={setDokterValue} disabled={resep === 'BELI BEBAS'}>
                                        <SelectTrigger>
                                            <SelectValue placeholder="Pilih Dokter" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {(dokter || []).map((d: AnyRecord) => (
                                                <SelectItem key={d.id} value={String(d.id)}>
                                                    {d.namauser?.name || d.nama || `Dokter ${d.id}`}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>
                            </div>

                            <div className="grid grid-cols-12 items-center gap-3">
                                <Label className="col-span-12 md:col-span-2">Rawat</Label>
                                <div className="col-span-6 md:col-span-2">
                                    <Button variant="secondary" className="w-full">
                                        RAWAT JALAN
                                    </Button>
                                </div>
                                <div className="col-span-6 md:col-span-2">
                                    <Select value={poliValue} onValueChange={setPoliValue}>
                                        <SelectTrigger>
                                            <SelectValue placeholder="Pilih Poli" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="APS">APS</SelectItem>
                                            {(poli || []).map((p: AnyRecord) => (
                                                <SelectItem key={p.id} value={String(p.nama || p.id)}>
                                                    {p.nama || p.kode || `Poli ${p.id}`}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>
                                <Label className="col-span-12 md:col-span-1">Penjamin</Label>
                                <div className="col-span-12 md:col-span-5">
                                    <Select value={penjaminValue} onValueChange={setPenjaminValue}>
                                        <SelectTrigger>
                                            <SelectValue placeholder="Pilih" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {(penjamin || []).map((pj: AnyRecord) => (
                                                <SelectItem key={pj.id} value={String(pj.nama || pj.id)}>
                                                    {pj.nama || pj.kode || `Penjamin ${pj.id}`}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>
                            </div>

                            <div className="flex justify-end">
                                <Button onClick={() => setStep(2)}>Lanjut</Button>
                            </div>
                        </CardContent>
                    </Card>
                )}

                {/* Step 2: Transaksi Obat */}
                {step === 2 && (
                    <Card>
                        <CardHeader>
                            <CardTitle>Transaksi Obat</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            {/* Row 1: Form Resep + Checkbox */}
                            <div className="grid grid-cols-1 gap-6 md:grid-cols-12">
                                {/* Form Resep - 8 cols */}
                                <div className="md:col-span-8">
                                    <div className="min-h-[300px] border-2 p-3">
                                        <div className="max-h-72 overflow-auto">
                                            <h4 className="text-lg">Form Resep</h4>
                                            <Table>
                                                <TableHeader>
                                                    <TableRow>
                                                        <TableHead>No</TableHead>
                                                        <TableHead>Nama Item</TableHead>
                                                        <TableHead>Kode Item</TableHead>
                                                        <TableHead>Harga</TableHead>
                                                        <TableHead>Kuantitas</TableHead>
                                                        <TableHead>Total</TableHead>
                                                    </TableRow>
                                                </TableHeader>
                                                <TableBody>
                                                    {items.length ? (
                                                        items.map((it, idx) => (
                                                            <TableRow
                                                                key={idx}
                                                                onClick={() => setSelectedRowIndex(idx)}
                                                                className={selectedRowIndex === idx ? 'bg-blue-200' : ''}
                                                            >
                                                                <TableCell>{idx + 1}</TableCell>
                                                                <TableCell>{it.nama}</TableCell>
                                                                <TableCell>{it.kode}</TableCell>
                                                                <TableCell>{formatCurrency(it.harga)}</TableCell>
                                                                <TableCell>{it.qty}</TableCell>
                                                                <TableCell>{formatCurrency(it.total)}</TableCell>
                                                            </TableRow>
                                                        ))
                                                    ) : (
                                                        <TableRow>
                                                            <TableCell colSpan={6} className="text-center text-muted-foreground">
                                                                Belum ada data
                                                            </TableCell>
                                                        </TableRow>
                                                    )}
                                                </TableBody>
                                            </Table>
                                        </div>
                                    </div>
                                </div>

                                {/* Checkbox - 4 cols */}
                                <div className="md:col-span-4">
                                    <div className="flex min-h-[300px] flex-col rounded-md border bg-muted/10 p-4">
                                        <div className="mb-3 flex items-center justify-between">
                                            <h4 className="font-semibold">Saya telah memahami informasi yang diberikan, antara lain:</h4>
                                            <Button
                                                variant="ghost"
                                                size="sm"
                                                onClick={handleToggleAllCheckboxes}
                                                className="h-8 text-xs"
                                            >
                                                {checkedStatements.length === 8 ? 'Hapus Semua' : 'Centang Semua'}
                                            </Button>
                                        </div>
                                        <div className="grid grid-cols-2 gap-2">
                                            <div className="flex items-center gap-2">
                                                <Checkbox
                                                    id="stmt1"
                                                    checked={checkedStatements.includes('stmt1')}
                                                    onCheckedChange={(checked) => handleCheckboxChange('stmt1', checked as boolean)}
                                                />
                                                <label htmlFor="stmt1" className="text-sm cursor-pointer">Nama dan dosis obat</label>
                                            </div>
                                            <div className="flex items-center gap-2">
                                                <Checkbox
                                                    id="stmt2"
                                                    checked={checkedStatements.includes('stmt2')}
                                                    onCheckedChange={(checked) => handleCheckboxChange('stmt2', checked as boolean)}
                                                />
                                                <label htmlFor="stmt2" className="text-sm cursor-pointer">Indikasi dan cara kerja obat</label>
                                            </div>
                                            <div className="flex items-center gap-2">
                                                <Checkbox
                                                    id="stmt3"
                                                    checked={checkedStatements.includes('stmt3')}
                                                    onCheckedChange={(checked) => handleCheckboxChange('stmt3', checked as boolean)}
                                                />
                                                <label htmlFor="stmt3" className="text-sm cursor-pointer">Jumlah obat yang diterima</label>
                                            </div>
                                            <div className="flex items-center gap-2">
                                                <Checkbox
                                                    id="stmt4"
                                                    checked={checkedStatements.includes('stmt4')}
                                                    onCheckedChange={(checked) => handleCheckboxChange('stmt4', checked as boolean)}
                                                />
                                                <label htmlFor="stmt4" className="text-sm cursor-pointer">Jumlah dan isi racikan sesuai</label>
                                            </div>
                                            <div className="flex items-center gap-2">
                                                <Checkbox
                                                    id="stmt5"
                                                    checked={checkedStatements.includes('stmt5')}
                                                    onCheckedChange={(checked) => handleCheckboxChange('stmt5', checked as boolean)}
                                                />
                                                <label htmlFor="stmt5" className="text-sm cursor-pointer">Efek samping obat</label>
                                            </div>
                                            <div className="flex items-center gap-2">
                                                <Checkbox
                                                    id="stmt6"
                                                    checked={checkedStatements.includes('stmt6')}
                                                    onCheckedChange={(checked) => handleCheckboxChange('stmt6', checked as boolean)}
                                                />
                                                <label htmlFor="stmt6" className="text-sm cursor-pointer">Penyimpanan obat</label>
                                            </div>
                                            <div className="flex items-center gap-2">
                                                <Checkbox
                                                    id="stmt7"
                                                    checked={checkedStatements.includes('stmt7')}
                                                    onCheckedChange={(checked) => handleCheckboxChange('stmt7', checked as boolean)}
                                                />
                                                <label htmlFor="stmt7" className="text-sm cursor-pointer">Expiry Date Obat</label>
                                            </div>
                                            <div className="flex items-center gap-2">
                                                <Checkbox
                                                    id="stmt8"
                                                    checked={checkedStatements.includes('stmt8')}
                                                    onCheckedChange={(checked) => handleCheckboxChange('stmt8', checked as boolean)}
                                                />
                                                <label htmlFor="stmt8" className="text-sm cursor-pointer">Copy resep</label>
                                            </div>
                                        </div>


                                        {/* Download PDF Button */}
                                        <div className="mt-4">
                                            <Button
                                                onClick={handleDownloadPdfWithSignature}
                                                className="w-full"
                                                variant="default"
                                            >
                                                Download PDF dengan Tanda Tangan
                                            </Button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {/* Row 2: Tambah Barang + Subtotal */}
                            <div className="grid grid-cols-1 gap-6 md:grid-cols-12">
                                {/* Tambah Barang - 8 cols */}
                                <div className="md:col-span-8">
                                    <div className="space-y-3 rounded-md border bg-muted/10 p-3">
                                        <div className="grid grid-cols-12 items-center gap-3">
                                            <div className="col-span-12 md:col-span-1">
                                                <Button variant="secondary" size="sm">
                                                    R:/
                                                </Button>
                                            </div>
                                            <Label className="col-span-12 md:col-span-2">Barang :</Label>
                                            <div className="col-span-12 md:col-span-9">
                                                <Popover open={openObatCombobox} onOpenChange={setOpenObatCombobox}>
                                                    <PopoverTrigger asChild>
                                                        <Button
                                                            variant="outline"
                                                            role="combobox"
                                                            aria-expanded={openObatCombobox}
                                                            className="w-full justify-between"
                                                        >
                                                            {barangTambahan
                                                                ? barangTambahanNama || 'Pilih Obat / Alkes'
                                                                : 'Pilih Obat / Alkes'}
                                                            <ChevronsUpDown className="ml-2 h-4 w-4 shrink-0 opacity-50" />
                                                        </Button>
                                                    </PopoverTrigger>
                                                    <PopoverContent className="w-[400px] p-0">
                                                        <Command>
                                                            <CommandInput
                                                                placeholder="Cari obat / alkes..."
                                                                value={searchObat}
                                                                onValueChange={setSearchObat}
                                                            />
                                                            <CommandList>
                                                                <CommandEmpty>Obat tidak ditemukan.</CommandEmpty>
                                                                <CommandGroup>
                                                                    {(() => {
                                                                        // Use obat array (master list) instead of stok array
                                                                        const filtered = (obat || [])
                                                                            .filter((s: AnyRecord) => {
                                                                                const nama = (s.nama || s.nama_obat_alkes || s.nama_barang || '').toLowerCase();
                                                                                return nama.includes(searchObat.toLowerCase());
                                                                            })
                                                                            .slice(0, 5);

                                                                        return filtered.map((s: AnyRecord) => {
                                                                            const kode = String(s.kode || s.kode_obat_alkes || s.kode_barang || s.id);
                                                                            const nama = s.nama || s.nama_obat_alkes || s.nama_barang;
                                                                            return (
                                                                                <CommandItem
                                                                                    key={s.id}
                                                                                    value={nama}
                                                                                    onSelect={() => {
                                                                                        onChangeBarangTambahan(kode);
                                                                                        setOpenObatCombobox(false);
                                                                                        setSearchObat('');
                                                                                    }}
                                                                                >
                                                                                    <Check
                                                                                        className={cn(
                                                                                            'mr-2 h-4 w-4',
                                                                                            barangTambahan === kode ? 'opacity-100' : 'opacity-0'
                                                                                        )}
                                                                                    />
                                                                                    {nama}
                                                                                </CommandItem>
                                                                            );
                                                                        });
                                                                    })()}
                                                                </CommandGroup>
                                                            </CommandList>
                                                        </Command>
                                                    </PopoverContent>
                                                </Popover>
                                            </div>
                                        </div>

                                        <div className="grid grid-cols-12 items-center gap-3">
                                            <div className="col-span-12 md:col-span-1" />
                                            <Label className="col-span-12 md:col-span-2">Qty :</Label>
                                            <div className="col-span-12 md:col-span-9">
                                                <Input
                                                    type="number"
                                                    value={qtyTambahan}
                                                    onChange={(e) => setQtyTambahan(e.target.value === '' ? '' : Number(e.target.value))}
                                                />
                                            </div>
                                        </div>

                                        <div className="grid grid-cols-12 items-center gap-3">
                                            <div className="col-span-12 md:col-span-1" />
                                            <Label className="col-span-12 md:col-span-2">Harga :</Label>
                                            <div className="col-span-12 md:col-span-9">
                                                <Input
                                                    type="number"
                                                    value={hargaTambahan}
                                                    onChange={(e) => setHargaTambahan(e.target.value === '' ? '' : Number(e.target.value))}
                                                    readOnly
                                                />
                                            </div>
                                        </div>

                                        <div className="grid grid-cols-12 items-center gap-3">
                                            <div className="col-span-12 md:col-span-3" />
                                            <div className="col-span-12 flex gap-2 md:col-span-9">
                                                <Button variant="secondary" onClick={handleTambahItem}>
                                                    Tambah
                                                </Button>
                                                <Button variant="secondary" onClick={handleHapusItem}>
                                                    Hapus
                                                </Button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {/* Subtotal - 4 cols */}
                                <div className="md:col-span-4">
                                    <div className="space-y-2 rounded-md border bg-muted/10 p-4">
                                        <h4 className="mb-3 font-semibold">Ringkasan Harga</h4>
                                        <div className="flex items-center justify-between">
                                            <span className="text-sm font-medium">Sub Total:</span>
                                            <span className="font-semibold">{new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' }).format(items.reduce((sum, it) => sum + (it.total || 0), 0))}</span>
                                        </div>
                                        <div className="flex items-center justify-between border-t pt-2">
                                            <span className="text-sm font-semibold">Total:</span>
                                            <span className="text-lg font-bold">{new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' }).format(items.reduce((sum, it) => sum + (it.total || 0), 0))}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div className="flex justify-between gap-2">
                                <Button variant="secondary" onClick={() => setStep(1)}>
                                    Kembali
                                </Button>
                                <SafeButton
                                    variant="success"
                                    onClick={handleSelesai}
                                    isLoading={loading}
                                    disabled={loading}
                                >
                                    Selesai & Simpan
                                </SafeButton>
                            </div>
                        </CardContent>
                    </Card>
                )}

                {/* Modal Cari Pasien */}
                <Dialog open={showCariPasien} onOpenChange={(open) => {
                    setShowCariPasien(open);
                    if (!open) {
                        setSearchPatient('');
                        setCurrentPage(1);
                        setDateFrom(undefined);
                        setDateTo(undefined);
                        setPatients([]);
                    }
                }}>
                    <DialogContent className="max-h-[90vh] w-[95vw] max-w-none overflow-y-auto sm:max-w-[80vw]">
                        <DialogHeader>
                            <DialogTitle>Cari Pasien</DialogTitle>
                        </DialogHeader>

                        {/* Search Input */}
                        <div className="mb-4 space-y-4">
                            <div className="relative">
                                <Search className="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
                                <Input
                                    placeholder="Cari berdasarkan nama, no RM, atau no rawat..."
                                    value={searchPatient}
                                    onChange={(e) => {
                                        const val = e.target.value;
                                        setSearchPatient(val);
                                        if (searchDebounceRef.current) clearTimeout(searchDebounceRef.current);
                                        searchDebounceRef.current = setTimeout(() => {
                                            fetchPatients(1, val, dateFrom, dateTo);
                                        }, 400);
                                    }}
                                    className="pl-10"
                                />
                            </div>

                            {/* Date Range Filter */}
                            <div className="flex flex-wrap items-center gap-2">
                                <Label className="text-sm font-medium">Filter Tanggal:</Label>
                                <Popover>
                                    <PopoverTrigger asChild>
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            className={cn(
                                                "justify-start text-left font-normal",
                                                !dateFrom && "text-muted-foreground"
                                            )}
                                        >
                                            <CalendarIcon className="mr-2 h-4 w-4" />
                                            {dateFrom ? dateFrom.toLocaleDateString('id-ID') : "Dari Tanggal"}
                                        </Button>
                                    </PopoverTrigger>
                                    <PopoverContent className="w-auto p-0" align="start">
                                        <Calendar
                                            mode="single"
                                            selected={dateFrom}
                                            onSelect={(date) => {
                                                setDateFrom(date);
                                                setCurrentPage(1);
                                            }}
                                            initialFocus
                                        />
                                    </PopoverContent>
                                </Popover>

                                <span className="text-muted-foreground">-</span>

                                <Popover>
                                    <PopoverTrigger asChild>
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            className={cn(
                                                "justify-start text-left font-normal",
                                                !dateTo && "text-muted-foreground"
                                            )}
                                        >
                                            <CalendarIcon className="mr-2 h-4 w-4" />
                                            {dateTo ? dateTo.toLocaleDateString('id-ID') : "Sampai Tanggal"}
                                        </Button>
                                    </PopoverTrigger>
                                    <PopoverContent className="w-auto p-0" align="start">
                                        <Calendar
                                            mode="single"
                                            selected={dateTo}
                                            onSelect={(date) => {
                                                setDateTo(date);
                                                setCurrentPage(1);
                                            }}
                                            initialFocus
                                            disabled={(date) => dateFrom ? date < dateFrom : false}
                                        />
                                    </PopoverContent>
                                </Popover>

                                {(dateFrom || dateTo) && (
                                    <Button
                                        variant="ghost"
                                        size="sm"
                                        onClick={() => {
                                            setDateFrom(undefined);
                                            setDateTo(undefined);
                                            setCurrentPage(1);
                                            fetchPatients(1, searchPatient, undefined, undefined);
                                        }}
                                    >
                                        <XCircle className="mr-2 h-4 w-4" />
                                        Reset
                                    </Button>
                                )}
                            </div>
                        </div>

                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead className="text-center">No</TableHead>
                                    <TableHead className="text-center">No RM</TableHead>
                                    <TableHead className="text-center">No Rawat</TableHead>
                                    <TableHead className="text-center">Nama</TableHead>
                                    <TableHead className="text-center">J. Kelamin</TableHead>
                                    <TableHead className="text-center">Penjamin</TableHead>
                                    <TableHead className="text-center">Aksi</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {isLoadingPatients ? (
                                    <TableRow>
                                        <TableCell colSpan={7} className="text-center text-muted-foreground">
                                            Memuat data...
                                        </TableCell>
                                    </TableRow>
                                ) : patients.length === 0 ? (
                                    <TableRow>
                                        <TableCell colSpan={7} className="text-center text-muted-foreground">
                                            Tidak ada data
                                        </TableCell>
                                    </TableRow>
                                ) : patients.map((row: AnyRecord, idx: number) => (
                                    <TableRow key={row.id || idx}>
                                        <TableCell className="text-center">{(patientPage - 1) * 10 + idx + 1}</TableCell>
                                        <TableCell className="text-center">{row?.nomor_rm}</TableCell>
                                        <TableCell className="text-center">{row?.no_rawat}</TableCell>
                                        <TableCell className="text-center">{row?.nama}</TableCell>
                                        <TableCell className="text-center">{formatGender(row?.seks)}</TableCell>
                                        <TableCell className="text-center">{row?.penjamin}</TableCell>
                                        <TableCell className="text-center">
                                            <Button size="sm" onClick={() => handlePilihPasien(row)}>
                                                Pilih
                                            </Button>
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>

                        {patientTotalPages > 1 && (
                            <div className="mt-4 flex items-center justify-between border-t pt-4">
                                <div className="text-sm text-muted-foreground">
                                    Halaman {patientPage} dari {patientTotalPages} ({patientTotal} data)
                                </div>
                                <div className="flex gap-2">
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        onClick={() => { const p = patientPage - 1; setPatientPage(p); fetchPatients(p, searchPatient, dateFrom, dateTo); }}
                                        disabled={patientPage === 1 || isLoadingPatients}
                                    >
                                        <ChevronLeft className="h-4 w-4" />
                                        Sebelumnya
                                    </Button>
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        onClick={() => { const p = patientPage + 1; setPatientPage(p); fetchPatients(p, searchPatient, dateFrom, dateTo); }}
                                        disabled={patientPage === patientTotalPages || isLoadingPatients}
                                    >
                                        Selanjutnya
                                        <ChevronRight className="h-4 w-4" />
                                    </Button>
                                </div>
                            </div>
                        )}
                    </DialogContent>
                </Dialog>

                {/* Success Dialog */}
                <Dialog open={showSuccessDialog} onOpenChange={setShowSuccessDialog}>
                    <DialogContent className="max-w-md">
                        <DialogHeader>
                            <DialogTitle className="text-green-600">Berhasil!</DialogTitle>
                        </DialogHeader>
                        <div className="py-4">
                            <p className="text-center">
                                Data apotek berhasil disimpan. Silakan verifikasi di kasir sebelum pengambilan obat.
                            </p>
                        </div>
                        <div className="flex justify-end">
                            <Button onClick={() => setShowSuccessDialog(false)}>OK</Button>
                        </div>
                    </DialogContent>
                </Dialog>

                {/* Resep Modal */}
                <Dialog open={showResepModal} onOpenChange={setShowResepModal}>
                    <DialogContent className="max-w-4xl max-h-[90vh] overflow-y-auto">
                        <DialogHeader>
                            <DialogTitle className="text-lg font-semibold">Detail Resep Obat</DialogTitle>
                        </DialogHeader>
                        <div className="py-4">
                            <ResepObatDisplay
                                obats={resepData.map((item) => ({
                                    nama_obat: item.nama_obat,
                                    jumlah_diberikan: item.jumlah,
                                    satuan_gudang: item.satuan_gudang,
                                    instruksi: item.instruksi,
                                    signa: item.signa,
                                    penggunaan: item.penggunaan,
                                    racikan_id: item.racikan_id ? Number(item.racikan_id) : null,
                                    nama_racikan: item.nama_racikan || '',
                                }))}
                                pasienInfo={{
                                    nama: nama,
                                    no_rm: noRm,
                                    alamat: alamat,
                                }}
                                dokterInfo={{
                                    nama: dokter.find((d: AnyRecord) => String(d.id) === dokterValue)?.namauser?.name ||
                                        dokter.find((d: AnyRecord) => String(d.id) === dokterValue)?.nama || '-',
                                    poli: poliValue,
                                }}
                                showHeader={true}
                            />
                        </div>
                        <DialogFooter>
                            <Button variant="outline" onClick={() => setShowResepModal(false)}>
                                Tutup
                            </Button>
                        </DialogFooter>
                    </DialogContent>
                </Dialog>

            </div >
        </AppLayout >
    );
}
