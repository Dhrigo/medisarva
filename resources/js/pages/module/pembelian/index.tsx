import { Head, usePage } from '@inertiajs/react';
import axios from 'axios';
import { ArrowLeft, ArrowRight, ChevronDown, FileText, Package, Plus, RefreshCw, Search, ShoppingCart, Trash2 } from 'lucide-react';
import React, { useState } from 'react';
import { toast } from 'sonner';
import { Badge } from '../../../components/ui/badge';
import { Button } from '../../../components/ui/button';
import { Calendar } from '../../../components/ui/calendar';
import { Card, CardContent, CardHeader, CardTitle } from '../../../components/ui/card';
import { Checkbox } from '../../../components/ui/checkbox';
import { Dialog, DialogContent, DialogHeader, DialogTitle, DialogTrigger } from '../../../components/ui/dialog';
import { Input } from '../../../components/ui/input';
import { Label } from '../../../components/ui/label';
import { Popover, PopoverContent, PopoverTrigger } from '../../../components/ui/popover';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '../../../components/ui/select';
import { Separator } from '../../../components/ui/separator';
import { Switch } from '../../../components/ui/switch';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '../../../components/ui/table';
import { Textarea } from '../../../components/ui/textarea';
import AppLayout from '../../../layouts/app-layout';
import type { BreadcrumbItem } from '../../../types';

interface PembelianData {
    jenis_pembelian: 'obat' | 'inventaris' | 'obat_klinik' | 'inventaris_klinik' | '';
    jenis_pembelian_tipe: 'Reguler' | 'Reguler Pre-Order' | 'Konsinyasi' | '';
    nomor_faktur: string;
    supplier: string;
    no_po_sp: string;
    no_surat_jalan: string;
    diskon_header: string;
    diskon_header_persen: boolean;
    no_faktur_supplier: string;
    tanggal_terima_barang: string;
    tanggal_faktur: string;
    tanggal_jatuh_tempo: string;
    pajak_ppn: string;
    metode_hna: string;
    sub_total: string;
    total_diskon: string;
    ppn_total: string;
    total: string;
    materai: string;
    koreksi: string;
    penerima_barang: string;
    tgl_pembelian: string;
}

interface PembelianDetail {
    id: string;
    nama_obat_alkes: string;
    kode_obat_alkes: string;
    qty: string;
    qty_aktual?: string;
    harga_satuan: string;
    diskon: string;
    exp: string;
    batch: string;
    sub_total: string;
    nilai_konversi?: number;
    nilai_konversi_bs?: number;
    nilai_konversi_sk?: number;
    kemasan_besar?: boolean;
    nilai_satuan_besar?: string;
    nilai_satuan_sedang?: string;
    nilai_satuan_kecil?: string;
    harga_satuan_besar?: string;
    harga_satuan_sedang?: string;
    harga_satuan_kecil?: string;
    diskon_persen?: boolean;
    lokasi?: string;
    kondisi?: 'Baik' | 'Rusak Ringan' | 'Rusak Sedang' | 'Rusak Berat';
    tanggal_pembelian?: string;
    deskripsi_barang?: string;
}

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Modul Pembelian', href: '' },
    { title: 'Tambah Pembelian', href: '' },
];

export default function PembelianIndex() {
    const { suppliers: suppliersProp, web_setting } = (usePage().props as any) || {};
    const isGudangUtamaActive: boolean = Boolean(web_setting?.is_gudangutama_active);
    const [currentStep, setCurrentStep] = useState(1);
    const [isGeneratingFaktur, setIsGeneratingFaktur] = useState(false);
    const [isModalOpen, setIsModalOpen] = useState(false);
    const [editingItem, setEditingItem] = useState<PembelianDetail | null>(null);
    const [modalData, setModalData] = useState<PembelianDetail>({
        id: '',
        nama_obat_alkes: '',
        kode_obat_alkes: '',
        qty: '',
        qty_aktual: '0',
        harga_satuan: '',
        diskon: '',
        exp: '',
        batch: '',
        sub_total: '0',
        nilai_konversi: 1,
        nilai_konversi_bs: 1,
        nilai_konversi_sk: 1,
        kemasan_besar: false,
        nilai_satuan_besar: '0',
        nilai_satuan_sedang: '0',
        nilai_satuan_kecil: '0',
        harga_satuan_besar: '0',
        harga_satuan_sedang: '0',
        harga_satuan_kecil: '0',
        diskon_persen: true,
    });
    const [searchObat, setSearchObat] = useState('');
    const [searchInventaris, setSearchInventaris] = useState('');
    const [openExpCalendar, setOpenExpCalendar] = useState(false);
    const [expDate, setExpDate] = useState<Date | undefined>(undefined);
    const [pembelianData, setPembelianData] = useState<PembelianData>({
        jenis_pembelian: '',
        jenis_pembelian_tipe: '',
        nomor_faktur: '',
        supplier: '',
        no_po_sp: '',
        no_surat_jalan: '',
        diskon_header: '0',
        diskon_header_persen: true,
        no_faktur_supplier: '',
        tanggal_terima_barang: '',
        tanggal_faktur: '',
        tanggal_jatuh_tempo: '',
        pajak_ppn: '0',
        metode_hna: '',
        sub_total: '0',
        total_diskon: '0',
        ppn_total: '0',
        total: '0',
        materai: '0',
        koreksi: '0',
        penerima_barang: '',
        tgl_pembelian: new Date().toISOString().split('T')[0],
    });

    const [pembelianDetails, setPembelianDetails] = useState<PembelianDetail[]>([]);
    const [inventarisOptions, setInventarisOptions] = useState<Array<{ id: number; kode_barang?: string; nama_barang: string }>>([]);
    const [obatOptions, setObatOptions] = useState<
        Array<{
            id: number;
            kode: string;
            nama: string;
            nama_dagang?: string;
            satuan_kecil?: string;
            nilai_satuan_kecil?: number;
            satuan_sedang?: string;
            nilai_satuan_sedang?: number;
            satuan_besar?: string;
            nilai_satuan_besar?: number;
        }>
    >([]);

    const isObatType = pembelianData.jenis_pembelian === 'obat' || pembelianData.jenis_pembelian === 'obat_klinik';
    const isInventarisType = pembelianData.jenis_pembelian === 'inventaris' || pembelianData.jenis_pembelian === 'inventaris_klinik';

    const getUnitAvailability = (data: PembelianDetail) => {
        const hasKecil = ((parseInt(data.nilai_satuan_kecil || '0') || 0) > 0);
        const hasSedang = ((parseInt(data.nilai_satuan_sedang || '0') || 0) > 0);
        const hasBesar = ((parseInt(data.nilai_satuan_besar || '0') || 0) > 0);
        let left: 'kecil' | 'sedang' | 'besar' = 'kecil';
        let right: 'kecil' | 'sedang' | 'besar' | null = 'besar';
        if (hasKecil && hasBesar) {
            left = 'kecil';
            right = 'besar';
        } else if (!hasKecil && hasSedang && hasBesar) {
            left = 'sedang';
            right = 'besar';
        } else if (hasKecil && hasSedang && !hasBesar) {
            left = 'kecil';
            right = 'sedang';
        } else if (hasKecil && !hasSedang && !hasBesar) {
            left = 'kecil';
            right = null;
        } else if (!hasKecil && hasSedang && !hasBesar) {
            left = 'sedang';
            right = null;
        } else if (!hasKecil && !hasSedang && hasBesar) {
            left = 'besar';
            right = null;
        }
        return { hasKecil, hasSedang, hasBesar, left, right };
    };

    const getActiveUnit = (data: PembelianDetail) => {
        const avail = getUnitAvailability(data);
        const active: 'kecil' | 'sedang' | 'besar' = data.kemasan_besar ? (avail.right || avail.left) : avail.left;
        return { ...avail, active };
    };

    const getConvFactors = (data: PembelianDetail) => {
        const nilaiBesarCount = parseInt(data.nilai_satuan_besar || '1') || 1;
        const konvBs = parseInt(data.nilai_satuan_sedang || '1') || 1; // besar -> sedang
        const konvSk = parseInt(data.nilai_satuan_kecil || '1') || 1; // sedang -> kecil
        const totalKonv = Math.max(1, nilaiBesarCount) * Math.max(1, konvBs) * Math.max(1, konvSk); // besar -> kecil
        const convToSmall = { kecil: 1, sedang: Math.max(1, konvSk), besar: Math.max(1, totalKonv) } as const;
        return { konvBs: Math.max(1, konvBs), konvSk: Math.max(1, konvSk), totalKonv: Math.max(1, totalKonv), convToSmall };
    };

    React.useEffect(() => {
        if (!isGudangUtamaActive) {
            if (pembelianData.jenis_pembelian === 'obat' || pembelianData.jenis_pembelian === 'inventaris') {
                setPembelianData((prev) => ({ ...prev, jenis_pembelian: '' }));
            }
        }
    }, [isGudangUtamaActive]);

    const [supplierOptions, setSupplierOptions] = useState<
        Array<{ id: number; kode: string; nama: string; nama_pic?: string; telepon_pic?: string }>
    >(() => (Array.isArray(suppliersProp) ? suppliersProp : []));
    const [searchSupplier, setSearchSupplier] = useState('');
    const [selectedSupplierId, setSelectedSupplierId] = useState<string>('');

    React.useEffect(() => {
        if (Array.isArray(suppliersProp)) {
            setSupplierOptions(suppliersProp);
        }
    }, [suppliersProp]);

    React.useEffect(() => {
        if (pembelianData.supplier && !selectedSupplierId && supplierOptions.length > 0) {
            const found = supplierOptions.find((s) => s.nama === pembelianData.supplier);
            if (found) setSelectedSupplierId(String(found.id));
        }
    }, [pembelianData.supplier, selectedSupplierId, supplierOptions]);

    const selectedSupplier = React.useMemo(() => {
        return supplierOptions.find((s) => String(s.id) === selectedSupplierId);
    }, [selectedSupplierId, supplierOptions]);

    const fetchDaftarInventaris = async () => {
        try {
            const res = await axios.get('/api/barang/list');
            if (res.data?.success) {
                const items = res.data.data || [];
                setInventarisOptions(
                    items.map((item: any) => ({
                        id: item.id,
                        kode_barang: item.kode,
                        nama_barang: item.nama_dagang || item.nama,
                    })),
                );
            }
        } catch (e) {
            // silently ignore
        }
    };

    const fetchDaftarObat = async () => {
        try {
            const res = await axios.get('/api/barang/list');
            if (res.data?.success) {
                setObatOptions(res.data.data || []);
            }
        } catch (e) {
            // silently ignore
        }
    };

    const fetchSuppliers = () => {
        // No API: ensure options reflect props
        if (Array.isArray(suppliersProp)) {
            setSupplierOptions(suppliersProp);
        }
    };

    const filteredDabar =
        obatOptions
            ?.filter((barang) => {
                const q = (searchObat || '').toLowerCase();
                if (!q) return true;
                const nama = (barang.nama || '').toLowerCase();
                const namaDagang = (barang.nama_dagang || '').toLowerCase();
                const kode = (barang.kode || '').toLowerCase();
                return nama.includes(q) || namaDagang.includes(q) || kode.includes(q);
            })
            .slice(0, 50) || [];

    const filteredInventaris =
        inventarisOptions
            ?.filter((item) => {
                const q = searchInventaris.toLowerCase();
                return item.nama_barang?.toLowerCase().includes(q);
            })
            .slice(0, 5) || [];

    const filteredSuppliers = (supplierOptions || [])
        .filter((s) => {
            const q = searchSupplier.toLowerCase();
            return s.nama?.toLowerCase().includes(q) || s.kode?.toLowerCase().includes(q) || (s.nama_pic || '')?.toLowerCase().includes(q);
        })
        .slice(0, 50);

    const steps = [
        { number: 1, title: 'Jenis Pembelian', icon: Package },
        { number: 2, title: 'Data Awal', icon: FileText },
        { number: 3, title: 'Detail Pembelian', icon: ShoppingCart },
    ];

    const generateNomorFaktur = async (jenis: 'obat' | 'inventaris' | 'obat_klinik' | 'inventaris_klinik') => {
        setIsGeneratingFaktur(true);
        try {
            const response = await axios.post('/api/pembelian/generate-faktur', {
                jenis_pembelian: jenis,
            });

            if (response.data && response.data.success && response.data.nomor_faktur) {
                setPembelianData((prev) => ({
                    ...prev,
                    nomor_faktur: response.data.nomor_faktur,
                }));

                const jenisText = response.data.jenis_pembelian === 'inventaris' ? 'inventaris' : 'obat';
            } else {
                toast.error('Gagal generate nomor faktur. Response tidak valid.');
            }
        } catch (error: any) {

            if (error.response?.data?.message) {
                if (error.response.data.message.includes('Integrity constraint violation') || (error.response.data.message.includes('Column') && error.response.data.message.includes('cannot be null'))) {
                    let fieldName = '';
                    const columnMatch = error.response.data.message.match(/Column '([^']+)'/);
                    if (columnMatch && columnMatch[1]) {
                        const column = columnMatch[1];
                        const fieldMap: Record<string, string> = {
                            'exp': 'Tanggal Expired',
                            'batch': 'Batch',
                            'nama_obat_alkes': 'Nama Obat/Alkes',
                            'kode_obat_alkes': 'Kode Obat/Alkes',
                            'qty': 'Quantity',
                            'harga_satuan': 'Harga Satuan',
                            'sub_total': 'Sub Total',
                            'nomor_faktur': 'Nomor Faktur',
                            'penerima_barang': 'Penerima Barang',
                            'total': 'Total',
                            'nama_barang': 'Nama Barang',
                            'kode_barang': 'Kode Barang',
                            'qty_barang': 'Quantity Barang',
                            'harga_barang': 'Harga Barang',
                            'lokasi': 'Lokasi',
                            'kondisi': 'Kondisi',
                            'masa_akhir_penggunaan': 'Masa Akhir Penggunaan',
                            'tanggal_pembelian': 'Tanggal Pembelian',
                            'detail_barang': 'Detail Barang'
                        };
                        fieldName = fieldMap[column] || column;
                        toast.error(`Field '${fieldName}' wajib diisi. Mohon lengkapi data sebelum menyimpan.`);
                    } else {
                        toast.error('Data yang dikirim tidak lengkap. Pastikan semua field wajib sudah diisi dengan benar.');
                    }
                } else {
                    toast.error(error.response.data.message);
                }
            } else if (error.response?.data?.error) {
                toast.error(`Error: ${error.response.data.error}`);
            } else if (error.response?.status) {
                toast.error(`HTTP Error ${error.response.status}: ${error.response.statusText}`);
            } else {
                toast.error('Gagal generate nomor faktur. Silakan coba lagi.');
            }
        } finally {
            setIsGeneratingFaktur(false);
        }
    };

    const handleJenisPembelianChange = (value: 'obat' | 'inventaris' | 'obat_klinik' | 'inventaris_klinik') => {
        setPembelianData((prev) => ({ ...prev, jenis_pembelian: value }));
        generateNomorFaktur(value);
    };
    const handleDataAwalChange = (field: keyof PembelianData, value: string) => {
        setPembelianData((prev) => ({ ...prev, [field]: value }));
    };

    const openAddModal = () => {
        setEditingItem(null);
        setModalData({
            id: Date.now().toString(),
            nama_obat_alkes: '',
            kode_obat_alkes: '',
            qty: '',
            qty_aktual: '0',
            harga_satuan: '',
            diskon: '',
            exp: isInventarisType ? new Date(new Date().setFullYear(new Date().getFullYear() + 5)).toISOString().split('T')[0] : '',
            batch: '',
            sub_total: '0',
            nilai_konversi: 1,
            nilai_konversi_bs: 1,
            nilai_konversi_sk: 1,
            kemasan_besar: false,
            nilai_satuan_besar: '0',
            nilai_satuan_sedang: '0',
            nilai_satuan_kecil: '0',
            harga_satuan_besar: '0',
            harga_satuan_sedang: '0',
            harga_satuan_kecil: '0',
            diskon_persen: true,
            lokasi: 'Gudang',
            kondisi: 'Baik',
            tanggal_pembelian: pembelianData.tgl_pembelian,
            deskripsi_barang: '',
        });
        if (isInventarisType && inventarisOptions.length === 0) {
            fetchDaftarInventaris();
        }
        setIsModalOpen(true);
    };

    const openEditModal = (item: PembelianDetail) => {
        setEditingItem(item);
        const nilaiBesarTmp = parseInt(item.nilai_satuan_besar || '1') || 1;
        const nilaiSedangTmp = parseInt(item.nilai_satuan_sedang || '1') || 1;
        const nilaiKecilTmp = parseInt(item.nilai_satuan_kecil || '1') || 1;
        const konversiBs = Math.max(1, nilaiSedangTmp);
        const konversiSk = Math.max(1, nilaiKecilTmp);
        const totalKonversi = Math.max(1, nilaiBesarTmp) * konversiBs * konversiSk;
        const kemasanBesar = !!item.kemasan_besar;

        let hargaBesar = parseFloat(item.harga_satuan_besar || '0') || 0;
        let hargaSedang = parseFloat(item.harga_satuan_sedang || '0') || 0;
        let hargaKecil = parseFloat(item.harga_satuan_kecil || '0') || 0;
        if (!hargaBesar && hargaKecil) {
            hargaBesar = hargaKecil * totalKonversi;
        }
        if (!hargaSedang && hargaBesar) {
            hargaSedang = hargaBesar / Math.max(1, konversiBs);
        }
        if (!hargaKecil && hargaSedang) {
            hargaKecil = hargaSedang / Math.max(1, konversiSk);
        }

        const nilaiBesar = parseInt(item.nilai_satuan_besar || '0') || 0;
        const nilaiSedang = parseInt(item.nilai_satuan_sedang || '0') || 0;
        const nilaiKecil = parseInt(item.nilai_satuan_kecil || '0') || 0;

        const avail = getActiveUnit(item);
        const factors = getConvFactors(item);
        const hargaAktif = avail.active === 'besar' ? hargaBesar : avail.active === 'sedang' ? hargaSedang : hargaKecil;

        const qtyPembelian = parseFloat(item.qty || '0') || 0;
        const qtyAktual = qtyPembelian * factors.convToSmall[avail.active];

        const diskonPersen = item.diskon_persen ?? true;
        const diskonValue = parseFloat(item.diskon || '0') || 0;
        const diskonNominal = diskonPersen ? qtyPembelian * hargaAktif * (diskonValue / 100) : diskonValue;
        const subTotal = qtyPembelian * hargaAktif - diskonNominal;

        setModalData({
            ...item,
            nilai_konversi: totalKonversi,
            nilai_konversi_bs: konversiBs,
            nilai_konversi_sk: konversiSk,
            kemasan_besar: kemasanBesar,
            harga_satuan_besar: hargaBesar.toString(),
            harga_satuan_sedang: hargaSedang.toString(),
            harga_satuan_kecil: hargaKecil.toString(),
            nilai_satuan_besar: nilaiBesar.toString(),
            nilai_satuan_sedang: nilaiSedang.toString(),
            nilai_satuan_kecil: nilaiKecil.toString(),
            qty: (item.qty || '0').toString(),
            qty_aktual: qtyAktual.toString(),
            harga_satuan: hargaAktif.toString(),
            sub_total: subTotal.toString(),
        });
        setIsModalOpen(true);
    };

    const closeModal = () => {
        setIsModalOpen(false);
        setEditingItem(null);
    };

    const updateModalData = (field: keyof PembelianDetail, value: string | boolean | number) => {
        setModalData((prev) => {
            const updatedItem = { ...prev, [field]: value };

            if (isObatType) {
                const avail = getActiveUnit(updatedItem);
                const { konvBs, konvSk, totalKonv, convToSmall } = getConvFactors(updatedItem);
                if (field === 'harga_satuan') {
                    const hargaInput = parseFloat(value as string) || 0;
                    if (avail.active === 'besar') {
                        updatedItem.harga_satuan_besar = hargaInput.toString();
                        updatedItem.harga_satuan_sedang = (hargaInput / Math.max(1, konvBs)).toString();
                        updatedItem.harga_satuan_kecil = (hargaInput / Math.max(1, totalKonv)).toString();
                    } else if (avail.active === 'sedang') {
                        updatedItem.harga_satuan_sedang = hargaInput.toString();
                        updatedItem.harga_satuan_kecil = (hargaInput / Math.max(1, konvSk)).toString();
                        updatedItem.harga_satuan_besar = (hargaInput * Math.max(1, konvBs)).toString();
                    } else {
                        updatedItem.harga_satuan_kecil = hargaInput.toString();
                        updatedItem.harga_satuan_sedang = (hargaInput * Math.max(1, konvSk)).toString();
                        updatedItem.harga_satuan_besar = (hargaInput * Math.max(1, totalKonv)).toString();
                    }
                }

                if (field === 'nilai_satuan_besar' || field === 'nilai_satuan_sedang' || field === 'nilai_satuan_kecil') {
                    const nilaiBesarCount =
                        parseInt((field === 'nilai_satuan_besar' ? (value as string) : prev.nilai_satuan_besar || '1') as string) || 1;
                    const nilaiSedangCount =
                        parseInt((field === 'nilai_satuan_sedang' ? (value as string) : prev.nilai_satuan_sedang || '1') as string) || 1;
                    const nilaiKecilCount =
                        parseInt((field === 'nilai_satuan_kecil' ? (value as string) : prev.nilai_satuan_kecil || '1') as string) || 1;
                    updatedItem.nilai_konversi = (Math.max(1, nilaiBesarCount) * Math.max(1, nilaiSedangCount) * Math.max(1, nilaiKecilCount)) as any;
                }

                if (field === 'kemasan_besar') {
                    const wasRight = !!prev.kemasan_besar;
                    const willRight = !!value;
                    const availPrev = getUnitAvailability(prev);
                    if (!availPrev.right) {
                        return updatedItem;
                    }
                    const sourceUnit = wasRight ? (availPrev.right as 'kecil' | 'sedang' | 'besar') : availPrev.left;
                    const targetUnit = willRight ? (availPrev.right as 'kecil' | 'sedang' | 'besar') : availPrev.left;
                    const { konvBs, konvSk, totalKonv } = getConvFactors(prev);

                    const qtyNum = parseFloat(prev.qty || '0') || 0;
                    let qtyInSmall = qtyNum;
                    if (sourceUnit === 'besar') qtyInSmall = qtyNum * totalKonv;
                    if (sourceUnit === 'sedang') qtyInSmall = qtyNum * Math.max(1, konvSk);
                    let qtyTarget = qtyInSmall;
                    if (targetUnit === 'besar') qtyTarget = qtyInSmall / Math.max(1, totalKonv);
                    if (targetUnit === 'sedang') qtyTarget = qtyInSmall / Math.max(1, konvSk);
                    updatedItem.qty = qtyTarget.toString();

                    const hargaB = parseFloat(prev.harga_satuan_besar || '0') || 0;
                    const hargaSdg = parseFloat(prev.harga_satuan_sedang || '0') || 0;
                    const hargaK = parseFloat(prev.harga_satuan_kecil || '0') || 0;
                    let hargaTarget = 0;
                    if (targetUnit === 'besar') {
                        hargaTarget = hargaB || (hargaSdg ? hargaSdg * Math.max(1, konvBs) : hargaK * Math.max(1, totalKonv));
                    } else if (targetUnit === 'sedang') {
                        hargaTarget = hargaSdg || (hargaB ? hargaB / Math.max(1, konvBs) : hargaK * Math.max(1, konvSk));
                    } else {
                        hargaTarget = hargaK || (hargaSdg ? hargaSdg / Math.max(1, konvSk) : hargaB / Math.max(1, totalKonv));
                    }
                    updatedItem.harga_satuan = (hargaTarget || 0).toString();

                    if (targetUnit === 'besar') {
                        updatedItem.harga_satuan_besar = (hargaTarget || 0).toString();
                        updatedItem.harga_satuan_sedang = ((hargaTarget || 0) / Math.max(1, konvBs)).toString();
                        updatedItem.harga_satuan_kecil = ((hargaTarget || 0) / Math.max(1, totalKonv)).toString();
                    } else if (targetUnit === 'sedang') {
                        updatedItem.harga_satuan_sedang = (hargaTarget || 0).toString();
                        updatedItem.harga_satuan_kecil = ((hargaTarget || 0) / Math.max(1, konvSk)).toString();
                        updatedItem.harga_satuan_besar = ((hargaTarget || 0) * Math.max(1, konvBs)).toString();
                    } else {
                        updatedItem.harga_satuan_kecil = (hargaTarget || 0).toString();
                        updatedItem.harga_satuan_sedang = ((hargaTarget || 0) * Math.max(1, konvSk)).toString();
                        updatedItem.harga_satuan_besar = ((hargaTarget || 0) * Math.max(1, totalKonv)).toString();
                    }
                }

                // Jangan override qty saat nilai_satuan_* berubah; qty adalah input pembelian terpisah.

                // Jika nilai konversi berubah, sinkronkan harga besar/kecil yang saling terkait
                if (field === 'nilai_konversi') {
                    const nilaiBesarCount = parseInt(updatedItem.nilai_satuan_besar || prev.nilai_satuan_besar || '1') || 1;
                    const konvBs = parseInt(updatedItem.nilai_satuan_sedang || prev.nilai_satuan_sedang || '1') || 1;
                    const konvSk = parseInt(updatedItem.nilai_satuan_kecil || prev.nilai_satuan_kecil || '1') || 1;
                    const newKonversi = Math.max(1, nilaiBesarCount) * Math.max(1, konvBs) * Math.max(1, konvSk);
                    updatedItem.nilai_konversi = newKonversi as any;

                    const hargaBesar = parseFloat(updatedItem.harga_satuan_besar || prev.harga_satuan_besar || '0');
                    const hargaKecil = parseFloat(updatedItem.harga_satuan_kecil || prev.harga_satuan_kecil || '0');

                    if (hargaBesar && !hargaKecil) {
                        updatedItem.harga_satuan_kecil = (hargaBesar / Math.max(1, newKonversi)).toString();
                        updatedItem.harga_satuan_sedang = (hargaBesar / Math.max(1, konvBs)).toString();
                    } else if (!hargaBesar && hargaKecil) {
                        updatedItem.harga_satuan_besar = (hargaKecil * Math.max(1, newKonversi)).toString();
                        updatedItem.harga_satuan_sedang = (hargaKecil * Math.max(1, konvSk)).toString();
                    } else if (hargaBesar && hargaKecil) {
                        if (updatedItem.kemasan_besar) {
                            updatedItem.harga_satuan_kecil = (hargaBesar / Math.max(1, newKonversi)).toString();
                            updatedItem.harga_satuan_sedang = (hargaBesar / Math.max(1, konvBs)).toString();
                        } else {
                            updatedItem.harga_satuan_besar = (hargaKecil * Math.max(1, newKonversi)).toString();
                            updatedItem.harga_satuan_sedang = (hargaKecil * Math.max(1, konvSk)).toString();
                        }
                    }

                    updatedItem.harga_satuan = updatedItem.kemasan_besar
                        ? updatedItem.harga_satuan_besar || '0'
                        : updatedItem.harga_satuan_kecil || '0';
                }
            }

            {
                const { totalKonv, konvSk } = getConvFactors(updatedItem as any);
                updatedItem.nilai_konversi = totalKonv as any;
                const availNow = getActiveUnit(updatedItem as any);
                const qtyNum = parseFloat(updatedItem.qty || '0') || 0;
                const factor = availNow.active === 'besar' ? totalKonv : availNow.active === 'sedang' ? Math.max(1, konvSk) : 1;
                const qtyAktual = qtyNum * factor;
                updatedItem.qty_aktual = qtyAktual.toString();
            }

            if (
                field === 'qty' ||
                field === 'harga_satuan' ||
                field === 'diskon' ||
                field === 'kemasan_besar' ||
                field === 'diskon_persen' ||
                field === 'nilai_satuan_besar' ||
                field === 'nilai_satuan_kecil' ||
                field === 'nilai_konversi'
            ) {
                const qty = parseFloat(field === 'qty' ? (value as string) : updatedItem.qty) || 0;
                const harga = parseFloat(field === 'harga_satuan' ? (value as string) : updatedItem.harga_satuan) || 0;
                let diskon = 0;

                if (updatedItem.diskon_persen) {
                    const diskonPersen = parseFloat(field === 'diskon' ? (value as string) : updatedItem.diskon) || 0;
                    diskon = qty * harga * (diskonPersen / 100);
                } else {
                    diskon = parseFloat(field === 'diskon' ? (value as string) : updatedItem.diskon) || 0;
                }

                const subtotal = qty * harga - diskon;
                updatedItem.sub_total = subtotal.toString();
            }

            return updatedItem;
        });
    };

    const saveModalData = () => {
        const current = { ...modalData };
        const qty = parseFloat(current.qty || '0') || 0;
        const { konvBs, konvSk, totalKonv } = getConvFactors(current);
        const avail = getActiveUnit(current);
        const factor = avail.active === 'besar' ? totalKonv : avail.active === 'sedang' ? Math.max(1, konvSk) : 1;
        const qtyAktualNum = qty * factor;
        const harga = parseFloat(current.harga_satuan || '0') || 0;
        const diskonValue = parseFloat(current.diskon || '0') || 0;
        const diskonNominal = current.diskon_persen ? qty * harga * (diskonValue / 100) : diskonValue;
        const subtotal = qty * harga - diskonNominal;
        const itemToSave: PembelianDetail = { ...current, qty_aktual: qtyAktualNum.toString(), sub_total: subtotal.toString() };

        if (editingItem) {
            setPembelianDetails((prev) => prev.map((item) => (item.id === editingItem.id ? itemToSave : item)));
        } else {
            setPembelianDetails((prev) => [...prev, itemToSave]);
        }
        closeModal();
    };

    const removeDetailItem = (id: string) => {
        setPembelianDetails((prev) => prev.filter((item) => item.id !== id));
    };

    const calculateTotals = () => {
        const subTotal = pembelianDetails.reduce((sum, item) => {
            const qty = parseFloat(item.qty) || 0;
            const harga = parseFloat(item.harga_satuan) || 0;
            return sum + (qty * harga);
        }, 0);

        let totalDiskon = pembelianDetails.reduce((sum, item) => {
            const diskon = parseFloat(item.diskon) || 0;
            if (item.diskon_persen) {
                const qty = parseFloat(item.qty) || 0;
                const harga = parseFloat(item.harga_satuan) || 0;
                return sum + qty * harga * (diskon / 100);
            } else {
                return sum + diskon;
            }
        }, 0);

        const headerValue = parseFloat(pembelianData.diskon_header) || 0;
        if (headerValue > 0) {
            if (pembelianData.diskon_header_persen) {
                totalDiskon += subTotal * (headerValue / 100);
            } else {
                totalDiskon += headerValue;
            }
        }

        const subtotalSetelahDiskon = subTotal - totalDiskon;
        const ppn = subtotalSetelahDiskon * (parseFloat(pembelianData.pajak_ppn) / 100 || 0);
        const materai = parseInt(pembelianData.materai) || 0;
        const koreksi = parseInt(pembelianData.koreksi.replace(/[^\d]/g, '')) || 0;

        const total = subtotalSetelahDiskon + ppn + materai + koreksi;

        setPembelianData((prev) => ({
            ...prev,
            sub_total: subTotal.toString(),
            total_diskon: totalDiskon.toString(),
            ppn_total: ppn.toString(),
            total: total.toString(),
        }));
    };

    React.useEffect(() => {
        calculateTotals();
    }, [pembelianDetails, pembelianData.pajak_ppn, pembelianData.materai, pembelianData.koreksi, pembelianData.diskon_header, pembelianData.diskon_header_persen]);

    const nextStep = () => {
        if (currentStep < 3) {
            if (currentStep === 1 && !pembelianData.jenis_pembelian) {
                toast.error('Pilih jenis pembelian terlebih dahulu');
                return;
            }
            if (currentStep === 2) {
                if (!pembelianData.nomor_faktur) {
                    toast.error('Lengkapi nomor faktur terlebih dahulu');
                    return;
                }
            }
            setCurrentStep((prev) => prev + 1);
        }
    };

    const prevStep = () => {
        if (currentStep > 1) {
            setCurrentStep((prev) => prev - 1);
        }
    };

    const handleSubmit = async () => {
        try {
            if (!pembelianData.penerima_barang) {
                toast.error('Penerima barang wajib diisi');
                return;
            }

            if (pembelianDetails.length === 0) {
                toast.error('Minimal harus ada 1 item pembelian');
                return;
            }

            for (const detail of pembelianDetails) {
                if (
                    !detail.nama_obat_alkes?.trim() ||
                    !detail.kode_obat_alkes?.trim() ||
                    !detail.qty ||
                    isNaN(Number(detail.qty)) ||
                    Number(detail.qty) <= 0 ||
                    !detail.harga_satuan ||
                    isNaN(Number(detail.harga_satuan)) ||
                    Number(detail.harga_satuan) <= 0
                ) {
                    toast.error('Semua field item wajib diisi dengan benar (nama dan kode tidak boleh kosong, qty dan harga harus lebih dari 0)');
                    return;
                }
            }
            // Konversi qty ke satuan kecil sebelum dikirim ke backend
            const formData = {
                ...pembelianData,
                kategori_pembelian: pembelianData.jenis_pembelian_tipe,
                details: pembelianDetails.map((detail) => {
                    let qtyToSend = detail.qty;
                    let hargaToSend = detail.harga_satuan;

                    if (isObatType) {
                        const nilaiBesar = parseInt(detail.nilai_satuan_besar || '1') || 1;
                        const nilaiSedang = parseInt(detail.nilai_satuan_sedang || '1') || 1;
                        const nilaiKecil = parseInt(detail.nilai_satuan_kecil || '1') || 1;
                        const totalKonv = Math.max(1, nilaiBesar) * Math.max(1, nilaiSedang) * Math.max(1, nilaiKecil);
                        const qtyNum = parseFloat(detail.qty || '0') || 0;
                        const qtyAktualCalc = detail.kemasan_besar ? qtyNum * totalKonv : qtyNum;

                        qtyToSend = qtyAktualCalc.toString();
                        hargaToSend = detail.harga_satuan_kecil || detail.harga_satuan || '0';
                    }

                    return {
                        ...detail,
                        qty: qtyToSend,
                        harga_satuan: hargaToSend,
                        id: undefined,
                    };
                }),
            };

            const response = await axios.post('/pembelian/add', formData);

            if (response.data.success) {
                toast.success(response.data.message || 'Data pembelian berhasil disimpan!');

                // Auto-open PDF in new window for printing
                const nomorFaktur = pembelianData.nomor_faktur;
                if (nomorFaktur) {
                    window.open(`/pembelian/${nomorFaktur}/pdf`, '_blank');
                }

                setPembelianData({
                    jenis_pembelian: '',
                    jenis_pembelian_tipe: '',
                    nomor_faktur: '',
                    supplier: '',
                    no_po_sp: '',
                    no_surat_jalan: '',
                    diskon_header: '0',
                    diskon_header_persen: true,
                    no_faktur_supplier: '',
                    tanggal_terima_barang: '',
                    tanggal_faktur: '',
                    tanggal_jatuh_tempo: '',
                    pajak_ppn: '0',
                    metode_hna: '',
                    sub_total: '0',
                    total_diskon: '0',
                    ppn_total: '0',
                    total: '0',
                    materai: '0',
                    koreksi: '0',
                    penerima_barang: '',
                    tgl_pembelian: new Date().toISOString().split('T')[0],
                });
                setPembelianDetails([]);
                setSelectedSupplierId('');
                setSearchSupplier('');
                setSupplierOptions([]);
                setCurrentStep(1);
            }
        } catch (error: any) {
            console.error('Error submitting pembelian:', error);

            if (error.response?.data?.message) {
                if (error.response.data.message.includes('Integrity constraint violation') || (error.response.data.message.includes('Column') && error.response.data.message.includes('cannot be null'))) {
                    let fieldName = '';
                    const columnMatch = error.response.data.message.match(/Column '([^']+)'/);
                    if (columnMatch && columnMatch[1]) {
                        const column = columnMatch[1];
                        const fieldMap: Record<string, string> = {
                            'exp': 'Tanggal Expired',
                            'batch': 'Batch',
                            'nama_obat_alkes': 'Nama Obat/Alkes',
                            'kode_obat_alkes': 'Kode Obat/Alkes',
                            'qty': 'Quantity',
                            'harga_satuan': 'Harga Satuan',
                            'sub_total': 'Sub Total',
                            'nomor_faktur': 'Nomor Faktur',
                            'penerima_barang': 'Penerima Barang',
                            'total': 'Total',
                            'nama_barang': 'Nama Barang',
                            'kode_barang': 'Kode Barang',
                            'qty_barang': 'Quantity Barang',
                            'harga_barang': 'Harga Barang',
                            'lokasi': 'Lokasi',
                            'kondisi': 'Kondisi',
                            'masa_akhir_penggunaan': 'Masa Akhir Penggunaan',
                            'tanggal_pembelian': 'Tanggal Pembelian',
                            'detail_barang': 'Detail Barang'
                        };
                        fieldName = fieldMap[column] || column;
                        toast.error(`Field '${fieldName}' wajib diisi. Mohon lengkapi data sebelum menyimpan.`);
                    } else {
                        toast.error('Data yang dikirim tidak lengkap. Pastikan semua field wajib sudah diisi dengan benar.');
                    }
                } else {
                    toast.error(error.response.data.message);
                }
            } else if (error.response?.data?.errors) {
                const errors = Object.values(error.response.data.errors).flat();
                toast.error(errors[0] as string);
            } else {
                toast.error('Gagal menyimpan data pembelian');
            }
        }
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Tambah Pembelian - Modul Pembelian" />
            <div className="space-y-6 p-6">
                {/* Header */}

                {/* Stepper */}
                <Card className="rounded-2xl shadow-md">
                    <CardContent className="p-6">
                        <div className="flex items-center justify-between">
                            {steps.map((step, index) => {
                                const Icon = step.icon;
                                const isActive = currentStep === step.number;
                                const isCompleted = currentStep > step.number;

                                return (
                                    <div key={step.number} className="flex items-center">
                                        <div
                                            className={`flex h-12 w-12 items-center justify-center rounded-full border-2 ${isCompleted
                                                ? 'border-green-500 bg-green-500 text-white'
                                                : isActive
                                                    ? 'border-blue-500 bg-blue-500 text-white'
                                                    : 'border-gray-300 bg-gray-100 text-gray-400'
                                                }`}
                                        >
                                            <Icon className="h-5 w-5" />
                                        </div>
                                        <div className="ml-3">
                                            <p
                                                className={`text-sm font-medium ${isActive ? 'text-blue-600' : isCompleted ? 'text-green-600' : 'text-gray-400'
                                                    }`}
                                            >
                                                Step {step.number}
                                            </p>
                                            <p className={`text-sm ${isActive ? 'text-blue-600' : isCompleted ? 'text-green-600' : 'text-gray-400'}`}>
                                                {step.title}
                                            </p>
                                        </div>
                                        {index < steps.length - 1 && (
                                            <div className={`mx-4 h-0.5 flex-1 ${isCompleted ? 'bg-green-500' : 'bg-gray-300'}`} />
                                        )}
                                    </div>
                                );
                            })}
                        </div>
                    </CardContent>
                </Card>

                {/* Step Content */}
                <Card className="rounded-2xl shadow-md">
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            {React.createElement(steps[currentStep - 1].icon, { className: 'w-5 h-5' })}
                            {steps[currentStep - 1].title}
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="p-6">
                        {/* Step 1: Jenis Pembelian */}
                        {currentStep === 1 && (
                            <div className="space-y-6">
                                <div className="py-8 text-center">
                                    <h3 className="mb-4 text-xl font-semibold">Pilih Jenis Pembelian</h3>
                                    <div className="mx-auto grid max-w-md grid-cols-1 gap-6 md:grid-cols-2">
                                        {isGudangUtamaActive ? (
                                            // Jika gudang utama aktif, tampilkan semua jenis pembelian
                                            <>
                                                <Button
                                                    variant={pembelianData.jenis_pembelian === 'obat' ? 'default' : 'outline'}
                                                    className="flex h-24 flex-col gap-2"
                                                    onClick={() => handleJenisPembelianChange('obat')}
                                                >
                                                    <Package className="h-8 w-8" />
                                                    <span>Obat</span>
                                                </Button>
                                                <Button
                                                    variant={pembelianData.jenis_pembelian === 'inventaris' ? 'default' : 'outline'}
                                                    className="flex h-24 flex-col gap-2"
                                                    onClick={() => handleJenisPembelianChange('inventaris')}
                                                >
                                                    <ShoppingCart className="h-8 w-8" />
                                                    <span>Inventaris</span>
                                                </Button>
                                                <Button
                                                    variant={pembelianData.jenis_pembelian === 'obat_klinik' ? 'default' : 'outline'}
                                                    className="flex h-24 flex-col gap-2"
                                                    onClick={() => handleJenisPembelianChange('obat_klinik')}
                                                >
                                                    <Package className="h-8 w-8" />
                                                    <span>Obat Klinik</span>
                                                </Button>
                                                <Button
                                                    variant={pembelianData.jenis_pembelian === 'inventaris_klinik' ? 'default' : 'outline'}
                                                    className="flex h-24 flex-col gap-2"
                                                    onClick={() => handleJenisPembelianChange('inventaris_klinik')}
                                                >
                                                    <ShoppingCart className="h-8 w-8" />
                                                    <span>Inventaris Klinik</span>
                                                </Button>
                                            </>
                                        ) : (
                                            // Jika gudang utama tidak aktif, hanya tampilkan jenis pembelian klinik
                                            <>
                                                <Button
                                                    variant={pembelianData.jenis_pembelian === 'obat_klinik' ? 'default' : 'outline'}
                                                    className="flex h-24 flex-col gap-2"
                                                    onClick={() => handleJenisPembelianChange('obat_klinik')}
                                                >
                                                    <Package className="h-8 w-8" />
                                                    <span>Obat Klinik</span>
                                                </Button>
                                                <Button
                                                    variant={pembelianData.jenis_pembelian === 'inventaris_klinik' ? 'default' : 'outline'}
                                                    className="flex h-24 flex-col gap-2"
                                                    onClick={() => handleJenisPembelianChange('inventaris_klinik')}
                                                >
                                                    <ShoppingCart className="h-8 w-8" />
                                                    <span>Inventaris Klinik</span>
                                                </Button>
                                            </>
                                        )}
                                    </div>
                                    {pembelianData.jenis_pembelian && (
                                        <Badge variant="secondary" className="mt-4">
                                            Terpilih:{' '}
                                            {pembelianData.jenis_pembelian === 'obat'
                                                ? 'Obat'
                                                : pembelianData.jenis_pembelian === 'inventaris'
                                                    ? 'Inventaris'
                                                    : pembelianData.jenis_pembelian === 'obat_klinik'
                                                        ? 'Obat Klinik'
                                                        : 'Inventaris Klinik'}
                                        </Badge>
                                    )}
                                </div>
                            </div>
                        )}

                        {/* Step 2: Data Awal */}
                        {currentStep === 2 && (
                            <div className="space-y-6">
                                <div className="grid grid-cols-1 gap-6 md:grid-cols-4">
                                    <div className="space-y-2 md:col-span-2">
                                        <Label htmlFor="jenis_pembelian_tipe">Kategori Pembelian</Label>
                                        <Select
                                            value={pembelianData.jenis_pembelian_tipe}
                                            onValueChange={(value) => {
                                                handleDataAwalChange('jenis_pembelian_tipe', value);
                                                if (value === 'Konsinyasi') {
                                                    handleDataAwalChange('no_po_sp', 'KONSINYASI');
                                                } else if (pembelianData.no_po_sp === 'KONSINYASI') {
                                                    handleDataAwalChange('no_po_sp', '');
                                                }
                                                if (value === 'Reguler Pre-Order') {
                                                    const now = new Date();
                                                    const year = now.getFullYear();
                                                    const month = String(now.getMonth() + 1).padStart(2, '0');
                                                    const day = String(now.getDate()).padStart(2, '0');
                                                    const todayStr = `${year}-${month}-${day}`;
                                                    handleDataAwalChange('tanggal_terima_barang', todayStr);
                                                    handleDataAwalChange('tanggal_jatuh_tempo', todayStr);
                                                } else if (value === 'Reguler') {
                                                    // Set tanggal_terima_barang and tanggal_jatuh_tempo to today for Reguler type
                                                    const now = new Date();
                                                    const year = now.getFullYear();
                                                    const month = String(now.getMonth() + 1).padStart(2, '0');
                                                    const day = String(now.getDate()).padStart(2, '0');
                                                    const todayStr = `${year}-${month}-${day}`;
                                                    handleDataAwalChange('tanggal_terima_barang', todayStr);
                                                    handleDataAwalChange('tanggal_jatuh_tempo', todayStr);
                                                }
                                            }}
                                        >
                                            <SelectTrigger id="jenis_pembelian_tipe">
                                                <SelectValue placeholder="Pilih Kategori Pembelian" />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem value="Reguler">Reguler</SelectItem>
                                                <SelectItem value="Reguler Pre-Order">Reguler Pre-Order</SelectItem>
                                                <SelectItem value="Konsinyasi">Konsinyasi</SelectItem>
                                            </SelectContent>
                                        </Select>
                                    </div>
                                    <div className="space-y-2 md:col-span-2">
                                        <Label htmlFor="nomor_faktur">Nomor Faktur</Label>
                                        <div className="flex gap-2">
                                            <Input
                                                id="nomor_faktur"
                                                value={pembelianData.nomor_faktur}
                                                onChange={(e) => handleDataAwalChange('nomor_faktur', e.target.value)}
                                                placeholder="Nomor faktur akan di-generate otomatis"
                                                className="flex-1"
                                                readOnly
                                            />
                                            <Button
                                                type="button"
                                                variant="outline"
                                                size="icon"
                                                onClick={() => pembelianData.jenis_pembelian && generateNomorFaktur(pembelianData.jenis_pembelian)}
                                                disabled={!pembelianData.jenis_pembelian || isGeneratingFaktur}
                                                title="Generate ulang nomor faktur"
                                            >
                                                <RefreshCw className={`h-4 w-4 ${isGeneratingFaktur ? 'animate-spin' : ''}`} />
                                            </Button>
                                        </div>
                                        {isGeneratingFaktur && <p className="text-xs text-blue-600">Generating nomor faktur...</p>}
                                    </div>
                                    <div className="space-y-2">
                                        <Label htmlFor="supplier">Supplier</Label>
                                        <Select
                                            value={selectedSupplierId}
                                            onOpenChange={(open) => {
                                                if (open && supplierOptions.length === 0) {
                                                    fetchSuppliers();
                                                }
                                                if (!open) {
                                                    setSearchSupplier('');
                                                }
                                            }}
                                            onValueChange={(value) => {
                                                setSelectedSupplierId(value);
                                                const item = supplierOptions.find((s) => String(s.id) === value);
                                                handleDataAwalChange('supplier', item?.nama || '');
                                                setSearchSupplier('');
                                            }}
                                        >
                                            <SelectTrigger id="supplier" title={selectedSupplier ? (selectedSupplier.kode ? `${selectedSupplier.kode} - ${selectedSupplier.nama}` : selectedSupplier.nama) : ""}>
                                                <SelectValue placeholder="Pilih Supplier">
                                                    {selectedSupplier ? (
                                                        (() => {
                                                            const displayText = selectedSupplier.kode ? `${selectedSupplier.kode} - ${selectedSupplier.nama}` : selectedSupplier.nama;
                                                            return displayText.length > 30 ? `${displayText.substring(0, 30)}...` : displayText;
                                                        })()
                                                    ) : null}
                                                </SelectValue>
                                            </SelectTrigger>
                                            <SelectContent>
                                                <div className="p-2">
                                                    <div className="relative">
                                                        <Search className="absolute top-1/2 left-2 h-4 w-4 -translate-y-1/2 transform text-muted-foreground" />
                                                        <Input
                                                            placeholder="Cari supplier berdasarkan nama/kode..."
                                                            value={searchSupplier}
                                                            onChange={(e) => {
                                                                const val = e.target.value;
                                                                setSearchSupplier(val);
                                                            }}
                                                            className="mb-2 pl-8"
                                                        />
                                                    </div>
                                                    {/* No loading state when using props */}
                                                </div>
                                                {filteredSuppliers.length > 0 ? (
                                                    filteredSuppliers.map((s) => (
                                                        <SelectItem key={s.id} value={String(s.id)}>
                                                            <div className="flex flex-col">
                                                                <div className="font-medium" title={s.nama}>
                                                                    {(() => {
                                                                        const displayText = s.kode ? `${s.kode} - ${s.nama}` : s.nama;
                                                                        return displayText.length > 35 ? `${displayText.substring(0, 35)}...` : displayText;
                                                                    })()}
                                                                </div>
                                                            </div>
                                                        </SelectItem>
                                                    ))
                                                ) : (
                                                    <div className="p-2 text-center text-muted-foreground">
                                                        {searchSupplier ? 'Supplier tidak ditemukan' : 'Tidak ada data supplier'}
                                                    </div>
                                                )}
                                            </SelectContent>
                                        </Select>
                                    </div>
                                    <div className="space-y-2">
                                        <Label htmlFor="no_faktur_supplier">No Faktur Supplier</Label>
                                        <Input
                                            id="no_faktur_supplier"
                                            value={pembelianData.no_faktur_supplier}
                                            onChange={(e) => handleDataAwalChange('no_faktur_supplier', e.target.value)}
                                            placeholder="Nomor faktur supplier"
                                        />
                                    </div>

                                    <div className="space-y-2">
                                        <Label htmlFor="no_po_sp">No PO/SP</Label>
                                        <Input
                                            id="no_po_sp"
                                            value={pembelianData.no_po_sp}
                                            onChange={(e) => handleDataAwalChange('no_po_sp', e.target.value)}
                                            placeholder="Nomor PO/SP"
                                            disabled={pembelianData.jenis_pembelian_tipe === 'Konsinyasi'}
                                        />
                                    </div>
                                    <div className="space-y-2">
                                        <Label htmlFor="no_surat_jalan">No Surat Jalan</Label>
                                        <Input
                                            id="no_surat_jalan"
                                            value={pembelianData.no_surat_jalan}
                                            onChange={(e) => handleDataAwalChange('no_surat_jalan', e.target.value)}
                                            placeholder="Nomor surat jalan"
                                        />
                                    </div>
                                    <div className="space-y-2">
                                        <Label htmlFor="tanggal_terima_barang">Tanggal Terima Barang</Label>
                                        <Input
                                            id="tanggal_terima_barang"
                                            type="date"
                                            value={pembelianData.tanggal_terima_barang}
                                            onChange={(e) => handleDataAwalChange('tanggal_terima_barang', e.target.value)}
                                            className="dark:[&::-webkit-calendar-picker-indicator]:invert"
                                        />
                                    </div>
                                    <div className="space-y-2">
                                        <Label htmlFor="tanggal_faktur">Tanggal Faktur</Label>
                                        <Input
                                            id="tanggal_faktur"
                                            type="date"
                                            value={pembelianData.tanggal_faktur}
                                            onChange={(e) => handleDataAwalChange('tanggal_faktur', e.target.value)}
                                            className="dark:[&::-webkit-calendar-picker-indicator]:invert"
                                        />
                                    </div>
                                    <div className="space-y-2">
                                        <Label htmlFor="tanggal_jatuh_tempo">Tanggal Jatuh Tempo Pembayaran</Label>
                                        <Input
                                            id="tanggal_jatuh_tempo"
                                            type="date"
                                            value={pembelianData.tanggal_jatuh_tempo}
                                            onChange={(e) => handleDataAwalChange('tanggal_jatuh_tempo', e.target.value)}
                                            className="dark:[&::-webkit-calendar-picker-indicator]:invert"
                                            disabled={pembelianData.jenis_pembelian_tipe === 'Konsinyasi'}
                                        />
                                    </div>
                                    <div className="space-y-2">
                                        <Label htmlFor="pajak_ppn">Pajak/PPN (%)</Label>
                                        <Input
                                            id="pajak_ppn"
                                            type="number"
                                            value={pembelianData.pajak_ppn}
                                            onChange={(e) => handleDataAwalChange('pajak_ppn', e.target.value)}
                                            placeholder="0"
                                        />
                                    </div>
                                    <div className="space-y-2">
                                        <Label htmlFor="metode_hna">Metode HNA</Label>
                                        <Select value={pembelianData.metode_hna} onValueChange={(value) => handleDataAwalChange('metode_hna', value)}>
                                            <SelectTrigger>
                                                <SelectValue placeholder="Pilih Metode HNA" />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem value="1">Tanpa PPN Dan Diskon</SelectItem>
                                                <SelectItem value="2">Dengan PPN</SelectItem>
                                                <SelectItem value="3">Dengan Diskon</SelectItem>
                                                <SelectItem value="4">Dengan PPN Dan Diskon</SelectItem>
                                            </SelectContent>
                                        </Select>
                                    </div>
                                    <div className="space-y-2">
                                        <Label htmlFor="diskon_header">Diskon (Header)</Label>
                                        <div className="flex items-center gap-1">
                                            <div className="inline-flex rounded-md border bg-muted">
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant={pembelianData.diskon_header_persen ? "default" : "ghost"}
                                                    aria-pressed={pembelianData.diskon_header_persen}
                                                    className="px-4 h-8 border-0 focus-visible:ring-0 focus-visible:ring-offset-0 whitespace-nowrap justify-center rounded-l-md"
                                                    onClick={() =>
                                                        setPembelianData((prev) => ({ ...prev, diskon_header_persen: true }))
                                                    }
                                                >
                                                    %
                                                </Button>
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant={!pembelianData.diskon_header_persen ? "default" : "ghost"}
                                                    aria-pressed={!pembelianData.diskon_header_persen}
                                                    className="px-4 h-8 border-0 focus-visible:ring-0 focus-visible:ring-offset-0 whitespace-nowrap justify-center rounded-r-md"
                                                    onClick={() =>
                                                        setPembelianData((prev) => ({ ...prev, diskon_header_persen: false }))
                                                    }
                                                >
                                                    Rp
                                                </Button>
                                            </div>

                                            <Input
                                                id="diskon_header"
                                                type="number"
                                                value={pembelianData.diskon_header}
                                                onChange={(e) => handleDataAwalChange('diskon_header', e.target.value)}
                                                placeholder={pembelianData.diskon_header_persen ? 'Masukkan persen (contoh: 10)' : 'Masukkan rupiah (contoh: 10000)'}
                                                className=""
                                            />
                                        </div>
                                    </div>
                                </div>
                            </div>
                        )}

                        {/* Step 3: Detail Pembelian */}
                        {currentStep === 3 && (
                            <div className="space-y-6">
                                <div className="flex items-center justify-between">
                                    <h3 className="text-lg font-semibold">Detail Item Pembelian</h3>
                                    <Dialog open={isModalOpen} onOpenChange={setIsModalOpen}>
                                        <DialogTrigger asChild>
                                            <Button onClick={openAddModal} className="flex items-center gap-2">
                                                <Plus className="h-4 w-4" />
                                                Tambah Item
                                            </Button>
                                        </DialogTrigger>
                                    </Dialog>
                                </div>

                                {/* Table View */}
                                {pembelianDetails.length === 0 ? (
                                    <div className="py-8 text-center text-gray-500">
                                        <ShoppingCart className="mx-auto mb-4 h-12 w-12 text-gray-300" />
                                        <p>Belum ada item pembelian</p>
                                        <p className="text-sm">Klik "Tambah Item" untuk menambah item</p>
                                    </div>
                                ) : (
                                    <Card>
                                        <Table>
                                            <TableHeader>
                                                <TableRow>
                                                    <TableHead className="w-12">No</TableHead>
                                                    <TableHead>Nama {isObatType ? 'Obat' : 'Barang'}</TableHead>
                                                    {isObatType && <TableHead>Kemasan</TableHead>}
                                                    <TableHead>Qty</TableHead>
                                                    <TableHead>Harga Satuan</TableHead>
                                                    <TableHead>Diskon</TableHead>
                                                    <TableHead>Sub Total</TableHead>
                                                    <TableHead className="w-20">Aksi</TableHead>
                                                </TableRow>
                                            </TableHeader>
                                            <TableBody>
                                                {pembelianDetails.map((detail, index) => (
                                                    <TableRow key={detail.id}>
                                                        <TableCell>{index + 1}</TableCell>
                                                        <TableCell>
                                                            <div>
                                                                <div className="font-medium">{detail.nama_obat_alkes || '-'}</div>
                                                                {detail.exp && <div className="text-sm text-gray-500">Exp: {detail.exp}</div>}
                                                            </div>
                                                        </TableCell>
                                                        {isObatType && (
                                                            <TableCell>
                                                                <Badge variant={detail.kemasan_besar ? 'default' : 'secondary'}>
                                                                    {detail.kemasan_besar ? 'Besar' : 'Kecil'}
                                                                </Badge>
                                                            </TableCell>
                                                        )}
                                                        <TableCell>{detail.qty}</TableCell>
                                                        <TableCell>Rp {parseFloat(detail.harga_satuan || '0').toLocaleString('id-ID')}</TableCell>
                                                        <TableCell>{detail.diskon_persen ? `${detail.diskon}%` : `Rp ${detail.diskon}`}</TableCell>
                                                        <TableCell className="font-medium">
                                                            Rp {parseFloat(detail.sub_total || '0').toLocaleString('id-ID')}
                                                        </TableCell>
                                                        <TableCell>
                                                            <div className="flex items-center gap-2">
                                                                <Button
                                                                    variant="outline"
                                                                    size="sm"
                                                                    onClick={() => openEditModal(detail)}
                                                                    className="h-8 w-8 p-0"
                                                                >
                                                                    <FileText className="h-4 w-4" />
                                                                </Button>
                                                                <Button
                                                                    variant="outline"
                                                                    size="sm"
                                                                    onClick={() => removeDetailItem(detail.id)}
                                                                    className="h-8 w-8 p-0 text-red-600 hover:text-red-700"
                                                                >
                                                                    <Trash2 className="h-4 w-4" />
                                                                </Button>
                                                            </div>
                                                        </TableCell>
                                                    </TableRow>
                                                ))}
                                            </TableBody>
                                        </Table>
                                    </Card>
                                )}

                                {/* Modal for Add/Edit Item */}
                                <Dialog open={isModalOpen} onOpenChange={setIsModalOpen}>
                                    <DialogContent className="max-h-[85vh] w-[98vw] max-w-7xl overflow-y-auto sm:max-w-5xl">
                                        <DialogHeader>
                                            <DialogTitle>
                                                {editingItem ? 'Edit Item' : 'Tambah Item'} {isObatType ? 'Obat' : 'Inventaris'}
                                            </DialogTitle>
                                        </DialogHeader>

                                        <div className="space-y-8 p-2">
                                            {isObatType ? (
                                                // Modal UI untuk Obat
                                                <div className="space-y-6">
                                                    {/* Baris 1: Nama Obat dan Kemasan */}
                                                    <div className="grid grid-cols-1 gap-6 md:grid-cols-3">
                                                        <div className="space-y-2">
                                                            <Label>Nama Obat/Alkes</Label>
                                                            <Select
                                                                value={modalData.kode_obat_alkes}
                                                                onOpenChange={(open) => {
                                                                    if (open && obatOptions.length === 0) fetchDaftarObat();
                                                                }}
                                                                onValueChange={(value) => {
                                                                    const item = obatOptions.find((i) => i.kode === value);
                                                                    updateModalData('kode_obat_alkes', value);
                                                                    updateModalData('nama_obat_alkes', item?.nama_dagang || item?.nama || '');
                                                                    // Tetapkan nilai satuan mengikuti data asli (jangan menurunkan jika null)
                                                                    const nilaiBesar = Number(item?.nilai_satuan_besar ?? 0);
                                                                    const nilaiSedang = Number(item?.nilai_satuan_sedang ?? 0);
                                                                    const nilaiKecil = Number(item?.nilai_satuan_kecil ?? 0);

                                                                    updateModalData('nilai_satuan_besar', String(nilaiBesar || 0));
                                                                    updateModalData('nilai_satuan_sedang', String(nilaiSedang || 0));
                                                                    updateModalData('nilai_satuan_kecil', String(nilaiKecil || 0));

                                                                    // Set faktor konversi total (besar -> kecil). Jika kecil tidak ada, gunakan besar*sedang.
                                                                    const konvBs = Math.max(1, nilaiSedang || 1);
                                                                    const konvSk = Math.max(1, nilaiKecil || 1);
                                                                    const totalKonv = Math.max(1, nilaiBesar || 1) * konvBs * konvSk;
                                                                    updateModalData('nilai_konversi_bs', konvBs);
                                                                    updateModalData('nilai_konversi_sk', konvSk);
                                                                    updateModalData('nilai_konversi', totalKonv);

                                                                    // Set default qty pembelian (bukan dari nilai_satuan_*). Default ke 1 jika kosong.
                                                                    if (!modalData.qty || modalData.qty === '0') {
                                                                        updateModalData('qty', '1');
                                                                    }

                                                                    // Atur posisi switch berdasarkan ketersediaan unit: jika kecil tidak ada, aktifkan kanan (sedang/besar)
                                                                    const availAfter = getUnitAvailability({
                                                                        ...(modalData as any),
                                                                        nilai_satuan_besar: String(nilaiBesar || 0),
                                                                        nilai_satuan_sedang: String(nilaiSedang || 0),
                                                                        nilai_satuan_kecil: String(nilaiKecil || 0),
                                                                    } as any);
                                                                    if (!availAfter.hasKecil && availAfter.right) {
                                                                        updateModalData('kemasan_besar', true);
                                                                    } else {
                                                                        updateModalData('kemasan_besar', false);
                                                                    }
                                                                }}
                                                            >
                                                                <SelectTrigger>
                                                                    <SelectValue placeholder="Pilih dari Daftar Obat">
                                                                        {obatOptions.find((opt) => opt.kode === modalData.kode_obat_alkes)
                                                                            ?.nama_dagang ||
                                                                            obatOptions.find((opt) => opt.kode === modalData.kode_obat_alkes)?.nama ||
                                                                            ''}
                                                                    </SelectValue>
                                                                </SelectTrigger>
                                                                <SelectContent>
                                                                    <div className="p-2">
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
                                                                        filteredDabar.map((barang) => (
                                                                            <SelectItem key={barang.id} value={barang.kode}>
                                                                                <div className="flex flex-col">
                                                                                    <div className="font-medium" title={barang.nama}>
                                                                                        {barang.nama.length > 40
                                                                                            ? `${barang.nama.substring(0, 40)}...`
                                                                                            : barang.nama}
                                                                                    </div>
                                                                                </div>
                                                                            </SelectItem>
                                                                        ))
                                                                    ) : (
                                                                        <div className="p-2 text-center text-muted-foreground">
                                                                            {searchObat
                                                                                ? 'Tidak ada obat/alkes ditemukan'
                                                                                : 'Tidak ada data obat/alkes'}
                                                                        </div>
                                                                    )}
                                                                </SelectContent>
                                                            </Select>
                                                            <div className="mt-1 text-xs text-muted-foreground">
                                                                Total: {obatOptions.length} obat/alkes
                                                                {searchObat && (
                                                                    <span className="ml-1">(Ditemukan {filteredDabar.length} obat/alkes)</span>
                                                                )}
                                                            </div>
                                                        </div>
                                                        <div className="space-y-2">
                                                            <Label>Kode Obat/Alkes</Label>
                                                            <Input
                                                                type="text"
                                                                value={modalData.kode_obat_alkes}
                                                                onChange={(e) => updateModalData('kode_obat_alkes', e.target.value)}
                                                                placeholder="Masukkan kode obat"
                                                            />
                                                        </div>
                                                        <div className="space-y-2">
                                                            <Label>Tanggal Expired</Label>
                                                            <Popover open={openExpCalendar} onOpenChange={setOpenExpCalendar}>
                                                                <PopoverTrigger asChild>
                                                                    <Button
                                                                        variant="outline"
                                                                        className="w-full justify-between dark:[&::-webkit-calendar-picker-indicator]:invert"
                                                                    >
                                                                        {modalData.exp
                                                                            ? new Date(modalData.exp).toLocaleDateString('id-ID', {
                                                                                day: '2-digit',
                                                                                month: '2-digit',
                                                                                year: 'numeric',
                                                                            })
                                                                            : 'Pilih tanggal'}
                                                                        <ChevronDown className="h-4 w-4 opacity-50" />
                                                                    </Button>
                                                                </PopoverTrigger>
                                                                <PopoverContent className="w-auto overflow-hidden p-0" align="start">
                                                                    <Calendar
                                                                        mode="single"
                                                                        selected={modalData.exp ? new Date(modalData.exp) : undefined}
                                                                        captionLayout="dropdown"
                                                                        fromYear={new Date().getFullYear()}
                                                                        toYear={new Date().getFullYear() + 50}
                                                                        onSelect={(selectedDate) => {
                                                                            if (selectedDate) {
                                                                                const formattedDate = selectedDate.toISOString().split('T')[0];
                                                                                updateModalData('exp', formattedDate);
                                                                                setExpDate(selectedDate);
                                                                            } else {
                                                                                updateModalData('exp', '');
                                                                                setExpDate(undefined);
                                                                            }
                                                                            setOpenExpCalendar(false);
                                                                        }}
                                                                    />
                                                                </PopoverContent>
                                                            </Popover>
                                                        </div>
                                                    </div>

                                                    {/* Baris 2: Satuan dan Harga */}
                                                    <div className="grid grid-cols-1 gap-6 md:grid-cols-3">
                                                        <div className="space-y-2">
                                                            <Label>Jenis Kemasan</Label>
                                                            {(() => {
                                                                const avail = getUnitAvailability(modalData);
                                                                const leftLabel =
                                                                    avail.left === 'kecil'
                                                                        ? 'Kemasan Kecil'
                                                                        : avail.left === 'sedang'
                                                                            ? 'Kemasan Sedang'
                                                                            : 'Kemasan Besar';
                                                                const rightLabel =
                                                                    avail.right === 'sedang'
                                                                        ? 'Kemasan Sedang'
                                                                        : avail.right === 'besar'
                                                                            ? 'Kemasan Besar'
                                                                            : '';
                                                                const isDisabled = !avail.right; // hanya satu unit tersedia
                                                                const isRightActive = isDisabled ? false : Boolean(modalData.kemasan_besar);
                                                                return (
                                                                    <div className="flex items-center justify-center space-x-4">
                                                                        <span className={isRightActive ? 'text-gray-500' : 'font-medium'}>{leftLabel}</span>
                                                                        <Switch
                                                                            checked={isRightActive}
                                                                            disabled={isDisabled}
                                                                            onCheckedChange={(checked) => {
                                                                                if (!isDisabled) updateModalData('kemasan_besar', checked);
                                                                            }}
                                                                        />
                                                                        {avail.right && (
                                                                            <span className={isRightActive ? 'font-medium' : 'text-gray-500'}>{rightLabel}</span>
                                                                        )}
                                                                    </div>
                                                                );
                                                            })()}
                                                        </div>
                                                        <div className="space-y-2">
                                                            <Label>
                                                                {(() => {
                                                                    const avail = getActiveUnit(modalData);
                                                                    const unitLabel = avail.active === 'kecil' ? 'Kemasan Kecil' : avail.active === 'sedang' ? 'Kemasan Sedang' : 'Kemasan Besar';
                                                                    return `Qty Pembelian (${unitLabel})`;
                                                                })()}
                                                            </Label>
                                                            <Input
                                                                type="number"
                                                                value={modalData.qty}
                                                                onChange={(e) => updateModalData('qty', e.target.value)}
                                                                placeholder="0"
                                                            />
                                                        </div>
                                                        <div className="space-y-2">
                                                            <Label>
                                                                {(() => {
                                                                    const avail = getActiveUnit(modalData);
                                                                    const unitLabel = avail.active === 'kecil' ? 'Kemasan Kecil' : avail.active === 'sedang' ? 'Kemasan Sedang' : 'Kemasan Besar';
                                                                    return `Harga Satuan (${unitLabel})`;
                                                                })()}
                                                            </Label>
                                                            <Input
                                                                type="number"
                                                                value={modalData.harga_satuan}
                                                                onChange={(e) => updateModalData('harga_satuan', e.target.value)}
                                                                placeholder="0"
                                                            />
                                                        </div>
                                                    </div>

                                                    {/* Baris 3: Diskon dan Batch */}
                                                    <div className="grid grid-cols-1 gap-6 md:grid-cols-3">
                                                        <div className="space-y-2">
                                                            <Label>Jenis Diskon</Label>
                                                            <div className="flex items-center justify-center space-x-4">
                                                                <span className={modalData.diskon_persen ? 'text-gray-500' : 'font-medium'}>
                                                                    Rupiah (Rp)
                                                                </span>
                                                                <Switch
                                                                    checked={modalData.diskon_persen}
                                                                    onCheckedChange={(checked) => updateModalData('diskon_persen', checked)}
                                                                />
                                                                <span className={modalData.diskon_persen ? 'font-medium' : 'text-gray-500'}>
                                                                    Persen (%)
                                                                </span>
                                                            </div>
                                                        </div>
                                                        <div className="space-y-2">
                                                            <Label>Diskon ({modalData.diskon_persen ? '%' : 'Rp'})</Label>
                                                            <Input
                                                                type="number"
                                                                value={modalData.diskon}
                                                                onChange={(e) => updateModalData('diskon', e.target.value)}
                                                                placeholder="0"
                                                            />
                                                        </div>
                                                        <div className="space-y-2">
                                                            <Label>Batch</Label>
                                                            <Input
                                                                value={modalData.batch}
                                                                onChange={(e) => updateModalData('batch', e.target.value)}
                                                                placeholder="Batch"
                                                            />
                                                        </div>
                                                    </div>

                                                    {/* Info readonly */}
                                                    <div className="grid grid-cols-1 gap-6 md:grid-cols-3">
                                                        <div className="space-y-2">
                                                            <Label>
                                                                {(() => {
                                                                    const avail = getUnitAvailability(modalData);
                                                                    const smallest = avail.hasKecil ? 'Satuan Kecil' : (avail.hasSedang ? 'Satuan Sedang' : 'Satuan Besar');
                                                                    return `Qty Aktual (${smallest})`;
                                                                })()}
                                                            </Label>
                                                            <Input type="number" value={modalData.qty_aktual || '0'} readOnly />
                                                        </div>
                                                        <div className="space-y-2">
                                                            <Label>
                                                                {(() => {
                                                                    const avail = getUnitAvailability(modalData);
                                                                    const smallest = avail.hasKecil ? 'Satuan Kecil' : (avail.hasSedang ? 'Satuan Sedang' : 'Satuan Besar');
                                                                    return `Harga ${smallest}`;
                                                                })()}
                                                            </Label>
                                                            <Input
                                                                type="number"
                                                                value={modalData.harga_satuan_kecil || '0'}
                                                                readOnly
                                                                className="dark:bg-black"
                                                            />
                                                        </div>
                                                        <div className="space-y-2">
                                                            <Label>Sub Total</Label>
                                                            <Input type="number" value={modalData.sub_total} readOnly className="dark:bg-black" />
                                                        </div>
                                                    </div>
                                                </div>
                                            ) : (
                                                // Modal UI untuk Inventaris
                                                <div className="grid grid-cols-1 gap-6 md:grid-cols-3">
                                                    <div className="space-y-2">
                                                        <Label>Barang Inventaris</Label>
                                                        <Select
                                                            value={modalData.kode_obat_alkes}
                                                            onOpenChange={(open) => {
                                                                if (open && inventarisOptions.length === 0) fetchDaftarInventaris();
                                                            }}
                                                            onValueChange={(value) => {
                                                                const item = inventarisOptions.find((i) => (i.kode_barang || String(i.id)) === value);
                                                                const kodeValue = value || '';
                                                                updateModalData('kode_obat_alkes', kodeValue);
                                                                updateModalData('nama_obat_alkes', item?.nama_barang || '');
                                                                // Set default qty to 1 for inventaris
                                                                updateModalData('qty', '1');
                                                            }}
                                                        >
                                                            <SelectTrigger>
                                                                <SelectValue placeholder="Pilih barang dari Daftar Inventaris" />
                                                            </SelectTrigger>
                                                            <SelectContent>
                                                                <div className="relative">
                                                                    <div className="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                                                                        <Search className="h-4 w-4 text-gray-400" />
                                                                    </div>
                                                                    <Input
                                                                        placeholder="Cari barang..."
                                                                        className="rounded-none border-x-0 border-t-0 border-b py-2 pr-10 pl-10 focus-visible:ring-0 focus-visible:ring-offset-0"
                                                                        value={searchInventaris}
                                                                        onChange={(e) => setSearchInventaris(e.target.value)}
                                                                    />
                                                                    {searchInventaris && (
                                                                        <Button
                                                                            type="button"
                                                                            variant="ghost"
                                                                            size="sm"
                                                                            className="absolute inset-y-0 right-0 h-full px-3 py-2 hover:bg-transparent"
                                                                            onClick={(e) => {
                                                                                e.preventDefault();
                                                                                setSearchInventaris('');
                                                                            }}
                                                                        >
                                                                            <RefreshCw className="h-4 w-4 text-gray-400" />
                                                                        </Button>
                                                                    )}
                                                                </div>
                                                                <div className="border-b px-2 py-1 text-xs text-muted-foreground">
                                                                    Menampilkan {filteredInventaris.length} dari {inventarisOptions?.length || 0}{' '}
                                                                    barang
                                                                </div>
                                                                {filteredInventaris.length > 0 ? (
                                                                    filteredInventaris.map((opt) => {
                                                                        const displayText =
                                                                            (opt.kode_barang ? opt.kode_barang + ' - ' : '') + opt.nama_barang;
                                                                        const isTruncated = displayText.length > 50;
                                                                        const truncatedText = isTruncated
                                                                            ? displayText.substring(0, 50) + '...'
                                                                            : displayText;
                                                                        return (
                                                                            <SelectItem
                                                                                key={opt.id}
                                                                                value={opt.kode_barang || String(opt.id)}
                                                                                title={isTruncated ? displayText : undefined}
                                                                            >
                                                                                {truncatedText}
                                                                            </SelectItem>
                                                                        );
                                                                    })
                                                                ) : (
                                                                    <div className="px-4 py-2 text-sm text-muted-foreground">
                                                                        {searchInventaris ? 'Tidak ada barang yang cocok' : 'Tidak ada data barang'}
                                                                    </div>
                                                                )}
                                                            </SelectContent>
                                                        </Select>
                                                    </div>
                                                    <div className="space-y-2">
                                                        <Label>Qty Pembelian (pcs)</Label>
                                                        <Input
                                                            type="number"
                                                            value={modalData.qty}
                                                            onChange={(e) => updateModalData('qty', e.target.value)}
                                                            placeholder="0"
                                                        />
                                                    </div>
                                                    <div className="space-y-2">
                                                        <Label>Harga Pembelian (Rp)</Label>
                                                        <Input
                                                            type="number"
                                                            value={modalData.harga_satuan}
                                                            onChange={(e) => updateModalData('harga_satuan', e.target.value)}
                                                            placeholder="0"
                                                        />
                                                    </div>
                                                    <div className="space-y-2">
                                                        <Label>Lokasi Barang</Label>
                                                        <Input
                                                            value={modalData.lokasi || ''}
                                                            onChange={(e) => updateModalData('lokasi', e.target.value)}
                                                            placeholder="Contoh: Gudang A / Ruang 101"
                                                        />
                                                    </div>
                                                    <div className="space-y-2">
                                                        <Label>Kondisi Barang</Label>
                                                        <Select
                                                            value={modalData.kondisi || 'Baik'}
                                                            onValueChange={(value) => updateModalData('kondisi', value as any)}
                                                        >
                                                            <SelectTrigger>
                                                                <SelectValue placeholder="Pilih kondisi" />
                                                            </SelectTrigger>
                                                            <SelectContent>
                                                                <SelectItem value="Baik">Baik</SelectItem>
                                                                <SelectItem value="Rusak Ringan">Rusak Ringan</SelectItem>
                                                                <SelectItem value="Rusak Sedang">Rusak Sedang</SelectItem>
                                                                <SelectItem value="Rusak Berat">Rusak Berat</SelectItem>
                                                            </SelectContent>
                                                        </Select>
                                                    </div>
                                                    <div className="space-y-2">
                                                        <Label>Tanggal Akhir Penggunaan</Label>
                                                        <Popover open={openExpCalendar} onOpenChange={setOpenExpCalendar}>
                                                            <PopoverTrigger asChild>
                                                                <Button
                                                                    variant="outline"
                                                                    className="w-full justify-between dark:[&::-webkit-calendar-picker-indicator]:invert"
                                                                >
                                                                    {modalData.exp
                                                                        ? new Date(modalData.exp).toLocaleDateString('id-ID', {
                                                                            day: '2-digit',
                                                                            month: '2-digit',
                                                                            year: 'numeric',
                                                                        })
                                                                        : 'Pilih tanggal'}
                                                                    <ChevronDown className="h-4 w-4 opacity-50" />
                                                                </Button>
                                                            </PopoverTrigger>
                                                            <PopoverContent className="w-auto overflow-hidden p-0" align="start">
                                                                <Calendar
                                                                    mode="single"
                                                                    selected={modalData.exp ? new Date(modalData.exp) : undefined}
                                                                    captionLayout="dropdown"
                                                                    fromYear={new Date().getFullYear()}
                                                                    toYear={new Date().getFullYear() + 50}
                                                                    onSelect={(selectedDate) => {
                                                                        if (selectedDate) {
                                                                            const formattedDate = selectedDate.toISOString().split('T')[0];
                                                                            updateModalData('exp', formattedDate);
                                                                            setExpDate(selectedDate);
                                                                        } else {
                                                                            updateModalData('exp', '');
                                                                            setExpDate(undefined);
                                                                        }
                                                                        setOpenExpCalendar(false);
                                                                    }}
                                                                />
                                                            </PopoverContent>
                                                        </Popover>
                                                        <p className="text-xs text-muted-foreground">Default 5 tahun dari hari ini</p>
                                                    </div>
                                                    <div className="space-y-2">
                                                        <Label>Batch</Label>
                                                        <Input
                                                            value={modalData.batch}
                                                            onChange={(e) => updateModalData('batch', e.target.value)}
                                                            placeholder="Batch"
                                                        />
                                                    </div>
                                                    <div className="space-y-2">
                                                        <Label>Tanggal Pembelian</Label>
                                                        <Input
                                                            type="date"
                                                            value={modalData.tanggal_pembelian || pembelianData.tgl_pembelian}
                                                            onChange={(e) => updateModalData('tanggal_pembelian', e.target.value)}
                                                            className="dark:[&::-webkit-calendar-picker-indicator]:invert"
                                                        />
                                                    </div>
                                                    <div className="space-y-2 md:col-span-2">
                                                        <Label>Deskripsi Barang</Label>
                                                        <Textarea
                                                            value={modalData.deskripsi_barang || ''}
                                                            onChange={(e) => updateModalData('deskripsi_barang', e.target.value)}
                                                            placeholder="Deskripsi atau catatan barang"
                                                        />
                                                    </div>
                                                    <div className="space-y-2">
                                                        <Label>Sub Total</Label>
                                                        <Input type="number" value={modalData.sub_total} readOnly className="dark:bg-black" />
                                                    </div>
                                                </div>
                                            )}

                                            {/* Modal Actions */}
                                            <div className="flex justify-end gap-4 pt-4">
                                                <Button variant="outline" onClick={closeModal}>
                                                    Batal
                                                </Button>
                                                <Button onClick={saveModalData}>{editingItem ? 'Update' : 'Tambah'} Item</Button>
                                            </div>
                                        </div>
                                    </DialogContent>
                                </Dialog>

                                <Separator />
                                {/* Data Pelengkap */}
                                <div className="space-y-4">
                                    <h3 className="text-lg font-semibold">Data Pelengkap</h3>
                                    <div className="grid grid-cols-1 gap-6 md:grid-cols-3">
                                        <div className="space-y-2">
                                            <Label htmlFor="penerima_barang">Penerima Barang *</Label>
                                            <Input
                                                id="penerima_barang"
                                                value={pembelianData.penerima_barang}
                                                onChange={(e) => handleDataAwalChange('penerima_barang', e.target.value)}
                                                placeholder="Nama penerima barang"
                                            />
                                        </div>
                                        <div className="space-y-2">
                                            <Label htmlFor="materai">Materai</Label>
                                            <Select value={pembelianData.materai} onValueChange={(value) => handleDataAwalChange('materai', value)}>
                                                <SelectTrigger>
                                                    <SelectValue placeholder="Pilih :" />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    <SelectItem value="0">0</SelectItem>
                                                    <SelectItem value="3000">3.000</SelectItem>
                                                    <SelectItem value="6000">6.000</SelectItem>
                                                    <SelectItem value="10000">10.000</SelectItem>
                                                </SelectContent>
                                            </Select>
                                        </div>
                                        <div className="space-y-2">
                                            <Label htmlFor="koreksi">Koreksi</Label>
                                            <Input
                                                id="koreksi"
                                                type="number"
                                                value={pembelianData.koreksi}
                                                onChange={(e) => handleDataAwalChange('koreksi', e.target.value)}
                                                placeholder="0"
                                            />
                                        </div>
                                    </div>
                                </div>
                                {/* Summary */}
                                {pembelianDetails.length > 0 && (
                                    <>
                                        <Card>
                                            <CardHeader>
                                                <CardTitle className="text-lg">Ringkasan Pembelian</CardTitle>
                                            </CardHeader>
                                            <CardContent>
                                                <div className="space-y-3">
                                                    <div className="flex justify-between">
                                                        <span>Sub Total:</span>
                                                        <span className="font-medium" id="sub_total_keseluruhan">
                                                            Rp {parseFloat(pembelianData.sub_total || '0').toLocaleString('id-ID')}
                                                        </span>
                                                    </div>
                                                    <div className="flex justify-between">
                                                        <span>
                                                            {pembelianData.diskon_header_persen
                                                                ? `Diskon Header (${pembelianData.diskon_header || '0'}%)`
                                                                : `Diskon Header (Rp ${parseFloat(pembelianData.diskon_header || '0').toLocaleString('id-ID')})`}
                                                        </span>
                                                        <span className="font-medium text-red-600">
                                                            {(() => {
                                                                const sub = parseFloat(pembelianData.sub_total || '0') || 0;
                                                                const hdr = parseFloat(pembelianData.diskon_header || '0') || 0;
                                                                const nominal = pembelianData.diskon_header_persen ? sub * (hdr / 100) : hdr;
                                                                return `Rp ${nominal.toLocaleString('id-ID')}`;
                                                            })()}
                                                        </span>
                                                    </div>
                                                    <div className="flex justify-between">
                                                        <span>Total Diskon Item:</span>
                                                        <span className="font-medium text-red-600" id="diskon_total_keseluruhan">
                                                            Rp {parseFloat(pembelianData.total_diskon || '0').toLocaleString('id-ID')}
                                                        </span>
                                                    </div>
                                                    <div className="flex justify-between">
                                                        <span>PPN ({pembelianData.pajak_ppn}%):</span>
                                                        <span className="font-medium" id="ppn_total_keseluruhan">
                                                            Rp {parseFloat(pembelianData.ppn_total || '0').toLocaleString('id-ID')}
                                                        </span>
                                                    </div>
                                                    <div className="flex justify-between">
                                                        <span>Materai:</span>
                                                        <span className="font-medium">
                                                            Rp {parseInt(pembelianData.materai || '0').toLocaleString('id-ID')}
                                                        </span>
                                                    </div>
                                                    <div className="flex justify-between">
                                                        <span>Koreksi:</span>
                                                        <span className="font-medium">
                                                            Rp {parseInt(pembelianData.koreksi || '0').toLocaleString('id-ID')}
                                                        </span>
                                                    </div>
                                                    <Separator />
                                                    <div className="flex justify-between text-lg font-bold">
                                                        <span>Total Keseluruhan:</span>
                                                        <span id="total_keseluruhan" className="text-blue-600">
                                                            Rp {parseFloat(pembelianData.total || '0').toLocaleString('id-ID')}
                                                        </span>
                                                    </div>
                                                </div>
                                            </CardContent>
                                        </Card>
                                    </>
                                )}
                            </div>
                        )}
                    </CardContent>
                </Card>

                {/* Navigation Buttons */}
                <div className="mt-8 flex justify-between">
                    <Button variant="outline" onClick={prevStep} disabled={currentStep === 1} className="flex items-center gap-2">
                        <ArrowLeft className="h-4 w-4" />
                        Sebelumnya
                    </Button>

                    {currentStep < 3 ? (
                        <Button onClick={nextStep} className="flex items-center gap-2">
                            Selanjutnya
                            <ArrowRight className="h-4 w-4" />
                        </Button>
                    ) : (
                        <Button onClick={handleSubmit} className="flex items-center gap-2">
                            <FileText className="h-4 w-4" />
                            Simpan Pembelian
                        </Button>
                    )}
                </div>
            </div>
        </AppLayout>
    );
}
