import CpptTimeline from '@/components/CpptTimeline';
// Import RichTextEditor component
import { RichTextEditor } from '@/components/RichTextEditor';
import {
    AlertDialog,
    AlertDialogAction,
    AlertDialogCancel,
    AlertDialogContent,
    AlertDialogDescription,
    AlertDialogFooter,
    AlertDialogHeader,
    AlertDialogTitle,
} from '@/components/ui/alert-dialog';
import { Button } from '@/components/ui/button';
import { Command, CommandEmpty, CommandGroup, CommandItem, CommandList } from '@/components/ui/command';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import AiAssistantWidget from '@/components/AiAssistantWidget';
import AppLayout from '@/layouts/app-layout';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { type BreadcrumbItem } from '@/types';
import { cn } from '@/lib/utils';
import { Head, router, usePage } from '@inertiajs/react';
import { Check, ChevronsUpDown, FileText, Pencil, Search, Trash2, Edit, ArrowUp, ArrowDown, CheckCircle, ChevronDown, XCircle } from 'lucide-react';
import React, { useEffect, useMemo, useRef, useState } from 'react';
import { toast } from 'sonner';

interface PatientData {
    nomor_rm: string;
    nama: string;
    nomor_register: string;
    jenis_kelamin: string;
    penjamin: string;
    tanggal_lahir: string;
    umur: string;
    pst_prol?: string;
    pst_prb?: string;
    pasien?: {
        nama: string;
        tanggal_lahir: string;
        umur: string;
        kelamin?: {
            nama: string;
        };
    };
    pendaftaran?: {
        penjamin?: {
            nama: string;
        };
        poli?: {
            nama: string;
        };
        unit?: {
            nama: string;
        };
        ruang?: {
            nama: string;
        };
        klinik?: {
            nama: string;
        };
    };
    poli?: {
        nama: string;
    };
    unit?: {
        nama: string;
    };
    ruang?: {
        nama: string;
    };
    klinik?: {
        nama: string;
    };
}

interface SoapDokterData {
    no_rawat?: string;
    kode_tindakan?: string;
    umur?: string;
    sistol?: string;
    distol?: string;
    tensi?: string;
    suhu?: string;
    nadi?: string;
    rr?: string;
    tinggi?: string;
    berat?: string;
    spo2?: string;
    lingkar_perut?: string;
    nilai_bmi?: string;
    status_bmi?: string;
    jenis_alergi: string[];
    alergi: string[];
    eye?: string;
    verbal?: string;
    motorik?: string;
    kesadaran?: string;
    htt?: string;
    anamnesa?: string;
    assesmen?: string;
    plan?: string;
    resep_obat?: string;
    jenis_tindakan?: string;
    jenis_pelaksana?: string;
    harga?: string;
    jenis_diet?: string;
    jenis_diet_makanan?: string;
    jenis_diet_makanan_tidak?: string;
    diet?: {
        jenis_diet?: string;
        jenis_diet_makanan?: string;
        jenis_diet_makanan_tidak?: string;
    };
    odontogram?: string;
    Decayed?: string;
    Missing?: string;
    Filled?: string;
    Oclusi?: string;
    Palatinus?: string;
    Mandibularis?: string;
    Platum?: string;
    Diastema?: string;
    Anomali?: string;
    toothDiagnosis?: string;
    toothProcedure?: string;
    tableData?: any[];
}

interface GcsEye {
    id: number;
    nama: string;
    skor: string;
}

interface GcsVerbal {
    id: number;
    nama: string;
    skor: string;
}

interface GcsMotorik {
    id: number;
    nama: string;
    skor: string;
}

interface GcsKesadaran {
    id: number;
    nama: string;
    skor: string;
}

interface HttPemeriksaan {
    id: number;
    nama_pemeriksaan: string;
    htt_subpemeriksaans: Array<{
        id: number;
        nama: string;
    }>;
}

interface Icd10 {
    kode: string;
    nama: string;
}

interface Icd9 {
    kode: string;
    nama: string;
}

interface IcdData {
    id?: number;
    kode_icd10?: string;
    nama_icd10?: string;
    priority_icd10?: string;
    kode_icd9?: string;
    nama_icd9?: string;
}

interface JenisDiet {
    id: number;
    nama: string;
}

interface Makanan {
    id: number;
    nama: string;
}

interface TindakanData {
    id: number;
    kode: string;
    nama: string;
    kategori: string;
    tarif_dokter: string;
    tarif_perawat: string;
    tarif_total: string;
    /** Harga terresolusi dari matriks tarif (ada hanya bila sumber 'matriks'). */
    harga_matriks?: number | null;
    sumber_tarif?: 'matriks' | 'master';
    nomor_sk?: string | null;
    tanggal_sk?: string | null;
}

interface TindakanItem {
    kode: string;
    nama: string;
    kategori?: string;
    pelaksana: string;
    harga: number;
}

interface ExistingDietData {
    id: number;
    jenis_diet: string;
    jenis_diet_makanan: string;
    jenis_diet_makanan_tidak: string;
}

interface ToothElement {
    id: string;
    toothNumber: string;
    diagnosis: string;
    diagnosisName: string;
    procedure: string;
    procedureName: string;
}

interface AlergiData {
    id: number;
    kode: string;
    jenis_alergi: string;
    nama: string;
}

interface PageProps {
    pelayanan: PatientData;
    soap_dokter?: SoapDokterData;
    so_perawat?: any;
    existing_diet_data: ExistingDietData[];
    alergi_data: AlergiData[];
    penggunaan_obat?: Array<{ id: number; nama: string }>;
    gcs_eye: GcsEye[];
    gcs_verbal: GcsVerbal[];
    gcs_motorik: GcsMotorik[];
    gcs_kesadaran: GcsKesadaran[];
    htt_pemeriksaan: HttPemeriksaan[];
    icd10: Icd10[];
    icd9: Icd9[];
    jenis_diet: JenisDiet[];
    makanan: Makanan[];
    tindakan: TindakanData[];
    norawat: string;
    saved_icd10?: Array<{ kode: string; nama: string; priority?: string }>;
    saved_icd9?: Array<{ kode: string; nama: string; priority?: string }>;
    tindakan_list_saved?: Array<{ kode: string; nama: string; kategori?: string; pelaksana?: string; harga?: string | number }>;
    obat_saved?: Array<{ penanda?: string; nama_obat?: string; instruksi?: string; signa?: string; satuan_gudang?: string; penggunaan?: string }>;
    existing_odontogram_data?: Array<{ id: number; tooth_number: string; diagnosis_code: string; diagnosis_name: string; procedure_code?: string; procedure_name?: string }>;
    errors?: Record<string, string>;
    flash?: {
        success?: string;
        error?: string;
    };
}

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Pelayanan', href: '/pelayanan/soap-dokter' },
    { title: 'SOAP Dokter', href: '/pelayanan/soap-dokter' },
    { title: 'Pemeriksaan', href: '' },
];

export default function PemeriksaanSoapDokter() {
    // Ambil props Inertia di top-level (hindari memanggil hooks di dalam effect/initializer)
    const page = usePage();
    const inertiaProps = page.props as any;

    const {
        pelayanan,
        soap_dokter,
        so_perawat,
        existing_diet_data,
        alergi_data,
        penggunaan_obat,
        gcs_eye,
        gcs_verbal,
        gcs_motorik,
        gcs_kesadaran,
        htt_pemeriksaan,
        icd10,
        icd9,
        jenis_diet,
        makanan,
        tindakan,
        norawat,
        saved_icd10,
        saved_icd9,
        tindakan_list_saved,
        obat_saved,
        existing_odontogram_data,
        errors,
    } = usePage().props as unknown as PageProps;

    const [activeTab, setActiveTab] = useState('subyektif');
    const [cpptEntries, setCpptEntries] = useState<any[]>([]);
    const [cpptLoading, setCpptLoading] = useState(false);

    const truncate = (text: string, max: number = 30): string => {
        if (!text) return '';
        const s = String(text);
        return s.length > max ? s.slice(0, max) + '...' : s;
    };

    // Function to check if patient is registered in dental clinic
    const isDentalClinic = () => {
        // Check poli field specifically
        const poliNama = pelayanan?.poli?.nama || pelayanan?.pendaftaran?.poli?.nama;

        if (poliNama) {
            const lowerPoli = poliNama.toLowerCase();
            const isDental = lowerPoli.includes('gigi') ||
                lowerPoli.includes('dental') ||
                lowerPoli.includes('mulut') ||
                lowerPoli.includes('oral');
            return isDental;
        }

        // Fallback: check if any field contains dental-related keywords
        const allValues = Object.values(pelayanan || {});
        const stringValues = allValues.filter(value => typeof value === 'string');

        return stringValues.some(value => {
            const lowerValue = (value as string).toLowerCase();
            return lowerValue.includes('gigi') ||
                lowerValue.includes('dental') ||
                lowerValue.includes('mulut') ||
                lowerValue.includes('oral');
        });
    };

    // Load CPPT data when CPPT tab is accessed
    const loadCpptData = async () => {
        if (!pelayanan?.nomor_rm) return;

        setCpptLoading(true);
        try {
            const response = await fetch(`/api/pelayanan/cppt/timeline/${pelayanan.nomor_rm}`, {
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            });

            if (response.ok) {
                const data = await response.json();
                setCpptEntries(data.entries || []);
            } else {
                console.error('Failed to load CPPT data');
            }
        } catch (error) {
            console.error('Error loading CPPT data:', error);
        } finally {
            setCpptLoading(false);
        }
    };

    // Load CPPT data when CPPT tab is selected
    useEffect(() => {
        if (activeTab === 'cppt') {
            loadCpptData();
        }
    }, [activeTab, pelayanan?.nomor_rm]);

    // Fetch penggunaanOptions (Waktu Minum) from API
    useEffect(() => {
        const fetchPenggunaanObat = async () => {
            try {
                const response = await fetch('/api/master/penggunaan-obat');
                if (response.ok) {
                    const data = await response.json();
                    setPenggunaanOptions(data);
                }
            } catch (error) {
                console.error('Error fetching penggunaan obat:', error);
            }
        };
        fetchPenggunaanObat();
    }, []);

    // Fetch satuanBarang from API
    useEffect(() => {
        const fetchSatuanBarang = async () => {
            try {
                const response = await fetch('/api/master/satuan-barang');
                if (response.ok) {
                    const data = await response.json();
                    setSatuanBarang(data);
                }
            } catch (error) {
                console.error('Error fetching satuan barang:', error);
            }
        };
        fetchSatuanBarang();
    }, []);

    // Opsi jenis alergi unik dan detail alergi terfilter (dideklarasikan setelah formData)

    const [formData, setFormData] = useState<SoapDokterData>(() => {
        const p = so_perawat as any;
        const composeTensi = (s: string, d: string, t: string) => {
            if (t && t.trim() !== '') return t;
            if (s && d) return `${s}/${d}`;
            return '';
        };
        return {
            no_rawat: soap_dokter?.no_rawat || pelayanan?.nomor_register || '',
            sistol: soap_dokter?.sistol || (p?.sistol ? String(p.sistol) : ''),
            distol: soap_dokter?.distol || (p?.distol ? String(p.distol) : ''),
            tensi: soap_dokter?.tensi || composeTensi(p?.sistol || '', p?.distol || '', p?.tensi || ''),
            suhu: soap_dokter?.suhu || (p?.suhu ? String(p.suhu) : ''),
            nadi: soap_dokter?.nadi || (p?.nadi ? String(p.nadi) : ''),
            rr: soap_dokter?.rr || (p?.rr ? String(p.rr) : ''),
            tinggi: soap_dokter?.tinggi || (p?.tinggi ? String(p.tinggi) : ''),
            berat: soap_dokter?.berat || (p?.berat ? String(p.berat) : ''),
            spo2: soap_dokter?.spo2 || (p?.spo2 ? String(p.spo2) : ''),
            lingkar_perut: soap_dokter?.lingkar_perut || (p?.lingkar_perut ? String(p.lingkar_perut) : ''),
            nilai_bmi: soap_dokter?.nilai_bmi || (p?.nilai_bmi ? String(p.nilai_bmi) : ''),
            status_bmi: soap_dokter?.status_bmi || (p?.status_bmi ? String(p.status_bmi) : ''),
            jenis_alergi: Array.isArray((soap_dokter as any)?.jenis_alergi)
                ? ((soap_dokter as any).jenis_alergi as string[])
                : coerceToStringArray(p?.jenis_alergi),
            alergi: Array.isArray((soap_dokter as any)?.alergi)
                ? ((soap_dokter as any).alergi as string[])
                : coerceToStringArray(p?.alergi),
            eye: soap_dokter?.eye || (p?.eye !== undefined && p?.eye !== null ? String(p.eye) : ''),
            verbal: soap_dokter?.verbal || (p?.verbal !== undefined && p?.verbal !== null ? String(p.verbal) : ''),
            motorik: soap_dokter?.motorik || (p?.motorik !== undefined && p?.motorik !== null ? String(p.motorik) : ''),
            kesadaran: soap_dokter?.kesadaran || p?.kesadaran || '',
            htt: soap_dokter?.htt || '',
            anamnesa: soap_dokter?.anamnesa || '',
            assesmen: soap_dokter?.assesmen || '',
            plan: soap_dokter?.plan || '',
            odontogram: soap_dokter?.odontogram || '',
            Decayed: soap_dokter?.Decayed || '',
            Missing: soap_dokter?.Missing || '',
            Filled: soap_dokter?.Filled || '',
            Oclusi: soap_dokter?.Oclusi || '',
            Palatinus: soap_dokter?.Palatinus || '',
            Mandibularis: soap_dokter?.Mandibularis || '',
            Platum: soap_dokter?.Platum || '',
            Diastema: soap_dokter?.Diastema || '',
            Anomali: soap_dokter?.Anomali || '',
            tableData: (soap_dokter?.tableData && Array.isArray(soap_dokter.tableData) ? soap_dokter.tableData : p?.tableData || []) as any[],
        };
    });

    // Opsi jenis alergi unik dan detail alergi terfilter
    const jenisAlergiOptions: string[] = useMemo(() => {
        if (!Array.isArray(alergi_data)) return [] as string[];
        const set = new Set<string>();
        for (const item of alergi_data) {
            const j = (item?.jenis_alergi || '').trim();
            if (j) set.add(j);
        }
        return Array.from(set);
    }, [alergi_data]);

    const detailAlergiOptions: AlergiData[] = useMemo(() => {
        if (!Array.isArray(alergi_data)) return [] as AlergiData[];
        const jenisList = Array.isArray(formData.jenis_alergi) ? formData.jenis_alergi : [];
        if (jenisList.length === 0) return [] as AlergiData[];
        return alergi_data.filter((item) => jenisList.includes((item?.jenis_alergi || '').trim()));
    }, [alergi_data, formData.jenis_alergi]);

    // Confirm dialog state & helpers (mirror perawat)
    type ConfirmOptions = { title?: string; description?: string; confirmText?: string; cancelText?: string };
    const [confirmOpen, setConfirmOpen] = useState(false);
    const [confirmOpts, setConfirmOpts] = useState<ConfirmOptions>({});
    const confirmResolverRef = useRef<((value: boolean) => void) | undefined>(undefined);
    const confirmButtonRef = useRef<HTMLButtonElement>(null);
    useEffect(() => {
        if (confirmOpen) {
            setTimeout(() => confirmButtonRef.current?.focus(), 100);
        }
    }, [confirmOpen]);
    const confirm = (options: ConfirmOptions) => {
        setConfirmOpts({ cancelText: 'Tidak', confirmText: 'Ya', ...options });
        setConfirmOpen(true);
        return new Promise<boolean>((resolve) => {
            confirmResolverRef.current = resolve;
        });
    };
    const handleConfirmCancel = () => {
        if (confirmResolverRef.current) {
            confirmResolverRef.current(false);
            confirmResolverRef.current = undefined;
        }
        setConfirmOpen(false);
    };
    const handleConfirmOk = () => {
        if (confirmResolverRef.current) {
            confirmResolverRef.current(true);
            confirmResolverRef.current = undefined;
        }
        setConfirmOpen(false);
    };

    // ICD state
    const [icdData, setIcdData] = useState<IcdData>({
        kode_icd10: '',
        nama_icd10: '',
        priority_icd10: '',
        kode_icd9: '',
        nama_icd9: '',
    });

    // ICD lists
    const [icd10List, setIcd10List] = useState<IcdData[]>([]);
    const [icd9List, setIcd9List] = useState<IcdData[]>([]);

    // Keluhan state
    const [keluhan, setKeluhan] = useState('');
    const [durasi, setDurasi] = useState('');
    const [durasiUnit, setDurasiUnit] = useState('Hari');
    const [keluhanList, setKeluhanList] = useState<Array<{ keluhan: string; durasi: string }>>([]);

    // HTT state
    const [httItems, setHttpItems] = useState<Array<{ pemeriksaan: string; subPemeriksaan: string; detail: string; pemeriksaanId?: string; subPemeriksaanId?: string }>>([]);
    const [selectedHtt, setSelectedHtt] = useState('');
    const [selectedSubHtt, setSelectedSubHtt] = useState('');
    const [httDetailText, setHttDetailText] = useState('');
    const [httOptions, setHttOptions] = useState<HttPemeriksaan[]>(htt_pemeriksaan || []);
    const [subOptions, setSubOptions] = useState<Array<{ id: number; nama: string }>>([]);
    const [editingHttIndex, setEditingHttIndex] = useState<number | null>(null);

    // Obat interface untuk data dari API
    interface Obat {
        kode_obat_alkes: string;
        nama_obat_alkes: string;
        total_stok: number;
        kode: string | null;
        nama: string | null;
        satuan: string | null;
        satuan_kecil: string | null;
        satuan_sedang: string | null;
        nilai_satuan_sedang: number | null;
        satuan_besar: string | null;
        nilai_satuan_besar: number | null;
    }

    // Interface untuk obat yang sudah ada di list
    interface ObatInList {
        nama_obat: string;
        jumlah: string;
        jumlah_diberikan: string;
        satuan_gudang: string;
        // satuan_signa: string; // DEPRECATED: gunakan satuan_gudang saja
        instruksi: string;
        signa: string;
        penggunaan: string;
        dtd: string;
        dtd_satuan: string;
        dtd_mode: 'DTD' | 'NON DTD';
        racik: boolean;
        racikan_id: number | null;
        nama_racikan: string;
        // Signa deskriptif fields
        signa_deskriptif: string;
        signa_frekuensi_obat: string; // Berapa kali minum obat
        signa_frekuensi_hari: string; // Per berapa hari (sehari/2 hari/dll)
        signa_dosis: string;
        signa_durasi: string;
        signa_durasi_satuan: string | null;
    }

    // Obat state
    const [obatData, setObatData] = useState<{
        nama_obat: string;
        jumlah: string;
        instruksi: string;
        signa: string;
        satuan_gudang: string;
        penggunaan: string;
        dtd: string;
        dtd_satuan: string;
        jumlah_diberikan: string;
        dtd_mode: string;
        racik: boolean;
        racikan_id: number | null;
        nama_racikan: string;
        signa_frekuensi_obat: string;
        signa_frekuensi_hari: string;
        signa_dosis: string;
        signa_durasi: string;
        signa_durasi_satuan: string | null;
        signa_deskriptif: string;
    }>({
        nama_obat: '',
        jumlah: '',
        instruksi: '',
        signa: '',
        satuan_gudang: '',
        // satuan_signa: '', // DEPRECATED: gunakan satuan_gudang saja
        penggunaan: '',
        dtd: '',
        dtd_satuan: '',
        jumlah_diberikan: '',
        dtd_mode: 'NON DTD',
        racik: false,
        racikan_id: null,
        nama_racikan: '',
        // Signa deskriptif (untuk racikan)
        signa_frekuensi_obat: '', // "2" (2 kali)
        signa_frekuensi_hari: '1', // "1" (sehari) - default 1
        signa_dosis: '', // "1"
        signa_durasi: '', // "7" - OPSIONAL
        signa_durasi_satuan: null, // null / "Hari" / "Minggu" / "Bulan" - OPSIONAL, default null
        signa_deskriptif: '', // Full descriptive signa text
    });

    const [obatList, setObatList] = useState<ObatInList[]>([]);
    const [obatSearchOpen, setObatSearchOpen] = useState(false);
    const [obatSearchValue, setObatSearchValue] = useState('');
    const obatSearchTimeoutRef = useRef<NodeJS.Timeout | null>(null);
    const [obatTersedia, setObatTersedia] = useState<Array<{
        kode_obat_alkes: string;
        nama_obat_alkes: string;
        total_stok: number;
        kode: string | null;
        nama: string | null;
        satuan: string | null;
        satuan_kecil: string | null;
        satuan_sedang: string | null;
        nilai_satuan_sedang: number | null;
        satuan_besar: string | null;
        nilai_satuan_besar: number | null;
    }>>([]);
    const [instruksiObat, setInstruksiObat] = useState<Array<{ id: number; nama: string }>>([]);
    const [penggunaanOptions, setPenggunaanOptions] = useState<Array<{ id: number; nama: string }>>([]);
    const [satuanBarang, setSatuanBarang] = useState<Array<{ id: number; nama: string }>>([]);
    const [loadingObat, setLoadingObat] = useState(false);
    const [editIndexObat, setEditIndexObat] = useState<number | null>(null);
    const [obatMode, setObatMode] = useState<'RACIK' | 'NON_RACIK'>('NON_RACIK');
    const [pendingRacikanItems, setPendingRacikanItems] = useState<Array<typeof obatData>>([]);
    const [currentRacikanId, setCurrentRacikanId] = useState<number>(1);
    const [namaRacikan, setNamaRacikan] = useState<string>('');
    const obatListScrollRef = useRef<HTMLDivElement>(null);
    const [shouldScrollToTop, setShouldScrollToTop] = useState(false);
    const [editingRacikanId, setEditingRacikanId] = useState<number | null>(null);
    const [racikanBackup, setRacikanBackup] = useState<ObatInList[]>([]);

    // Searchable dropdown states
    const [dtdSatuanSearchOpen, setDtdSatuanSearchOpen] = useState(false);
    const [dtdSatuanSearchValue, setDtdSatuanSearchValue] = useState('');
    const [satuanPenggunaanSearchOpen, setSatuanPenggunaanSearchOpen] = useState(false);
    const [satuanPenggunaanSearchValue, setSatuanPenggunaanSearchValue] = useState('');
    const [satuanJumlahDiberikanSearchOpen, setSatuanJumlahDiberikanSearchOpen] = useState(false);
    const [satuanJumlahDiberikanSearchValue, setSatuanJumlahDiberikanSearchValue] = useState('');
    const [satuanPenggunaanNonRacikSearchOpen, setSatuanPenggunaanNonRacikSearchOpen] = useState(false);
    const [satuanPenggunaanNonRacikSearchValue, setSatuanPenggunaanNonRacikSearchValue] = useState('');
    const [waktuMinumSearchOpen, setWaktuMinumSearchOpen] = useState(false);
    const [waktuMinumSearchValue, setWaktuMinumSearchValue] = useState('');
    const [instruksiSearchOpen, setInstruksiSearchOpen] = useState(false);
    const [instruksiSearchValue, setInstruksiSearchValue] = useState('');

    // Auto scroll to top setelah finalize atau edit racikan
    useEffect(() => {
        if (shouldScrollToTop && obatListScrollRef.current) {
            obatListScrollRef.current.scrollTo({ top: 0, behavior: 'smooth' });
            setShouldScrollToTop(false);
        }
    }, [shouldScrollToTop, obatList]);

    /**
     * Helper function untuk build signa profesional dengan format Latin abbreviations
     * Format: "S. 3 dd 1 tab p.c." atau "S. 2 dd 1 caps a.c. No. VII"
     * @param data - Data obat yang berisi komponen signa
     * @returns String signa profesional yang sudah diformat
     */
    const buildSignaDeskriptif = (data: typeof obatData): string => {
        const signaParts: string[] = [];
        const freqObat = String(data.signa_frekuensi_obat || '').trim();
        const freqHari = String(data.signa_frekuensi_hari || '1').trim();
        const dose = String(data.signa_dosis || '').trim();
        // Satuan: gunakan dtd_satuan untuk RACIK, satuan_gudang untuk NON_RACIK
        const satuan = obatMode === 'RACIK'
            ? String(data.dtd_satuan || '').trim()
            : String(data.satuan_gudang || '').trim();
        const durasi = String(data.signa_durasi || '').trim();
        const durasiSatuan = data.signa_durasi_satuan ? String(data.signa_durasi_satuan).trim() : '';
        const penggunaan = String(data.penggunaan || '').trim();

        // Mapping satuan ke abbreviation profesional
        const satuanMap: Record<string, string> = {
            'Tablet': 'tab',
            'Kapsul': 'caps',
            'Kaplet': 'caplet',
            'Sendok Teh': 'cth',
            'Sendok Makan': 'C',
            'ml': 'ml',
            'Tetes': 'gtt',
            'Sachet': 'sach',
            'Ampul': 'amp',
            'Vial': 'vial',
            'Tube': 'tube',
            'Botol': 'btl',
        };

        // Mapping penggunaan ke Latin abbreviation
        const penggunaanMap: Record<string, string> = {
            'SEBELUM TIDUR': 'h.s.',
            'SEBELUM MAKAN': 'a.c.',
            'SETELAH MAKAN': 'p.c.',
            'SESUDAH MAKAN': 'p.c.',
            'BERSAMA MAKAN': 'd.c.',
            'PAGI HARI': 'mane',
            'MALAM HARI': 'nocte',
            'BILA PERLU': 'p.r.n.',
            'JIKA PERLU': 'p.r.n.',
            'SETIAP HARI': 'o.d.',
            'JAUH DARI MAKAN': 'e.c.',
        };

        // Build frekuensi: "3 dd" (3x sehari) atau "2 dd alt die" (2x sehari selang sehari)
        if (freqObat) {
            if (freqHari === '1') {
                signaParts.push(`${freqObat} dd`);
            } else {
                signaParts.push(`${freqObat} dd/${freqHari}h`);
            }
        }

        // Dosis + Satuan: "1 tab"
        if (dose) {
            const satuanAbbr = satuanMap[satuan] || satuan.toLowerCase();
            signaParts.push(`${dose} ${satuanAbbr}`);
        }

        // Waktu minum: "p.c." atau "a.c."
        if (penggunaan) {
            const penggunaanUpper = penggunaan.toUpperCase();
            const penggunaanAbbr = penggunaanMap[penggunaanUpper] || penggunaan.toLowerCase();
            signaParts.push(penggunaanAbbr);
        }

        // Durasi: "No. VII" (7 hari)
        if (durasi && durasiSatuan) {
            const romanNumerals: Record<string, string> = {
                '1': 'I', '2': 'II', '3': 'III', '4': 'IV', '5': 'V',
                '6': 'VI', '7': 'VII', '8': 'VIII', '9': 'IX', '10': 'X',
                '11': 'XI', '12': 'XII', '13': 'XIII', '14': 'XIV', '15': 'XV',
                '20': 'XX', '21': 'XXI', '28': 'XXVIII', '30': 'XXX'
            };

            if (durasiSatuan === 'Hari') {
                const roman = romanNumerals[durasi] || durasi;
                signaParts.push(`No. ${roman}`);
            } else {
                signaParts.push(`${durasi} ${durasiSatuan.toLowerCase()}`);
            }
        }

        // Prefix dengan "S." (Signa)
        return signaParts.length > 0 ? `S. ${signaParts.join(' ')}` : '';
    };

    const tambahObat = () => {
        // validation: require jumlah_diberikan; DTD optional
        const jumlahOk = !!String(obatData.jumlah_diberikan || '').trim();
        if (!jumlahOk) {
            try {
                toast.error('Mohon isi Jumlah Diberikan');
            } catch { }
            return;
        }

        // Validasi nama obat
        if (!obatData.nama_obat || !obatData.nama_obat.trim()) {
            try {
                toast.error('Mohon pilih nama obat');
            } catch { }
            return;
        }

        // Build signa_deskriptif untuk NON-RACIKAN
        const dataToSave: ObatInList = {
            ...obatData,
            signa_durasi_satuan: obatData.signa_durasi_satuan,
            dtd_mode: obatData.dtd_mode as 'DTD' | 'NON DTD'
        };

        // Bedakan data yang di-save berdasarkan mode
        if (obatMode === 'NON_RACIK') {
            // NON_RACIK: Hanya kirim field yang relevan, null-kan field racikan
            dataToSave.signa_deskriptif = buildSignaDeskriptif(obatData);
            dataToSave.signa = ''; // Kosongkan signa lama, gunakan field terpisah
            dataToSave.instruksi = '';
            dataToSave.dtd = '';
            dataToSave.dtd_mode = 'NON DTD';
            dataToSave.dtd_satuan = '';
            dataToSave.racikan_id = null;
            dataToSave.nama_racikan = '';

            // Validasi: minimal frekuensi harus diisi untuk non-racikan
            // const freqValidation = String(obatData.signa_frekuensi_obat || '').trim();
            // if (!freqValidation) {
            //     try {
            //         toast.error('Mohon isi Frekuensi (berapa kali sehari)');
            //     } catch { }
            //     return;
            // }
        } else {
            // RACIK: Build signa deskriptif dan null-kan field yang tidak relevan untuk racikan
            dataToSave.signa_deskriptif = buildSignaDeskriptif(obatData);
            dataToSave.signa = ''; // Kosongkan signa lama untuk racikan juga
            // Racikan tetap kirim semua field karena instruksi, DTD, dll diperlukan
        }

        if (editIndexObat !== null) {
            const updated = [...obatList];
            updated[editIndexObat] = dataToSave;
            setObatList(updated);
            setEditIndexObat(null);
        } else {
            if (obatMode === 'RACIK') {
                setPendingRacikanItems((prev) => [...prev, dataToSave]);
            } else {
                setObatList([...obatList, dataToSave]);
                // Scroll to top untuk melihat obat yang baru ditambahkan
                setShouldScrollToTop(true);
            }
        }
        setObatData((prev) => ({
            nama_obat: '',
            jumlah: '',
            // Pertahankan semua field racikan (instruksi, DTD, signa) saat mode RACIK
            instruksi: obatMode === 'RACIK' ? prev.instruksi : '',
            signa: obatMode === 'RACIK' ? prev.signa : '',
            signa_frekuensi_obat: obatMode === 'RACIK' ? prev.signa_frekuensi_obat : '',
            signa_frekuensi_hari: obatMode === 'RACIK' ? prev.signa_frekuensi_hari : '1',
            signa_dosis: obatMode === 'RACIK' ? prev.signa_dosis : '',
            signa_durasi: obatMode === 'RACIK' ? prev.signa_durasi : '',
            signa_durasi_satuan: obatMode === 'RACIK' ? prev.signa_durasi_satuan : 'Hari',
            signa_deskriptif: obatMode === 'RACIK' ? prev.signa_deskriptif : '',
            satuan_gudang: '',
            penggunaan: obatMode === 'RACIK' ? prev.penggunaan : '',
            dtd: obatMode === 'RACIK' ? prev.dtd : '',
            dtd_satuan: obatMode === 'RACIK' ? prev.dtd_satuan : '',
            jumlah_diberikan: '',
            dtd_mode: obatMode === 'RACIK' ? prev.dtd_mode : 'NON DTD',
            racik: obatMode === 'RACIK',
            racikan_id: null,
            nama_racikan: '',
        }));
    };

    const hapusObat = (index: number) => {
        const daftarBaru = [...obatList];
        daftarBaru.splice(index, 1);
        setObatList(daftarBaru);
        if (editIndexObat !== null) {
            if (editIndexObat === index) {
                setEditIndexObat(null);
                setObatData((prev) => ({
                    nama_obat: '',
                    jumlah: '',
                    // Pertahankan semua field racikan saat mode RACIK
                    instruksi: obatMode === 'RACIK' ? prev.instruksi : '',
                    signa: obatMode === 'RACIK' ? prev.signa : '',
                    signa_frekuensi_obat: obatMode === 'RACIK' ? prev.signa_frekuensi_obat : '',
                    signa_frekuensi_hari: obatMode === 'RACIK' ? prev.signa_frekuensi_hari : '1',
                    signa_dosis: obatMode === 'RACIK' ? prev.signa_dosis : '',
                    signa_durasi: obatMode === 'RACIK' ? prev.signa_durasi : '',
                    signa_durasi_satuan: obatMode === 'RACIK' ? prev.signa_durasi_satuan : 'Hari',
                    signa_deskriptif: obatMode === 'RACIK' ? prev.signa_deskriptif : '',
                    satuan_gudang: '',
                    penggunaan: obatMode === 'RACIK' ? prev.penggunaan : '',
                    dtd: obatMode === 'RACIK' ? prev.dtd : '',
                    dtd_satuan: obatMode === 'RACIK' ? prev.dtd_satuan : '',
                    jumlah_diberikan: '',
                    dtd_mode: obatMode === 'RACIK' ? prev.dtd_mode : 'NON DTD',
                    racik: obatMode === 'RACIK',
                    racikan_id: null,
                    nama_racikan: '',
                }));
            } else if (editIndexObat > index) {
                setEditIndexObat(editIndexObat - 1);
            }
        }
    };

    const editObat = (index: number) => {
        const item = obatList[index];
        const isRacikan = !!(item as any)?.racikan_id;

        // Jika racikan, gunakan editRacikan
        if (isRacikan) {
            editRacikan((item as any).racikan_id);
            return;
        }

        // Non-racikan: edit biasa
        // Set mode ke NON_RACIK
        setObatMode('NON_RACIK');

        setObatData({
            ...item,
            racikan_id: null,
            nama_racikan: '',
            signa_frekuensi_obat: (item as any)?.signa_frekuensi_obat ?? '',
            signa_frekuensi_hari: (item as any)?.signa_frekuensi_hari ?? '1',
            signa_dosis: (item as any)?.signa_dosis ?? '',
            signa_durasi: (item as any)?.signa_durasi ?? '',
            signa_durasi_satuan: (item as any)?.signa_durasi_satuan ?? null,
            dtd_mode: (item as any)?.dtd_mode ?? 'NON DTD',
        });
        setEditIndexObat(index);
    };

    const editRacikan = (racikanId: number) => {
        // Ambil semua obat dalam racikan ini
        const racikanItems = obatList.filter((o: any) => o.racikan_id === racikanId);
        if (!racikanItems.length) return;

        const firstItem = racikanItems[0] as any;

        // BACKUP racikan sebelum dihapus
        setRacikanBackup(racikanItems as ObatInList[]);
        setEditingRacikanId(racikanId);

        // Set mode ke RACIK
        setObatMode('RACIK');

        // Load data racikan (dari item pertama karena semua item punya data yang sama)
        setNamaRacikan(firstItem.nama_racikan || '');
        setCurrentRacikanId(racikanId);

        // Load semua obat ke pending
        setPendingRacikanItems(racikanItems.map((item: any) => ({
            nama_obat: item.nama_obat,
            jumlah: item.jumlah,
            satuan_gudang: item.satuan_gudang,
            jumlah_diberikan: item.jumlah_diberikan,
            instruksi: item.instruksi || '',
            signa: item.signa || '',
            penggunaan: item.penggunaan || '',
            dtd: item.dtd || '',
            dtd_satuan: item.dtd_satuan || '',
            dtd_mode: item.dtd_mode || 'NON DTD',
            racik: true,
            racikan_id: item.racikan_id || null,
            nama_racikan: item.nama_racikan || '',
            signa_frekuensi_obat: item.signa_frekuensi_obat || '',
            signa_frekuensi_hari: item.signa_frekuensi_hari || '1',
            signa_dosis: item.signa_dosis || '',
            signa_durasi: item.signa_durasi || '',
            signa_durasi_satuan: item.signa_durasi_satuan || null,
            signa_deskriptif: item.signa_deskriptif || '',
        })));

        // Load instruksi, DTD, signa ke form
        setObatData((prev) => ({
            ...prev,
            instruksi: firstItem.instruksi || '',
            dtd: (firstItem.dtd || '').toString().split(' ')[0] || '',
            dtd_mode: firstItem.dtd_mode || 'NON DTD',
            dtd_satuan: firstItem.dtd_satuan || '',
            signa: firstItem.signa || '',
            signa_frekuensi_obat: firstItem.signa_frekuensi_obat || '',
            signa_frekuensi_hari: firstItem.signa_frekuensi_hari || '1',
            signa_dosis: firstItem.signa_dosis || '',
            signa_durasi: firstItem.signa_durasi || '',
            signa_durasi_satuan: firstItem.signa_durasi_satuan || null,
            penggunaan: firstItem.penggunaan || '',
            racik: true,
        }));

        // Hapus semua obat racikan dari list (akan di-add ulang saat finalize)
        setObatList((prev) => prev.filter((o: any) => o.racikan_id !== racikanId));

        toast.info(`Edit Racikan ${racikanId} - ${racikanItems.length} obat dimuat`);
    };

    const cancelEditObat = () => {
        setEditIndexObat(null);
        setObatData((prev) => ({
            nama_obat: '',
            jumlah: '',
            // Pertahankan semua field racikan saat mode RACIK
            instruksi: obatMode === 'RACIK' ? prev.instruksi : '',
            signa: obatMode === 'RACIK' ? prev.signa : '',
            signa_frekuensi_obat: obatMode === 'RACIK' ? prev.signa_frekuensi_obat : '',
            signa_frekuensi_hari: obatMode === 'RACIK' ? prev.signa_frekuensi_hari : '1',
            signa_dosis: obatMode === 'RACIK' ? prev.signa_dosis : '',
            signa_durasi: obatMode === 'RACIK' ? prev.signa_durasi : '',
            signa_durasi_satuan: obatMode === 'RACIK' ? prev.signa_durasi_satuan : 'Hari',
            signa_deskriptif: obatMode === 'RACIK' ? prev.signa_deskriptif : '',
            satuan_gudang: '',
            penggunaan: obatMode === 'RACIK' ? prev.penggunaan : '',
            dtd: obatMode === 'RACIK' ? prev.dtd : '',
            dtd_satuan: obatMode === 'RACIK' ? prev.dtd_satuan : '',
            jumlah_diberikan: '',
            dtd_mode: obatMode === 'RACIK' ? prev.dtd_mode : 'NON DTD',
            racik: obatMode === 'RACIK',
            racikan_id: null,
            nama_racikan: '',
        }));
    };

    // Batasi reorder hanya di dalam grup racikan yang sama
    const isSameGroup = (a: any, b: any) => {
        const idA = a?.racikan_id ?? null;
        const idB = b?.racikan_id ?? null;
        const nameA = (a?.nama_racikan || '').trim();
        const nameB = (b?.nama_racikan || '').trim();
        // Jika salah satu punya racikan_id, pakai racikan_id sebagai kunci grup
        if (idA !== null || idB !== null) return idA === idB;
        // Keduanya non-racik: anggap satu grup yang sama (boleh saling tukar)
        return nameA === nameB; // biasanya kedua-duanya empty string
    };

    const moveObatUp = (index: number) => {
        if (index <= 0) return;
        const curr = obatList[index];
        const prev = obatList[index - 1];
        if (!isSameGroup(prev, curr)) return; // tahan di batas grup
        const newList = [...obatList];
        [newList[index - 1], newList[index]] = [newList[index], newList[index - 1]];
        setObatList(newList);
        if (editIndexObat === index) setEditIndexObat(index - 1);
        else if (editIndexObat === index - 1) setEditIndexObat(index);
    };

    const moveObatDown = (index: number) => {
        if (index >= obatList.length - 1) return;
        const curr = obatList[index];
        const next = obatList[index + 1];
        if (!isSameGroup(next, curr)) return; // tahan di batas grup
        const newList = [...obatList];
        [newList[index + 1], newList[index]] = [newList[index], newList[index + 1]];
        setObatList(newList);
        if (editIndexObat === index) setEditIndexObat(index + 1);
        else if (editIndexObat === index + 1) setEditIndexObat(index);
    };

    const handleChangeObatMode = async (v: 'RACIK' | 'NON_RACIK') => {
        if (v === 'NON_RACIK' && pendingRacikanItems.length > 0) {
            const ok = await confirm({
                title: 'Ubah ke Non Racikan?',
                description: 'Masih ada racikan yang belum diselesaikan. Hapus racikan sementara?',
                confirmText: 'Ya, hapus',
                cancelText: 'Batal',
            });
            if (!ok) return;

            // Restore backup jika sedang edit racikan
            if (editingRacikanId !== null && racikanBackup.length > 0) {
                setObatList((prev) => [...prev, ...racikanBackup]);
            }

            setPendingRacikanItems([]);
            setNamaRacikan('');
            setRacikanBackup([]);
            setEditingRacikanId(null);
        }
        setObatMode(v);
        setObatData((prev) => ({
            ...prev,
            racik: v === 'RACIK',
            // Default-kan DTD saat masuk mode RACIK
            dtd_mode: v === 'RACIK' ? 'DTD' : (prev.dtd_mode || 'NON DTD'),
        }));
    };

    const finalizeRacikan = async () => {
        if (!namaRacikan || !namaRacikan.trim()) {
            toast.error('Nama racikan wajib diisi');
            return;
        }
        if (!pendingRacikanItems.length) {
            toast.warning('Tambah obat ke racikan terlebih dahulu');
            return;
        }

        // Validasi signa deskriptif untuk racikan
        const freqValidation = String(obatData.signa_frekuensi_obat || '').trim();
        const doseValidation = String(obatData.signa_dosis || '').trim();
        // Untuk racikan, gunakan dtd_satuan bukan satuan_gudang
        const satuanValidation = String(obatData.dtd_satuan || '').trim();

        if (!freqValidation) {
            toast.error('Frekuensi wajib diisi (berapa kali sehari)');
            return;
        }
        if (!doseValidation) {
            toast.error('Dosis wajib diisi (jumlah per kali minum)');
            return;
        }
        if (!satuanValidation) {
            toast.error('Satuan DTD wajib diisi');
            return;
        }

        // Validasi wajib DTD saat mode DTD
        if (obatData.dtd_mode === 'DTD') {
            const dtdValidation = String(obatData.dtd || '').trim();
            const dtdUnitValidation = String(obatData.dtd_satuan || '').trim();
            if (!dtdValidation) {
                toast.error('Isi nilai DTD terlebih dahulu');
                return;
            }
            if (!dtdUnitValidation) {
                toast.error('Pilih satuan DTD terlebih dahulu');
                return;
            }
        }
        const ok = await confirm({
            title: `Selesaikan racikan ${currentRacikanId}?`,
            description: `Semua obat pada racikan ini akan dikelompokkan sebagai Racikan ${currentRacikanId} dengan nama "${namaRacikan}"`,
            confirmText: 'Ya',
            cancelText: 'Tidak',
        });
        if (!ok) return;
        const len = pendingRacikanItems.length;
        // Build signa deskriptif menggunakan helper function
        const signaDesc = buildSignaDeskriptif(obatData);

        // Semua obat dalam racikan mendapat instruksi, DTD, signa, satuan_signa, dan penggunaan yang sama
        const grouped: ObatInList[] = pendingRacikanItems.map((it, idx) => ({
            ...it,
            racikan_id: currentRacikanId,
            nama_racikan: namaRacikan,
            // Instruksi, DTD, Signa berlaku untuk SEMUA obat dalam racikan (bukan hanya item terakhir)
            instruksi: obatData.instruksi || '',
            dtd: `${(obatData.dtd || '').toString().trim()} ${((obatData.dtd_satuan || '')).toString().trim()}`.trim(),
            dtd_mode: (obatData.dtd_mode || 'NON DTD') as 'DTD' | 'NON DTD',
            dtd_satuan: obatData.dtd_satuan || '',
            signa: obatData.signa || '', // Format lama: "3x1"
            signa_deskriptif: signaDesc, // Format baru: "2 kali sehari, 1 Sachet, 7 Hari, Setelah makan"
            signa_frekuensi_obat: obatData.signa_frekuensi_obat || '',
            signa_frekuensi_hari: obatData.signa_frekuensi_hari || '1',
            signa_dosis: obatData.signa_dosis || '',
            signa_durasi: obatData.signa_durasi || '',
            signa_durasi_satuan: obatData.signa_durasi_satuan,
            penggunaan: obatData.penggunaan || '',
        }));
        setObatList((prev) => [...prev, ...grouped]);
        setPendingRacikanItems([]);
        setNamaRacikan('');
        setCurrentRacikanId((n) => n + 1);
        // Setelah racikan diselesaikan, reset semua field racikan
        setObatData((prev) => ({
            ...prev,
            instruksi: '',
            dtd: '',
            dtd_mode: 'NON DTD',
            dtd_satuan: '',
            signa: '',
            signa_frekuensi_obat: '',
            signa_frekuensi_hari: '1',
            signa_dosis: '',
            signa_durasi: '',
            signa_durasi_satuan: null,
            penggunaan: '',
        }));

        // Clear backup dan editing state
        setRacikanBackup([]);
        setEditingRacikanId(null);

        // Trigger scroll to top
        setShouldScrollToTop(true);

        toast.success('Racikan diselesaikan');
    };

    // Ambil data obat tersedia dari stok gudang dengan limit untuk performa
    const ambilObatTersedia = async (searchQuery: string = '') => {
        setLoadingObat(true);
        try {
            // Limit 50 items untuk performa, jika user search akan dapat hasil yang lebih spesifik
            const limit = searchQuery ? 100 : 50;
            const url = searchQuery
                ? `/api/obat/tersedia?search=${encodeURIComponent(searchQuery)}&limit=${limit}`
                : `/api/obat/tersedia?limit=${limit}`;
            const response = await fetch(url);
            if (response.ok) {
                const obat = await response.json();
                setObatTersedia(obat);
            }
        } catch (error) {
            console.error('Error fetching medicines:', error);
        } finally {
            setLoadingObat(false);
        }
    };

    const ambilInstruksiObat = async () => {
        try {
            const response = await fetch('/api/obat/instruksi');
            if (response.ok) {
                const instruksi = await response.json();
                setInstruksiObat(instruksi);
            }
        } catch (error) {
            console.error('Error fetching instruksi obat:', error);
        }
    };

    const ambilSatuanBarang = async () => {
        try {
            const response = await fetch('/api/obat/satuan');
            if (response.ok) {
                const satuan = await response.json();
                setSatuanBarang(satuan);
            }
        } catch (error) {
            console.error('Error fetching satuan barang:', error);
        }
    };

    // Keep penggunaan options in sync with server-provided Inertia props
    useEffect(() => {
        if (Array.isArray(penggunaan_obat)) {
            setPenggunaanOptions(penggunaan_obat);
        }
    }, [penggunaan_obat]);

    // Muat data obat saat komponen pertama kali dimuat
    useEffect(() => {
        // TIDAK load obat di sini - akan load saat popover dibuka
        ambilInstruksiObat();
        ambilSatuanBarang();

        // Load existing keluhan dari so_perawat jika tersedia (tanpa preload HTT)
        if (so_perawat?.tableData) {
            const td = so_perawat.tableData as any;
            if (Array.isArray(td?.keluhanList)) {
                setKeluhanList(td.keluhanList);
            }
        }

        // Load HTT options from server-provided models (no API)
        setHttOptions(htt_pemeriksaan || []);
    }, []);

    // Load obat when popover opens (SSR)
    useEffect(() => {
        if (obatSearchOpen && obatSearchValue === '') {
            // Hanya load saat buka dropdown dan belum ada search value
            ambilObatTersedia('');
        }
    }, [obatSearchOpen]);

    // Debounced search for obat (SSR)
    useEffect(() => {
        // Clear previous timeout
        if (obatSearchTimeoutRef.current) {
            clearTimeout(obatSearchTimeoutRef.current);
        }

        // Only search when popover is open AND ada search value
        if (!obatSearchOpen || obatSearchValue === '') {
            return;
        }

        // Debounce search by 300ms (lebih cepat untuk better UX)
        obatSearchTimeoutRef.current = setTimeout(() => {
            ambilObatTersedia(obatSearchValue);
        }, 300);

        return () => {
            if (obatSearchTimeoutRef.current) {
                clearTimeout(obatSearchTimeoutRef.current);
            }
        };
    }, [obatSearchValue, obatSearchOpen]);

    // Keep HTT options in sync if props change
    useEffect(() => {
        setHttOptions(htt_pemeriksaan || []);
    }, [htt_pemeriksaan]);

    // Prefill from saved bundles on edit
    useEffect(() => {
        const editMode = !!(soap_dokter && Object.keys(soap_dokter).length > 0);
        if (!editMode) return;

        // 1) Prefill ICD10/ICD9 from saved props if provided
        try {
            const icd10Prefill = Array.isArray(saved_icd10 as any)
                ? (saved_icd10 as any).map((x: any) => ({
                    kode_icd10: x.kode,
                    nama_icd10: x.nama,
                    priority_icd10: x.priority,
                }))
                : [];
            if (icd10Prefill.length) setIcd10List(icd10Prefill);
        } catch { }
        try {
            const icd9Prefill = Array.isArray(saved_icd9 as any)
                ? (saved_icd9 as any).map((x: any) => ({
                    kode_icd9: x.kode,
                    nama_icd9: x.nama,
                }))
                : [];
            if (icd9Prefill.length) setIcd9List(icd9Prefill);
        } catch { }

        // 2) Prefill tindakan list or single form values
        try {
            const list = Array.isArray(tindakan_list_saved as any) ? (tindakan_list_saved as any) : [];
            if (list.length) {
                setTindakanList(
                    list.map((it: any) => ({
                        kode: it.kode || '',
                        nama: it.nama || '',
                        kategori: it.kategori || '',
                        pelaksana: it.pelaksana || '',
                        harga: Number(it.harga || 0),
                    })),
                );
            }
        } catch { }

        // 3) Prefill obat list
        try {
            const resep = Array.isArray(obat_saved as any) ? (obat_saved as any) : [];
            if (resep.length) setObatList(resep as any);
        } catch { }

        // 4) Prefill keluhan dari tableData (tanpa preload HTT)
        try {
            const td = (soap_dokter as any)?.tableData;
            const parsed = typeof td === 'string' ? JSON.parse(td) : td;
            if (parsed && typeof parsed === 'object') {
                if (Array.isArray(parsed.keluhanList)) setKeluhanList(parsed.keluhanList);
            }
        } catch { }
    }, [soap_dokter]);

    // Tindakan state
    const [tindakanData, setTindakanData] = useState({
        kode_tindakan: soap_dokter?.kode_tindakan || '',
        jenis_tindakan: soap_dokter?.jenis_tindakan || '',
        jenis_pelaksana: soap_dokter?.jenis_pelaksana || '',
        harga: soap_dokter?.harga || '',
        manualPricing: false,
    });

    const [tindakanList, setTindakanList] = useState<TindakanItem[]>([]);

    // Jejak SK tindakan terpilih (kepatuhan #16).
    const [skTindakan, setSkTindakan] = useState<{ nomor: string; tanggal: string } | null>(null);

    // Diet state
    const [dietData, setDietData] = useState({
        jenis_diet: soap_dokter?.diet?.jenis_diet || '',
        jenis_diet_makanan: soap_dokter?.diet?.jenis_diet_makanan || '',
        jenis_diet_makanan_tidak: soap_dokter?.diet?.jenis_diet_makanan_tidak || '',
    });

    // Diet list state for managing selected items
    const [dietList, setDietList] = useState<Array<{ jenis_diet: string; jenis_diet_makanan: string; jenis_diet_makanan_tidak: string }>>(() => {
        // Initialize with existing diet data if available
        return (
            existing_diet_data?.map((diet) => ({
                jenis_diet: diet.jenis_diet,
                jenis_diet_makanan: diet.jenis_diet_makanan,
                jenis_diet_makanan_tidak: diet.jenis_diet_makanan_tidak,
            })) || []
        );
    });

    // Collapsible states for Objektif sections
    const [openVitalGroup, setOpenVitalGroup] = useState(true);
    const [openHtt, setOpenHtt] = useState(true);
    const [openDiet, setOpenDiet] = useState(true);
    const [openOdontogram, setOpenOdontogram] = useState(true);

    // Collapsible states for Assesmen sections
    const [openAssessment, setOpenAssessment] = useState(true);
    const [openIcd, setOpenIcd] = useState(true);
    // Pencarian ICD
    const [icd10Query, setIcd10Query] = useState('');
    const [icd9Query, setIcd9Query] = useState('');

    // Util: normalisasi nilai menjadi array string (mendukung string dipisah koma)
    function coerceToStringArray(input: any): string[] {
        try {
            if (Array.isArray(input)) return (input as any[]).map((x) => String(x)).filter((x) => x && x.trim() !== '');
            if (input === null || input === undefined) return [];
            if (typeof input === 'string') return input.split(',').map((s) => s.trim()).filter((s) => s !== '');
            // object non-array: coba ambil nilai-nilai string
            if (typeof input === 'object') {
                const vals = Object.values(input as any).map((x) => String(x));
                return vals.filter((x) => x && x.trim() !== '');
            }
            return [];
        } catch {
            return [];
        }
    }

    // Util: potong teks ke panjang tertentu lalu tambahkan ellipsis
    function truncateText(text: string, maxLength: number): string {
        try {
            const t = String(text || '');
            if (t.length <= maxLength) return t;
            return t.slice(0, Math.max(0, maxLength)) + '...';
        } catch {
            return String(text || '');
        }
    }


    const icd10Array = useMemo(() => {
        const raw: any = (icd10 as any);
        return Array.isArray(raw?.data) ? raw.data : Array.isArray(raw) ? raw : [];
    }, [icd10]);

    const icd9Array = useMemo(() => {
        const raw: any = (icd9 as any);
        return Array.isArray(raw?.data) ? raw.data : Array.isArray(raw) ? raw : [];
    }, [icd9]);

    const icd10Filtered = useMemo(() => {
        if (!icd10Query) return icd10Array;
        const q = icd10Query.toLowerCase();
        return icd10Array.filter((it: any) => (it.kode || '').toLowerCase().includes(q) || (it.nama || '').toLowerCase().includes(q));
    }, [icd10Array, icd10Query]);

    const icd9Filtered = useMemo(() => {
        if (!icd9Query) return icd9Array;
        const q = icd9Query.toLowerCase();
        return icd9Array.filter((it: any) => (it.kode || '').toLowerCase().includes(q) || (it.nama || '').toLowerCase().includes(q));
    }, [icd9Array, icd9Query]);
    const [openTindakan, setOpenTindakan] = useState(true);
    const [openObat, setOpenObat] = useState(true);

    const allOpen = openVitalGroup && openHtt && openDiet && openOdontogram;
    const toggleAll = (open: boolean) => {
        setOpenVitalGroup(open);
        setOpenHtt(open);
        setOpenDiet(open);
        setOpenOdontogram(open);
    };

    const allAssesmenOpen = openAssessment && openIcd && openTindakan && openObat;
    const toggleAllAssesmen = (open: boolean) => {
        setOpenAssessment(open);
        setOpenIcd(open);
        setOpenTindakan(open);
        setOpenObat(open);
    };

    // Calculate GCS kesadaran when eye, verbal, or motorik changes
    useEffect(() => {
        if (formData.eye && formData.verbal && formData.motorik) {
            const eyeScore = parseInt(formData.eye);
            const verbalScore = parseInt(formData.verbal);
            const motorikScore = parseInt(formData.motorik);

            if (!isNaN(eyeScore) && !isNaN(verbalScore) && !isNaN(motorikScore)) {
                const totalScore = eyeScore + verbalScore + motorikScore;

                // Map total score to kesadaran level based on GCS seeder
                let kesadaran = '';
                if (totalScore >= 14) {
                    kesadaran = 'COMPOS MENTIS';
                } else if (totalScore >= 12) {
                    kesadaran = 'APATIS';
                } else if (totalScore >= 7) {
                    kesadaran = 'SOMNOLEN';
                } else if (totalScore >= 5) {
                    kesadaran = 'SOPOR';
                } else if (totalScore >= 4) {
                    kesadaran = 'SEMI COMA';
                } else {
                    kesadaran = 'KOMA';
                }

                setFormData((prev) => ({
                    ...prev,
                    kesadaran: kesadaran,
                }));
            }
        }
    }, [formData.eye, formData.verbal, formData.motorik]);

    // Auto-calc BMI/status like perawat when tinggi/berat change
    useEffect(() => {
        const tinggi = parseFloat(formData.tinggi || '');
        const berat = parseFloat(formData.berat || '');
        if (!isNaN(tinggi) && !isNaN(berat) && tinggi > 0) {
            const heightInMeters = tinggi / 100;
            const bmiValue = berat / (heightInMeters * heightInMeters);
            const nilai = bmiValue.toFixed(2);
            let status = '';
            if (bmiValue < 18.5) status = 'Kurus';
            else if (bmiValue >= 18.5 && bmiValue <= 24.9) status = 'Normal';
            else if (bmiValue >= 25 && bmiValue <= 29.9) status = 'Gemuk';
            else status = 'Obesitas';
            setFormData((prev) => ({ ...prev, nilai_bmi: nilai, status_bmi: status }));
        }
    }, [formData.tinggi, formData.berat]);

    const handleInputChange = (e: React.ChangeEvent<HTMLInputElement | HTMLTextAreaElement>) => {
        const { name, value } = e.target;
        setFormData((prev) => ({
            ...prev,
            [name]: value,
        }));
    };

    const handleSelectChange = (name: string, value: string | string[]) => {
        setFormData((prev) => ({
            ...prev,
            [name]: value,
        }));
    };

    // Refs for keyboard navigation (mirror perawat)
    const sistolRef = useRef<HTMLInputElement>(null);
    const distolRef = useRef<HTMLInputElement>(null);
    const suhuRef = useRef<HTMLInputElement>(null);
    const nadiRef = useRef<HTMLInputElement>(null);
    const rrRef = useRef<HTMLInputElement>(null);
    const tinggiRef = useRef<HTMLInputElement>(null);
    const beratRef = useRef<HTMLInputElement>(null);
    const spo2Ref = useRef<HTMLInputElement>(null);
    const lingkarPerutRef = useRef<HTMLInputElement>(null);
    const jenisAlergiTriggerRef = useRef<HTMLButtonElement>(null);

    // Helpers
    const calculateAge = (tanggalLahir: string): { years: number; months: number } => {
        const today = new Date();
        const birthDate = new Date(tanggalLahir);
        let years = today.getFullYear() - birthDate.getFullYear();
        let months = today.getMonth() - birthDate.getMonth();
        if (today.getDate() < birthDate.getDate()) months--;
        if (months < 0) {
            years--;
            months += 12;
        }
        if (years > 0) {
            years = Math.round(years + months / 12);
            months = 0;
        }
        return { years, months };
    };

    // Format umur tampilan: X Tahun Y Bulan Z Hari
    const formatUmurDisplay = (tanggalLahir?: string, umurRaw?: string): string => {
        const raw = umurRaw || '';
        if (raw && raw.includes('Tahun') && raw.includes('Bulan') && raw.includes('Hari')) {
            return raw;
        }
        if (!tanggalLahir) {
            return raw;
        }
        const today = new Date();
        const birth = new Date(tanggalLahir);
        let years = today.getFullYear() - birth.getFullYear();
        let months = today.getMonth() - birth.getMonth();
        let days = today.getDate() - birth.getDate();

        if (days < 0) {
            const prevMonth = new Date(today.getFullYear(), today.getMonth(), 0);
            days += prevMonth.getDate();
            months -= 1;
        }
        if (months < 0) {
            months += 12;
            years -= 1;
        }
        if (years < 0) return raw || '';
        return `${years} Tahun ${months} Bulan ${days} Hari`;
    };

    const handleKeyDown = (e: React.KeyboardEvent<HTMLInputElement>, currentField: string, nextField?: string) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            if (currentField === 'suhu') handleSuhuBlur();
            else if (currentField === 'nadi') handleNadiBlur();
            else if (currentField === 'rr') handleRrBlur();
            else if (currentField === 'spo2') handleSpo2Blur();
            else if (currentField === 'tinggi' || currentField === 'berat') handleBmiBlur();
        }
    };

    // Validation/blur handlers ported from perawat
    const handleTensiBlur = async (source?: 'sistol' | 'distol') => {
        const sistol = (formData.sistol || '').trim();
        const distol = (formData.distol || '').trim();
        if (!sistol || !distol) return;
        const tanggalLahir = (pelayanan?.tanggal_lahir ?? '').trim();
        if (!tanggalLahir) {
            toast.warning('Tanggal lahir kosong. Mohon isi tanggal lahir terlebih dahulu.');
            return;
        }
        const sVal = parseInt(sistol, 10);
        const dVal = parseInt(distol, 10);
        if (isNaN(sVal) || isNaN(dVal)) {
            toast.warning('Sistol dan Diastol harus diisi dengan angka yang valid.');
            setFormData((prev) => ({ ...prev, sistol: '', distol: '', tensi: '' }));
            return;
        }
        const tensiValue = `${sVal}/${dVal}`;
        setFormData((prev) => ({ ...prev, tensi: tensiValue }));
        const { years: tahun } = calculateAge(tanggalLahir);
        let message = '';
        if (tahun <= 5) {
            if (sVal <= 74 || dVal <= 49) message = 'Data Tensi Terdeteksi HIPOTENSI. Apakah Anda ingin melanjutkan?';
            else if (sVal >= 75 && sVal <= 100 && dVal >= 50 && dVal <= 65) message = 'Data Tensi Normal. Apakah Anda ingin melanjutkan?';
            else if (sVal >= 101 || dVal >= 66) message = 'Data Tensi Terdeteksi HIPERTENSI. Apakah Anda ingin melanjutkan?';
        } else if (tahun <= 12) {
            if (sVal <= 89 || dVal <= 59) message = 'Data Tensi Terdeteksi HIPOTENSI. Apakah Anda ingin melanjutkan?';
            else if (sVal >= 90 && sVal <= 110 && dVal >= 60 && dVal <= 75) message = 'Data Tensi Normal. Apakah Anda ingin melanjutkan?';
            else if (sVal >= 111 || dVal >= 76) message = 'Data Tensi Terdeteksi HIPERTENSI. Apakah Anda ingin melanjutkan?';
        } else if (tahun <= 17) {
            if (sVal <= 89 || dVal <= 59) message = 'Data Tensi Terdeteksi HIPOTENSI. Apakah Anda ingin melanjutkan?';
            else if (sVal >= 90 && sVal <= 120 && dVal >= 60 && dVal <= 80) message = 'Data Tensi Normal. Apakah Anda ingin melanjutkan?';
            else if (sVal >= 121 || dVal >= 81) message = 'Data Tensi Terdeteksi HIPERTENSI. Apakah Anda ingin melanjutkan?';
        } else if (tahun <= 64) {
            if (sVal <= 89 || dVal <= 59) message = 'Data Tensi Terdeteksi HIPOTENSI. Apakah Anda ingin melanjutkan?';
            else if (sVal >= 90 && sVal <= 120 && dVal >= 60 && dVal <= 80) message = 'Data Tensi Normal. Apakah Anda ingin melanjutkan?';
            else if (sVal >= 121 || dVal >= 81) message = 'Data Tensi Terdeteksi HIPERTENSI. Apakah Anda ingin melanjutkan?';
        } else if (tahun >= 65) {
            if (sVal <= 89 || dVal <= 59) message = 'Data Tensi Terdeteksi HIPOTENSI. Apakah Anda ingin melanjutkan?';
            else if (sVal >= 90 && sVal <= 140 && dVal >= 60 && dVal <= 90) message = 'Data Tensi Normal. Apakah Anda ingin melanjutkan?';
            else if (sVal >= 141 || dVal >= 91) message = 'Data Tensi Terdeteksi HIPERTENSI. Apakah Anda ingin melanjutkan?';
        }
        if (message) {
            const ok = await confirm({ title: 'Validasi Tensi', description: message, confirmText: 'Ya', cancelText: 'Tidak' });
            if (!ok) {
                setFormData((prev) => ({ ...prev, sistol: '', distol: '', tensi: '' }));
            }
        }
    };

    const handleRrBlur = async () => {
        const rr = (formData.rr || '').trim();
        if (!rr) return;
        const tanggalLahir = (pelayanan?.tanggal_lahir ?? '').trim();
        if (!tanggalLahir) {
            toast.warning('Tanggal lahir kosong. Mohon isi tanggal lahir terlebih dahulu.');
            return;
        }
        const rrValue = parseInt(rr, 10);
        if (isNaN(rrValue)) {
            toast.warning('Mohon masukkan angka Respiratory Rate (RR) yang benar!');
            setFormData((prev) => ({ ...prev, rr: '' }));
            return;
        }
        const { years: tahun, months: bulan } = calculateAge(tanggalLahir);
        let status = '';
        let pesan = '';
        const checkRange = (min: number, max: number) => {
            if (rrValue < min) {
                status = 'RR Terlalu Rendah';
                pesan = `RR pasien (${rrValue}) di bawah batas normal (${min} - ${max})`;
            } else if (rrValue > max) {
                status = 'RR Terlalu Cepat';
                pesan = `RR pasien (${rrValue}) di atas batas normal (${min} - ${max})`;
            } else {
                status = 'RR Normal';
                pesan = `RR pasien (${rrValue}) berada dalam rentang normal (${min} - ${max})`;
            }
        };
        if (tahun === 0 && bulan <= 12) checkRange(30, 60);
        else if (tahun >= 1 && tahun <= 2) checkRange(24, 40);
        else if (tahun >= 3 && tahun <= 5) checkRange(22, 34);
        else if (tahun >= 6 && tahun <= 12) checkRange(18, 30);
        else if (tahun >= 13 && tahun <= 17) checkRange(12, 20);
        else if (tahun >= 18 && tahun <= 64) checkRange(18, 24);
        else if (tahun >= 65) checkRange(12, 28);
        const ok = await confirm({ title: status || 'Validasi RR', description: `${pesan}.`, confirmText: 'Ya', cancelText: 'Tidak' });
        if (!ok) setFormData((prev) => ({ ...prev, rr: '' }));
        else {
        }
    };

    const handleSuhuBlur = async () => {
        const raw = (formData.suhu || '').trim();
        if (!raw) return;
        // Auto-correct: replace comma or slash with dot
        const correctedValue = raw.replace(/[,/]/g, '.');

        const suhuNumber = parseFloat(correctedValue);
        if (isNaN(suhuNumber)) {
            toast.warning('Mohon masukkan suhu dalam angka yang benar!');
            setFormData((prev) => ({ ...prev, suhu: '' }));
            return;
        }

        // Update the value with corrected format
        setFormData((prev) => ({ ...prev, suhu: suhuNumber.toString() }));
        let status = '';
        let pesan = '';
        if (suhuNumber < 34.4) {
            status = 'Hipotermia';
            pesan = 'Suhu tubuh terlalu rendah. Segera konsultasi medis jika perlu.';
        } else if (suhuNumber >= 34.4 && suhuNumber <= 37.4) {
            status = 'Suhu Normal';
            pesan = 'Suhu tubuh pasien berada dalam rentang normal.';
        } else if (suhuNumber >= 37.5 && suhuNumber <= 37.9) {
            status = 'Demam Ringan';
            pesan = 'Kemungkinan terdapat infeksi ringan atau peradangan.';
        } else if (suhuNumber >= 38 && suhuNumber <= 38.9) {
            status = 'Demam';
            pesan = 'Tubuh sedang melawan infeksi atau peradangan.';
        } else if (suhuNumber >= 39) {
            status = 'Demam Tinggi';
            pesan = 'Segera konsultasi medis bila gejala berlanjut.';
        }
        const ok = await confirm({
            title: status || 'Validasi Suhu',
            description: `${pesan} (Suhu: ${suhuNumber}°C).`,
            confirmText: 'Ya',
            cancelText: 'Tidak',
        });
        if (!ok) setFormData((prev) => ({ ...prev, suhu: '' }));
        else {
        }
    };

    const handleSpo2Blur = async () => {
        const raw = (formData.spo2 || '').trim();
        if (!raw) return;
        const value = parseFloat(raw);
        if (isNaN(value)) {
            toast.warning('SpO2 tidak valid. Mohon masukkan angka yang benar!');
            setFormData((prev) => ({ ...prev, spo2: '' }));
            return;
        }
        let title = '';
        let text = '';
        if (value < 95 || value > 100) {
            title = 'SpO2 Tidak Normal';
            text =
                value < 95
                    ? `SpO2 pasien (${value}%) terlalu rendah. Normal: 95% - 100%.`
                    : `SpO2 pasien (${value}%) terlalu tinggi. Normal: 95% - 100%.`;
        } else {
            title = 'SpO2 Normal';
            text = `SpO2 pasien (${value}%) berada dalam rentang normal.`;
        }
        const ok = await confirm({ title: title || 'Validasi SpO2', description: text, confirmText: 'Ya', cancelText: 'Tidak' });
        if (!ok) setFormData((prev) => ({ ...prev, spo2: '' }));
        else {
        }
    };

    const handleNadiBlur = async () => {
        const raw = (formData.nadi || '').trim();
        if (!raw) return;
        const tanggalLahir = (pelayanan?.tanggal_lahir ?? '').trim();
        if (!tanggalLahir) {
            toast.warning('Tanggal lahir kosong. Data tanggal lahir tidak tersedia.');
            return;
        }
        const nadiVal = parseInt(raw, 10);
        if (isNaN(nadiVal)) {
            toast.warning('Masukkan angka nadi yang benar!');
            setFormData((prev) => ({ ...prev, nadi: '' }));
            return;
        }
        const { years, months } = calculateAge(tanggalLahir);
        let range = { min: 0, max: 0 };
        if (years === 0 && months <= 12) range = { min: 100, max: 160 };
        else if (years <= 2) range = { min: 90, max: 150 };
        else if (years <= 5) range = { min: 80, max: 140 };
        else if (years <= 10) range = { min: 70, max: 130 };
        else range = { min: 60, max: 100 };
        const dalamRentang = nadiVal >= range.min && nadiVal <= range.max;
        const status = dalamRentang ? 'Data Nadi Sesuai' : 'Data Nadi Tidak Sesuai';
        const pesan = dalamRentang
            ? `Nadi pasien (${nadiVal} bpm) sesuai untuk umur ${years} Tahun ${months} Bulan.`
            : `Nadi pasien (${nadiVal} bpm) di luar rentang normal (${range.min}-${range.max} bpm) untuk umur ${years} Tahun ${months} Bulan.`;
        const ok = await confirm({ title: status || 'Validasi Nadi', description: pesan, confirmText: 'Ya', cancelText: 'Tidak' });
        if (!ok) setFormData((prev) => ({ ...prev, nadi: '' }));
        else {
        }
    };

    const handleBmiBlur = async () => {
        const tinggi = (formData.tinggi || '').trim();
        const berat = (formData.berat || '').trim();
        if (!tinggi || !berat) return;
        const tinggiVal = parseFloat(tinggi);
        const beratVal = parseFloat(berat);
        const inputInvalid = isNaN(tinggiVal) || isNaN(beratVal) || tinggiVal <= 0 || beratVal <= 0;
        let message = '';
        if (inputInvalid) {
            message = 'Data Tinggi / Berat Badan Ada Yang Tidak Sesuai.\nMohon isi yang benar!';
        } else {
            const tinggiMeter = tinggiVal / 100;
            const bmi = beratVal / (tinggiMeter * tinggiMeter);
            const bmiFixed = bmi.toFixed(2);
            let bmiCategory = '';
            if (bmi < 18.5) bmiCategory = 'Berat badan kurang (Underweight)';
            else if (bmi < 25) bmiCategory = 'Berat badan normal';
            else if (bmi < 30) bmiCategory = 'Kelebihan berat badan (Overweight)';
            else bmiCategory = 'Obesitas';
            setFormData((prev) => ({ ...prev, nilai_bmi: bmiFixed }));
            message = `Data BMI pasien adalah: ${bmiFixed},\nDengan kategori: ${bmiCategory}\nApakah Anda ingin melanjutkan?`;
        }
        const ok = await confirm({ title: 'Validasi BMI', description: message, confirmText: 'Ya', cancelText: 'Tidak' });
        if (!ok) setFormData((prev) => ({ ...prev, tinggi: '', berat: '', nilai_bmi: '', status_bmi: '' }));
        else {
        }
    };

    // Diet handlers
    const handleAddDiet = () => {
        if (dietData.jenis_diet.trim() && dietData.jenis_diet_makanan.trim() && dietData.jenis_diet_makanan_tidak.trim()) {
            const newDiet = {
                jenis_diet: dietData.jenis_diet.trim(),
                jenis_diet_makanan: dietData.jenis_diet_makanan.trim(),
                jenis_diet_makanan_tidak: dietData.jenis_diet_makanan_tidak.trim(),
            };
            setDietList((prev) => [...prev, newDiet]);
            setDietData({ jenis_diet: '', jenis_diet_makanan: '', jenis_diet_makanan_tidak: '' });
            toast.success('Diet berhasil ditambahkan');
        } else {
            toast.error('Mohon lengkapi semua field diet');
        }
    };

    const handleRemoveDiet = (index: number) => {
        setDietList((prev) => prev.filter((_, i) => i !== index));
        toast.success('Diet berhasil dihapus');
    };

    // Keluhan handlers
    const handleAddKeluhan = () => {
        if (keluhan.trim() && durasi.trim()) {
            const newKeluhan = {
                keluhan: keluhan.trim(),
                durasi: `${durasi} ${durasiUnit}`,
            };
            setKeluhanList((prev) => [...prev, newKeluhan]);
            setKeluhan('');
            setDurasi('');
            toast.success('Keluhan berhasil ditambahkan');
        } else {
            toast.error('Mohon isi keluhan dan durasi');
        }
    };

    const handleRemoveKeluhan = (index: number) => {
        setKeluhanList((prev) => prev.filter((_, i) => i !== index));
        toast.success('Keluhan berhasil dihapus');
    };

    const handleEditKeluhan = (index: number) => {
        const item = keluhanList[index];
        setKeluhan(item.keluhan);
        // Parse durasi to extract number and unit
        const durasiParts = item.durasi.split(' ');
        if (durasiParts.length >= 2) {
            setDurasi(durasiParts[0]);
            setDurasiUnit(durasiParts.slice(1).join(' '));
        }
        handleRemoveKeluhan(index);
    };

    // HTT handlers
    const handleHttChange = async (httId: string) => {
        setSelectedHtt(httId);
        setSelectedSubHtt('');
        setSubOptions([]);

        if (!httId) return;

        const local = httOptions.find((p) => String(p.id) === httId)?.htt_subpemeriksaans || [];
        setSubOptions(local);
    };

    const handleAddHtt = () => {
        if (!selectedHtt || !selectedSubHtt || !httDetailText.trim()) {
            toast.error('Mohon lengkapi semua field HTT');
            return;
        }

        const pemeriksaanName = httOptions.find((p) => String(p.id) === selectedHtt)?.nama_pemeriksaan || '';
        const subPemeriksaanName = subOptions.find((s) => String(s.id) === selectedSubHtt)?.nama || '';

        const newHttItem = {
            pemeriksaan: pemeriksaanName,
            subPemeriksaan: subPemeriksaanName,
            detail: httDetailText.trim(),
            pemeriksaanId: selectedHtt,
            subPemeriksaanId: selectedSubHtt,
        };

        if (editingHttIndex !== null) {
            // Update existing item
            setHttpItems((prev) => prev.map((item, idx) => (idx === editingHttIndex ? newHttItem : item)));
            setEditingHttIndex(null);
            toast.success('HTT berhasil diperbarui');
        } else {
            // Add new item
            setHttpItems((prev) => [...prev, newHttItem]);
            toast.success('HTT berhasil ditambahkan');
        }
        setSelectedHtt('');
        setSelectedSubHtt('');
        setHttDetailText('');
        setSubOptions([]);
    };

    const handleEditHtt = async (index: number) => {
        const item = httItems[index];

        // Set detail first
        setHttDetailText(item.detail);
        setEditingHttIndex(index);

        // Handle pemeriksaan
        if (item.pemeriksaanId) {
            setSelectedHtt(item.pemeriksaanId);
            // Load sub options for this pemeriksaan
            const local = httOptions.find((p) => String(p.id) === item.pemeriksaanId)?.htt_subpemeriksaans || [];
            setSubOptions(local);

            // Use setTimeout to ensure state is updated before setting sub pemeriksaan
            setTimeout(() => {
                if (item.subPemeriksaanId) {
                    setSelectedSubHtt(item.subPemeriksaanId);
                }
            }, 50);
        } else {
            // Try to find IDs by name if not present
            const foundPemeriksaan = httOptions.find((p) => p.nama_pemeriksaan === item.pemeriksaan);
            if (foundPemeriksaan) {
                const pemeriksaanId = String(foundPemeriksaan.id);
                setSelectedHtt(pemeriksaanId);

                const local = foundPemeriksaan.htt_subpemeriksaans || [];
                setSubOptions(local);

                setTimeout(() => {
                    const foundSub = local.find((s) => s.nama === item.subPemeriksaan);
                    if (foundSub) {
                        setSelectedSubHtt(String(foundSub.id));
                    }
                }, 50);
            }
        }
    };

    const handleDeleteHtt = (index: number) => {
        setHttpItems((prev) => prev.filter((_, idx) => idx !== index));
        toast.success('HTT berhasil dihapus');
        // Reset if currently editing this item
        if (editingHttIndex === index) {
            setSelectedHtt('');
            setSelectedSubHtt('');
            setHttDetailText('');
            setSubOptions([]);
            setEditingHttIndex(null);
        }
    };

    const handleCancelEditHtt = () => {
        setSelectedHtt('');
        setSelectedSubHtt('');
        setHttDetailText('');
        setSubOptions([]);
        setEditingHttIndex(null);
    };

    const handleRemoveHtt = (index: number) => {
        setHttpItems((prev) => prev.filter((_, i) => i !== index));
        toast.success('HTT berhasil dihapus');
    };

    // Helper function to convert readable gender to database code
    const convertGenderToCode = (genderName: string): string => {
        if (!genderName) return '';

        // Handle different formats
        switch (genderName.toLowerCase().trim()) {
            case 'laki-laki':
            case 'laki laki':
            case 'pria':
            case 'male':
                return 'L'; // Laki-laki = L
            case 'perempuan':
            case 'wanita':
            case 'female':
                return 'P'; // Perempuan = P
            default:
                // If it's already a code, convert to new format (L/P)
                if (genderName === 'L' || genderName === '1') {
                    return 'L';
                }
                if (genderName === 'P' || genderName === '2') {
                    return 'P';
                }
                return genderName; // fallback
        }
    };

    // Helper function to convert database code to readable gender name
    const convertCodeToGender = (genderCode: string): string => {
        if (!genderCode) return '';

        switch (genderCode.trim()) {
            case 'L':
            case '1':
                return 'Laki-laki';
            case 'P':
            case '2':
                return 'Perempuan';
            default:
                return genderCode; // fallback
        }
    };

    // Validate all required fields before submit
    const validateRequiredFields = (): boolean => {
        // Require at least one keluhan item
        if (!keluhanList || keluhanList.length === 0) {
            toast.error('Harap tambahkan minimal 1 keluhan');
            setActiveTab('subyektif');
            return false;
        }

        setActiveTab('objektif');

        // Vital signs
        if (!String(formData.sistol || '').trim()) {
            toast.error('Sistol wajib diisi');
            (sistolRef as any)?.current?.focus?.();
            return false;
        }
        if (!String(formData.distol || '').trim()) {
            toast.error('Diastol wajib diisi');
            (distolRef as any)?.current?.focus?.();
            return false;
        }
        if (!String(formData.suhu || '').trim()) {
            toast.error('Suhu wajib diisi');
            (suhuRef as any)?.current?.focus?.();
            return false;
        }
        if (!String(formData.nadi || '').trim()) {
            toast.error('Nadi wajib diisi');
            (nadiRef as any)?.current?.focus?.();
            return false;
        }
        if (!String(formData.rr || '').trim()) {
            toast.error('RR wajib diisi');
            (rrRef as any)?.current?.focus?.();
            return false;
        }
        if (!String(formData.spo2 || '').trim()) {
            toast.error('SpO2 wajib diisi');
            (spo2Ref as any)?.current?.focus?.();
            return false;
        }
        if (!String(formData.tinggi || '').trim()) {
            toast.error('Tinggi badan wajib diisi');
            (tinggiRef as any)?.current?.focus?.();
            return false;
        }
        if (!String(formData.berat || '').trim()) {
            toast.error('Berat badan wajib diisi');
            (beratRef as any)?.current?.focus?.();
            return false;
        }
        if (!String(formData.lingkar_perut || '').trim()) {
            toast.error('Lingkar perut wajib diisi');
            (lingkarPerutRef as any)?.current?.focus?.();
            return false;
        }

        // Alergi
        const jenis = formData.jenis_alergi || [];
        if (!Array.isArray(jenis) || jenis.length === 0) {
            toast.error('Jenis alergi wajib dipilih');
            return false;
        }
        const detail = formData.alergi || [];
        const hasTidakAda = jenis.includes('00');
        if (hasTidakAda) {
            if (!(Array.isArray(detail) && detail.length === 1 && detail[0] === '00')) {
                toast.error('Jika memilih "Tidak ada", detail alergi harus "Tidak ada"');
                return false;
            }
        } else {
            if (!Array.isArray(detail) || detail.length === 0) {
                toast.error('Detail alergi wajib dipilih');
                return false;
            }
        }

        // GCS selections
        if (!String(formData.eye || '').trim()) {
            toast.error('GCS Eye wajib dipilih');
            return false;
        }
        if (!String(formData.verbal || '').trim()) {
            toast.error('GCS Verbal wajib dipilih');
            return false;
        }
        if (!String(formData.motorik || '').trim()) {
            toast.error('GCS Motorik wajib dipilih');
            return false;
        }

        // HTT (Head to Toe) validation
        if (!httItems || httItems.length === 0) {
            toast.error('HEAD TO TOE wajib diisi minimal 1 item');
            setActiveTab('objektif');
            return false;
        }

        // Anamnesa, Assessment, Plan
        if (!String(formData.anamnesa || '').trim()) {
            toast.error('Anamnesa wajib diisi');
            setActiveTab('subyektif');
            return false;
        }
        if (!String(formData.assesmen || '').trim()) {
            toast.error('Assessment wajib diisi');
            setActiveTab('assessment');
            return false;
        }
        if (!String(formData.plan || '').trim()) {
            toast.error('Plan wajib diisi');
            setActiveTab('plan');
            return false;
        }

        // Validate plan has at least 2 words
        const planText = (formData.plan || '').replace(/<[^>]*>/g, '').trim();
        const wordCount = planText.split(/\s+/).filter(w => w.length > 0).length;

        if (wordCount < 2) {
            toast.error('Plan dan Edukasi harus minimal 2 kata');
            setActiveTab('plan');
            return false;
        }

        // ICD10 required
        if (!icd10List || icd10List.length === 0) {
            toast.error('ICD 10 wajib diisi');
            setActiveTab('assesmen');
            setOpenIcd(true);
            return false;
        }
        return true;
    };

    const handleSubmit = async (e: React.FormEvent) => {
        e.preventDefault();

        if (!validateRequiredFields()) {
            return;
        }

        // Prepare ICD arrays for backend
        const icd10_code = icd10List.map((item) => item.kode_icd10);
        const icd10_name = icd10List.map((item) => item.nama_icd10);
        const icd10_priority = icd10List.map((item) => item.priority_icd10);

        const icd9_code = icd9List.map((item) => item.kode_icd9);
        const icd9_name = icd9List.map((item) => item.nama_icd9);

        // Prepare diet arrays
        const diet_jenis = dietList.map((item) => item.jenis_diet);
        const diet_anjuran = dietList.map((item) => item.jenis_diet_makanan);
        const diet_pantangan = dietList.map((item) => item.jenis_diet_makanan_tidak);

        // Prepare tindakan arrays (send full list)
        // If empty, send one item with empty strings to trigger backend updateOrCreate (creating a 'dummy' row with status_kasir=0)
        const hasTindakan = tindakanList.length > 0;
        const tindakan_kode = hasTindakan ? tindakanList.map((t) => t.kode) : [''];
        const tindakan_nama = hasTindakan ? tindakanList.map((t) => t.nama) : [''];
        const tindakan_pelaksana = hasTindakan ? tindakanList.map((t) => t.pelaksana) : [''];
        const tindakan_harga = hasTindakan ? tindakanList.map((t) => t.harga) : ['0'];

        // Compose tableData to include current keluhanList (HTT tidak disimpan di tableData lagi)
        const composedTableData = (() => {
            let existing: any = {};
            const td = (formData as any).tableData;
            if (td) {
                if (typeof td === 'string') {
                    try {
                        const parsed = JSON.parse(td);
                        if (parsed && typeof parsed === 'object' && !Array.isArray(parsed)) existing = parsed;
                    } catch { }
                } else if (typeof td === 'object' && !Array.isArray(td)) {
                    existing = td;
                }
            }
            return { ...existing, keluhanList };
        })();

        const payload = {
            nomor_rm: pelayanan.nomor_rm,
            nama: pelayanan.pasien?.nama || pelayanan.nama || '',
            no_rawat: pelayanan.nomor_register,
            sex: convertGenderToCode(pelayanan.pasien?.kelamin?.nama || pelayanan.jenis_kelamin || ''),
            penjamin: pelayanan.pendaftaran?.penjamin?.nama || pelayanan.penjamin || '',
            tanggal_lahir: pelayanan.pasien?.tanggal_lahir || pelayanan.tanggal_lahir || '',
            umur: pelayanan.pasien?.umur || pelayanan.umur || '',
            tableData: JSON.stringify(composedTableData),
            anamnesa: formData.anamnesa || '',
            sistol: formData.sistol ? String(formData.sistol) : '',
            distol: formData.distol ? String(formData.distol) : '',
            tensi: formData.tensi || '',
            suhu: formData.suhu ? String(formData.suhu) : '',
            nadi: formData.nadi ? String(formData.nadi) : '',
            rr: formData.rr ? String(formData.rr) : '',
            tinggi: formData.tinggi ? String(formData.tinggi) : '',
            berat: formData.berat ? String(formData.berat) : '',
            spo2: formData.spo2 ? String(formData.spo2) : '',
            jenis_alergi: Array.isArray(formData.jenis_alergi) ? formData.jenis_alergi.join(',') : String(formData.jenis_alergi || ''),
            alergi: Array.isArray(formData.alergi) ? formData.alergi.join(',') : String(formData.alergi || ''),
            lingkar_perut: formData.lingkar_perut ? String(formData.lingkar_perut) : '',
            nilai_bmi: formData.nilai_bmi ? String(formData.nilai_bmi) : '',
            status_bmi: formData.status_bmi || '',
            eye: formData.eye ? String(formData.eye) : '',
            verbal: formData.verbal ? String(formData.verbal) : '',
            motorik: formData.motorik ? String(formData.motorik) : '',
            htt: JSON.stringify(httItems || []),
            assesmen: formData.assesmen || '',
            plan: formData.plan || '',
            icd10_code,
            icd10_name,
            icd10_priority,
            icd9_code,
            icd9_name,
            diet_jenis,
            diet_anjuran,
            diet_pantangan,
            tindakan_kode,
            tindakan_nama,
            tindakan_pelaksana,
            tindakan_harga,
            resep_data: JSON.stringify(obatList),
            tooth_elements: JSON.stringify(toothElements),
        };

        try {
            if (isEditMode && norawat) {
                router.put(`/pelayanan/soap-dokter/${norawat}`, payload, {
                    onSuccess: () => {
                        toast.success('Pemeriksaan berhasil diperbarui');
                    },
                    onError: (errors) => {
                        toast.error('Gagal memperbarui pemeriksaan');
                    },
                });
            } else {
                router.post('/pelayanan/soap-dokter', payload, {
                    onSuccess: () => {
                        toast.success('Pemeriksaan berhasil disimpan');
                    },
                    onError: (errors) => {
                        toast.error('Gagal menyimpan pemeriksaan');
                    },
                });
            }
        } catch (error) {
            toast.error('Terjadi kesalahan saat menyimpan pemeriksaan');
        }
    };

    const handleBack = () => {
        router.visit('/pelayanan/soap-dokter');
    };

    // State to track selected tooth and its condition
    const [selectedTooth, setSelectedTooth] = useState<string | null>(null);
    const [toothCondition, setToothCondition] = useState<string>('');
    const [showToothModal, setShowToothModal] = useState<boolean>(false);

    // State for tooth diagnosis and procedure
    const [toothDiagnosis, setToothDiagnosis] = useState<string>('');
    const [toothProcedure, setToothProcedure] = useState<string>('');

    // State for tooth diagnosis and procedure queries
    const [toothDiagnosisQuery, setToothDiagnosisQuery] = useState<string>('');
    const [toothProcedureQuery, setToothProcedureQuery] = useState<string>('');

    // State for tooth elements table
    const [toothElements, setToothElements] = useState<ToothElement[]>([]);

    // Filtered tooth diagnosis and procedure
    const toothDiagnosisFiltered = useMemo(() => {
        if (!toothDiagnosisQuery) return icd10;
        const q = toothDiagnosisQuery.toLowerCase();
        return icd10.filter((item: any) => (item.kode || '').toLowerCase().includes(q) || (item.nama || '').toLowerCase().includes(q));
    }, [icd10, toothDiagnosisQuery]);

    const toothProcedureFiltered = useMemo(() => {
        if (!toothProcedureQuery) return icd9;
        const q = toothProcedureQuery.toLowerCase();
        return icd9.filter((item: any) => (item.kode || '').toLowerCase().includes(q) || (item.nama || '').toLowerCase().includes(q));
    }, [icd9, toothProcedureQuery]);

    // Function to handle tooth clicks in odontogram
    const handleToothClick = (toothNumber: string) => {
        setSelectedTooth(toothNumber);
        setShowToothModal(true);

        // Check if the tooth has any existing conditions
        if (formData.Decayed?.includes(toothNumber)) {
            setToothCondition('Decayed');
        } else if (formData.Missing?.includes(toothNumber)) {
            setToothCondition('Missing');
        } else if (formData.Filled?.includes(toothNumber)) {
            setToothCondition('Filled');
        } else {
            setToothCondition('');
        }

        // Initialize diagnosis and procedure for this tooth
        setToothDiagnosis(formData.toothDiagnosis || '');
        setToothProcedure(formData.toothProcedure || '');

        // Reset queries
        setToothDiagnosisQuery('');
        setToothProcedureQuery('');
    };

    // Function to save tooth condition
    const saveToothCondition = () => {
        if (!selectedTooth) return;

        // Create new arrays for each condition, removing the tooth if it exists
        const decayed = formData.Decayed?.split(',').filter(Boolean) || [];
        const missing = formData.Missing?.split(',').filter(Boolean) || [];
        const filled = formData.Filled?.split(',').filter(Boolean) || [];

        // Remove the tooth from all conditions
        const newDecayed = decayed.filter((t) => t !== selectedTooth);
        const newMissing = missing.filter((t) => t !== selectedTooth);
        const newFilled = filled.filter((t) => t !== selectedTooth);

        // Add to the selected condition if a condition is selected
        if (toothCondition === 'Decayed') {
            newDecayed.push(selectedTooth);
        } else if (toothCondition === 'Missing') {
            newMissing.push(selectedTooth);
        } else if (toothCondition === 'Filled') {
            newFilled.push(selectedTooth);
        }

        // Update the form data
        setFormData({
            ...formData,
            Decayed: newDecayed.join(','),
            Missing: newMissing.join(','),
            Filled: newFilled.join(','),
            toothDiagnosis: toothDiagnosis,
            toothProcedure: toothProcedure,
        });

        // Add or update tooth element in table if diagnosis is selected (procedure is optional)
        if (toothDiagnosis) {
            const diagnosisName = icd10.find(icd => icd.kode === toothDiagnosis)?.nama || '';
            const procedureName = toothProcedure ? icd9.find(icd => icd.kode === toothProcedure)?.nama || '' : '';

            const newElement: ToothElement = {
                id: `${selectedTooth}-${Date.now()}`,
                toothNumber: selectedTooth,
                diagnosis: toothDiagnosis,
                diagnosisName: diagnosisName,
                procedure: toothProcedure || '',
                procedureName: procedureName,
            };

            // Remove existing element for this tooth if exists
            const updatedElements = toothElements.filter(element => element.toothNumber !== selectedTooth);

            // Add new element
            setToothElements([...updatedElements, newElement]);
        }

        setShowToothModal(false);
        toast.success(`Gigi ${selectedTooth} berhasil disimpan dengan kondisi ${toothCondition || 'normal'}`);

        // Reset modal state
        resetToothModal();
    };

    // Function to get the appropriate tooth image based on its condition
    const getToothImage = (toothNumber: string) => {
        if (formData.Decayed?.includes(toothNumber)) return '/img/odo/CAR.png';
        if (formData.Missing?.includes(toothNumber)) return '/img/odo/MIS.png';
        if (formData.Filled?.includes(toothNumber)) return '/img/odo/CRT.png';

        // Default images based on tooth type
        // Front teeth (incisors and canines) - use seri.png
        const frontTeethNumbers = [
            // Adult front teeth
            '11', '12', '13', '21', '22', '23', // Upper front
            '31', '32', '33', '41', '42', '43', // Lower front
            // Primary front teeth
            '51', '52', '53', '61', '62', '63', // Upper primary front
            '71', '72', '73', '81', '82', '83', // Lower primary front
        ];
        return frontTeethNumbers.includes(toothNumber) ? '/img/odo/seri.png' : '/img/odo/geraham.png';
    };

    // Function to edit tooth element
    const editToothElement = (element: ToothElement) => {
        setSelectedTooth(element.toothNumber);
        setToothDiagnosis(element.diagnosis);
        setToothProcedure(element.procedure);
        setShowToothModal(true);
    };

    // Function to delete tooth element
    const deleteToothElement = (elementId: string) => {
        setToothElements(toothElements.filter(element => element.id !== elementId));
        toast.success('Elemen gigi berhasil dihapus');
    };

    // Function to reset modal state
    const resetToothModal = () => {
        setSelectedTooth(null);
        setToothCondition('');
        setToothDiagnosis('');
        setToothProcedure('');
        setToothDiagnosisQuery('');
        setToothProcedureQuery('');
    };

    // Determine if this is edit mode
    const isEditMode = soap_dokter && Object.keys(soap_dokter).length > 0;
    const pageTitle = isEditMode ? 'Edit SOAP Dokter' : 'Pemeriksaan SOAP Dokter';
    const submitButtonText = isEditMode ? 'Update Pemeriksaan' : 'Simpan Pemeriksaan';

    useEffect(() => {
        if (!isEditMode || !soap_dokter) return;

        // 1) Keluhan & HTT dari tableData
        try {
            const td =
                typeof (soap_dokter as any).tableData === 'string'
                    ? JSON.parse((soap_dokter as any).tableData)
                    : (soap_dokter as any).tableData || {};
            if (td && typeof td === 'object') {
                if (Array.isArray(td.keluhanList)) setKeluhanList(td.keluhanList);
                if (Array.isArray(td.httItems)) {
                    // Map httItems and try to find IDs if not present
                    const mappedHttItems = td.httItems.map((item: any) => {
                        let pemeriksaanId = item.pemeriksaanId;
                        let subPemeriksaanId = item.subPemeriksaanId;

                        // If IDs not present, try to find by name
                        if (!pemeriksaanId && item.pemeriksaan) {
                            const found = httOptions.find((p) => p.nama_pemeriksaan === item.pemeriksaan);
                            if (found) {
                                pemeriksaanId = String(found.id);
                                // Also try to find sub pemeriksaan ID
                                if (!subPemeriksaanId && item.subPemeriksaan && found.htt_subpemeriksaans) {
                                    const foundSub = found.htt_subpemeriksaans.find((s) => s.nama === item.subPemeriksaan);
                                    if (foundSub) subPemeriksaanId = String(foundSub.id);
                                }
                            }
                        }

                        return {
                            ...item,
                            pemeriksaanId,
                            subPemeriksaanId,
                        };
                    });
                    setHttpItems(mappedHttItems);
                }
            }
        } catch { }

        // 1b) Try to parse HTT from old HTML format if httItems is empty
        try {
            const httField = (soap_dokter as any).htt;
            if (httField && typeof httField === 'string' && httField.trim() !== '') {
                // Check if it's HTML format (contains tags)
                if (httField.includes('<p') || httField.includes('<span')) {
                    // Parse HTML to extract text content
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(httField, 'text/html');
                    const paragraphs = doc.querySelectorAll('p');

                    const parsedItems: any[] = [];
                    paragraphs.forEach((p) => {
                        const text = p.textContent?.trim();
                        if (text && text.length > 0) {
                            // Try to split by colon to get pemeriksaan and detail
                            const colonIndex = text.indexOf(':');
                            if (colonIndex > 0) {
                                const pemeriksaan = text.substring(0, colonIndex).trim();
                                const detail = text.substring(colonIndex + 1).trim();
                                parsedItems.push({
                                    pemeriksaan: pemeriksaan,
                                    subPemeriksaan: '-',
                                    detail: detail,
                                });
                            } else {
                                // No colon, treat whole text as detail
                                parsedItems.push({
                                    pemeriksaan: 'Pemeriksaan Umum',
                                    subPemeriksaan: '-',
                                    detail: text,
                                });
                            }
                        }
                    });

                    if (parsedItems.length > 0 && httItems.length === 0) {
                        setHttpItems(parsedItems);
                    }
                } else {
                    // Try to parse as JSON
                    try {
                        const parsed = JSON.parse(httField);
                        if (Array.isArray(parsed) && parsed.length > 0 && httItems.length === 0) {
                            setHttpItems(parsed);
                        }
                    } catch { }
                }
            }
        } catch { }

        // 2) Resep (array of item)
        try {
            const resep = (soap_dokter as any).resep_data || (soap_dokter as any).resep_obat;
            if (resep) {
                const parsed = typeof resep === 'string' ? JSON.parse(resep) : resep;
                if (Array.isArray(parsed)) setObatList(parsed);
            }
        } catch { }

        // 3) ICD10
        const icd10Codes: string[] = (soap_dokter as any).icd10_code || [];
        const icd10Names: string[] = (soap_dokter as any).icd10_name || [];
        const icd10Prio: string[] = (soap_dokter as any).icd10_priority || [];
        if (icd10Codes.length) {
            const list = icd10Codes.map((kode: string, i: number) => ({
                kode_icd10: kode,
                nama_icd10: icd10Names[i] || '',
                priority_icd10: icd10Prio[i] || '',
            }));
            setIcd10List(list);
        }

        // 4) ICD9
        const icd9Codes: string[] = (soap_dokter as any).icd9_code || [];
        const icd9Names: string[] = (soap_dokter as any).icd9_name || [];
        if (icd9Codes.length) {
            const list = icd9Codes.map((kode: string, i: number) => ({
                kode_icd9: kode,
                nama_icd9: icd9Names[i] || '',
            }));
            setIcd9List(list);
        }

        // 5) Diet (kalau backend kirim array selain existing_diet_data)
        const diets: any[] = (soap_dokter as any).diet_list || [];
        if (Array.isArray(diets) && diets.length) {
            setDietList(
                diets.map((d) => ({
                    jenis_diet: d.jenis_diet || '',
                    jenis_diet_makanan: d.jenis_diet_makanan || '',
                    jenis_diet_makanan_tidak: d.jenis_diet_makanan_tidak || '',
                })),
            );
        }

        // 6) Tindakan (kalau disimpan banyak item)
        const tk: string[] = (soap_dokter as any).tindakan_kode || [];
        const tn: string[] = (soap_dokter as any).tindakan_nama || [];
        const tp: string[] = (soap_dokter as any).tindakan_pelaksana || [];
        const th: (number | string)[] = (soap_dokter as any).tindakan_harga || [];
        if (tk.length) {
            if (tk.length > 1) {
                // Muat SEMUA item tersimpan ke tabel agar tidak hilang saat simpan
                // ulang; form tunggal dikosongkan supaya tidak menduplikasi item pertama.
                setTindakanList(tk.map((kode, i) => ({ kode, nama: tn[i]||'', kategori: '', pelaksana: tp[i]||'', harga: Number(th[i]||0) })));
                setTindakanData((prev) => ({
                    ...prev,
                    kode_tindakan: '',
                    jenis_tindakan: '',
                    jenis_pelaksana: '',
                    harga: '',
                }));
            } else {
                setTindakanData((prev) => ({
                    ...prev,
                    kode_tindakan: tk[0] || '',
                    jenis_tindakan: tn[0] || '',
                    jenis_pelaksana: tp[0] || '',
                    harga: String(th[0] ?? ''),
                }));
            }
        }

        // 7) Load existing odontogram data
        if (Array.isArray(existing_odontogram_data)) {
            const odontogramElements = existing_odontogram_data.map((item: any) => ({
                id: `${item.tooth_number}-${item.id}`,
                toothNumber: item.tooth_number,
                diagnosis: item.diagnosis_code,
                diagnosisName: item.diagnosis_name,
                procedure: item.procedure_code || '',
                procedureName: item.procedure_name || '',
            }));
            setToothElements(odontogramElements);
        }
    }, [isEditMode, soap_dokter, existing_odontogram_data]);

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="SOAP Dokter - Pemeriksaan" />

            <div className="space-y-6 p-6">
                <Card>
                    <CardHeader>
                        <CardTitle>Data Pasien</CardTitle>
                    </CardHeader>
                    <CardContent>
                        {/* Patient Information */}
                        {pelayanan ? (
                            <div className="grid grid-cols-1 gap-4 md:grid-cols-5">
                                <div>
                                    <Label>Nomor RM</Label>
                                    <Input value={pelayanan?.nomor_rm || ''} readOnly />
                                </div>
                                <div className="md:col-span-2">
                                    <Label>Nama</Label>
                                    <Input value={pelayanan?.nama || ''} readOnly />
                                </div>
                                <div>
                                    <Label>Nomor Rawat</Label>
                                    <Input value={pelayanan?.nomor_register || ''} readOnly />
                                </div>
                                <div>
                                    <Label>Jenis Kelamin</Label>
                                    <Input
                                        value={pelayanan?.pasien?.kelamin?.nama || convertCodeToGender(pelayanan?.jenis_kelamin || '') || ''}
                                        readOnly
                                    />
                                </div>
                                <div>
                                    <Label>Penjamin</Label>
                                    <Input value={pelayanan?.penjamin || ''} readOnly />
                                </div>
                                <div>
                                    <Label>Tanggal Lahir</Label>
                                    <Input value={pelayanan?.tanggal_lahir || ''} readOnly />
                                </div>
                                <div>
                                    <Label>Umur</Label>
                                    <Input value={formatUmurDisplay(pelayanan?.tanggal_lahir, pelayanan?.umur || '')} readOnly />
                                </div>
                                <div>
                                    <Label>Pst Prol</Label>
                                    <Input value={pelayanan?.pst_prol || '-'} readOnly />
                                </div>
                                <div>
                                    <Label>Pst Prb</Label>
                                    <Input value={pelayanan?.pst_prb || '-'} readOnly />
                                </div>
                            </div>
                        ) : (
                            <div className="py-4 text-center">
                                <p className="text-yellow-500">Menggunakan data dummy untuk pengujian.</p>
                                <div className="mt-4 grid grid-cols-1 gap-4 md:grid-cols-4">
                                    <div>
                                        <Label>Nomor RM</Label>
                                        <Input value="DUM001" readOnly />
                                    </div>
                                    <div>
                                        <Label>Nama</Label>
                                        <Input value="Pasien Dummy" readOnly />
                                    </div>
                                    <div>
                                        <Label>Nomor Rawat</Label>
                                        <Input value="DUMREG001" readOnly />
                                    </div>
                                    <div>
                                        <Label>Jenis Kelamin</Label>
                                        <Input value="Laki-laki" readOnly />
                                    </div>
                                    <div>
                                        <Label>Penjamin</Label>
                                        <Input value="Umum" readOnly />
                                    </div>
                                    <div>
                                        <Label>Tanggal Lahir</Label>
                                        <Input value="1990-01-01" readOnly />
                                    </div>
                                </div>
                            </div>
                        )}
                    </CardContent>
                </Card>

                <form onSubmit={handleSubmit}>
                    <Card>
                        <CardContent className="p-6">
                            <Tabs value={activeTab} onValueChange={setActiveTab} className="w-full">
                                <TabsList className="grid w-full grid-cols-5">
                                    <TabsTrigger value="subyektif">Subyektif</TabsTrigger>
                                    <TabsTrigger value="objektif">Objektif</TabsTrigger>
                                    <TabsTrigger value="assesmen">Assesmen</TabsTrigger>
                                    <TabsTrigger value="plan">Plan</TabsTrigger>
                                    <TabsTrigger value="cppt">Histori Pasien</TabsTrigger>
                                </TabsList>

                                {/* Subyektif Tab */}
                                <TabsContent value="subyektif" className="mt-4">
                                    <div className="space-y-6">
                                        {/* Daftar Keluhan */}
                                        <Card>
                                            <CardHeader>
                                                <CardTitle>
                                                    Daftar Keluhan
                                                </CardTitle>
                                            </CardHeader>
                                            <CardContent>
                                                {keluhanList.length > 0 ? (
                                                    <Table>
                                                        <TableHeader>
                                                            <TableRow>
                                                                <TableHead>Keluhan</TableHead>
                                                                <TableHead>Durasi</TableHead>
                                                            </TableRow>
                                                        </TableHeader>
                                                        <TableBody>
                                                            {keluhanList.map((item, index) => (
                                                                <TableRow key={index}>
                                                                    <TableCell>{item.keluhan}</TableCell>
                                                                    <TableCell>{item.durasi}</TableCell>
                                                                </TableRow>
                                                            ))}
                                                        </TableBody>
                                                    </Table>
                                                ) : (
                                                    <p className="py-4 text-center text-gray-500">Belum ada keluhan yang ditambahkan</p>
                                                )}
                                            </CardContent>
                                        </Card>


                                        {/* Anamnesa */}
                                        <Card>
                                            <CardHeader>
                                                <CardTitle>
                                                    Anamnesa <span className="text-red-500">*</span>
                                                </CardTitle>
                                            </CardHeader>
                                            <CardContent>
                                                <RichTextEditor
                                                    id="anamnesa"
                                                    value={formData.anamnesa}
                                                    onChange={(value) => handleInputChange({ target: { name: 'anamnesa', value } } as any)}
                                                    placeholder="Masukkan anamnesa pasien..."
                                                />
                                            </CardContent>
                                        </Card>
                                    </div>
                                    <div className="mt-4 flex justify-end">
                                        <Button type="button" onClick={() => setActiveTab('objektif')}>
                                            Next
                                        </Button>
                                    </div>
                                </TabsContent>

                                {/* Objektif Tab */}
                                <TabsContent value="objektif" className="mt-4">
                                    <div className="mb-3 flex items-center justify-end gap-2">
                                        <Button type="button" variant="outline" size="sm" onClick={() => toggleAll(!allOpen)}>
                                            {allOpen ? 'Tutup Semua' : 'Buka Semua'}
                                        </Button>
                                    </div>
                                    <div className="space-y-6">
                                        {/* Tanda Vital Group */}
                                        <Card>
                                            <CardHeader className="flex flex-row items-center justify-between">
                                                <CardTitle className="text-lg">
                                                    Tanda Vital
                                                </CardTitle>
                                                <Button type="button" variant="ghost" size="sm" onClick={() => setOpenVitalGroup(!openVitalGroup)}>
                                                    <ChevronDown className={cn("h-4 w-4", openVitalGroup ? "" : "-rotate-90")} />
                                                </Button>
                                            </CardHeader>
                                            <div
                                                className={`overflow-hidden transition-all duration-300 ease-in-out ${openVitalGroup ? 'max-h-[2000px] opacity-100' : 'max-h-0 opacity-0'}`}
                                            >
                                                <CardContent className="space-y-6">
                                                    {/* Vital Signs */}
                                                    <div>
                                                        <h3 className="text-md mb-3 font-medium">Tanda Vital</h3>
                                                        <div className="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
                                                            <div>
                                                                <Label htmlFor="tensi">Tekanan Darah (mmHg) <span className="text-red-500">*</span></Label>
                                                                <div className="flex items-center gap-2">
                                                                    <Input
                                                                        ref={sistolRef as any}
                                                                        id="sistol"
                                                                        name="sistol"
                                                                        value={formData.sistol}
                                                                        onChange={handleInputChange}
                                                                        onBlur={() => handleTensiBlur('sistol')}
                                                                        onKeyDown={(e) => handleKeyDown(e as any, 'sistol', 'distol')}
                                                                        placeholder="Sistol"
                                                                        className="w-20 text-center"
                                                                        required
                                                                    />
                                                                    <span>/</span>
                                                                    <Input
                                                                        ref={distolRef as any}
                                                                        id="distol"
                                                                        name="distol"
                                                                        value={formData.distol}
                                                                        onChange={handleInputChange}
                                                                        onBlur={() => handleTensiBlur('distol')}
                                                                        onKeyDown={(e) => handleKeyDown(e as any, 'distol', 'suhu')}
                                                                        placeholder="Diastol"
                                                                        className="w-20 text-center"
                                                                        required
                                                                    />
                                                                </div>
                                                            </div>
                                                            <div>
                                                                <Label htmlFor="suhu">Suhu (°C) <span className="text-red-500">*</span></Label>
                                                                <Input
                                                                    ref={suhuRef as any}
                                                                    id="suhu"
                                                                    name="suhu"
                                                                    value={formData.suhu}
                                                                    onChange={(e) => {
                                                                        // Auto-correct: replace comma or slash with dot
                                                                        const correctedValue = e.target.value.replace(/[,/]/g, '.');
                                                                        setFormData((prev) => ({ ...prev, suhu: correctedValue }));
                                                                    }}
                                                                    onBlur={handleSuhuBlur}
                                                                    onKeyDown={(e) => handleKeyDown(e as any, 'suhu', 'nadi')}
                                                                    placeholder="Masukkan suhu"
                                                                    required
                                                                />
                                                            </div>
                                                            <div>
                                                                <Label htmlFor="nadi">Nadi (/menit) <span className="text-red-500">*</span></Label>
                                                                <Input
                                                                    ref={nadiRef as any}
                                                                    id="nadi"
                                                                    name="nadi"
                                                                    value={formData.nadi}
                                                                    onChange={handleInputChange}
                                                                    onBlur={handleNadiBlur}
                                                                    onKeyDown={(e) => handleKeyDown(e as any, 'nadi', 'rr')}
                                                                    placeholder="Masukkan nadi"
                                                                    required
                                                                />
                                                            </div>
                                                            <div>
                                                                <Label htmlFor="rr">RR (/menit) <span className="text-red-500">*</span></Label>
                                                                <Input
                                                                    ref={rrRef as any}
                                                                    id="rr"
                                                                    name="rr"
                                                                    value={formData.rr}
                                                                    onChange={handleInputChange}
                                                                    onBlur={handleRrBlur}
                                                                    onKeyDown={(e) => handleKeyDown(e as any, 'rr', 'spo2')}
                                                                    placeholder="Respirate rate"
                                                                    required
                                                                />
                                                            </div>
                                                        </div>

                                                        <div className="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
                                                            <div>
                                                                <Label htmlFor="spo2">SpO2 (%) <span className="text-red-500">*</span></Label>
                                                                <Input
                                                                    ref={spo2Ref as any}
                                                                    id="spo2"
                                                                    name="spo2"
                                                                    value={formData.spo2}
                                                                    onChange={handleInputChange}
                                                                    onBlur={handleSpo2Blur}
                                                                    onKeyDown={(e) => handleKeyDown(e as any, 'spo2', 'lingkarPerut')}
                                                                    placeholder="Saturasi oksigen"
                                                                    required
                                                                />
                                                            </div>
                                                            <div>
                                                                <Label htmlFor="lingkar_perut">Lingkar Perut (cm) <span className="text-red-500">*</span></Label>
                                                                <Input
                                                                    ref={lingkarPerutRef as any}
                                                                    id="lingkar_perut"
                                                                    name="lingkar_perut"
                                                                    value={formData.lingkar_perut}
                                                                    onChange={handleInputChange}
                                                                />
                                                            </div>
                                                        </div>
                                                    </div>

                                                    {/* Antropometri */}
                                                    <div>
                                                        <h3 className="text-md mb-3 font-medium">Antropometri</h3>
                                                        <div className="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
                                                            <div>
                                                                <Label htmlFor="tinggi">Tinggi Badan (cm) <span className="text-red-500">*</span></Label>
                                                                <Input
                                                                    ref={tinggiRef as any}
                                                                    id="tinggi"
                                                                    name="tinggi"
                                                                    value={formData.tinggi}
                                                                    onChange={handleInputChange}
                                                                    onBlur={handleBmiBlur}
                                                                    onKeyDown={(e) => handleKeyDown(e as any, 'tinggi', 'berat')}
                                                                    placeholder="Tinggi badan"
                                                                    required
                                                                />
                                                            </div>
                                                            <div>
                                                                <Label htmlFor="berat">Berat Badan (kg) <span className="text-red-500">*</span></Label>
                                                                <Input
                                                                    ref={beratRef as any}
                                                                    id="berat"
                                                                    name="berat"
                                                                    value={formData.berat}
                                                                    onChange={handleInputChange}
                                                                    onBlur={handleBmiBlur}
                                                                    onKeyDown={(e) => handleKeyDown(e as any, 'berat', 'jenisAlergi')}
                                                                    placeholder="Berat badan"
                                                                    required
                                                                />
                                                            </div>
                                                            <div>
                                                                <Label htmlFor="nilai_bmi">Nilai BMI <span className="text-red-500">*</span></Label>
                                                                <Input id="nilai_bmi" name="nilai_bmi" value={formData.nilai_bmi} readOnly />
                                                            </div>
                                                            <div>
                                                                <Label htmlFor="status_bmi">Status BMI <span className="text-red-500">*</span></Label>
                                                                <Input id="status_bmi" name="status_bmi" value={formData.status_bmi} readOnly />
                                                            </div>
                                                        </div>
                                                    </div>

                                                    {/* Alergi */}
                                                    <div>
                                                        <h3 className="text-md mb-3 font-medium">Alergi</h3>
                                                        <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                                                            {/* Jenis Alergi */}
                                                            <div>
                                                                <Label htmlFor="jenis_alergi">Jenis Alergi <span className="text-red-500">*</span></Label>
                                                                <Popover>
                                                                    <PopoverTrigger asChild>
                                                                        <Button variant="outline" className="w-full justify-between h-auto min-h-[40px]">
                                                                            <span className="truncate text-left flex-1 mr-2">
                                                                                {formData.jenis_alergi.length > 0
                                                                                    ? formData.jenis_alergi
                                                                                        .map((v: string) => (v === '00' ? 'Tidak ada' : v))
                                                                                        .join(', ')
                                                                                    : 'Pilih jenis alergi'}
                                                                            </span>
                                                                            <ChevronsUpDown className="h-4 w-4 shrink-0 opacity-50" />
                                                                        </Button>
                                                                    </PopoverTrigger>
                                                                    <PopoverContent className="w-[300px] p-0">
                                                                        <Command>
                                                                            <CommandList>
                                                                                <CommandEmpty>Tidak ada data</CommandEmpty>
                                                                                <CommandGroup>
                                                                                    <CommandItem
                                                                                        value="00"
                                                                                        onSelect={() => {
                                                                                            const selected = formData.jenis_alergi.includes('00')
                                                                                                ? formData.jenis_alergi.filter((v) => v !== '00')
                                                                                                : [...formData.jenis_alergi, '00'];
                                                                                            handleSelectChange('jenis_alergi', selected);

                                                                                            // Jika "00" dipilih, set alergi = ["00"]
                                                                                            if (selected.includes('00')) {
                                                                                                handleSelectChange('alergi', ['00']);
                                                                                            } else {
                                                                                                handleSelectChange('alergi', []);
                                                                                            }
                                                                                        }}
                                                                                    >
                                                                                        <Check
                                                                                            className={cn(
                                                                                                'mr-2 h-4 w-4',
                                                                                                formData.jenis_alergi.includes('00')
                                                                                                    ? 'opacity-100'
                                                                                                    : 'opacity-0',
                                                                                            )}
                                                                                        />
                                                                                        Tidak ada
                                                                                    </CommandItem>
                                                                                    {jenisAlergiOptions.map((opt: string) => (
                                                                                        <CommandItem
                                                                                            key={opt}
                                                                                            value={opt}
                                                                                            onSelect={() => {
                                                                                                const selected = formData.jenis_alergi.includes(opt)
                                                                                                    ? formData.jenis_alergi.filter((v) => v !== opt)
                                                                                                    : [...formData.jenis_alergi, opt];
                                                                                                handleSelectChange('jenis_alergi', selected);
                                                                                            }}
                                                                                        >
                                                                                            <Check
                                                                                                className={cn(
                                                                                                    'mr-2 h-4 w-4',
                                                                                                    formData.jenis_alergi.includes(opt)
                                                                                                        ? 'opacity-100'
                                                                                                        : 'opacity-0',
                                                                                                )}
                                                                                            />
                                                                                            {opt}
                                                                                        </CommandItem>
                                                                                    ))}
                                                                                </CommandGroup>
                                                                            </CommandList>
                                                                        </Command>
                                                                    </PopoverContent>
                                                                </Popover>
                                                            </div>

                                                            {/* Detail Alergi */}
                                                            <div>
                                                                <Label htmlFor="alergi">Detail Alergi <span className="text-red-500">*</span></Label>
                                                                <Popover>
                                                                    <PopoverTrigger asChild>
                                                                        <Button
                                                                            variant="outline"
                                                                            disabled={formData.jenis_alergi.length === 0}
                                                                            className="w-full justify-between h-auto min-h-[40px]"
                                                                        >
                                                                            <span className="truncate text-left flex-1 mr-2">
                                                                                {formData.alergi.length > 0
                                                                                    ? formData.alergi
                                                                                        .map((v: string) => {
                                                                                            if (v === '00') return 'Tidak ada';
                                                                                            // Look up nama from detailAlergiOptions or alergi_data
                                                                                            const found = detailAlergiOptions.find(opt => String(opt.id) === v || opt.nama === v);
                                                                                            return found ? found.nama : v;
                                                                                        })
                                                                                        .join(', ')
                                                                                    : formData.jenis_alergi.length === 0
                                                                                        ? 'Pilih jenis terlebih dahulu'
                                                                                        : 'Pilih detail alergi'}
                                                                            </span>
                                                                            <ChevronsUpDown className="h-4 w-4 shrink-0 opacity-50" />
                                                                        </Button>
                                                                    </PopoverTrigger>
                                                                    <PopoverContent className="w-[300px] p-0">
                                                                        <Command>
                                                                            <CommandList>
                                                                                <CommandEmpty>Tidak ada data</CommandEmpty>
                                                                                <CommandGroup>
                                                                                    <CommandItem
                                                                                        value="00"
                                                                                        onSelect={() => {
                                                                                            const selected = formData.alergi.includes('00')
                                                                                                ? formData.alergi.filter((v) => v !== '00')
                                                                                                : [...formData.alergi, '00'];
                                                                                            handleSelectChange('alergi', selected);
                                                                                        }}
                                                                                    >
                                                                                        <Check
                                                                                            className={cn(
                                                                                                'mr-2 h-4 w-4',
                                                                                                formData.alergi.includes('00')
                                                                                                    ? 'opacity-100'
                                                                                                    : 'opacity-0',
                                                                                            )}
                                                                                        />
                                                                                        Tidak ada
                                                                                    </CommandItem>
                                                                                    {detailAlergiOptions.map((item: AlergiData) => (
                                                                                        <CommandItem
                                                                                            key={item.id}
                                                                                            value={(item.nama || '').trim()}
                                                                                            onSelect={() => {
                                                                                                const value = (item.nama || '').trim();
                                                                                                const selected = formData.alergi.includes(value)
                                                                                                    ? formData.alergi.filter((v) => v !== value)
                                                                                                    : [...formData.alergi, value];
                                                                                                handleSelectChange('alergi', selected);
                                                                                            }}
                                                                                        >
                                                                                            <Check
                                                                                                className={cn(
                                                                                                    'mr-2 h-4 w-4',
                                                                                                    formData.alergi.includes((item.nama || '').trim())
                                                                                                        ? 'opacity-100'
                                                                                                        : 'opacity-0',
                                                                                                )}
                                                                                            />
                                                                                            {(item.nama || '').trim()}
                                                                                        </CommandItem>
                                                                                    ))}
                                                                                </CommandGroup>
                                                                            </CommandList>
                                                                        </Command>
                                                                    </PopoverContent>
                                                                </Popover>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    {/* GCS */}
                                                    <div>
                                                        <h3 className="text-md mb-3 font-medium">Glasgow Coma Scale (GCS)</h3>
                                                        <div className="grid grid-cols-1 gap-4 md:grid-cols-4">
                                                            <div>
                                                                <Label htmlFor="eye">Eye Response <span className="text-red-500">*</span></Label>
                                                                <Select
                                                                    value={String(formData.eye)}
                                                                    onValueChange={(value) => handleSelectChange('eye', value)}
                                                                >
                                                                    <SelectTrigger>
                                                                        <SelectValue placeholder="Pilih Eye Response" />
                                                                    </SelectTrigger>
                                                                    <SelectContent>
                                                                        {gcs_eye.map((item) => (
                                                                            <SelectItem key={item.id} value={item.skor}>
                                                                                <span className="truncate">{item.skor} - {item.nama}</span>
                                                                            </SelectItem>
                                                                        ))}
                                                                    </SelectContent>
                                                                </Select>
                                                            </div>
                                                            <div>
                                                                <Label htmlFor="verbal">Verbal Response <span className="text-red-500">*</span></Label>
                                                                <Select
                                                                    value={String(formData.verbal)}
                                                                    onValueChange={(value) => handleSelectChange('verbal', value)}
                                                                >
                                                                    <SelectTrigger>
                                                                        <SelectValue placeholder="Pilih Verbal Response" />
                                                                    </SelectTrigger>
                                                                    <SelectContent>
                                                                        {gcs_verbal.map((item) => (
                                                                            <SelectItem key={item.id} value={item.skor}>
                                                                                <span className="truncate">{item.skor} - {item.nama}</span>
                                                                            </SelectItem>
                                                                        ))}
                                                                    </SelectContent>
                                                                </Select>
                                                            </div>
                                                            <div>
                                                                <Label htmlFor="motorik">Motor Response <span className="text-red-500">*</span></Label>
                                                                <Select
                                                                    value={String(formData.motorik)}
                                                                    onValueChange={(value) => handleSelectChange('motorik', value)}
                                                                >
                                                                    <SelectTrigger>
                                                                        <SelectValue placeholder="Pilih Motor Response" />
                                                                    </SelectTrigger>
                                                                    <SelectContent>
                                                                        {gcs_motorik.map((item) => (
                                                                            <SelectItem key={item.id} value={item.skor}>
                                                                                <span className="truncate">{item.skor} - {item.nama}</span>
                                                                            </SelectItem>
                                                                        ))}
                                                                    </SelectContent>
                                                                </Select>
                                                            </div>
                                                            <div>
                                                                <Label htmlFor="kesadaran">Kesadaran <span className="text-red-500">*</span></Label>
                                                                <Input
                                                                    id="kesadaran"
                                                                    name="kesadaran"
                                                                    value={formData.kesadaran}
                                                                    readOnly
                                                                    className="border-input bg-background"
                                                                    placeholder="Otomatis terisi"
                                                                />
                                                            </div>
                                                        </div>
                                                    </div>
                                                </CardContent>
                                            </div>
                                        </Card>

                                        {/* HTT (Head To Toe) Section */}
                                        <Card>
                                            <CardHeader className="flex flex-row items-center justify-between">
                                                <CardTitle className="text-lg">
                                                    Head To Toe (HTT)
                                                </CardTitle>
                                                <Button type="button" variant="ghost" size="sm" onClick={() => setOpenHtt(!openHtt)}>
                                                    <ChevronDown className={cn("h-4 w-4", openHtt ? "" : "-rotate-90")} />
                                                </Button>
                                            </CardHeader>
                                            <div
                                                className={`overflow-hidden transition-all duration-300 ease-in-out ${openHtt ? 'max-h-[2000px] opacity-100' : 'max-h-0 opacity-0'}`}
                                            >
                                                <CardContent className="space-y-6">
                                                    {/* HTT Input Controls: 2 selects, 1 text, Add button */}
                                                    {/* HTT Input Controls: 2 selects on top row, detail + button on bottom row */}
                                                    <div className="space-y-4">
                                                        {/* Row 1: Pemeriksaan, Sub Pemeriksaan & Button */}
                                                        <div className="grid grid-cols-1 sm:grid-cols-12 gap-4">
                                                            <div className="sm:col-span-5">
                                                                <Label className="text-sm">Pemeriksaan <span className="text-red-500">*</span></Label>
                                                                <Select value={selectedHtt} onValueChange={handleHttChange}>
                                                                    <SelectTrigger className="mt-1 text-sm">
                                                                        <SelectValue placeholder="-- Pilih Pemeriksaan --" />
                                                                    </SelectTrigger>
                                                                    <SelectContent>
                                                                        {httOptions.map((opt) => (
                                                                            <SelectItem key={opt.id} value={String(opt.id)}>
                                                                                {opt.nama_pemeriksaan}
                                                                            </SelectItem>
                                                                        ))}
                                                                    </SelectContent>
                                                                </Select>
                                                            </div>

                                                            <div className="sm:col-span-5">
                                                                <Label className="text-sm">Sub Pemeriksaan <span className="text-red-500">*</span></Label>
                                                                <Select
                                                                    value={selectedSubHtt}
                                                                    onValueChange={(v) => setSelectedSubHtt(v)}
                                                                    disabled={!selectedHtt || subOptions.length === 0}
                                                                >
                                                                    <SelectTrigger className="mt-1 text-sm">
                                                                        <SelectValue
                                                                            placeholder={
                                                                                subOptions.length === 0
                                                                                    ? 'Tidak ada Sub Pemeriksaan'
                                                                                    : '-- Pilih Sub Pemeriksaan --'
                                                                            }
                                                                        />
                                                                    </SelectTrigger>
                                                                    <SelectContent>
                                                                        {subOptions.map((sub) => (
                                                                            <SelectItem key={sub.id} value={String(sub.id)}>
                                                                                {sub.nama}
                                                                            </SelectItem>
                                                                        ))}
                                                                    </SelectContent>
                                                                </Select>
                                                            </div>

                                                            <div className="sm:col-span-2">
                                                                <Label className="text-sm opacity-0">Action</Label>
                                                                <div className="mt-1 flex gap-2">
                                                                    <Button type="button" className="flex-1" onClick={handleAddHtt}>
                                                                        {editingHttIndex !== null ? 'Update' : 'Tambah'}
                                                                    </Button>
                                                                    {editingHttIndex !== null && (
                                                                        <Button type="button" variant="outline" onClick={handleCancelEditHtt}>
                                                                            Batal
                                                                        </Button>
                                                                    )}
                                                                </div>
                                                            </div>
                                                        </div>

                                                        {/* Row 2: Detail (full width) */}
                                                        <div>
                                                            <Label className="text-sm">Detail <span className="text-red-500">*</span></Label>
                                                            <Textarea
                                                                className="mt-1 min-h-[80px] resize-y"
                                                                placeholder="Tulis detail pemeriksaan..."
                                                                value={httDetailText}
                                                                onChange={(e) => setHttDetailText(e.target.value)}
                                                            />
                                                        </div>
                                                    </div>
                                                    {/* HTT Items Table */}
                                                    {httItems.length > 0 && (
                                                        <div>
                                                            <Table>
                                                                <TableHeader>
                                                                    <TableRow>
                                                                        <TableHead>Pemeriksaan</TableHead>
                                                                        <TableHead>Sub Pemeriksaan</TableHead>
                                                                        <TableHead>Detail</TableHead>
                                                                        <TableHead className="w-[100px]">Aksi</TableHead>
                                                                    </TableRow>
                                                                </TableHeader>
                                                                <TableBody>
                                                                    {httItems.map((item, index) => (
                                                                        <TableRow key={index} className={editingHttIndex === index ? '' : ''}>
                                                                            <TableCell>{item.pemeriksaan}</TableCell>
                                                                            <TableCell>{item.subPemeriksaan}</TableCell>
                                                                            <TableCell>{item.detail}</TableCell>
                                                                            <TableCell>
                                                                                <div className="flex gap-2">
                                                                                    <Button
                                                                                        type="button"
                                                                                        variant="ghost"
                                                                                        size="sm"
                                                                                        onClick={() => handleEditHtt(index)}
                                                                                        disabled={editingHttIndex !== null && editingHttIndex !== index}
                                                                                        title="Edit"
                                                                                    >
                                                                                        <Pencil className="h-4 w-4" />
                                                                                    </Button>
                                                                                    <Button
                                                                                        type="button"
                                                                                        variant="ghost"
                                                                                        size="sm"
                                                                                        onClick={() => handleDeleteHtt(index)}
                                                                                        disabled={editingHttIndex !== null}
                                                                                        title="Hapus"
                                                                                    >
                                                                                        <Trash2 className="h-4 w-4" />
                                                                                    </Button>
                                                                                </div>
                                                                            </TableCell>
                                                                        </TableRow>
                                                                    ))}
                                                                </TableBody>
                                                            </Table>
                                                        </div>
                                                    )}
                                                </CardContent>
                                            </div>
                                        </Card>

                                        {/* Diet Section moved above */}

                                        {/* Odontogram Section - Only show for dental clinic */}
                                        {isDentalClinic() && (
                                            <Card>
                                                <CardHeader className="flex flex-row items-center justify-between">
                                                    <CardTitle className="text-lg">Odontogram</CardTitle>
                                                    <Button type="button" variant="ghost" size="sm" onClick={() => setOpenOdontogram(!openOdontogram)}>
                                                        <ChevronDown className={cn("h-4 w-4", openOdontogram ? "" : "-rotate-90")} />
                                                    </Button>
                                                </CardHeader>
                                                <div className={`overflow-hidden transition-all duration-300 ease-in-out ${openOdontogram ? 'max-h-[1000px] opacity-100' : 'max-h-0 opacity-0'}`}>
                                                    <CardContent className="p-0">
                                                        <div className="w-full p-8 min-h-[300px] flex flex-col justify-center">
                                                            <div className="border-2 border-black dark:border-white rounded-lg p-8">
                                                                {/* Adult Upper Teeth (18-11, 21-28) - 16 kotak */}
                                                                <div className="flex justify-center mb-4">
                                                                    <div className="flex items-center">
                                                                        {/* Kiri 8 kotak (18-11) */}
                                                                        <div className="flex items-center gap-1 mr-4">
                                                                            {['18', '17', '16', '15', '14', '13', '12', '11'].map((tooth) => (
                                                                                <div key={tooth} className="flex flex-col items-center">
                                                                                    <span className="text-xs font-medium mb-1 text-black dark:text-white">{tooth}</span>
                                                                                    <div
                                                                                        className={`w-12 h-12 border-2 border-black dark:border-white cursor-pointer hover:bg-gray-200 dark:hover:bg-gray-800 relative ${['18', '17', '16', '15', '14'].includes(tooth)
                                                                                            ? 'bg-white dark:bg-white'
                                                                                            : 'bg-white dark:bg-white'
                                                                                            }`}
                                                                                        onClick={() => handleToothClick(tooth)}
                                                                                    >
                                                                                        {/* Use original Molar.svg for teeth 18-14, Insisivus.svg for others */}
                                                                                        {['18', '17', '16', '15', '14'].includes(tooth) ? (
                                                                                            <img
                                                                                                src="/img/odo/Molar.svg"
                                                                                                alt={`Tooth ${tooth}`}
                                                                                                className="w-full h-full object-contain"
                                                                                            />
                                                                                        ) : (
                                                                                            <img
                                                                                                src="/img/odo/Insisivus.svg"
                                                                                                alt={`Tooth ${tooth}`}
                                                                                                className="w-full h-full object-contain"
                                                                                            />
                                                                                        )}

                                                                                        {/* Visual indicator for tooth condition */}
                                                                                        {formData.Decayed?.includes(tooth) && (
                                                                                            <div className="absolute inset-0 bg-red-500 opacity-30 flex items-center justify-center">
                                                                                                <span className="text-xs font-bold text-white">C</span>
                                                                                            </div>
                                                                                        )}
                                                                                        {formData.Missing?.includes(tooth) && (
                                                                                            <div className="absolute inset-0 bg-gray-500 opacity-30 flex items-center justify-center">
                                                                                                <span className="text-xs font-bold text-white">M</span>
                                                                                            </div>
                                                                                        )}
                                                                                        {formData.Filled?.includes(tooth) && (
                                                                                            <div className="absolute inset-0 bg-blue-500 opacity-30 flex items-center justify-center">
                                                                                                <span className="text-xs font-bold text-white">F</span>
                                                                                            </div>
                                                                                        )}
                                                                                    </div>
                                                                                </div>
                                                                            ))}
                                                                        </div>
                                                                        {/* Kanan 8 kotak (21-28) */}
                                                                        <div className="flex items-center gap-1 ml-4">
                                                                            {['21', '22', '23', '24', '25', '26', '27', '28'].map((tooth) => (
                                                                                <div key={tooth} className="flex flex-col items-center">
                                                                                    <span className="text-xs font-medium mb-1 text-black dark:text-white">{tooth}</span>
                                                                                    <div
                                                                                        className={`w-12 h-12 border-2 border-black dark:border-white cursor-pointer hover:bg-gray-200 dark:hover:bg-gray-800 relative ${['24', '25', '26', '27', '28'].includes(tooth)
                                                                                            ? 'bg-white dark:bg-white'
                                                                                            : 'bg-white dark:bg-white'
                                                                                            }`}
                                                                                        onClick={() => handleToothClick(tooth)}
                                                                                    >
                                                                                        {/* Use original Molar.svg for teeth 24-28, Insisivus.svg for others */}
                                                                                        {['24', '25', '26', '27', '28'].includes(tooth) ? (
                                                                                            <img
                                                                                                src="/img/odo/Molar.svg"
                                                                                                alt={`Tooth ${tooth}`}
                                                                                                className="w-full h-full object-contain"
                                                                                            />
                                                                                        ) : (
                                                                                            <img
                                                                                                src="/img/odo/Insisivus.svg"
                                                                                                alt={`Tooth ${tooth}`}
                                                                                                className="w-full h-full object-contain"
                                                                                            />
                                                                                        )}

                                                                                        {/* Visual indicator for tooth condition */}
                                                                                        {formData.Decayed?.includes(tooth) && (
                                                                                            <div className="absolute inset-0 bg-red-500 opacity-30 flex items-center justify-center">
                                                                                                <span className="text-xs font-bold text-white">C</span>
                                                                                            </div>
                                                                                        )}
                                                                                        {formData.Missing?.includes(tooth) && (
                                                                                            <div className="absolute inset-0 bg-gray-500 opacity-30 flex items-center justify-center">
                                                                                                <span className="text-xs font-bold text-white">M</span>
                                                                                            </div>
                                                                                        )}
                                                                                        {formData.Filled?.includes(tooth) && (
                                                                                            <div className="absolute inset-0 bg-blue-500 opacity-30 flex items-center justify-center">
                                                                                                <span className="text-xs font-bold text-white">F</span>
                                                                                            </div>
                                                                                        )}
                                                                                    </div>
                                                                                </div>
                                                                            ))}
                                                                        </div>
                                                                    </div>
                                                                </div>

                                                                {/* Primary Upper Teeth (55-51, 61-65) - 10 kotak */}
                                                                <div className="flex justify-center mb-4">
                                                                    <div className="flex items-center">
                                                                        {/* Kiri 5 kotak (55-51) */}
                                                                        <div className="flex items-center gap-1 mr-4">
                                                                            {['55', '54', '53', '52', '51'].map((tooth) => (
                                                                                <div key={tooth} className="flex flex-col items-center">
                                                                                    <span className="text-xs font-medium mb-1 text-black dark:text-white">{tooth}</span>
                                                                                    <div
                                                                                        className={`w-12 h-12 border-2 border-black dark:border-white cursor-pointer hover:bg-gray-200 dark:hover:bg-gray-800 relative ${['55', '54'].includes(tooth)
                                                                                            ? 'bg-white dark:bg-white'
                                                                                            : 'bg-white dark:bg-white'
                                                                                            }`}
                                                                                        onClick={() => handleToothClick(tooth)}
                                                                                    >
                                                                                        {/* Use original Molar.svg for teeth 55,54, Insisivus.svg for others */}
                                                                                        {['55', '54'].includes(tooth) ? (
                                                                                            <img
                                                                                                src="/img/odo/Molar.svg"
                                                                                                alt={`Tooth ${tooth}`}
                                                                                                className="w-full h-full object-contain"
                                                                                            />
                                                                                        ) : (
                                                                                            <img
                                                                                                src="/img/odo/Insisivus.svg"
                                                                                                alt={`Tooth ${tooth}`}
                                                                                                className="w-full h-full object-contain"
                                                                                            />
                                                                                        )}

                                                                                        {/* Visual indicator for tooth condition */}
                                                                                        {formData.Decayed?.includes(tooth) && (
                                                                                            <div className="absolute inset-0 bg-red-500 opacity-30 flex items-center justify-center">
                                                                                                <span className="text-xs font-bold text-white">C</span>
                                                                                            </div>
                                                                                        )}
                                                                                        {formData.Missing?.includes(tooth) && (
                                                                                            <div className="absolute inset-0 bg-gray-500 opacity-30 flex items-center justify-center">
                                                                                                <span className="text-xs font-bold text-white">M</span>
                                                                                            </div>
                                                                                        )}
                                                                                        {formData.Filled?.includes(tooth) && (
                                                                                            <div className="absolute inset-0 bg-blue-500 opacity-30 flex items-center justify-center">
                                                                                                <span className="text-xs font-bold text-white">F</span>
                                                                                            </div>
                                                                                        )}
                                                                                    </div>
                                                                                </div>
                                                                            ))}
                                                                        </div>
                                                                        {/* Kanan 5 kotak (61-65) */}
                                                                        <div className="flex items-center gap-1 ml-4">
                                                                            {['61', '62', '63', '64', '65'].map((tooth) => (
                                                                                <div key={tooth} className="flex flex-col items-center">
                                                                                    <span className="text-xs font-medium mb-1 text-black dark:text-white">{tooth}</span>
                                                                                    <div
                                                                                        className={`w-12 h-12 border-2 border-black dark:border-white cursor-pointer hover:bg-gray-200 dark:hover:bg-gray-800 relative ${['64', '65'].includes(tooth)
                                                                                            ? 'bg-white dark:bg-white'
                                                                                            : 'bg-white dark:bg-white'
                                                                                            }`}
                                                                                        onClick={() => handleToothClick(tooth)}
                                                                                    >
                                                                                        {/* Use original Molar.svg for teeth 64,65, Insisivus.svg for others */}
                                                                                        {['64', '65'].includes(tooth) ? (
                                                                                            <img
                                                                                                src="/img/odo/Molar.svg"
                                                                                                alt={`Tooth ${tooth}`}
                                                                                                className="w-full h-full object-contain"
                                                                                            />
                                                                                        ) : (
                                                                                            <img
                                                                                                src="/img/odo/Insisivus.svg"
                                                                                                alt={`Tooth ${tooth}`}
                                                                                                className="w-full h-full object-contain"
                                                                                            />
                                                                                        )}

                                                                                        {/* Visual indicator for tooth condition */}
                                                                                        {formData.Decayed?.includes(tooth) && (
                                                                                            <div className="absolute inset-0 bg-red-500 opacity-30 flex items-center justify-center">
                                                                                                <span className="text-xs font-bold text-white">C</span>
                                                                                            </div>
                                                                                        )}
                                                                                        {formData.Missing?.includes(tooth) && (
                                                                                            <div className="absolute inset-0 bg-gray-500 opacity-30 flex items-center justify-center">
                                                                                                <span className="text-xs font-bold text-white">M</span>
                                                                                            </div>
                                                                                        )}
                                                                                        {formData.Filled?.includes(tooth) && (
                                                                                            <div className="absolute inset-0 bg-blue-500 opacity-30 flex items-center justify-center">
                                                                                                <span className="text-xs font-bold text-white">F</span>
                                                                                            </div>
                                                                                        )}
                                                                                    </div>
                                                                                </div>
                                                                            ))}
                                                                        </div>
                                                                    </div>
                                                                </div>

                                                                {/* Center Line */}
                                                                <div className="flex justify-center mb-4">
                                                                    <div className="w-px h-6 bg-black dark:bg-white"></div>
                                                                </div>

                                                                {/* Primary Lower Teeth (85-81, 71-75) - 10 kotak */}
                                                                <div className="flex justify-center mb-4">
                                                                    <div className="flex items-center">
                                                                        {/* Kiri 5 kotak (85-81) */}
                                                                        <div className="flex items-center gap-1 mr-4">
                                                                            {['85', '84', '83', '82', '81'].map((tooth) => (
                                                                                <div key={tooth} className="flex flex-col items-center">
                                                                                    <div
                                                                                        className={`w-12 h-12 border-2 border-black dark:border-white cursor-pointer hover:bg-gray-200 dark:hover:bg-gray-800 relative ${['85', '84'].includes(tooth)
                                                                                            ? 'bg-white dark:bg-white'
                                                                                            : 'bg-white dark:bg-white'
                                                                                            }`}
                                                                                        onClick={() => handleToothClick(tooth)}
                                                                                    >
                                                                                        {/* Use original Molar.svg for teeth 85,84, Insisivus.svg for others */}
                                                                                        {['85', '84'].includes(tooth) ? (
                                                                                            <img
                                                                                                src="/img/odo/Molar.svg"
                                                                                                alt={`Tooth ${tooth}`}
                                                                                                className="w-full h-full object-contain"
                                                                                            />
                                                                                        ) : (
                                                                                            <img
                                                                                                src="/img/odo/Insisivus.svg"
                                                                                                alt={`Tooth ${tooth}`}
                                                                                                className="w-full h-full object-contain"
                                                                                            />
                                                                                        )}

                                                                                        {/* Visual indicator for tooth condition */}
                                                                                        {formData.Decayed?.includes(tooth) && (
                                                                                            <div className="absolute inset-0 bg-red-500 opacity-30 flex items-center justify-center">
                                                                                                <span className="text-xs font-bold text-white">C</span>
                                                                                            </div>
                                                                                        )}
                                                                                        {formData.Missing?.includes(tooth) && (
                                                                                            <div className="absolute inset-0 bg-gray-500 opacity-30 flex items-center justify-center">
                                                                                                <span className="text-xs font-bold text-white">M</span>
                                                                                            </div>
                                                                                        )}
                                                                                        {formData.Filled?.includes(tooth) && (
                                                                                            <div className="absolute inset-0 bg-blue-500 opacity-30 flex items-center justify-center">
                                                                                                <span className="text-xs font-bold text-white">F</span>
                                                                                            </div>
                                                                                        )}
                                                                                    </div>
                                                                                    <span className="text-xs font-medium mt-1 text-black dark:text-white">{tooth}</span>
                                                                                </div>
                                                                            ))}
                                                                        </div>
                                                                        {/* Kanan 5 kotak (71-75) */}
                                                                        <div className="flex items-center gap-1 ml-4">
                                                                            {['71', '72', '73', '74', '75'].map((tooth) => (
                                                                                <div key={tooth} className="flex flex-col items-center">
                                                                                    <div
                                                                                        className={`w-12 h-12 border-2 border-black dark:border-white cursor-pointer hover:bg-gray-200 dark:hover:bg-gray-800 relative ${['74', '75'].includes(tooth)
                                                                                            ? 'bg-white dark:bg-white'
                                                                                            : 'bg-white dark:bg-white'
                                                                                            }`}
                                                                                        onClick={() => handleToothClick(tooth)}
                                                                                    >
                                                                                        {/* Use original Molar.svg for teeth 74,75, Insisivus.svg for others */}
                                                                                        {['74', '75'].includes(tooth) ? (
                                                                                            <img
                                                                                                src="/img/odo/Molar.svg"
                                                                                                alt={`Tooth ${tooth}`}
                                                                                                className="w-full h-full object-contain"
                                                                                            />
                                                                                        ) : (
                                                                                            <img
                                                                                                src="/img/odo/Insisivus.svg"
                                                                                                alt={`Tooth ${tooth}`}
                                                                                                className="w-full h-full object-contain"
                                                                                            />
                                                                                        )}

                                                                                        {/* Visual indicator for tooth condition */}
                                                                                        {formData.Decayed?.includes(tooth) && (
                                                                                            <div className="absolute inset-0 bg-red-500 opacity-30 flex items-center justify-center">
                                                                                                <span className="text-xs font-bold text-white">C</span>
                                                                                            </div>
                                                                                        )}
                                                                                        {formData.Missing?.includes(tooth) && (
                                                                                            <div className="absolute inset-0 bg-gray-500 opacity-30 flex items-center justify-center">
                                                                                                <span className="text-xs font-bold text-white">M</span>
                                                                                            </div>
                                                                                        )}
                                                                                        {formData.Filled?.includes(tooth) && (
                                                                                            <div className="absolute inset-0 bg-blue-500 opacity-30 flex items-center justify-center">
                                                                                                <span className="text-xs font-bold text-white">F</span>
                                                                                            </div>
                                                                                        )}
                                                                                    </div>
                                                                                    <span className="text-xs font-medium mt-1 text-black dark:text-white">{tooth}</span>
                                                                                </div>
                                                                            ))}
                                                                        </div>
                                                                    </div>
                                                                </div>

                                                                {/* Adult Lower Teeth (48-41, 31-38) - 16 kotak */}
                                                                <div className="flex justify-center">
                                                                    <div className="flex items-center">
                                                                        {/* Kiri 8 kotak (48-41) */}
                                                                        <div className="flex items-center gap-1 mr-4">
                                                                            {['48', '47', '46', '45', '44', '43', '42', '41'].map((tooth) => (
                                                                                <div key={tooth} className="flex flex-col items-center">
                                                                                    <div
                                                                                        className={`w-12 h-12 border-2 border-black dark:border-white cursor-pointer hover:bg-gray-200 dark:hover:bg-gray-800 relative ${['48', '47', '46', '45', '44'].includes(tooth)
                                                                                            ? 'bg-white dark:bg-white'
                                                                                            : 'bg-white dark:bg-white'
                                                                                            }`}
                                                                                        onClick={() => handleToothClick(tooth)}
                                                                                    >
                                                                                        {/* Use original Molar.svg for teeth 48-44, Insisivus.svg for others */}
                                                                                        {['48', '47', '46', '45', '44'].includes(tooth) ? (
                                                                                            <img
                                                                                                src="/img/odo/Molar.svg"
                                                                                                alt={`Tooth ${tooth}`}
                                                                                                className="w-full h-full object-contain"
                                                                                            />
                                                                                        ) : (
                                                                                            <img
                                                                                                src="/img/odo/Insisivus.svg"
                                                                                                alt={`Tooth ${tooth}`}
                                                                                                className="w-full h-full object-contain"
                                                                                            />
                                                                                        )}

                                                                                        {/* Visual indicator for tooth condition */}
                                                                                        {formData.Decayed?.includes(tooth) && (
                                                                                            <div className="absolute inset-0 bg-red-500 opacity-30 flex items-center justify-center">
                                                                                                <span className="text-xs font-bold text-white">C</span>
                                                                                            </div>
                                                                                        )}
                                                                                        {formData.Missing?.includes(tooth) && (
                                                                                            <div className="absolute inset-0 bg-gray-500 opacity-30 flex items-center justify-center">
                                                                                                <span className="text-xs font-bold text-white">M</span>
                                                                                            </div>
                                                                                        )}
                                                                                        {formData.Filled?.includes(tooth) && (
                                                                                            <div className="absolute inset-0 bg-blue-500 opacity-30 flex items-center justify-center">
                                                                                                <span className="text-xs font-bold text-white">F</span>
                                                                                            </div>
                                                                                        )}
                                                                                    </div>
                                                                                    <span className="text-xs font-medium mt-1 text-black dark:text-white">{tooth}</span>
                                                                                </div>
                                                                            ))}
                                                                        </div>
                                                                        {/* Kanan 8 kotak (31-38) */}
                                                                        <div className="flex items-center gap-1 ml-4">
                                                                            {['31', '32', '33', '34', '35', '36', '37', '38'].map((tooth) => (
                                                                                <div key={tooth} className="flex flex-col items-center">
                                                                                    <div
                                                                                        className={`w-12 h-12 border-2 border-black dark:border-white cursor-pointer hover:bg-gray-200 dark:hover:bg-gray-800 relative ${['34', '35', '36', '37', '38'].includes(tooth)
                                                                                            ? 'bg-white dark:bg-white'
                                                                                            : 'bg-white dark:bg-white'
                                                                                            }`}
                                                                                        onClick={() => handleToothClick(tooth)}
                                                                                    >
                                                                                        {/* Use original Molar.svg for teeth 34-38, Insisivus.svg for others */}
                                                                                        {['34', '35', '36', '37', '38'].includes(tooth) ? (
                                                                                            <img
                                                                                                src="/img/odo/Molar.svg"
                                                                                                alt={`Tooth ${tooth}`}
                                                                                                className="w-full h-full object-contain"
                                                                                            />
                                                                                        ) : (
                                                                                            <img
                                                                                                src="/img/odo/Insisivus.svg"
                                                                                                alt={`Tooth ${tooth}`}
                                                                                                className="w-full h-full object-contain"
                                                                                            />
                                                                                        )}

                                                                                        {/* Visual indicator for tooth condition */}
                                                                                        {formData.Decayed?.includes(tooth) && (
                                                                                            <div className="absolute inset-0 bg-red-500 opacity-30 flex items-center justify-center">
                                                                                                <span className="text-xs font-bold text-white">C</span>
                                                                                            </div>
                                                                                        )}
                                                                                        {formData.Missing?.includes(tooth) && (
                                                                                            <div className="absolute inset-0 bg-gray-500 opacity-30 flex items-center justify-center">
                                                                                                <span className="text-xs font-bold text-white">M</span>
                                                                                            </div>
                                                                                        )}
                                                                                        {formData.Filled?.includes(tooth) && (
                                                                                            <div className="absolute inset-0 bg-blue-500 opacity-30 flex items-center justify-center">
                                                                                                <span className="text-xs font-bold text-white">F</span>
                                                                                            </div>
                                                                                        )}
                                                                                    </div>
                                                                                    <span className="text-xs font-medium mt-1 text-black dark:text-white">{tooth}</span>
                                                                                </div>
                                                                            ))}
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </CardContent>

                                                    {/* Tabel Elemen Gigi - CardContent Terpisah */}
                                                    {toothElements.length > 0 && (
                                                        <CardContent>
                                                            <Card>
                                                                <CardHeader className="pb-3">
                                                                    <CardTitle className="text-base">Daftar Elemen Gigi</CardTitle>
                                                                </CardHeader>
                                                                <CardContent className="pt-0">
                                                                    <div className="overflow-x-auto">
                                                                        <Table>
                                                                            <TableHeader>
                                                                                <TableRow>
                                                                                    <TableHead className="w-[80px] text-xs">No. Gigi</TableHead>
                                                                                    <TableHead className="text-xs">Kode Diagnosa</TableHead>
                                                                                    <TableHead className="text-xs">Nama Diagnosa</TableHead>
                                                                                    <TableHead className="text-xs">Kode Prosedur</TableHead>
                                                                                    <TableHead className="text-xs">Nama Prosedur</TableHead>
                                                                                    <TableHead className="w-[120px] text-right text-xs">Aksi</TableHead>
                                                                                </TableRow>
                                                                            </TableHeader>
                                                                            <TableBody>
                                                                                {toothElements.map((element) => (
                                                                                    <TableRow key={element.id}>
                                                                                        <TableCell className="font-medium text-sm">{element.toothNumber}</TableCell>
                                                                                        <TableCell className="font-mono text-xs">{element.diagnosis}</TableCell>
                                                                                        <TableCell className="text-xs">{truncateText(element.diagnosisName, 25)}</TableCell>
                                                                                        <TableCell className="font-mono text-xs">{element.procedure || '-'}</TableCell>
                                                                                        <TableCell className="text-xs">{element.procedureName ? truncateText(element.procedureName, 25) : '-'}</TableCell>
                                                                                        <TableCell className="text-right">
                                                                                            <div className="flex justify-end gap-1">
                                                                                                <Button
                                                                                                    type="button"
                                                                                                    variant="ghost"
                                                                                                    size="sm"
                                                                                                    className="h-6 w-6 p-0"
                                                                                                    onClick={(e) => {
                                                                                                        e.preventDefault();
                                                                                                        e.stopPropagation();
                                                                                                        editToothElement(element);
                                                                                                    }}
                                                                                                    title="Edit"
                                                                                                >
                                                                                                    <Pencil className="h-3 w-3" />
                                                                                                </Button>
                                                                                                <Button
                                                                                                    type="button"
                                                                                                    variant="ghost"
                                                                                                    size="sm"
                                                                                                    className="h-6 w-6 p-0"
                                                                                                    onClick={(e) => {
                                                                                                        e.preventDefault();
                                                                                                        e.stopPropagation();
                                                                                                        deleteToothElement(element.id);
                                                                                                    }}
                                                                                                    title="Hapus"
                                                                                                >
                                                                                                    <Trash2 className="h-3 w-3 text-red-600" />
                                                                                                </Button>
                                                                                            </div>
                                                                                        </TableCell>
                                                                                    </TableRow>
                                                                                ))}
                                                                            </TableBody>
                                                                        </Table>
                                                                    </div>
                                                                </CardContent>
                                                            </Card>
                                                        </CardContent>
                                                    )}
                                                </div>
                                            </Card>
                                        )}

                                    </div>
                                    <div className="mt-4 flex justify-between">
                                        <Button type="button" variant="outline" onClick={() => setActiveTab('subyektif')}>
                                            Previous
                                        </Button>
                                        <Button type="button" onClick={() => setActiveTab('assesmen')}>
                                            Next
                                        </Button>
                                    </div>
                                </TabsContent>

                                {/* Assesmen Tab */}
                                <TabsContent value="assesmen" className="mt-4">
                                    <div className="space-y-6">
                                        {/* Assessment Section */}
                                        <Card>
                                            <CardHeader className="flex flex-row items-center justify-between">
                                                <CardTitle className="text-lg">
                                                    Assessment
                                                </CardTitle>
                                                <Button type="button" variant="ghost" size="sm" onClick={() => setOpenAssessment(!openAssessment)}>
                                                    <ChevronDown className={cn("h-4 w-4", openAssessment ? "" : "-rotate-90")} />
                                                </Button>
                                            </CardHeader>
                                            {openAssessment && (
                                                <div className={`transition-all duration-300 ease-in-out`}>
                                                    <CardContent className="space-y-4">
                                                        <div>
                                                            <Label htmlFor="assesmen">Diagnosis / Assessment <span className="text-red-500">*</span></Label>
                                                            <div className="mt-1">
                                                                <RichTextEditor
                                                                    id="assesmen"
                                                                    value={formData.assesmen}
                                                                    onChange={(value) =>
                                                                        handleInputChange({ target: { name: 'assesmen', value } } as any)
                                                                    }
                                                                    placeholder="Masukkan diagnosis atau assessment pasien..."
                                                                />
                                                            </div>
                                                        </div>
                                                    </CardContent>
                                                </div>
                                            )}
                                        </Card>

                                        {/* ICD Section */}
                                        <Card>
                                            <CardHeader className="flex flex-row items-center justify-between">
                                                <CardTitle className="text-lg">ICD</CardTitle>
                                                <Button type="button" variant="ghost" size="sm" onClick={() => setOpenIcd(!openIcd)}>
                                                    <ChevronDown className={cn("h-4 w-4", openIcd ? "" : "-rotate-90")} />
                                                </Button>
                                            </CardHeader>
                                            {openIcd && (
                                                <div className={`transition-all duration-300 ease-in-out`}>
                                                    <CardContent className="space-y-6">
                                                        {/* 2-Column Layout for ICD10 and ICD9 */}
                                                        <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
                                                            {/* ICD 10 Column */}
                                                            <div className="space-y-4">
                                                                <h3 className="border-b pb-2 text-lg font-medium">Diagnosa (ICD 10) <span className="text-red-500">*</span></h3>

                                                                {/* ICD 10 Input Form */}
                                                                <div className="space-y-3">
                                                                    <div className="flex items-end gap-4">
                                                                        <div className="flex-1">
                                                                            <Label htmlFor="icd10">KODE ICD 10</Label>
                                                                            <Select
                                                                                value={icdData.kode_icd10 || ''}
                                                                                onValueChange={(value) => {
                                                                                    const selectedIcd = (icd10Filtered as any[]).find((icd: any) => icd.kode === value);
                                                                                    setIcdData((prev) => ({
                                                                                        ...prev,
                                                                                        kode_icd10: value,
                                                                                        nama_icd10: selectedIcd ? selectedIcd.nama : '',
                                                                                    }));
                                                                                }}
                                                                            >
                                                                                <SelectTrigger className="text-sm w-full">
                                                                                    {icdData.kode_icd10 ? (
                                                                                        <div className="flex w-full items-center gap-1" title={`${icdData.kode_icd10} - ${icdData.nama_icd10 || ''}`}>
                                                                                            <span className="font-mono text-xs text-muted-foreground shrink-0">
                                                                                                {icdData.kode_icd10}
                                                                                            </span>
                                                                                            <span className="truncate">
                                                                                                {truncateText(icdData.nama_icd10 || '', 15)}
                                                                                            </span>
                                                                                        </div>
                                                                                    ) : (
                                                                                        <span className="text-muted-foreground">-- Pilih --</span>
                                                                                    )}
                                                                                </SelectTrigger>
                                                                                <SelectContent className="max-h-80 overflow-auto text-sm">
                                                                                    <div className="p-2">
                                                                                        <input
                                                                                            value={icd10Query}
                                                                                            onChange={(e) => setIcd10Query(e.target.value)}
                                                                                            placeholder="Cari kode/nama ICD10..."
                                                                                            className="w-full rounded border px-2 py-1 text-sm"
                                                                                        />
                                                                                        <div className="mt-2 flex items-center justify-between text-xs text-muted-foreground">
                                                                                            <span>Ditemukan {Array.isArray(icd10Filtered) ? icd10Filtered.length : 0} kode</span>
                                                                                            <button type="button" className="underline" onClick={() => setIcd10Query('')}>Reset</button>
                                                                                        </div>
                                                                                    </div>
                                                                                    {(icd10Filtered as any[])
                                                                                        .slice(0, 200)
                                                                                        .map((item: any) => (
                                                                                            <SelectItem key={item.kode} value={item.kode}>
                                                                                                <div className="flex items-center gap-1">
                                                                                                    <span className="font-mono text-xs text-muted-foreground truncate">{item.kode}</span>
                                                                                                    <span className="truncate">{item.nama}</span>
                                                                                                </div>
                                                                                            </SelectItem>
                                                                                        ))}
                                                                                </SelectContent>
                                                                            </Select>
                                                                        </div>

                                                                        <div className="flex-1">
                                                                            <Label htmlFor="priority_icd10">Prioritas</Label>
                                                                            <Select
                                                                                value={icdData.priority_icd10 || ''}
                                                                                onValueChange={(value) =>
                                                                                    setIcdData((prev) => ({ ...prev, priority_icd10: value }))
                                                                                }
                                                                            >
                                                                                <SelectTrigger className="text-sm">
                                                                                    <SelectValue placeholder="-- Pilih --" />
                                                                                </SelectTrigger>
                                                                                <SelectContent className="z-50">
                                                                                    <SelectItem value="Primary">Primary</SelectItem>
                                                                                    <SelectItem value="Secondary">Secondary</SelectItem>
                                                                                </SelectContent>
                                                                            </Select>
                                                                        </div>

                                                                        <Button
                                                                            type="button"
                                                                            onClick={() => {
                                                                                if (icdData.kode_icd10 && icdData.nama_icd10 && icdData.priority_icd10) {
                                                                                    // Prevent multiple Primary entries
                                                                                    const hasPrimary = icd10List.some(
                                                                                        (it) => (it.priority_icd10 || '').toLowerCase() === 'primary',
                                                                                    );
                                                                                    if (
                                                                                        (icdData.priority_icd10 || '').toLowerCase() === 'primary' &&
                                                                                        hasPrimary
                                                                                    ) {
                                                                                        toast.warning(
                                                                                            'Prioritas Primary untuk ICD10 sudah ada. Tidak boleh lebih dari satu.',
                                                                                        );
                                                                                        return;
                                                                                    }

                                                                                    // Prevent same ICD10 code in both Primary and Secondary
                                                                                    const existingCode = icd10List.find(
                                                                                        (it) => it.kode_icd10 === icdData.kode_icd10
                                                                                    );
                                                                                    if (existingCode) {
                                                                                        toast.warning(
                                                                                            `Kode ICD10 ${icdData.kode_icd10} sudah ada dengan prioritas ${existingCode.priority_icd10}. Tidak boleh duplikasi.`,
                                                                                        );
                                                                                        return;
                                                                                    }
                                                                                    setIcd10List((prev) => [...prev, { ...icdData }]);
                                                                                    setIcdData((prev) => ({
                                                                                        ...prev,
                                                                                        kode_icd10: '',
                                                                                        nama_icd10: '',
                                                                                        priority_icd10: '',
                                                                                    }));
                                                                                }
                                                                            }}
                                                                            size="sm"
                                                                        >
                                                                            + Tambah
                                                                        </Button>
                                                                    </div>
                                                                </div>

                                                                {/* ICD 10 Table */}
                                                                <div>
                                                                    <Table>
                                                                        <TableHeader>
                                                                            <TableRow>
                                                                                <TableHead>Kode</TableHead>
                                                                                <TableHead>Nama Penyakit</TableHead>
                                                                                <TableHead>Prioritas</TableHead>
                                                                                <TableHead>Aksi</TableHead>
                                                                            </TableRow>
                                                                        </TableHeader>
                                                                        <TableBody>
                                                                            {icd10List.map((item, index) => (
                                                                                <TableRow key={index}>
                                                                                    <TableCell className="font-mono">{item.kode_icd10}</TableCell>
                                                                                    <TableCell className="text-sm">
                                                                                        <span title={item.nama_icd10 || ''}>
                                                                                            {truncate(item.nama_icd10 || '', 20)}
                                                                                        </span>
                                                                                    </TableCell>
                                                                                    <TableCell>
                                                                                        <span
                                                                                            className={`rounded px-2 py-1 text-xs ${item.priority_icd10 === 'Primary'
                                                                                                ? 'bg-primary text-primary-foreground'
                                                                                                : 'bg-secondary text-secondary-foreground'
                                                                                                }`}
                                                                                        >
                                                                                            {item.priority_icd10}
                                                                                        </span>
                                                                                    </TableCell>
                                                                                    <TableCell>
                                                                                        <Button
                                                                                            type="button"
                                                                                            variant="destructive"
                                                                                            size="sm"
                                                                                            onClick={() =>
                                                                                                setIcd10List((prev) => prev.filter((_, i) => i !== index))
                                                                                            }
                                                                                        >
                                                                                            Hapus
                                                                                        </Button>
                                                                                    </TableCell>
                                                                                </TableRow>
                                                                            ))}
                                                                        </TableBody>
                                                                    </Table>
                                                                </div>
                                                            </div>

                                                            {/* ICD 9 Column */}
                                                            <div className="space-y-4">
                                                                <h3 className="border-b pb-2 text-lg font-medium">Tindakan (ICD 9)</h3>

                                                                {/* ICD 9 Input Form */}
                                                                <div className="space-y-3">
                                                                    <div className="flex items-end gap-4">
                                                                        <div className="flex-1">
                                                                            <Label htmlFor="icd9">KODE ICD 9</Label>
                                                                            <Select
                                                                                value={icdData.kode_icd9 || ''}
                                                                                onValueChange={(value) => {
                                                                                    const selectedIcd = (icd9Filtered as any[]).find((icd: any) => icd.kode === value);
                                                                                    setIcdData((prev) => ({
                                                                                        ...prev,
                                                                                        kode_icd9: value,
                                                                                        nama_icd9: selectedIcd ? selectedIcd.nama : '',
                                                                                    }));
                                                                                }}
                                                                            >
                                                                                <SelectTrigger className="text-sm">
                                                                                    <SelectValue placeholder="-- Pilih --" />
                                                                                </SelectTrigger>
                                                                                <SelectContent className="max-h-80 overflow-auto text-sm">
                                                                                    <div className="p-2">
                                                                                        <input
                                                                                            value={icd9Query}
                                                                                            onChange={(e) => setIcd9Query(e.target.value)}
                                                                                            placeholder="Cari kode/nama..."
                                                                                            className="w-full rounded border px-2 py-1 text-sm"
                                                                                        />
                                                                                    </div>
                                                                                    {(icd9Filtered as any[])
                                                                                        .slice(0, 200)
                                                                                        .map((item: any) => (
                                                                                            <SelectItem key={item.kode} value={item.kode}>
                                                                                                <div className="flex items-center gap-3">
                                                                                                    <span className="font-mono text-xs text-muted-foreground w-20 truncate">{item.kode}</span>
                                                                                                    <span className="truncate">{item.nama}</span>
                                                                                                </div>
                                                                                            </SelectItem>
                                                                                        ))}
                                                                                </SelectContent>
                                                                            </Select>
                                                                        </div>

                                                                        <Button
                                                                            type="button"
                                                                            onClick={() => {
                                                                                if (icdData.kode_icd9 && icdData.nama_icd9) {
                                                                                    setIcd9List((prev) => [...prev, { ...icdData }]);
                                                                                    setIcdData((prev) => ({
                                                                                        ...prev,
                                                                                        kode_icd9: '',
                                                                                        nama_icd9: '',
                                                                                    }));
                                                                                }
                                                                            }}
                                                                            size="sm"
                                                                        >
                                                                            + Tambah
                                                                        </Button>
                                                                    </div>
                                                                </div>

                                                                {/* ICD 9 Table */}
                                                                <div>
                                                                    <Table>
                                                                        <TableHeader>
                                                                            <TableRow>
                                                                                <TableHead>Kode</TableHead>
                                                                                <TableHead>Nama Penyakit</TableHead>
                                                                                <TableHead>Aksi</TableHead>
                                                                            </TableRow>
                                                                        </TableHeader>
                                                                        <TableBody>
                                                                            {icd9List.map((item, index) => (
                                                                                <TableRow key={index}>
                                                                                    <TableCell className="font-mono">{item.kode_icd9}</TableCell>
                                                                                    <TableCell className="text-sm">
                                                                                        {truncate(item.nama_icd9 || '', 30)}
                                                                                    </TableCell>
                                                                                    <TableCell>
                                                                                        <Button
                                                                                            type="button"
                                                                                            variant="destructive"
                                                                                            size="sm"
                                                                                            onClick={() =>
                                                                                                setIcd9List((prev) => prev.filter((_, i) => i !== index))
                                                                                            }
                                                                                        >
                                                                                            Hapus
                                                                                        </Button>
                                                                                    </TableCell>
                                                                                </TableRow>
                                                                            ))}
                                                                        </TableBody>
                                                                    </Table>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </CardContent>
                                                </div>
                                            )}
                                        </Card>

                                        {/* Tindakan Section */}
                                        <Card>
                                            <CardHeader className="flex flex-row items-center justify-between">
                                                <CardTitle className="text-lg">Tindakan</CardTitle>
                                                <Button type="button" variant="ghost" size="sm" onClick={() => setOpenTindakan(!openTindakan)}>
                                                    <ChevronDown className={cn("h-4 w-4", openTindakan ? "" : "-rotate-90")} />
                                                </Button>
                                            </CardHeader>
                                            <div
                                                className={`overflow-hidden transition-all duration-300 ease-in-out ${openTindakan ? 'max-h-[1000px] opacity-100' : 'max-h-0 opacity-0'}`}
                                            >
                                                <CardContent className="space-y-4">
                                                    <div className="grid grid-cols-1 gap-4 md:grid-cols-3">
                                                        <div>
                                                            <Label htmlFor="jenis_tindakan">Jenis Tindakan</Label>
                                                            <Select
                                                                value={tindakanData.kode_tindakan}
                                                                onValueChange={(value) => {
                                                                    const selectedTindakan = tindakan.find((t) => t.kode === value);
                                                                    // Kepatuhan #16: harga dari matriks tarif SK
                                                                    // menimpa harga master bila tersedia.
                                                                    const dariMatriks = selectedTindakan?.sumber_tarif === 'matriks' && selectedTindakan.harga_matriks != null;
                                                                    setTindakanData((prev) => ({
                                                                        ...prev,
                                                                        kode_tindakan: selectedTindakan ? selectedTindakan.kode : '',
                                                                        jenis_tindakan: selectedTindakan ? selectedTindakan.nama : '',
                                                                        harga: selectedTindakan ? (dariMatriks ? String(selectedTindakan.harga_matriks) : selectedTindakan.tarif_total) : '',
                                                                        manualPricing: false,
                                                                    }));
                                                                    setSkTindakan(dariMatriks ? { nomor: selectedTindakan?.nomor_sk ?? '', tanggal: selectedTindakan?.tanggal_sk ?? '' } : null);
                                                                }}
                                                            >
                                                                <SelectTrigger className="mt-1">
                                                                    <SelectValue placeholder="-- Pilih Tindakan --" />
                                                                </SelectTrigger>
                                                                <SelectContent>
                                                                    {tindakan && tindakan.length > 0 ? (
                                                                        tindakan.map((item) => (
                                                                            <SelectItem key={item.id} value={item.kode}>
                                                                                {item.kode} - {item.nama}
                                                                            </SelectItem>
                                                                        ))
                                                                    ) : (
                                                                        <SelectItem value="no-data" disabled>
                                                                            Tidak ada data tindakan
                                                                        </SelectItem>
                                                                    )}
                                                                </SelectContent>
                                                            </Select>
                                                        </div>
                                                        <div>
                                                            <Label htmlFor="jenis_pelaksana">Pelaksana</Label>
                                                            <Select
                                                                value={tindakanData.jenis_pelaksana}
                                                                onValueChange={(value) => {
                                                                            const selected = tindakan.find((t) => t.kode === tindakanData.kode_tindakan);
                                                                            let autoHarga = '';
                                                                            if (selected) {
                                                                                // Matriks tarif SK: satu harga untuk semua pelaksana.
                                                                                if (selected.sumber_tarif === 'matriks' && selected.harga_matriks != null) {
                                                                                    autoHarga = String(selected.harga_matriks);
                                                                                } else if (value === 'Dokter') autoHarga = selected.tarif_dokter || '';
                                                                                else if (value === 'Perawat') autoHarga = selected.tarif_perawat || '';
                                                                                else if (value === 'Dokter, Perawat') autoHarga = selected.tarif_total || '';
                                                                                else autoHarga = '';
                                                                            }
                                                                    setTindakanData((prev) => ({
                                                                        ...prev,
                                                                        jenis_pelaksana: value,
                                                                        harga: prev.manualPricing ? prev.harga : autoHarga,
                                                                    }));
                                                                }}
                                                            >
                                                                <SelectTrigger className="mt-1">
                                                                    <SelectValue placeholder="-- Pilih Pelaksana --" />
                                                                </SelectTrigger>
                                                                <SelectContent>
                                                                    <SelectItem value="Dokter">Dokter</SelectItem>
                                                                    <SelectItem value="Perawat">Perawat</SelectItem>
                                                                    <SelectItem value="Dokter, Perawat">Dokter & Perawat</SelectItem>
                                                                </SelectContent>
                                                            </Select>
                                                        </div>
                                                        <div>
                                                            <Label htmlFor="harga">Harga</Label>
                                                            <div className="mt-1 flex items-center gap-3">
                                                                <label className="flex items-center gap-2 text-sm">
                                                                    <input
                                                                        type="checkbox"
                                                                        checked={tindakanData.manualPricing}
                                                                        onChange={(e) => {
                                                                            const manual = e.target.checked;
                                                                            if (!manual) {
                                                                                const selected = tindakan.find(
                                                                                    (t) => t.kode === tindakanData.kode_tindakan,
                                                                                );
                                                                     let autoHarga = '';
                                                                                 if (selected) {
                                                                                     if (selected.sumber_tarif === 'matriks' && selected.harga_matriks != null) {
                                                                                         autoHarga = String(selected.harga_matriks);
                                                                                     } else if (tindakanData.jenis_pelaksana === 'Dokter')
                                                                                         autoHarga = selected.tarif_dokter || '';
                                                                                     else if (tindakanData.jenis_pelaksana === 'Perawat')
                                                                                         autoHarga = selected.tarif_perawat || '';
                                                                                     else if (tindakanData.jenis_pelaksana === 'Dokter & Perawat')
                                                                                         autoHarga = selected.tarif_total || '';
                                                                                 }
                                                                                setTindakanData((prev) => ({
                                                                                    ...prev,
                                                                                    manualPricing: false,
                                                                                    harga: autoHarga,
                                                                                }));
                                                                            } else {
                                                                                setTindakanData((prev) => ({ ...prev, manualPricing: true }));
                                                                            }
                                                                        }}
                                                                    />
                                                                    Manual
                                                                </label>
                                                                 <Input
                                                                     id="harga"
                                                                     name="harga"
                                                                     value={tindakanData.harga}
                                                                     onChange={(e) => setTindakanData((prev) => ({ ...prev, harga: e.target.value }))}
                                                                     className="border-input bg-background"
                                                                     placeholder="Otomatis / manual"
                                                                     disabled={
                                                                         tindakanData.jenis_pelaksana === 'Tindakan (Tidak ada harga)' ||
                                                                         !tindakanData.manualPricing
                                                                     }
                                                                 />
                                                             </div>
                                                             {/* Jejak kepatuhan harga reguler (#16): SK diperlihatkan,
                                                                 tanpa SK diberi sinyal untuk diikuti kasir. */}
                                                             <p className="mt-1 text-xs">
                                                                 {skTindakan ? (
                                                                     <span className="rounded bg-emerald-500/10 px-2 py-0.5 text-emerald-600 dark:text-emerald-400">
                                                                         Tarif SK {skTindakan.nomor} ({skTindakan.tanggal})
                                                                     </span>
                                                                 ) : tindakanData.kode_tindakan ? (
                                                                     <span className="rounded bg-amber-500/10 px-2 py-0.5 text-amber-600 dark:text-amber-400">
                                                                         Tanpa SK — harga master
                                                                     </span>
                                                                 ) : null}
                                                             </p>
                                                        </div>
                                                    </div>
                                                    {/* Keterangan dihapus sesuai permintaan */}

                                                    {/* Action Buttons */}
                                                    <div className="flex justify-end">
                                                        <Button
                                                            type="button"
                                                            onClick={() => {
                                                                if (
                                                                    tindakanData.kode_tindakan &&
                                                                    tindakanData.jenis_tindakan &&
                                                                    tindakanData.jenis_pelaksana
                                                                ) {
                                                                    const hargaNumber = Number(tindakanData.harga || 0);
                                                                    setTindakanList((prev) => [
                                                                        ...prev,
                                                                        {
                                                                            kode: tindakanData.kode_tindakan,
                                                                            nama: tindakanData.jenis_tindakan,
                                                                            kategori:
                                                                                tindakan.find((t) => t.kode === tindakanData.kode_tindakan)
                                                                                    ?.kategori || '',
                                                                            pelaksana: tindakanData.jenis_pelaksana,
                                                                            harga: isNaN(hargaNumber) ? 0 : hargaNumber,
                                                                        },
                                                                    ]);
                                                                    setTindakanData({
                                                                        kode_tindakan: '',
                                                                        jenis_tindakan: '',
                                                                        jenis_pelaksana: '',
                                                                        harga: '',
                                                                        manualPricing: false,
                                                                    });
                                                                } else {
                                                                    toast.error('Lengkapi kode, jenis tindakan, dan pelaksana');
                                                                }
                                                            }}
                                                            size="sm"
                                                        >
                                                            + Tambah Tindakan
                                                        </Button>
                                                    </div>

                                                    {/* Daftar Tindakan (inside Tindakan card) */}
                                                    {tindakanList.length > 0 && (
                                                        <div className="mt-4">
                                                            <Table>
                                                                <TableHeader>
                                                                    <TableRow>
                                                                        <TableHead>Kode</TableHead>
                                                                        <TableHead>Jenis Tindakan</TableHead>
                                                                        <TableHead>Pelaksana</TableHead>
                                                                        <TableHead>Harga</TableHead>
                                                                        <TableHead className="text-right">Aksi</TableHead>
                                                                    </TableRow>
                                                                </TableHeader>
                                                                <TableBody>
                                                                    {tindakanList.map((row, idx) => (
                                                                        <TableRow key={`${row.kode}-${idx}`}>
                                                                            <TableCell className="font-mono">{row.kode}</TableCell>
                                                                            <TableCell>{row.nama}</TableCell>
                                                                            <TableCell>{row.pelaksana}</TableCell>
                                                                            <TableCell>Rp {row.harga.toLocaleString('id-ID')}</TableCell>
                                                                            <TableCell className="text-right">
                                                                                <Button
                                                                                    variant="destructive"
                                                                                    size="sm"
                                                                                    onClick={() =>
                                                                                        setTindakanList((prev) => prev.filter((_, i) => i !== idx))
                                                                                    }
                                                                                >
                                                                                    Hapus
                                                                                </Button>
                                                                            </TableCell>
                                                                        </TableRow>
                                                                    ))}
                                                                </TableBody>
                                                            </Table>
                                                        </div>
                                                    )}
                                                </CardContent>
                                            </div>
                                        </Card>
                                    </div>
                                    <div className="mt-4 flex justify-between">
                                        <Button type="button" variant="outline" onClick={() => setActiveTab('objektif')}>
                                            Previous
                                        </Button>
                                        <Button type="button" onClick={() => setActiveTab('plan')}>
                                            Next
                                        </Button>
                                    </div>
                                </TabsContent>

                                {/* Plan Tab */}
                                <TabsContent value="plan" className="mt-4">
                                    <div className="space-y-6">
                                        <Card>
                                            <CardHeader>
                                                <CardTitle className="text-lg">
                                                    Plan dan Edukasi
                                                </CardTitle>
                                            </CardHeader>
                                            <CardContent className="space-y-4">
                                                <div>
                                                    <Label htmlFor="plan">Plan dan Edukasi <span className="text-red-500">*</span></Label>
                                                    <div className="mt-1">
                                                        <RichTextEditor
                                                            id="plan"
                                                            value={formData.plan}
                                                            onChange={(value) => handleInputChange({ target: { name: 'plan', value } } as any)}
                                                            placeholder="Masukkan rencana tindakan dan edukasi untuk pasien (minimal 2 kata)..."
                                                            height={250}
                                                        />
                                                        <p className="mt-1 text-xs text-muted-foreground">
                                                            {(() => {
                                                                const text = formData.plan?.replace(/<[^>]*>/g, '').trim() || '';
                                                                const wordCount = text.split(/\s+/).filter(w => w.length > 0).length;
                                                                return `${wordCount} kata (minimal 2 kata diperlukan)`;
                                                            })()}
                                                        </p>
                                                    </div>
                                                </div>
                                            </CardContent>
                                        </Card>
                                        {/* Diet Section (moved into Plan tab) */}
                                        <Card>
                                            <CardHeader className="flex flex-row items-center justify-between">
                                                <CardTitle className="text-lg">Diet</CardTitle>
                                                <Button type="button" variant="ghost" size="sm" onClick={() => setOpenDiet(!openDiet)}>
                                                    <ChevronDown className={cn("h-4 w-4", openDiet ? "" : "-rotate-90")} />
                                                </Button>
                                            </CardHeader>
                                            <div
                                                className={`overflow-hidden transition-all duration-300 ease-in-out ${openDiet ? 'max-h-[1000px] opacity-100' : 'max-h-0 opacity-0'}`}
                                            >
                                                <CardContent className="space-y-4">
                                                    <div className="grid grid-cols-1 gap-4 md:grid-cols-3">
                                                        <div>
                                                            <Label htmlFor="jenis_diet">Jenis Diet</Label>
                                                            <Select
                                                                value={dietData.jenis_diet}
                                                                onValueChange={(value) => setDietData((prev) => ({ ...prev, jenis_diet: value }))}
                                                            >
                                                                <SelectTrigger className="mt-1">
                                                                    <SelectValue placeholder="Pilih Jenis Diet" />
                                                                </SelectTrigger>
                                                                <SelectContent>
                                                                    {jenis_diet.map((diet) => (
                                                                        <SelectItem key={diet.id} value={diet.nama}>
                                                                            {diet.nama}
                                                                        </SelectItem>
                                                                    ))}
                                                                </SelectContent>
                                                            </Select>
                                                        </div>
                                                        <div>
                                                            <Label htmlFor="jenis_diet_makanan">Makanan Dianjurkan</Label>
                                                            <Select
                                                                value={dietData.jenis_diet_makanan}
                                                                onValueChange={(value) =>
                                                                    setDietData((prev) => ({ ...prev, jenis_diet_makanan: value }))
                                                                }
                                                            >
                                                                <SelectTrigger className="mt-1">
                                                                    <SelectValue placeholder="Pilih Makanan Dianjurkan" />
                                                                </SelectTrigger>
                                                                <SelectContent>
                                                                    {makanan.map((food) => (
                                                                        <SelectItem key={food.id} value={food.nama}>
                                                                            {food.nama}
                                                                        </SelectItem>
                                                                    ))}
                                                                </SelectContent>
                                                            </Select>
                                                        </div>
                                                        <div>
                                                            <Label htmlFor="jenis_diet_makanan_tidak">Makanan Tidak Boleh</Label>
                                                            <Select
                                                                value={dietData.jenis_diet_makanan_tidak}
                                                                onValueChange={(value) =>
                                                                    setDietData((prev) => ({ ...prev, jenis_diet_makanan_tidak: value }))
                                                                }
                                                            >
                                                                <SelectTrigger className="mt-1">
                                                                    <SelectValue placeholder="Pilih Makanan Tidak Boleh" />
                                                                </SelectTrigger>
                                                                <SelectContent>
                                                                    {makanan.map((food) => (
                                                                        <SelectItem key={food.id} value={food.nama}>
                                                                            {food.nama}
                                                                        </SelectItem>
                                                                    ))}
                                                                </SelectContent>
                                                            </Select>
                                                        </div>
                                                    </div>

                                                    <div className="flex justify-end">
                                                        <Button type="button" onClick={handleAddDiet}>
                                                            Tambah Diet
                                                        </Button>
                                                    </div>

                                                    {/* Diet List */}
                                                    {dietList.length > 0 && (
                                                        <div className="mt-4">
                                                            <h4 className="mb-2 text-sm font-medium">Daftar Diet:</h4>
                                                            <Table>
                                                                <TableHeader>
                                                                    <TableRow>
                                                                        <TableHead>Jenis Diet</TableHead>
                                                                        <TableHead>Makanan Dianjurkan</TableHead>
                                                                        <TableHead>Makanan Tidak Boleh</TableHead>
                                                                        <TableHead className="text-right">Aksi</TableHead>
                                                                    </TableRow>
                                                                </TableHeader>
                                                                <TableBody>
                                                                    {dietList.map((item, index) => (
                                                                        <TableRow key={index}>
                                                                            <TableCell>{item.jenis_diet}</TableCell>
                                                                            <TableCell>{item.jenis_diet_makanan}</TableCell>
                                                                            <TableCell>{item.jenis_diet_makanan_tidak}</TableCell>
                                                                            <TableCell className="text-right">
                                                                                <Button
                                                                                    variant="destructive"
                                                                                    size="sm"
                                                                                    onClick={() => handleRemoveDiet(index)}
                                                                                >
                                                                                    Hapus
                                                                                </Button>
                                                                            </TableCell>
                                                                        </TableRow>
                                                                    ))}
                                                                </TableBody>
                                                            </Table>
                                                        </div>
                                                    )}
                                                </CardContent>
                                            </div>
                                        </Card>
                                        {/* Obat Section */}
                                        <Card>
                                            <CardHeader className="flex flex-row items-center justify-between">
                                                <CardTitle className="text-lg">Resep Obat</CardTitle>
                                                <Button type="button" variant="ghost" size="sm" onClick={() => setOpenObat(!openObat)}>
                                                    <ChevronDown className={cn("h-4 w-4", openObat ? "" : "-rotate-90")} />
                                                </Button>
                                            </CardHeader>
                                            <div
                                                className={`overflow-hidden transition-all duration-300 ease-in-out ${openObat ? 'max-h-[2000px] opacity-100' : 'max-h-0 opacity-0'}`}
                                            >
                                                <CardContent className="space-y-6">
                                                    {/* 2 Column Layout: Form Input (Left) + Daftar Resep (Right) */}
                                                    {/* On mobile: stacked (form on top, list below). On desktop: side by side (60/40 split) */}
                                                    <div className="grid grid-cols-1 lg:grid-cols-5 gap-6 lg:items-start relative">
                                                        {/* Garis vertikal di tengah (hanya tampil di desktop) */}
                                                        <div className="hidden lg:block absolute left-[60%] top-0 bottom-0 w-px bg-border"></div>

                                                        {/* KOLOM KIRI: Form Input Resep (60% on desktop) */}
                                                        <div className="lg:col-span-3 space-y-4 order-1 lg:order-1">
                                                            {/* Jenis Resep + Instruksi + DTD + Signa + Nama Racikan */}
                                                            <div className="rounded-lg border bg-muted/50 p-4 space-y-4 h-full">
                                                                <div className="grid grid-cols-1 items-end gap-4 md:grid-cols-6">
                                                                    <div className="md:col-span-2">
                                                                        <Label className="text-sm font-semibold">Jenis Resep</Label>
                                                                        <Select value={obatMode} onValueChange={handleChangeObatMode as any} disabled={editIndexObat !== null || editingRacikanId !== null}>
                                                                            <SelectTrigger className="mt-2 w-full">
                                                                                <SelectValue placeholder="Pilih jenis resep" />
                                                                            </SelectTrigger>
                                                                            <SelectContent>
                                                                                <SelectItem value="NON_RACIK">Non Racikan</SelectItem>
                                                                                <SelectItem value="RACIK">Racikan</SelectItem>
                                                                            </SelectContent>
                                                                        </Select>
                                                                    </div>
                                                                    {obatMode === 'RACIK' && (
                                                                        <div className="md:col-span-4">
                                                                            <Label className="text-sm font-semibold">Nama Racikan <span className="text-red-500">*</span></Label>
                                                                            <Input
                                                                                className="mt-2"
                                                                                value={namaRacikan}
                                                                                onChange={(e) => setNamaRacikan(e.target.value)}
                                                                                placeholder="Contoh: Racikan Puyer Demam"
                                                                            />
                                                                        </div>
                                                                    )}
                                                                </div>

                                                                {/* Instruksi, DTD, dan Signa untuk RACIK (berlaku untuk semua obat dalam racikan) */}
                                                                {obatMode === 'RACIK' && (
                                                                    <div className="border-t pt-4 space-y-3">
                                                                        <div className="border rounded-md p-3 bg-muted/50 dark:bg-card border-border">
                                                                            <p className="text-xs font-medium text-foreground flex items-center gap-1.5">
                                                                                <span>ℹ️</span>
                                                                                <span>Instruksi, DTD, dan Signa di bawah berlaku untuk SEMUA obat dalam racikan ini</span>
                                                                            </p>
                                                                        </div>
                                                                        <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                                                                            <div>
                                                                                <Label className="text-sm font-semibold">Instruksi</Label>
                                                                                <Popover open={instruksiSearchOpen} onOpenChange={setInstruksiSearchOpen}>
                                                                                    <PopoverTrigger asChild>
                                                                                        <Button
                                                                                            variant="outline"
                                                                                            role="combobox"
                                                                                            className="mt-2 w-full justify-between"
                                                                                        >
                                                                                            <span className="truncate">
                                                                                                {obatData.instruksi || 'Pilih instruksi...'}
                                                                                            </span>
                                                                                            <ChevronsUpDown className="ml-2 h-4 w-4 shrink-0 opacity-50" />
                                                                                        </Button>
                                                                                    </PopoverTrigger>
                                                                                    <PopoverContent className="w-[300px] p-0" align="start">
                                                                                        <Command shouldFilter={false}>
                                                                                            <div className="flex items-center border-b px-3">
                                                                                                <Search className="mr-2 h-4 w-4 shrink-0 opacity-50" />
                                                                                                <input
                                                                                                    placeholder="Cari instruksi..."
                                                                                                    value={instruksiSearchValue}
                                                                                                    onChange={(e) => setInstruksiSearchValue(e.target.value)}
                                                                                                    className="flex h-10 w-full rounded-md bg-transparent py-3 text-sm outline-none placeholder:text-muted-foreground"
                                                                                                />
                                                                                            </div>
                                                                                            <CommandList className="scrollbar-hide">
                                                                                                <CommandEmpty>Tidak ditemukan</CommandEmpty>
                                                                                                <CommandGroup>
                                                                                                    {instruksiObat
                                                                                                        .filter(instruksi =>
                                                                                                            instruksi.nama.toLowerCase().includes(instruksiSearchValue.toLowerCase())
                                                                                                        )
                                                                                                        .map((instruksi) => (
                                                                                                            <CommandItem
                                                                                                                key={instruksi.id}
                                                                                                                value={instruksi.nama}
                                                                                                                onSelect={() => {
                                                                                                                    setObatData((prev) => ({ ...prev, instruksi: instruksi.nama }));
                                                                                                                    setInstruksiSearchOpen(false);
                                                                                                                    setInstruksiSearchValue('');
                                                                                                                }}
                                                                                                            >
                                                                                                                <Check
                                                                                                                    className={cn(
                                                                                                                        "mr-2 h-4 w-4",
                                                                                                                        obatData.instruksi === instruksi.nama ? "opacity-100" : "opacity-0"
                                                                                                                    )}
                                                                                                                />
                                                                                                                {instruksi.nama}
                                                                                                            </CommandItem>
                                                                                                        ))}
                                                                                                </CommandGroup>
                                                                                            </CommandList>
                                                                                        </Command>
                                                                                    </PopoverContent>
                                                                                </Popover>
                                                                            </div>
                                                                            <div>
                                                                                <Label className="text-sm font-semibold">DTD</Label>
                                                                                <div className="mt-2 grid grid-cols-3 gap-2 items-center">
                                                                                    <div>
                                                                                        <Select
                                                                                            value={obatData.dtd_mode}
                                                                                            onValueChange={(value) => setObatData((prev) => ({ ...prev, dtd_mode: value }))}
                                                                                        >
                                                                                            <SelectTrigger className="w-full truncate">
                                                                                                <SelectValue placeholder="Mode" />
                                                                                            </SelectTrigger>
                                                                                            <SelectContent>
                                                                                                <SelectItem value="DTD">DTD</SelectItem>
                                                                                                <SelectItem value="NON DTD">NON DTD</SelectItem>
                                                                                            </SelectContent>
                                                                                        </Select>
                                                                                    </div>
                                                                                    <div>
                                                                                        <Input
                                                                                            className="w-full"
                                                                                            value={obatData.dtd}
                                                                                            onChange={(e) => setObatData((prev) => ({ ...prev, dtd: e.target.value }))}
                                                                                            placeholder="Jumlah"

                                                                                        />
                                                                                    </div>
                                                                                    <div>
                                                                                        <Popover open={dtdSatuanSearchOpen} onOpenChange={setDtdSatuanSearchOpen}>
                                                                                            <PopoverTrigger asChild>
                                                                                                <Button
                                                                                                    variant="outline"
                                                                                                    role="combobox"
                                                                                                    className="w-full justify-between"
                                                                                                    disabled={obatData.dtd_mode !== 'DTD'}
                                                                                                >
                                                                                                    <span className="truncate">
                                                                                                        {obatData.dtd_satuan || 'Satuan'}
                                                                                                    </span>
                                                                                                    <ChevronsUpDown className="ml-2 h-4 w-4 shrink-0 opacity-50" />
                                                                                                </Button>
                                                                                            </PopoverTrigger>
                                                                                            <PopoverContent className="w-[200px] p-0" align="start">
                                                                                                <Command shouldFilter={false}>
                                                                                                    <div className="flex items-center border-b px-3">
                                                                                                        <Search className="mr-2 h-4 w-4 shrink-0 opacity-50" />
                                                                                                        <input
                                                                                                            placeholder="Cari satuan..."
                                                                                                            value={dtdSatuanSearchValue}
                                                                                                            onChange={(e) => setDtdSatuanSearchValue(e.target.value)}
                                                                                                            className="flex h-10 w-full rounded-md bg-transparent py-3 text-sm outline-none placeholder:text-muted-foreground"
                                                                                                        />
                                                                                                    </div>
                                                                                                    <CommandList className="scrollbar-hide">
                                                                                                        <CommandEmpty>Tidak ditemukan</CommandEmpty>
                                                                                                        <CommandGroup>
                                                                                                            {satuanBarang
                                                                                                                .filter(opt =>
                                                                                                                    opt.nama.toLowerCase().includes(dtdSatuanSearchValue.toLowerCase())
                                                                                                                )
                                                                                                                .map((opt) => (
                                                                                                                    <CommandItem
                                                                                                                        key={opt.id}
                                                                                                                        value={opt.nama}
                                                                                                                        onSelect={() => {
                                                                                                                            // Ubah dtd_satuan saja, JANGAN ubah satuan_gudang
                                                                                                                            setObatData((prev) => ({ ...prev, dtd_satuan: opt.nama }));
                                                                                                                            setDtdSatuanSearchOpen(false);
                                                                                                                            setDtdSatuanSearchValue('');
                                                                                                                        }}
                                                                                                                    >
                                                                                                                        <Check
                                                                                                                            className={cn(
                                                                                                                                "mr-2 h-4 w-4",
                                                                                                                                obatData.dtd_satuan === opt.nama ? "opacity-100" : "opacity-0"
                                                                                                                            )}
                                                                                                                        />
                                                                                                                        {opt.nama}
                                                                                                                    </CommandItem>
                                                                                                                ))}
                                                                                                        </CommandGroup>
                                                                                                    </CommandList>
                                                                                                </Command>
                                                                                            </PopoverContent>
                                                                                        </Popover>
                                                                                    </div>
                                                                                </div>
                                                                            </div>
                                                                            <div className="md:col-span-2">
                                                                                <Label className="text-sm font-semibold">Aturan Pakai</Label>
                                                                                <div className="mt-2 grid grid-cols-12 gap-3">
                                                                                    <div className="col-span-12 md:col-span-3">
                                                                                        <Label className="text-xs text-muted-foreground">Frekuensi</Label>
                                                                                        <div className="flex items-center gap-2">
                                                                                            <Input
                                                                                                type="number"
                                                                                                step="0.5"
                                                                                                min="0"
                                                                                                value={obatData.signa_frekuensi_obat}
                                                                                                onChange={(e) => {
                                                                                                    const val = e.target.value;
                                                                                                    setObatData((prev) => ({
                                                                                                        ...prev,
                                                                                                        signa_frekuensi_obat: val,
                                                                                                        signa: `${val}x${prev.signa_dosis || ''}`
                                                                                                    }));
                                                                                                }}
                                                                                                placeholder="Jumlah"
                                                                                                className="flex-1"
                                                                                            />
                                                                                            <span className="text-sm font-semibold text-muted-foreground">x</span>
                                                                                            <Input
                                                                                                type="number"
                                                                                                step="1"
                                                                                                min="1"
                                                                                                value={obatData.signa_frekuensi_hari}
                                                                                                onChange={(e) => {
                                                                                                    const val = e.target.value;
                                                                                                    setObatData((prev) => ({
                                                                                                        ...prev,
                                                                                                        signa_frekuensi_hari: val
                                                                                                    }));
                                                                                                }}
                                                                                                placeholder="Hari"
                                                                                                className="flex-1"
                                                                                            />
                                                                                        </div>
                                                                                    </div>
                                                                                    <div className="col-span-12 md:col-span-4">
                                                                                        <Label className="text-xs text-muted-foreground">Penggunaan</Label>
                                                                                        <Input
                                                                                            type="number"
                                                                                            step="0.5"
                                                                                            min="0"
                                                                                            value={obatData.signa_dosis}
                                                                                            onChange={(e) => {
                                                                                                const val = e.target.value;
                                                                                                setObatData((prev) => ({
                                                                                                    ...prev,
                                                                                                    signa_dosis: val,
                                                                                                    signa: `${prev.signa_frekuensi_obat || ''}x${val}`
                                                                                                }));
                                                                                            }}
                                                                                            placeholder="Jumlah Penggunaan"
                                                                                        />
                                                                                    </div>
                                                                                    <div className="col-span-12 md:col-span-5">
                                                                                        <Label className="text-xs text-muted-foreground">Satuan Penggunaan</Label>
                                                                                        <Popover open={satuanPenggunaanSearchOpen} onOpenChange={setSatuanPenggunaanSearchOpen}>
                                                                                            <PopoverTrigger asChild>
                                                                                                <Button
                                                                                                    variant="outline"
                                                                                                    role="combobox"
                                                                                                    className="w-full justify-between"
                                                                                                >
                                                                                                    <span className="truncate">
                                                                                                        {obatData.satuan_gudang || 'Pilih satuan...'}
                                                                                                    </span>
                                                                                                    <ChevronsUpDown className="ml-2 h-4 w-4 shrink-0 opacity-50" />
                                                                                                </Button>
                                                                                            </PopoverTrigger>
                                                                                            <PopoverContent className="w-[250px] p-0" align="start">
                                                                                                <Command shouldFilter={false}>
                                                                                                    <div className="flex items-center border-b px-3">
                                                                                                        <Search className="mr-2 h-4 w-4 shrink-0 opacity-50" />
                                                                                                        <input
                                                                                                            placeholder="Cari satuan..."
                                                                                                            value={satuanPenggunaanSearchValue}
                                                                                                            onChange={(e) => setSatuanPenggunaanSearchValue(e.target.value)}
                                                                                                            className="flex h-10 w-full rounded-md bg-transparent py-3 text-sm outline-none placeholder:text-muted-foreground"
                                                                                                        />
                                                                                                    </div>
                                                                                                    <CommandList className="scrollbar-hide">
                                                                                                        <CommandEmpty>Tidak ditemukan</CommandEmpty>
                                                                                                        <CommandGroup>
                                                                                                            {satuanBarang
                                                                                                                .filter(opt =>
                                                                                                                    opt.nama.toLowerCase().includes(satuanPenggunaanSearchValue.toLowerCase())
                                                                                                                )
                                                                                                                .map((opt) => (
                                                                                                                    <CommandItem
                                                                                                                        key={opt.id}
                                                                                                                        value={opt.nama}
                                                                                                                        onSelect={() => {
                                                                                                                            // Untuk RACIK: hanya ubah satuan_gudang (untuk signa), JANGAN ubah dtd_satuan
                                                                                                                            // Untuk NON_RACIK: ubah satuan_gudang seperti biasa
                                                                                                                            setObatData((prev) => ({ ...prev, satuan_gudang: opt.nama }));
                                                                                                                            setSatuanPenggunaanSearchOpen(false);
                                                                                                                            setSatuanPenggunaanSearchValue('');
                                                                                                                        }}
                                                                                                                    >
                                                                                                                        <Check
                                                                                                                            className={cn(
                                                                                                                                "mr-2 h-4 w-4",
                                                                                                                                obatData.satuan_gudang === opt.nama ? "opacity-100" : "opacity-0"
                                                                                                                            )}
                                                                                                                        />
                                                                                                                        {opt.nama}
                                                                                                                    </CommandItem>
                                                                                                                ))}
                                                                                                        </CommandGroup>
                                                                                                    </CommandList>
                                                                                                </Command>
                                                                                            </PopoverContent>
                                                                                        </Popover>
                                                                                    </div>
                                                                                </div>

                                                                            </div>
                                                                        </div>
                                                                        <div className="grid grid-cols-1 gap-4 md:grid-cols-3">
                                                                            <div>
                                                                                <Label className="text-xs text-muted-foreground">Durasi (Opsional)</Label>
                                                                                <Input
                                                                                    type="number"
                                                                                    step="1"
                                                                                    min="0"
                                                                                    value={obatData.signa_durasi}
                                                                                    onChange={(e) => setObatData((prev) => ({ ...prev, signa_durasi: e.target.value }))}
                                                                                    placeholder="Waktu"
                                                                                />
                                                                            </div>
                                                                            <div>
                                                                                <Label className="text-xs text-muted-foreground">Satuan Durasi (Opsional)</Label>
                                                                                <Select
                                                                                    value={obatData.signa_durasi_satuan || undefined}
                                                                                    onValueChange={(value) => setObatData((prev) => ({ ...prev, signa_durasi_satuan: value }))}
                                                                                >
                                                                                    <SelectTrigger>
                                                                                        <SelectValue placeholder="-" />
                                                                                    </SelectTrigger>
                                                                                    <SelectContent>
                                                                                        <SelectItem value="null">-</SelectItem>
                                                                                        <SelectItem value="Hari">Hari</SelectItem>
                                                                                        <SelectItem value="Minggu">Minggu</SelectItem>
                                                                                        <SelectItem value="Bulan">Bulan</SelectItem>
                                                                                    </SelectContent>
                                                                                </Select>
                                                                            </div>
                                                                            <div>
                                                                                <Label htmlFor="penggunaan" className='text-xs text-muted-foreground'>Waktu Minum (Opsional)</Label>
                                                                                <Popover open={waktuMinumSearchOpen} onOpenChange={setWaktuMinumSearchOpen}>
                                                                                    <PopoverTrigger asChild>
                                                                                        <Button
                                                                                            variant="outline"
                                                                                            role="combobox"
                                                                                            className="w-full justify-between"
                                                                                        >
                                                                                            <span className="truncate">
                                                                                                {obatData.penggunaan || 'Pilih waktu minum...'}
                                                                                            </span>
                                                                                            <ChevronsUpDown className="ml-2 h-4 w-4 shrink-0 opacity-50" />
                                                                                        </Button>
                                                                                    </PopoverTrigger>
                                                                                    <PopoverContent className="w-[300px] p-0" align="start">
                                                                                        <Command shouldFilter={false}>
                                                                                            <div className="flex items-center border-b px-3">
                                                                                                <Search className="mr-2 h-4 w-4 shrink-0 opacity-50" />
                                                                                                <input
                                                                                                    placeholder="Cari waktu minum..."
                                                                                                    value={waktuMinumSearchValue}
                                                                                                    onChange={(e) => setWaktuMinumSearchValue(e.target.value)}
                                                                                                    className="flex h-10 w-full rounded-md bg-transparent py-3 text-sm outline-none placeholder:text-muted-foreground"
                                                                                                />
                                                                                            </div>
                                                                                            <CommandList className="scrollbar-hide">
                                                                                                <CommandEmpty>Tidak ditemukan</CommandEmpty>
                                                                                                <CommandGroup>
                                                                                                    {penggunaanOptions
                                                                                                        .filter(opt =>
                                                                                                            opt.nama.toLowerCase().includes(waktuMinumSearchValue.toLowerCase())
                                                                                                        )
                                                                                                        .map((opt) => (
                                                                                                            <CommandItem
                                                                                                                key={opt.id}
                                                                                                                value={opt.nama}
                                                                                                                onSelect={() => {
                                                                                                                    setObatData((prev) => ({ ...prev, penggunaan: opt.nama }));
                                                                                                                    setWaktuMinumSearchOpen(false);
                                                                                                                    setWaktuMinumSearchValue('');
                                                                                                                }}
                                                                                                            >
                                                                                                                <Check
                                                                                                                    className={cn(
                                                                                                                        "mr-2 h-4 w-4",
                                                                                                                        obatData.penggunaan === opt.nama ? "opacity-100" : "opacity-0"
                                                                                                                    )}
                                                                                                                />
                                                                                                                {opt.nama}
                                                                                                            </CommandItem>
                                                                                                        ))}
                                                                                                </CommandGroup>
                                                                                            </CommandList>
                                                                                        </Command>
                                                                                    </PopoverContent>
                                                                                </Popover>
                                                                            </div>
                                                                        </div>
                                                                        <div className="border-t pt-2 mt-2">
                                                                            <p className="text-xs text-muted-foreground italic">
                                                                                Preview: {(() => {
                                                                                    const preview = buildSignaDeskriptif(obatData);
                                                                                    return preview || '(Isi form di atas untuk melihat preview)';
                                                                                })()}
                                                                            </p>
                                                                        </div>
                                                                    </div>

                                                                )}
                                                            </div>

                                                            {/* Informasi Obat */}
                                                            <div className="space-y-4">
                                                                <h3 className="text-sm font-semibold text-muted-foreground">Informasi Obat</h3>
                                                                <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                                                                    <div>
                                                                        <Label htmlFor="nama_obat">Nama Obat <span className="text-red-500">*</span></Label>
                                                                        <Popover open={obatSearchOpen} onOpenChange={(open) => {
                                                                            setObatSearchOpen(open);
                                                                            if (!open) {
                                                                                setObatSearchValue('');
                                                                            }
                                                                        }}>
                                                                            <PopoverTrigger asChild>
                                                                                <Button
                                                                                    variant="outline"
                                                                                    role="combobox"
                                                                                    aria-expanded={obatSearchOpen}
                                                                                    className="w-full justify-between"
                                                                                    disabled={loadingObat}
                                                                                    onClick={(e) => {
                                                                                        e.stopPropagation();
                                                                                    }}
                                                                                >
                                                                                    <span className="truncate">
                                                                                        {obatData.nama_obat || (loadingObat ? 'Memuat obat...' : 'Pilih obat...')}
                                                                                    </span>
                                                                                    <ChevronsUpDown className="ml-2 h-4 w-4 shrink-0 opacity-50" />
                                                                                </Button>
                                                                            </PopoverTrigger>
                                                                            <PopoverContent
                                                                                className="w-[400px] p-0"
                                                                                align="start"
                                                                                onOpenAutoFocus={(e) => {
                                                                                    e.preventDefault();
                                                                                    // Manual focus ke input setelah render
                                                                                    const target = e.currentTarget as HTMLElement;
                                                                                    if (target) {
                                                                                        const input = target.querySelector('input');
                                                                                        if (input) {
                                                                                            setTimeout(() => input.focus(), 0);
                                                                                        }
                                                                                    }
                                                                                }}
                                                                            >
                                                                                <Command shouldFilter={false}>
                                                                                    <div className="flex items-center border-b px-3">
                                                                                        <Search className="mr-2 h-4 w-4 shrink-0 opacity-50" />
                                                                                        <input
                                                                                            placeholder="Ketik untuk mencari obat..."
                                                                                            value={obatSearchValue}
                                                                                            onChange={(e) => setObatSearchValue(e.target.value)}
                                                                                            className="flex h-10 w-full rounded-md bg-transparent py-3 text-sm outline-none placeholder:text-muted-foreground disabled:cursor-not-allowed disabled:opacity-50"
                                                                                        />
                                                                                    </div>
                                                                                    <CommandList className="scrollbar-hide">
                                                                                        <CommandEmpty>
                                                                                            {loadingObat ? 'Mencari obat...' : obatSearchValue ? 'Obat tidak ditemukan.' : 'Ketik nama obat untuk mencari...'}
                                                                                        </CommandEmpty>
                                                                                        <CommandGroup>
                                                                                            {loadingObat ? (
                                                                                                <div className="py-6 text-center text-sm text-muted-foreground">
                                                                                                    Mencari obat...
                                                                                                </div>
                                                                                            ) : (
                                                                                                obatTersedia.map((obat, idx) => {
                                                                                                    // Build conversion info
                                                                                                    const conversions = [];

                                                                                                    // Satuan sedang (misal: 1 Strip = 10 Tablet)
                                                                                                    if (obat.satuan_sedang && obat.nilai_satuan_sedang && obat.satuan_kecil) {
                                                                                                        conversions.push(`1 ${obat.satuan_sedang} = ${obat.nilai_satuan_sedang} ${obat.satuan_kecil}`);
                                                                                                    }



                                                                                                    const conversionText = conversions.length > 0 ? conversions.join(' • ') : '';

                                                                                                    return (
                                                                                                        <CommandItem
                                                                                                            key={`${obat.kode_obat_alkes}-${obat.nama_obat_alkes}-${idx}`}
                                                                                                            value={obat.nama_obat_alkes}
                                                                                                            onSelect={(currentValue) => {
                                                                                                                const selectedObat = obatTersedia.find(o => o.nama_obat_alkes === obat.nama_obat_alkes);
                                                                                                                // Prioritas: satuan_kecil > satuan_sedang > satuan_besar > satuan
                                                                                                                const satuanRaw = selectedObat?.satuan_kecil ||
                                                                                                                    selectedObat?.satuan_sedang ||
                                                                                                                    selectedObat?.satuan_besar ||
                                                                                                                    selectedObat?.satuan || '';

                                                                                                                // Convert ke Title Case (huruf besar di awal, sisanya kecil)
                                                                                                                const satuan = satuanRaw
                                                                                                                    ? satuanRaw.charAt(0).toUpperCase() + satuanRaw.slice(1).toLowerCase()
                                                                                                                    : '';

                                                                                                                setObatData((prev) => {
                                                                                                                    // Untuk RACIK: auto-fill dtd_satuan HANYA jika masih kosong/default
                                                                                                                    const shouldAutoFillDtd = obatMode === 'RACIK' && !prev.dtd_satuan;

                                                                                                                    return {
                                                                                                                        ...prev,
                                                                                                                        nama_obat: obat.nama_obat_alkes,
                                                                                                                        satuan_gudang: satuan,
                                                                                                                        // Auto-fill dtd_satuan hanya jika masih kosong untuk RACIK
                                                                                                                        dtd_satuan: shouldAutoFillDtd ? satuan : prev.dtd_satuan,
                                                                                                                    };
                                                                                                                });

                                                                                                                // Delay close untuk menghindari flicker
                                                                                                                setTimeout(() => {
                                                                                                                    setObatSearchOpen(false);
                                                                                                                    setObatSearchValue('');
                                                                                                                }, 100);
                                                                                                            }}
                                                                                                        >
                                                                                                            <Check
                                                                                                                className={cn(
                                                                                                                    "mr-2 h-4 w-4",
                                                                                                                    obatData.nama_obat === obat.nama_obat_alkes ? "opacity-100" : "opacity-0"
                                                                                                                )}
                                                                                                            />
                                                                                                            <div className="flex flex-col w-full">
                                                                                                                <span className="font-medium">{obat.nama_obat_alkes}</span>
                                                                                                                <span className="text-xs text-muted-foreground">Stok: {obat.total_stok} {obat.satuan_kecil || ''}</span>
                                                                                                                {conversionText && (
                                                                                                                    <span className="text-xs text-blue-600">{conversionText}</span>
                                                                                                                )}
                                                                                                            </div>
                                                                                                        </CommandItem>
                                                                                                    );
                                                                                                })
                                                                                            )}
                                                                                        </CommandGroup>
                                                                                    </CommandList>
                                                                                </Command>
                                                                            </PopoverContent>
                                                                        </Popover>
                                                                    </div>
                                                                    <div>
                                                                        <Label htmlFor="jumlah_diberikan">Jumlah Diberikan <span className="text-red-500">*</span></Label>
                                                                        <div className="flex items-center gap-2">
                                                                            <Input
                                                                                id="jumlah_diberikan"
                                                                                name="jumlah_diberikan"
                                                                                type="number"
                                                                                value={obatData.jumlah_diberikan}
                                                                                onChange={(e) =>
                                                                                    setObatData((prev) => ({ ...prev, jumlah_diberikan: e.target.value }))
                                                                                }
                                                                                placeholder="0"
                                                                                className="flex-1"
                                                                            />
                                                                            <Popover open={satuanJumlahDiberikanSearchOpen} onOpenChange={setSatuanJumlahDiberikanSearchOpen}>
                                                                                <PopoverTrigger asChild>
                                                                                    <Button
                                                                                        variant="outline"
                                                                                        role="combobox"
                                                                                        className="w-32 justify-between"
                                                                                    >
                                                                                        <span className="truncate">
                                                                                            {obatData.satuan_gudang || 'Satuan'}
                                                                                        </span>
                                                                                        <ChevronsUpDown className="ml-2 h-4 w-4 shrink-0 opacity-50" />
                                                                                    </Button>
                                                                                </PopoverTrigger>
                                                                                <PopoverContent className="w-[200px] p-0" align="start">
                                                                                    <Command shouldFilter={false}>
                                                                                        <div className="flex items-center border-b px-3">
                                                                                            <Search className="mr-2 h-4 w-4 shrink-0 opacity-50" />
                                                                                            <input
                                                                                                placeholder="Cari satuan..."
                                                                                                value={satuanJumlahDiberikanSearchValue}
                                                                                                onChange={(e) => setSatuanJumlahDiberikanSearchValue(e.target.value)}
                                                                                                className="flex h-10 w-full rounded-md bg-transparent py-3 text-sm outline-none placeholder:text-muted-foreground"
                                                                                            />
                                                                                        </div>
                                                                                        <CommandList className="scrollbar-hide">
                                                                                            <CommandEmpty>Tidak ditemukan</CommandEmpty>
                                                                                            <CommandGroup>
                                                                                                {satuanBarang
                                                                                                    .filter(opt =>
                                                                                                        opt.nama.toLowerCase().includes(satuanJumlahDiberikanSearchValue.toLowerCase())
                                                                                                    )
                                                                                                    .map((opt) => (
                                                                                                        <CommandItem
                                                                                                            key={opt.id}
                                                                                                            value={opt.nama}
                                                                                                            onSelect={() => {
                                                                                                                setObatData((prev) => ({ ...prev, satuan_gudang: opt.nama }));
                                                                                                                setSatuanJumlahDiberikanSearchOpen(false);
                                                                                                                setSatuanJumlahDiberikanSearchValue('');
                                                                                                            }}
                                                                                                        >
                                                                                                            <Check
                                                                                                                className={cn(
                                                                                                                    "mr-2 h-4 w-4",
                                                                                                                    obatData.satuan_gudang === opt.nama ? "opacity-100" : "opacity-0"
                                                                                                                )}
                                                                                                            />
                                                                                                            {opt.nama}
                                                                                                        </CommandItem>
                                                                                                    ))}
                                                                                            </CommandGroup>
                                                                                        </CommandList>
                                                                                    </Command>
                                                                                </PopoverContent>
                                                                            </Popover>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>

                                                            {/* Aturan Pakai (Signa) - Hanya untuk NON_RACIK */}
                                                            {obatMode === 'NON_RACIK' && (
                                                                <div className="space-y-4">
                                                                    <h3 className="text-sm font-semibold text-muted-foreground">Aturan Pakai</h3>
                                                                    <div className="grid grid-cols-12 gap-3">
                                                                        <div className="col-span-12 md:col-span-3">
                                                                            <Label className="text-xs text-muted-foreground">Frekuensi</Label>
                                                                            <div className="flex items-center gap-2">
                                                                                <Input
                                                                                    type="number"
                                                                                    step="0.5"
                                                                                    min="0"
                                                                                    value={obatData.signa_frekuensi_obat}
                                                                                    onChange={(e) => {
                                                                                        const val = e.target.value;
                                                                                        setObatData((prev) => ({
                                                                                            ...prev,
                                                                                            signa_frekuensi_obat: val,
                                                                                            signa: `${val}x${prev.signa_dosis || ''}`
                                                                                        }));
                                                                                    }}
                                                                                    placeholder="Jumlah"
                                                                                    className="flex-1"
                                                                                />
                                                                                <span className="text-sm font-semibold text-muted-foreground">x</span>
                                                                                <Input
                                                                                    type="number"
                                                                                    step="1"
                                                                                    min="1"
                                                                                    value={obatData.signa_frekuensi_hari}
                                                                                    onChange={(e) => {
                                                                                        const val = e.target.value;
                                                                                        setObatData((prev) => ({
                                                                                            ...prev,
                                                                                            signa_frekuensi_hari: val
                                                                                        }));
                                                                                    }}
                                                                                    placeholder="Hari"
                                                                                    className="flex-1"
                                                                                />
                                                                            </div>
                                                                        </div>
                                                                        <div className="col-span-12 md:col-span-4">
                                                                            <Label className="text-xs text-muted-foreground">Penggunaan</Label>
                                                                            <Input
                                                                                type="number"
                                                                                step="0.5"
                                                                                min="0"
                                                                                value={obatData.signa_dosis}
                                                                                onChange={(e) => {
                                                                                    const val = e.target.value;
                                                                                    setObatData((prev) => ({
                                                                                        ...prev,
                                                                                        signa_dosis: val,
                                                                                        signa: `${prev.signa_frekuensi_obat || ''}x${val}`
                                                                                    }));
                                                                                }}
                                                                                placeholder="Jumlah Penggunaan"
                                                                            />
                                                                        </div>
                                                                        <div className="col-span-12 md:col-span-5">
                                                                            <Label className="text-xs text-muted-foreground">Satuan Penggunaan</Label>
                                                                            <Popover open={satuanPenggunaanNonRacikSearchOpen} onOpenChange={setSatuanPenggunaanNonRacikSearchOpen}>
                                                                                <PopoverTrigger asChild>
                                                                                    <Button
                                                                                        variant="outline"
                                                                                        role="combobox"
                                                                                        className="w-full justify-between"
                                                                                    >
                                                                                        <span className="truncate">
                                                                                            {obatData.satuan_gudang || 'Pilih satuan...'}
                                                                                        </span>
                                                                                        <ChevronsUpDown className="ml-2 h-4 w-4 shrink-0 opacity-50" />
                                                                                    </Button>
                                                                                </PopoverTrigger>
                                                                                <PopoverContent className="w-[250px] p-0" align="start">
                                                                                    <Command shouldFilter={false}>
                                                                                        <div className="flex items-center border-b px-3">
                                                                                            <Search className="mr-2 h-4 w-4 shrink-0 opacity-50" />
                                                                                            <input
                                                                                                placeholder="Cari satuan..."
                                                                                                value={satuanPenggunaanNonRacikSearchValue}
                                                                                                onChange={(e) => setSatuanPenggunaanNonRacikSearchValue(e.target.value)}
                                                                                                className="flex h-10 w-full rounded-md bg-transparent py-3 text-sm outline-none placeholder:text-muted-foreground"
                                                                                            />
                                                                                        </div>
                                                                                        <CommandList className="scrollbar-hide">
                                                                                            <CommandEmpty>Tidak ditemukan</CommandEmpty>
                                                                                            <CommandGroup>
                                                                                                {satuanBarang
                                                                                                    .filter(opt =>
                                                                                                        opt.nama.toLowerCase().includes(satuanPenggunaanNonRacikSearchValue.toLowerCase())
                                                                                                    )
                                                                                                    .map((opt) => (
                                                                                                        <CommandItem
                                                                                                            key={opt.id}
                                                                                                            value={opt.nama}
                                                                                                            onSelect={() => {
                                                                                                                setObatData((prev) => ({ ...prev, satuan_gudang: opt.nama }));
                                                                                                                setSatuanPenggunaanNonRacikSearchOpen(false);
                                                                                                                setSatuanPenggunaanNonRacikSearchValue('');
                                                                                                            }}
                                                                                                        >
                                                                                                            <Check
                                                                                                                className={cn(
                                                                                                                    "mr-2 h-4 w-4",
                                                                                                                    obatData.satuan_gudang === opt.nama ? "opacity-100" : "opacity-0"
                                                                                                                )}
                                                                                                            />
                                                                                                            {opt.nama}
                                                                                                        </CommandItem>
                                                                                                    ))}
                                                                                            </CommandGroup>
                                                                                        </CommandList>
                                                                                    </Command>
                                                                                </PopoverContent>
                                                                            </Popover>
                                                                        </div>
                                                                    </div>
                                                                    <div className="grid grid-cols-1 gap-4 md:grid-cols-3">
                                                                        <div>
                                                                            <Label className="text-xs text-muted-foreground">Durasi (Opsional)</Label>
                                                                            <Input
                                                                                type="number"
                                                                                step="1"
                                                                                min="0"
                                                                                value={obatData.signa_durasi}
                                                                                onChange={(e) => setObatData((prev) => ({ ...prev, signa_durasi: e.target.value }))}
                                                                                placeholder="Waktu"
                                                                            />
                                                                        </div>
                                                                        <div>
                                                                            <Label className="text-xs text-muted-foreground">Satuan Durasi (Opsional)</Label>
                                                                            <Select
                                                                                value={obatData.signa_durasi_satuan || undefined}
                                                                                onValueChange={(value) => setObatData((prev) => ({ ...prev, signa_durasi_satuan: value }))}
                                                                            >
                                                                                <SelectTrigger>
                                                                                    <SelectValue placeholder="-" />
                                                                                </SelectTrigger>
                                                                                <SelectContent>
                                                                                    <SelectItem value="null">-</SelectItem>
                                                                                    <SelectItem value="Hari">Hari</SelectItem>
                                                                                    <SelectItem value="Minggu">Minggu</SelectItem>
                                                                                    <SelectItem value="Bulan">Bulan</SelectItem>
                                                                                </SelectContent>
                                                                            </Select>
                                                                        </div>
                                                                        <div>
                                                                            <Label htmlFor="penggunaan" className='text-xs text-muted-foreground'>Waktu Minum (Opsional)</Label>
                                                                            <Popover open={waktuMinumSearchOpen} onOpenChange={setWaktuMinumSearchOpen}>
                                                                                <PopoverTrigger asChild>
                                                                                    <Button
                                                                                        variant="outline"
                                                                                        role="combobox"
                                                                                        className="w-full justify-between"
                                                                                    >
                                                                                        <span className="truncate">
                                                                                            {obatData.penggunaan || 'Pilih waktu minum...'}
                                                                                        </span>
                                                                                        <ChevronsUpDown className="ml-2 h-4 w-4 shrink-0 opacity-50" />
                                                                                    </Button>
                                                                                </PopoverTrigger>
                                                                                <PopoverContent className="w-[300px] p-0" align="start">
                                                                                    <Command shouldFilter={false}>
                                                                                        <div className="flex items-center border-b px-3">
                                                                                            <Search className="mr-2 h-4 w-4 shrink-0 opacity-50" />
                                                                                            <input
                                                                                                placeholder="Cari waktu minum..."
                                                                                                value={waktuMinumSearchValue}
                                                                                                onChange={(e) => setWaktuMinumSearchValue(e.target.value)}
                                                                                                className="flex h-10 w-full rounded-md bg-transparent py-3 text-sm outline-none placeholder:text-muted-foreground"
                                                                                            />
                                                                                        </div>
                                                                                        <CommandList className="scrollbar-hide">
                                                                                            <CommandEmpty>Tidak ditemukan</CommandEmpty>
                                                                                            <CommandGroup>
                                                                                                {penggunaanOptions
                                                                                                    .filter(opt =>
                                                                                                        opt.nama.toLowerCase().includes(waktuMinumSearchValue.toLowerCase())
                                                                                                    )
                                                                                                    .map((opt) => (
                                                                                                        <CommandItem
                                                                                                            key={opt.id}
                                                                                                            value={opt.nama}
                                                                                                            onSelect={() => {
                                                                                                                setObatData((prev) => ({ ...prev, penggunaan: opt.nama }));
                                                                                                                setWaktuMinumSearchOpen(false);
                                                                                                                setWaktuMinumSearchValue('');
                                                                                                            }}
                                                                                                        >
                                                                                                            <Check
                                                                                                                className={cn(
                                                                                                                    "mr-2 h-4 w-4",
                                                                                                                    obatData.penggunaan === opt.nama ? "opacity-100" : "opacity-0"
                                                                                                                )}
                                                                                                            />
                                                                                                            {opt.nama}
                                                                                                        </CommandItem>
                                                                                                    ))}
                                                                                            </CommandGroup>
                                                                                        </CommandList>
                                                                                    </Command>
                                                                                </PopoverContent>
                                                                            </Popover>
                                                                        </div>
                                                                    </div>
                                                                    <div className="border-t pt-2 mt-2">
                                                                        <p className="text-xs text-muted-foreground italic">
                                                                            Preview: {(() => {
                                                                                const preview = buildSignaDeskriptif(obatData);
                                                                                return preview || '(Isi form di atas untuk melihat preview)';
                                                                            })()}
                                                                        </p>
                                                                    </div>
                                                                </div>
                                                            )}



                                                            {/* Pending Racikan Items Preview */}
                                                            {obatMode === 'RACIK' && pendingRacikanItems.length > 0 && (
                                                                <div className="bg-muted/50 dark:bg-card border border-border rounded-lg p-4">
                                                                    <div className="flex items-start gap-2">
                                                                        <div className="text-primary text-lg">⚠️</div>
                                                                        <div className="flex-1">
                                                                            <p className="text-sm font-semibold text-foreground mb-2">
                                                                                Racikan belum diselesaikan ({pendingRacikanItems.length} obat)
                                                                            </p>
                                                                            <ul className="text-xs text-muted-foreground space-y-2 mb-2">
                                                                                {pendingRacikanItems.map((item, idx) => (
                                                                                    <li key={idx} className="flex items-center justify-between gap-2 bg-muted/30 dark:bg-muted/50 p-2 rounded">
                                                                                        <div className="flex items-center gap-1 flex-1">
                                                                                            <span>•</span>
                                                                                            <span className="font-medium">{item.nama_obat}</span>
                                                                                            <span className="text-muted-foreground">—</span>
                                                                                            <span>{item.jumlah_diberikan} {item.satuan_gudang}</span>
                                                                                        </div>
                                                                                        <div className="flex gap-1">
                                                                                            <Button
                                                                                                type="button"
                                                                                                variant="ghost"
                                                                                                size="sm"
                                                                                                onClick={() => {
                                                                                                    // Edit obat dalam pending
                                                                                                    setObatData(item);
                                                                                                    // Hapus dari pending
                                                                                                    setPendingRacikanItems(prev => prev.filter((_, i) => i !== idx));
                                                                                                }}
                                                                                                className="h-6 px-2 text-xs gap-1"
                                                                                            >
                                                                                                <Edit className="h-3 w-3" />
                                                                                            </Button>
                                                                                            <Button
                                                                                                type="button"
                                                                                                variant="ghost"
                                                                                                size="sm"
                                                                                                onClick={() => {
                                                                                                    // Hapus dari pending
                                                                                                    setPendingRacikanItems(prev => prev.filter((_, i) => i !== idx));
                                                                                                    toast.success('Obat dihapus dari racikan');
                                                                                                }}
                                                                                                className="h-6 px-2 text-xs gap-1 text-red-600 hover:bg-red-50 hover:text-red-700"
                                                                                            >
                                                                                                <Trash2 className="h-3 w-3" />
                                                                                            </Button>
                                                                                        </div>
                                                                                    </li>
                                                                                ))}
                                                                            </ul>
                                                                            <p className="text-xs text-muted-foreground italic">
                                                                                Klik "Selesaikan Racikan" untuk menyimpan racikan ini ke resep
                                                                            </p>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            )}

                                                            {/* Action Buttons */}
                                                            <div className="flex flex-wrap items-center gap-3 border-t pt-4">
                                                                <Button
                                                                    type="button"
                                                                    onClick={tambahObat}
                                                                    disabled={!obatData.nama_obat || !String(obatData.jumlah_diberikan || '').trim()}
                                                                    className="min-w-[180px] text-white dark:text-white"
                                                                >
                                                                    {editIndexObat !== null ? '✓ Simpan Perubahan' : (obatMode === 'RACIK' ? '+ Tambah Obat ke Racikan' : '+ Tambah ke Resep')}
                                                                </Button>
                                                                {editIndexObat !== null && (
                                                                    <Button type="button" variant="outline" onClick={cancelEditObat}>
                                                                        ✕ Batal Edit
                                                                    </Button>
                                                                )}
                                                                {obatMode === 'RACIK' && pendingRacikanItems.length > 0 && (
                                                                    <>
                                                                        <Button
                                                                            type="button"
                                                                            variant="default"
                                                                            className="bg-green-600 hover:bg-green-700 text-white dark:text-white gap-2"
                                                                            onClick={finalizeRacikan}
                                                                            disabled={!namaRacikan || !namaRacikan.trim()}
                                                                        >
                                                                            <CheckCircle className="h-4 w-4" />
                                                                            Selesaikan Racikan {currentRacikanId} ({pendingRacikanItems.length} obat)
                                                                        </Button>
                                                                        <Button
                                                                            type="button"
                                                                            variant="outline"
                                                                            onClick={() => {
                                                                                // Restore backup racikan jika sedang edit
                                                                                if (editingRacikanId !== null && racikanBackup.length > 0) {
                                                                                    setObatList((prev) => [...prev, ...racikanBackup]);
                                                                                }

                                                                                // Batalkan edit racikan
                                                                                setPendingRacikanItems([]);
                                                                                setNamaRacikan('');
                                                                                setObatMode('NON_RACIK');
                                                                                setRacikanBackup([]);
                                                                                setEditingRacikanId(null);
                                                                                setObatData((prev) => ({
                                                                                    nama_obat: '',
                                                                                    jumlah: '',
                                                                                    instruksi: '',
                                                                                    signa: '',
                                                                                    signa_frekuensi_obat: '',
                                                                                    signa_frekuensi_hari: '1',
                                                                                    signa_dosis: '',
                                                                                    signa_durasi: '',
                                                                                    signa_durasi_satuan: null,
                                                                                    signa_deskriptif: '',
                                                                                    satuan_gudang: '',
                                                                                    penggunaan: '',
                                                                                    dtd: '',
                                                                                    dtd_satuan: '',
                                                                                    jumlah_diberikan: '',
                                                                                    dtd_mode: 'NON DTD',
                                                                                    racik: false,
                                                                                    racikan_id: null,
                                                                                    nama_racikan: '',
                                                                                }));
                                                                            }}
                                                                            className="gap-1"
                                                                        >
                                                                            <XCircle className="h-4 w-4" />
                                                                            Batal Edit Racikan
                                                                        </Button>
                                                                    </>
                                                                )}
                                                            </div>
                                                        </div>
                                                        {/* END KOLOM KIRI */}

                                                        {/* KOLOM KANAN: Daftar Resep (40% on desktop) */}
                                                        <div className="lg:col-span-2 order-2 lg:order-2">
                                                            <div className="lg:sticky lg:top-4 rounded-lg border bg-card shadow-sm">
                                                                <div className="border-b bg-muted/50 px-4 py-3">
                                                                    <Label className="text-base font-semibold">
                                                                        Daftar Resep {obatList.length > 0 && `(${obatList.length} item)`}
                                                                    </Label>
                                                                </div>
                                                                {/* Resep Display (text-like list with actions) */}
                                                                {obatList.length > 0 ? (
                                                                    <div className="p-4">
                                                                        <div ref={obatListScrollRef} className="max-h-[600px] overflow-y-auto rounded-lg border shadow-sm scrollbar-custom">
                                                                            {(() => {
                                                                                // Grouping: Semua racikan terpisah per ID, semua non-racik jadi 1 grup
                                                                                type ItemWithIndex = { item: any; index: number };
                                                                                type Group = { key: string; title: string; items: ItemWithIndex[] };

                                                                                // Pisahkan racikan dan non-racikan
                                                                                const racikanGroups = new Map<number, Group>();
                                                                                const nonRacikanItems: ItemWithIndex[] = [];

                                                                                obatList.forEach((o, idx) => {
                                                                                    if (o?.racikan_id) {
                                                                                        // Racikan - group by racikan_id
                                                                                        if (!racikanGroups.has(o.racikan_id)) {
                                                                                            racikanGroups.set(o.racikan_id, {
                                                                                                key: `RACIK-${o.racikan_id}`,
                                                                                                title: `Racikan ${o.racikan_id}${o?.nama_racikan ? ' — ' + o.nama_racikan : ''}`,
                                                                                                items: []
                                                                                            });
                                                                                        }
                                                                                        racikanGroups.get(o.racikan_id)!.items.push({ item: o, index: idx });
                                                                                    } else {
                                                                                        // Non-racikan - semua jadi 1 grup
                                                                                        nonRacikanItems.push({ item: o, index: idx });
                                                                                    }
                                                                                });

                                                                                // Gabungkan: racikan dulu (urut by ID), lalu non-racikan
                                                                                const groups: Group[] = [
                                                                                    ...Array.from(racikanGroups.values()).sort((a, b) => {
                                                                                        const idA = parseInt(a.key.replace('RACIK-', ''));
                                                                                        const idB = parseInt(b.key.replace('RACIK-', ''));
                                                                                        return idA - idB;
                                                                                    }),
                                                                                    ...(nonRacikanItems.length > 0 ? [{
                                                                                        key: 'NON',
                                                                                        title: 'Non Racikan',
                                                                                        items: nonRacikanItems
                                                                                    }] : [])
                                                                                ];
                                                                                return groups.map((g, gi) => {
                                                                                    const isRacikan = g.key.startsWith('RACIK-');
                                                                                    const racikanId = isRacikan ? parseInt(g.key.replace('RACIK-', '')) : null;
                                                                                    return (
                                                                                        <div key={g.key + '-' + gi} className={isRacikan ? '' : 'divide-y'}>
                                                                                            <div className="bg-muted/50 px-3 py-2 text-sm font-semibold flex items-center justify-between">
                                                                                                <span>{g.title}</span>
                                                                                                {isRacikan && racikanId && (
                                                                                                    <Button
                                                                                                        type="button"
                                                                                                        variant="outline"
                                                                                                        size="sm"
                                                                                                        onClick={() => editRacikan(racikanId)}
                                                                                                        className="h-7 px-2 text-xs gap-1"
                                                                                                    >
                                                                                                        <Edit className="h-3 w-3" />
                                                                                                        Edit Racikan
                                                                                                    </Button>
                                                                                                )}
                                                                                            </div>

                                                                                            {/* Untuk racikan, tampilkan R/ di awal grup */}
                                                                                            {isRacikan && (
                                                                                                <div className="px-3 pt-3 pb-1">
                                                                                                    <div className="font-mono text-sm font-semibold">R/</div>
                                                                                                </div>
                                                                                            )}

                                                                                            {(() => {
                                                                                                // Untuk racikan: gabungkan obat yang sama berdasarkan nama_obat
                                                                                                if (isRacikan) {
                                                                                                    const mergedItems = new Map<string, { item: any; totalQty: number; indices: number[] }>();

                                                                                                    g.items.forEach(({ item: obat, index }) => {
                                                                                                        const key = obat.nama_obat.trim().toLowerCase();
                                                                                                        const qty = parseFloat(obat.jumlah_diberikan || obat.jumlah || '0');

                                                                                                        if (mergedItems.has(key)) {
                                                                                                            const existing = mergedItems.get(key)!;
                                                                                                            existing.totalQty += qty;
                                                                                                            existing.indices.push(index);
                                                                                                        } else {
                                                                                                            mergedItems.set(key, {
                                                                                                                item: obat,
                                                                                                                totalQty: qty,
                                                                                                                indices: [index]
                                                                                                            });
                                                                                                        }
                                                                                                    });

                                                                                                    return Array.from(mergedItems.values()).map((merged, mergedIdx) => {
                                                                                                        const obat = merged.item;
                                                                                                        const isLastInGroup = mergedIdx === mergedItems.size - 1;

                                                                                                        return (
                                                                                                            <div key={`merged-${mergedIdx}`} className="flex items-start justify-between gap-3 px-3 py-2">
                                                                                                                <div className="font-mono text-sm whitespace-pre-wrap">
                                                                                                                    {(() => {
                                                                                                                        const lines: string[] = [];

                                                                                                                        // Tampilkan nama obat dengan total qty yang sudah digabung
                                                                                                                        const unit = (obat.satuan_gudang || '').toString().trim().toLowerCase();
                                                                                                                        const isTabletLike = ['tab', 'tablet', 'kapsul', 'caps', 'capsule', 'kaplet'].includes(unit);

                                                                                                                        const qtyDisplay = merged.totalQty > 0
                                                                                                                            ? isTabletLike
                                                                                                                                ? `No ${merged.totalQty}`
                                                                                                                                : `${merged.totalQty} ${obat.satuan_gudang}`.trim()
                                                                                                                            : '';

                                                                                                                        lines.push(`${obat.nama_obat}${qtyDisplay ? ' ' + qtyDisplay : ''}`.trim());

                                                                                                                        // Instruksi/DTD/Signa hanya di item terakhir
                                                                                                                        if (isLastInGroup) {
                                                                                                                            const hasInstruksi = !!obat.instruksi;
                                                                                                                            const hasDtd = !!obat.dtd;

                                                                                                                            if (hasInstruksi && hasDtd) {
                                                                                                                                const dtdLabel = obat.dtd_mode === 'DTD' && !/^\s*dtd/i.test(obat.dtd)
                                                                                                                                    ? `DTD No ${obat.dtd}`
                                                                                                                                    : `${obat.dtd}`;
                                                                                                                                lines.push(`${obat.instruksi}${obat.instruksi.endsWith('.') ? '' : '.'} ${dtdLabel}`);
                                                                                                                            } else if (hasInstruksi) {
                                                                                                                                lines.push(`${obat.instruksi}`);
                                                                                                                            } else if (hasDtd) {
                                                                                                                                const dtdOnly = obat.dtd_mode === 'DTD' && !/^\s*dtd/i.test(obat.dtd)
                                                                                                                                    ? `DTD No ${obat.dtd}`
                                                                                                                                    : `${obat.dtd}`;
                                                                                                                                lines.push(dtdOnly);
                                                                                                                            }

                                                                                                                            // Signa deskriptif (sudah include prefix "S." dari buildSignaDeskriptif)
                                                                                                                            const signaToShow = obat.signa_deskriptif || obat.signa || '';
                                                                                                                            if (signaToShow) {
                                                                                                                                // Jangan tambahkan "S." lagi jika sudah ada
                                                                                                                                lines.push(signaToShow.startsWith('S. ') ? signaToShow : `S. ${signaToShow}`);
                                                                                                                            }
                                                                                                                        }

                                                                                                                        return lines.join('\n');
                                                                                                                    })()}
                                                                                                                </div>

                                                                                                                <div className="flex gap-1 shrink-0">
                                                                                                                    {merged.indices.map((idx) => (
                                                                                                                        <Button
                                                                                                                            key={idx}
                                                                                                                            type="button"
                                                                                                                            variant="ghost"
                                                                                                                            size="sm"
                                                                                                                            onClick={() => hapusObat(idx)}
                                                                                                                            className="h-7 w-7 p-0 text-destructive hover:text-destructive hover:bg-destructive/10"
                                                                                                                        >
                                                                                                                            <Trash2 className="h-3.5 w-3.5" />
                                                                                                                        </Button>
                                                                                                                    ))}
                                                                                                                </div>
                                                                                                            </div>
                                                                                                        );
                                                                                                    });
                                                                                                }

                                                                                                // Untuk non-racikan: tampilkan seperti biasa
                                                                                                return g.items.map(({ item: obat, index }, idxInGroup) => (
                                                                                                    <div key={index} className="flex items-start justify-between gap-3 px-3 py-2">

                                                                                                        <div className="font-mono text-sm whitespace-pre-wrap">

                                                                                                            {(() => {
                                                                                                                const lines: string[] = [];
                                                                                                                const isRacikan = !!obat.racikan_id;
                                                                                                                const isFirstInGroup = idxInGroup === 0;
                                                                                                                const isLastInGroup = idxInGroup === g.items.length - 1;

                                                                                                                // Untuk NON-RACIKAN: tambahkan R/ di awal setiap obat
                                                                                                                if (!isRacikan) {
                                                                                                                    lines.push('R/');
                                                                                                                }

                                                                                                                // 1) Nama obat + dosis + satuan + kuantitas
                                                                                                                const unit = (obat.satuan_gudang || '')
                                                                                                                    .toString()
                                                                                                                    .trim()
                                                                                                                    .toLowerCase();
                                                                                                                const qty = (obat.jumlah_diberikan || obat.jumlah || '')
                                                                                                                    .toString()
                                                                                                                    .trim();
                                                                                                                const isTabletLike = [
                                                                                                                    'tab',
                                                                                                                    'tablet',
                                                                                                                    'kapsul',
                                                                                                                    'caps',
                                                                                                                    'capsule',
                                                                                                                    'kaplet',
                                                                                                                ].includes(unit);

                                                                                                                // Format: [Nama Obat] [Dosis] [Satuan] No [Qty] (untuk non-racikan)
                                                                                                                // Format: [Nama Obat] [Dosis] [Satuan] (untuk racikan, tanpa No)
                                                                                                                if (isRacikan) {
                                                                                                                    // Racikan: hanya nama + dosis (qty ada di DTD)
                                                                                                                    lines.push(`${obat.nama_obat}`.trim());
                                                                                                                } else {
                                                                                                                    // Non-racikan: nama + dosis + No qty
                                                                                                                    const qtyDisplay = qty
                                                                                                                        ? isTabletLike
                                                                                                                            ? `No ${qty}`
                                                                                                                            : `${qty} ${obat.satuan_gudang}`.trim()
                                                                                                                        : '';
                                                                                                                    lines.push(
                                                                                                                        `${obat.nama_obat}${qtyDisplay ? ' ' + qtyDisplay : ''}`.trim(),
                                                                                                                    );
                                                                                                                }

                                                                                                                // 2) Untuk RACIKAN: Instruksi/DTD/Signa hanya di item TERAKHIR
                                                                                                                // Untuk NON-RACIKAN: Tidak ada instruksi/DTD, hanya Signa
                                                                                                                if (isRacikan && isLastInGroup) {
                                                                                                                    // Racikan: tampilkan instruksi + DTD di item terakhir
                                                                                                                    const hasInstruksi = !!obat.instruksi;
                                                                                                                    const hasDtd = !!obat.dtd;
                                                                                                                    const unitDtdRaw = (obat.dtd_satuan || '').toString().trim();

                                                                                                                    if (hasInstruksi && hasDtd) {
                                                                                                                        const dtdLabel =
                                                                                                                            obat.dtd_mode === 'DTD' && !/^\s*dtd/i.test(obat.dtd)
                                                                                                                                ? `DTD No ${obat.dtd}`
                                                                                                                                : `${obat.dtd}`;
                                                                                                                        lines.push(
                                                                                                                            `${obat.instruksi}${obat.instruksi.endsWith('.') ? '' : '.'} ${dtdLabel}`,
                                                                                                                        );
                                                                                                                    } else if (hasInstruksi) {
                                                                                                                        lines.push(`${obat.instruksi}`);
                                                                                                                    } else if (hasDtd) {
                                                                                                                        const dtdOnly =
                                                                                                                            obat.dtd_mode === 'DTD' && !/^\s*dtd/i.test(obat.dtd)
                                                                                                                                ? `DTD No ${obat.dtd}`
                                                                                                                                : `${obat.dtd}`;
                                                                                                                        lines.push(dtdOnly);
                                                                                                                    }
                                                                                                                }

                                                                                                                // 3) Signa
                                                                                                                {
                                                                                                                    // Untuk racikan: hanya di item terakhir
                                                                                                                    // Untuk non-racikan: setiap obat
                                                                                                                    const shouldShowSigna = isRacikan ? isLastInGroup : true;

                                                                                                                    if (shouldShowSigna) {
                                                                                                                        const signaDesc = (obat as any).signa_deskriptif;
                                                                                                                        if (signaDesc && signaDesc.trim()) {
                                                                                                                            // Jangan tambahkan "S." lagi jika sudah ada dari buildSignaDeskriptif
                                                                                                                            lines.push(signaDesc.startsWith('S. ') ? signaDesc : `S. ${signaDesc}`);
                                                                                                                        } else {
                                                                                                                            // Fallback ke format lama "3x1" -> "3 dd 1"
                                                                                                                            const parts = String(obat.signa || '').split('x');
                                                                                                                            const freq = (parts[0] || '').toString().trim();
                                                                                                                            const dose = (parts[1] || '').toString().trim();
                                                                                                                            if (freq && dose) {
                                                                                                                                lines.push(`S. ${freq} dd ${dose}`);
                                                                                                                            }
                                                                                                                        }
                                                                                                                    }
                                                                                                                }
                                                                                                                return lines.join('\n');
                                                                                                            })()}
                                                                                                        </div>
                                                                                                        <div className="flex shrink-0 flex-col gap-1">
                                                                                                            <div className="flex gap-1">
                                                                                                                <Button
                                                                                                                    type="button"
                                                                                                                    variant="outline"
                                                                                                                    size="sm"
                                                                                                                    onClick={() => moveObatUp(index)}
                                                                                                                    disabled={index === 0}
                                                                                                                    title="Naikkan urutan"
                                                                                                                    className="h-8 w-8 p-0"
                                                                                                                >
                                                                                                                    <ArrowUp className="h-4 w-4" />
                                                                                                                </Button>
                                                                                                                <Button
                                                                                                                    type="button"
                                                                                                                    variant="outline"
                                                                                                                    size="sm"
                                                                                                                    onClick={() => moveObatDown(index)}
                                                                                                                    disabled={index === obatList.length - 1}
                                                                                                                    title="Turunkan urutan"
                                                                                                                    className="h-8 w-8 p-0"
                                                                                                                >
                                                                                                                    <ArrowDown className="h-4 w-4" />
                                                                                                                </Button>
                                                                                                            </div>
                                                                                                            <div className="flex gap-1">
                                                                                                                {/* Tombol Edit hanya untuk non-racikan */}
                                                                                                                {!isRacikan && (
                                                                                                                    <Button
                                                                                                                        type="button"
                                                                                                                        variant="outline"
                                                                                                                        size="sm"
                                                                                                                        onClick={() => editObat(index)}
                                                                                                                        title="Edit obat"
                                                                                                                        className="h-8 w-8 p-0"
                                                                                                                    >
                                                                                                                        <Edit className="h-4 w-4" />
                                                                                                                    </Button>
                                                                                                                )}
                                                                                                                <Button
                                                                                                                    type="button"
                                                                                                                    variant="outline"
                                                                                                                    size="sm"
                                                                                                                    onClick={() => hapusObat(index)}
                                                                                                                    title="Hapus obat"
                                                                                                                    className="h-8 w-8 p-0 text-red-600 hover:bg-red-50 hover:text-red-700"
                                                                                                                >
                                                                                                                    <Trash2 className="h-4 w-4" />
                                                                                                                </Button>
                                                                                                            </div>
                                                                                                        </div>
                                                                                                    </div>
                                                                                                ));
                                                                                            })()}
                                                                                        </div>
                                                                                    );
                                                                                });
                                                                            })()}
                                                                        </div>
                                                                    </div>
                                                                ) : (
                                                                    <div className="p-8">
                                                                        <div className="rounded-lg border border-dashed bg-muted/30 p-8 text-center">
                                                                            <div className="mx-auto mb-3 text-4xl">📋</div>
                                                                            <p className="text-sm font-medium text-muted-foreground">Belum ada resep obat</p>
                                                                            <p className="mt-1 text-xs text-muted-foreground">Tambahkan obat menggunakan form di sebelah kiri</p>
                                                                        </div>
                                                                    </div>
                                                                )}
                                                            </div>
                                                        </div>
                                                        {/* END KOLOM KANAN */}
                                                    </div>
                                                    {/* END 2 COLUMN GRID */}
                                                </CardContent>
                                            </div>
                                        </Card>
                                    </div>
                                    <div className="mt-4 flex justify-between">
                                        <Button type="button" variant="outline" onClick={() => setActiveTab('assesmen')}>
                                            Previous
                                        </Button>
                                        <Button type="submit">{submitButtonText}</Button>
                                    </div>
                                </TabsContent>

                                {/* CPPT Tab */}
                                <TabsContent value="cppt" className="mt-4">
                                    <div className="space-y-6">
                                        <Card>
                                            <CardHeader>
                                                <CardTitle className="flex items-center gap-2">
                                                    <FileText className="h-5 w-5" />
                                                    History Pemeriksaan Pasien
                                                </CardTitle>
                                            </CardHeader>
                                            <CardContent>
                                                <CpptTimeline
                                                    nomor_register={pelayanan?.nomor_register || ''}
                                                    entries={cpptEntries}
                                                    loading={cpptLoading}
                                                />
                                            </CardContent>
                                        </Card>
                                    </div>
                                </TabsContent>
                            </Tabs>
                        </CardContent>
                    </Card>
                </form>
            </div>

            {/* Confirm Dialog */}
            <AlertDialog
                open={confirmOpen}
                onOpenChange={(next) => {
                    if (!next && confirmOpen && confirmResolverRef.current) {
                        confirmResolverRef.current(false);
                        confirmResolverRef.current = undefined;
                    }
                    setConfirmOpen(next);
                }}
            >
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>{confirmOpts.title || 'Konfirmasi'}</AlertDialogTitle>
                        {confirmOpts.description ? (
                            <AlertDialogDescription style={{ whiteSpace: 'pre-line' }}>{confirmOpts.description}</AlertDialogDescription>
                        ) : null}
                    </AlertDialogHeader>
                    <AlertDialogFooter>
                        <AlertDialogCancel onClick={handleConfirmCancel}>{confirmOpts.cancelText || 'Batal'}</AlertDialogCancel>
                        <AlertDialogAction ref={confirmButtonRef} onClick={handleConfirmOk}>
                            {confirmOpts.confirmText || 'Lanjut'}
                        </AlertDialogAction>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>

            {/* Tooth Condition Modal */}
            <AlertDialog open={showToothModal} onOpenChange={(open) => {
                setShowToothModal(open);
                if (!open) {
                    resetToothModal();
                }
            }}>
                <AlertDialogContent>
                    <AlertDialogHeader>
                        <AlertDialogTitle>Elemen Gigi {selectedTooth}</AlertDialogTitle>
                    </AlertDialogHeader>
                    <div>
                        {/* Diagnosis Section */}
                        <div className="mt-6">
                            <Label htmlFor="toothDiagnosis" className="text-sm font-medium mb-2 block">
                                Diagnosa Gigi
                            </Label>
                            <Select
                                value={toothDiagnosis}
                                onValueChange={(value) => {
                                    const selectedIcd = toothDiagnosisFiltered.find((icd) => icd.kode === value);
                                    setToothDiagnosis(value);
                                }}
                            >
                                <SelectTrigger className="text-sm w-full">
                                    {toothDiagnosis ? (
                                        <div className="flex w-full items-center gap-1" title={`${toothDiagnosis} - ${icd10.find(icd => icd.kode === toothDiagnosis)?.nama || ''}`}>
                                            <span className="font-mono text-xs text-muted-foreground shrink-0">
                                                {toothDiagnosis}
                                            </span>
                                            <span className="truncate">
                                                {truncateText(icd10.find(icd => icd.kode === toothDiagnosis)?.nama || '', 15)}
                                            </span>
                                        </div>
                                    ) : (
                                        <span className="text-muted-foreground">-- Pilih --</span>
                                    )}
                                </SelectTrigger>
                                <SelectContent className="max-h-80 overflow-auto text-sm">
                                    <div className="p-2">
                                        <input
                                            value={toothDiagnosisQuery}
                                            onChange={(e) => setToothDiagnosisQuery(e.target.value)}
                                            placeholder="Cari kode/nama diagnosa..."
                                            className="w-full rounded border px-2 py-1 text-sm"
                                        />
                                        <div className="mt-2 flex items-center justify-between text-xs text-muted-foreground">
                                            <span>Ditemukan {toothDiagnosisFiltered.length} diagnosa</span>
                                            <button type="button" className="underline" onClick={() => setToothDiagnosisQuery('')}>Reset</button>
                                        </div>
                                    </div>
                                    {toothDiagnosisFiltered
                                        .slice(0, 200)
                                        .map((item: any) => (
                                            <SelectItem key={item.kode} value={item.kode}>
                                                <div className="flex items-center gap-1">
                                                    <span className="font-mono text-xs text-muted-foreground truncate">{item.kode}</span>
                                                    <span className="truncate">{item.nama}</span>
                                                </div>
                                            </SelectItem>
                                        ))}
                                </SelectContent>
                            </Select>
                        </div>

                        {/* Procedure Section */}
                        <div className="mt-4">
                            <Label htmlFor="toothProcedure" className="text-sm font-medium mb-2 block">
                                Prosedur Gigi <span className="text-muted-foreground">(Opsional)</span>
                            </Label>
                            <Select
                                value={toothProcedure}
                                onValueChange={(value) => {
                                    const selectedIcd = toothProcedureFiltered.find((icd) => icd.kode === value);
                                    setToothProcedure(value);
                                }}
                            >
                                <SelectTrigger className="text-sm w-full">
                                    {toothProcedure ? (
                                        <div className="flex w-full items-center gap-1" title={`${toothProcedure} - ${icd9.find(icd => icd.kode === toothProcedure)?.nama || ''}`}>
                                            <span className="font-mono text-xs text-muted-foreground shrink-0">
                                                {toothProcedure}
                                            </span>
                                            <span className="truncate">
                                                {truncateText(icd9.find(icd => icd.kode === toothProcedure)?.nama || '', 15)}
                                            </span>
                                        </div>
                                    ) : (
                                        <span className="text-muted-foreground">-- Pilih --</span>
                                    )}
                                </SelectTrigger>
                                <SelectContent className="max-h-80 overflow-auto text-sm">
                                    <div className="p-2">
                                        <input
                                            value={toothProcedureQuery}
                                            onChange={(e) => setToothProcedureQuery(e.target.value)}
                                            placeholder="Cari kode/nama prosedur..."
                                            className="w-full rounded border px-2 py-1 text-sm"
                                        />
                                        <div className="mt-2 flex items-center justify-between text-xs text-muted-foreground">
                                            <span>Ditemukan {toothProcedureFiltered.length} prosedur</span>
                                            <button type="button" className="underline" onClick={() => setToothProcedureQuery('')}>Reset</button>
                                        </div>
                                    </div>
                                    {toothProcedureFiltered
                                        .slice(0, 200)
                                        .map((item: any) => (
                                            <SelectItem key={item.kode} value={item.kode}>
                                                <div className="flex items-center gap-1">
                                                    <span className="font-mono text-xs text-muted-foreground truncate">{item.kode}</span>
                                                    <span className="truncate">{item.nama}</span>
                                                </div>
                                            </SelectItem>
                                        ))}
                                </SelectContent>
                            </Select>
                        </div>
                    </div>
                    <AlertDialogFooter>
                        <AlertDialogCancel onClick={() => {
                            setShowToothModal(false);
                            resetToothModal();
                        }}>
                            Batal
                        </AlertDialogCancel>
                        <AlertDialogAction onClick={saveToothCondition}>
                            Simpan
                        </AlertDialogAction>
                    </AlertDialogFooter>
                </AlertDialogContent>
            </AlertDialog>

            {/* Floating AI Assistant Widget */}
            <AiAssistantWidget
                diagnosisData={{
                    umur: pelayanan?.umur || pelayanan?.pasien?.umur || '',
                    jenisKelamin: pelayanan?.pasien?.kelamin?.nama || convertCodeToGender(pelayanan?.jenis_kelamin || ''),
                    keluhan: keluhanList,
                    anamnesa: formData.anamnesa,
                    tensi: formData.tensi,
                    suhu: formData.suhu,
                    nadi: formData.nadi,
                    rr: formData.rr,
                    spo2: formData.spo2,
                    tinggi: formData.tinggi,
                    berat: formData.berat,
                    lingkarPerut: formData.lingkar_perut,
                }}
            />
        </AppLayout >
    );
}
