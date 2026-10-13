import { DialogFinalisasiKunjungan } from '@/components/gerbang-finalisasi';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { SafeButton } from '@/components/SafeButton';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog, DialogContent, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { motion, AnimatePresence } from 'framer-motion';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import {
    Activity,
    AlertCircle,
    Camera,
    CalendarIcon,
    CheckCircle,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    Clock,
    Edit,
    Eye,
    FileText,
    Filter,
    MoreHorizontal,
    MoreVertical,
    Plus,
    Printer,
    RefreshCw,
    Search,
    Stethoscope,
    Trash2,
    UserCheck,
    UserIcon,
    Users,
    Volume2,
    X,
} from 'lucide-react';
import { format } from 'date-fns';
import { id as localeId } from 'date-fns/locale';
import { Calendar } from '@/components/ui/calendar';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { Checkbox } from '@/components/ui/checkbox';
import { useEffect, useState } from 'react';
import { toast, Toaster } from 'sonner';
import { router, usePage } from '@inertiajs/react';

// Layout imports
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import ModalVerifikasiPasien from '@/components/ModalVerifikasiPasien';
import ModalTandaTangan from '@/components/ModalTandaTangan';

// Date formatting utility
const formatDate = (dateString: string) => {
    try {
        return new Date(dateString).toLocaleDateString('id-ID', {
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
            hour: '2-digit',
            minute: '2-digit',
        });
    } catch (error) {
        return dateString;
    }
};

// Convert day name to Indonesian
const convertDayToIndonesian = (day: string) => {
    const dayMap: { [key: string]: string } = {
        senin: 'Senin',
        selasa: 'Selasa',
        rabu: 'Rabu',
        kamis: 'Kamis',
        jumat: 'Jumat',
        sabtu: 'Sabtu',
        minggu: 'Minggu',
    };
    return dayMap[day.toLowerCase()] || day;
};

// Interfaces
interface Pasien {
    id: number;
    nama: string;
    no_rm: string;
    nik: string;
    no_bpjs?: string;
    kodeprovide?: string;
    provide?: string;
    tanggal_lahir: string;
    tempat_lahir?: string;
    seks?: string;
    alamat?: string;
    telepon?: string;
    pst_prol?: string;
    pst_prb?: string;
    gen_const?: number | null;
    verifikasi?: number;
    [key: string]: any;
}

interface Poli {
    id: number;
    nama: string;
    kode: string;
    kode_loket?: string;
}

interface Dokter {
    id: number;
    nama: string;
    users?: number;
    namauser?: {
        id: number;
        name: string;
    };
}

interface Penjamin {
    id: number;
    nama: string;
}

interface PendaftaranData {
    id: number;
    nomor_register: string;
    final_hasil?: boolean;
    tanggal_kujungan: string;
    nomor_rm: string;
    antrian: string;
    no_urut?: string;
    pasien: Pasien;
    poli: Poli;
    dokter: Dokter;
    penjamin: Penjamin;
    status: {
        id: number;
        status_pendaftaran: number;
        status_panggil: number;
        Status_aplikasi: number;
        status_bidan?: number;
        status_perawat?: number;
        status_dokter?: number;
    };
}

interface RekapDokter {
    dokter: Dokter;
    poli: Poli;
    menunggu: number;
    dilayani: number;
    no_antrian: string;
    status_periksa: string;
    pendaftaran: number;
    menunggu_perawat: number;
    sedang_diperiksa: number;
}

interface Statistics {
    total_terdaftar: number;
    jumlah_dokter: number;
    total_pasien: number;
    pasien_selesai: number;
}

// Breadcrumbs
const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Pendaftaran', href: '' },
    { title: 'Dashboard', href: '' },
];

// Main Component
export default function PendaftaranDashboard() {
    // Get master data from Inertia props
    const pageProps = usePage<any>().props;

    // Data states
    const [pasienList, setPasienList] = useState<Pasien[]>([]);
    const [filteredPasienList, setFilteredPasienList] = useState<Pasien[]>([]);
    const [poliList, setPoliList] = useState<Poli[]>([]);
    const [dokterList, setDokterList] = useState<Dokter[]>([]);
    const [penjaminList, setPenjaminList] = useState<Penjamin[]>([]);
    const [pendaftaranData, setPendaftaranData] = useState<PendaftaranData[]>([]);
    const [rekapDokter, setRekapDokter] = useState<RekapDokter[]>([]);
    const [statistics, setStatistics] = useState<Statistics>({
        total_terdaftar: 0,
        jumlah_dokter: 0,
        total_pasien: 0,
        pasien_selesai: 0,
    });

    // Master data from Inertia props (no need to fetch)
    const provinsi = pageProps.provinsi || [];
    const kelamin = pageProps.kelamin || [];
    const goldar = pageProps.goldar || [];
    const pernikahan = pageProps.pernikahan || [];
    const agama = pageProps.agama || [];
    const pendidikan = pageProps.pendidikan || [];
    const pekerjaan = pageProps.pekerjaan || [];
    const suku = pageProps.suku || [];
    const bangsa = pageProps.bangsa || [];
    const bahasa = pageProps.bahasa || [];
    const asuransi = pageProps.asuransi || [];

    // Modal states
    const [showAddModal, setShowAddModal] = useState(false);
    const [showRekapModal, setShowRekapModal] = useState(false);
    const [showBatalModal, setShowBatalModal] = useState(false);
    const [showHadirModal, setShowHadirModal] = useState(false);
    const [showUbahDokterModal, setShowUbahDokterModal] = useState(false);
    const [showCetakPermintaanModal, setShowCetakPermintaanModal] = useState(false);
    const [showVerifikasiModal, setShowVerifikasiModal] = useState(false);
    const [selectedPasienForVerifikasi, setSelectedPasienForVerifikasi] = useState<Pasien | null>(null);
    const [showSignatureModal, setShowSignatureModal] = useState(false);
    const [selectedPasienForSignature, setSelectedPasienForSignature] = useState<{ id: number; nama: string } | null>(null);
    const [currentStep, setCurrentStep] = useState(1);
    const [previewImage, setPreviewImage] = useState<string | null>(null);
    const [open, setOpen] = useState(false);
    const [date, setDate] = useState<Date | undefined>(undefined);
    const [openBpjs, setOpenBpjs] = useState(false);
    const [isSyncing, setIsSyncing] = useState(false);

    const [formLengkapi, setFormLengkapi] = useState({
        nomor_rm: '',
        nama: '',
        nik: '',
        tempat_lahir: '',
        tanggal_lahir: '',
        jenis_kelamin: '',
        golongan_darah: '',
        no_hp: '',
        provinsi: '',
        kabupaten: '',
        kecamatan: '',
        kelurahan: '',
        rt: '',
        rw: '',
        kode_pos: '',
        alamat: '',
        pernikahan: '',
        kewarganegaraan: '',
        agama: '',
        pendidikan: '',
        pekerjaan: '',
        suku: '',
        bangsa: '',
        bahasa: '',
        no_bpjs: '',
        kodeprovide: '',
        desa: '',
        noka: '',
        noihs: '',
        seks: '',
        jenis_kartu: '',
        kelas: '',
        provide: '',
        hubungan_keluarga: '',
        tgl_exp_bpjs: '',
        penjamin_2_nama: '',
        penjamin_2_no: '',
        penjamin_3_nama: '',
        penjamin_3_no: '',
        aktif_penjamin_2: false,
        aktif_penjamin_3: false,
        profile_image: null as File | null,
        pst_prol: '',
        pst_prb: '',
    });

    // Form states
    const [selectedPasien, setSelectedPasien] = useState('');
    const [selectedJenisKunjungan, setSelectedJenisKunjungan] = useState('');
    const [selectedPerawatan, setSelectedPerawatan] = useState('');
    const [selectedPoli, setSelectedPoli] = useState('');
    const [selectedDokter, setSelectedDokter] = useState('');
    const [selectedPenjamin, setSelectedPenjamin] = useState('');
    const now = new Date();
    const [tanggalKujungan, setTanggalKunjungan] = useState<string>(now.toISOString().split('T')[0]);
    const [waktuKunjungan, setWaktuKunjungan] = useState(
        `${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}`
    );
    const [hariKunjungan, setHariKunjungan] = useState('');
    const [hariList, setHariList] = useState<string[]>([]);

    // KLL states
    const [isKasusKLL, setIsKasusKLL] = useState(false);
    const [kllPenyebab, setKllPenyebab] = useState('');
    const [kllLokasi, setKllLokasi] = useState('');
    const [kllKeterangan, setKllKeterangan] = useState('');
    const [kllTanggal, setKllTanggal] = useState('');

    // Visit type options
    const jenisKunjunganOptions = [
        { id: 'sakit', nama: 'Sakit' },
        { id: 'sehat', nama: 'Sehat' }
    ];

    // Treatment type options
    const perawatanOptions = [
        { id: 'rawat_jalan', nama: 'Rawat Jalan' },
        { id: 'rawat_inap', nama: 'Rawat Inap' },
        { id: 'igd', nama: 'IGD / Gawat Darurat' },
        { id: 'promotif_preventif', nama: 'Promotif / Preventif' },
        { id: 'ranap_kebidanan', nama: 'Rawat Inap Kebidanan' },
    ];

    // KLL options
    const kllPenyebabOptions = [
        { id: 'kecelakaan_lalu_lintas', nama: 'Kecelakaan Lalu Lintas' },
        { id: 'kecelakaan_kerja', nama: 'Kecelakaan Kerja' },
        { id: 'kecelakaan_rumah_tangga', nama: 'Kecelakaan Rumah Tangga' },
        { id: 'lainnya', nama: 'Lainnya' }
    ];

    const kllLokasiOptions = [
        { id: 'jalan_raya', nama: 'Jalan Raya' },
        { id: 'tempat_kerja', nama: 'Tempat Kerja' },
        { id: 'rumah', nama: 'Rumah' },
        { id: 'tempat_umum', nama: 'Tempat Umum' },
        { id: 'lainnya', nama: 'Lainnya' }
    ];

    const kllKeteranganOptions = [
        { id: 'ringan', nama: 'Ringan' },
        { id: 'sedang', nama: 'Sedang' },
        { id: 'berat', nama: 'Berat' }
    ];

    // Search states
    const [searchPasien, setSearchPasien] = useState('');
    const [searchingPasien, setSearchingPasien] = useState(false);
    const [lastSearchTerm, setLastSearchTerm] = useState('');

    // Pagination states for pasien list
    const [pasienPagination, setPasienPagination] = useState({
        current_page: 1,
        last_page: 1,
        per_page: 50,
        total: 0,
    });
    const [loadingMorePasien, setLoadingMorePasien] = useState(false);
    const [pasienDataLoaded, setPasienDataLoaded] = useState(false);

    // Action states
    const [selectedAction, setSelectedAction] = useState<{
        id: number;
        nomor_register: string;
        nama: string;
        type: string;
        data?: any[];
    } | null>(null);
    const [alasanBatal, setAlasanBatal] = useState('');
    const [availablePermintaan, setAvailablePermintaan] = useState<any[]>([]);
    const [selectedPermintaan, setSelectedPermintaan] = useState('');

    // Loading state
    const [loading, setLoading] = useState(false);
    // Cache ketersediaan data permintaan cetak per nomor register
    const [permintaanAvailability, setPermintaanAvailability] = useState<Record<string, boolean>>({});

    // Pagination states
    const [currentPage, setCurrentPage] = useState(1);
    const [itemsPerPage, setItemsPerPage] = useState(10);
    const [totalItems, setTotalItems] = useState(0);

    // Search states for pendaftaran data
    const [searchPendaftaran, setSearchPendaftaran] = useState('');
    const [filteredPendaftaranData, setFilteredPendaftaranData] = useState<PendaftaranData[]>([]);

    // Filter tanggal state (default hari ini)
    const [filterTanggal, setFilterTanggal] = useState<Date>(new Date());
    const [isDatePickerOpen, setIsDatePickerOpen] = useState(false);

    // Helper functions for modal verifikasi
    const resolveIdByValue = (list: Array<{ id: number; nama?: string; name?: string }>, value?: string | number) => {
        if (!value) return '';
        const normalized = value.toString().trim().toLowerCase();

        // Cocokkan sebagai ID
        const byId = list.find((i) => i.id.toString() === normalized || i.id.toString() === value.toString());
        if (byId) return byId.id.toString();

        // Cocokkan sebagai nama (case-insensitive, trimmed) - handle both 'nama' and 'name' fields
        const byName = list.find((i) => {
            const itemName = i.nama || i.name || '';
            return itemName && itemName.toString().trim().toLowerCase() === normalized;
        });
        return byName ? byName.id.toString() : value.toString();
    };

    const steps = [
        { id: 1, label: 'Data Pribadi' },
        { id: 2, label: 'Alamat & BPJS' },
        { id: 3, label: 'Informasi Tambahan' },
    ];

    const nextStep = () => {
        if (currentStep < steps.length) setCurrentStep(currentStep + 1);
    };

    const prevStep = () => {
        if (currentStep > 1) setCurrentStep(currentStep - 1);
    };

    const handleImageChange = (e: React.ChangeEvent<HTMLInputElement>) => {
        const file = e.target.files?.[0];
        if (file) {
            setFormLengkapi((prev) => ({ ...prev, profile_image: file }));
            const reader = new FileReader();
            reader.onloadend = () => {
                setPreviewImage(reader.result as string);
            };
            reader.readAsDataURL(file);
        }
    };

    const handleOpenVerifikasi = (pasien: any) => {
        // Populate form with patient data for verification
        setFormLengkapi({
            nomor_rm: pasien.no_rm || '',
            nama: pasien.nama || '',
            nik: pasien.nik || '',
            tempat_lahir: pasien.tempat_lahir || '',
            tanggal_lahir: pasien.tanggal_lahir || '',
            jenis_kelamin: resolveIdByValue(kelamin, pasien.seks),
            golongan_darah: resolveIdByValue(goldar, pasien.goldar),
            no_hp: pasien.telepon || '',
            provinsi: pasien.provinsi_kode || '',
            kabupaten: pasien.kabupaten_kode || '',
            kecamatan: pasien.kecamatan_kode || '',
            kelurahan: pasien.desa_kode || '',
            rt: pasien.rt || '',
            rw: pasien.rw || '',
            kode_pos: pasien.kode_pos || '',
            alamat: pasien.alamat || '',
            pernikahan: resolveIdByValue(pernikahan, pasien.pernikahan),
            kewarganegaraan: pasien.kewarganegaraan || '',
            agama: resolveIdByValue(agama, pasien.agama),
            pendidikan: resolveIdByValue(pendidikan, pasien.pendidikan),
            pekerjaan: resolveIdByValue(pekerjaan, pasien.pekerjaan),
            suku: resolveIdByValue(suku, pasien.suku),
            bangsa: resolveIdByValue(bangsa, pasien.bangsa),
            bahasa: resolveIdByValue(bahasa, pasien.bahasa),
            no_bpjs: pasien.no_bpjs || '',
            kodeprovide: pasien.kodeprovide || '',
            desa: pasien.desa_kode || '',
            noka: pasien.no_bpjs || '',
            noihs: pasien.kode_ihs || '',
            seks: resolveIdByValue(kelamin, pasien.seks),
            jenis_kartu: pasien.jenis_peserta_bpjs || '',
            kelas: pasien.kelas_bpjs || '',
            provide: pasien.provide || '',
            hubungan_keluarga: pasien.hubungan_keluarga || '',
            tgl_exp_bpjs: pasien.tgl_exp_bpjs || '',
            penjamin_2_nama: pasien.penjamin_2_nama || '',
            penjamin_2_no: pasien.penjamin_2_no || '',
            penjamin_3_nama: pasien.penjamin_3_nama || '',
            penjamin_3_no: pasien.penjamin_3_no || '',
            aktif_penjamin_2: !!pasien.penjamin_2_nama,
            aktif_penjamin_3: !!pasien.penjamin_3_nama,
            profile_image: null,
            pst_prol: pasien.pst_prol || '',
            pst_prb: pasien.pst_prb || '',
        });

        setSelectedPasienForVerifikasi(pasien);
        setShowVerifikasiModal(true);
    };

    const handleSubmitVerifikasi = () => {
        const formData = new FormData();

        // Map form fields to match backend expectations
        const fieldMapping: Record<string, string> = {
            'jenis_kelamin': 'seks',
            'golongan_darah': 'goldar',
            'no_hp': 'telepon',
            'kelurahan': 'desa',
            'penjamin_2_nama': 'penjamin_2',
            'penjamin_2_no': 'penjamin_2_info',
            'penjamin_3_nama': 'penjamin_3',
            'penjamin_3_no': 'penjamin_3_info',
            'no_bpjs': 'noka',
            'pekerjaan': 'status_kerja'
        };

        Object.entries(formLengkapi).forEach(([key, value]) => {
            if (key === 'profile_image' && value instanceof File) {
                formData.append(key, value);
            } else if (key !== 'profile_image' && value !== null && value !== '') {
                // Use mapped field name if exists, otherwise use original key
                const backendKey = fieldMapping[key] || key;

                if (key === 'aktif_penjamin_2' || key === 'aktif_penjamin_3') {
                    formData.append(backendKey, value ? '1' : '0');
                } else {
                    formData.append(backendKey, value.toString());
                }
            }
        });

        router.post('/pasien/verifikasi', formData, {
            onSuccess: () => {
                setShowVerifikasiModal(false);
                toast.success('Data pasien berhasil diverifikasi');
                fetchInitialData(); // Refresh data
                // Reset form
                setFormLengkapi({
                    nomor_rm: '',
                    nama: '',
                    nik: '',
                    tempat_lahir: '',
                    tanggal_lahir: '',
                    jenis_kelamin: '',
                    golongan_darah: '',
                    no_hp: '',
                    provinsi: '',
                    kabupaten: '',
                    kecamatan: '',
                    kelurahan: '',
                    rt: '',
                    rw: '',
                    kode_pos: '',
                    alamat: '',
                    pernikahan: '',
                    kewarganegaraan: '',
                    agama: '',
                    pendidikan: '',
                    pekerjaan: '',
                    suku: '',
                    bangsa: '',
                    bahasa: '',
                    no_bpjs: '',
                    kodeprovide: '',
                    desa: '',
                    noka: '',
                    noihs: '',
                    seks: '',
                    jenis_kartu: '',
                    kelas: '',
                    provide: '',
                    hubungan_keluarga: '',
                    tgl_exp_bpjs: '',
                    penjamin_2_nama: '',
                    penjamin_2_no: '',
                    penjamin_3_nama: '',
                    penjamin_3_no: '',
                    aktif_penjamin_2: false,
                    aktif_penjamin_3: false,
                    profile_image: null,
                    pst_prol: '',
                    pst_prb: '',
                });
            },
            onError: (errors: any) => {
                console.error('Verification errors:', errors);
                toast.error('Terjadi kesalahan saat memverifikasi data pasien!');
            },
        });
    };

    const handleSync = async () => {
        setIsSyncing(true);
        try {
            const identifierForBpjs = formLengkapi.noka || formLengkapi.nik;
            if (!identifierForBpjs) {
                toast.error('Nomor BPJS atau NIK tidak tersedia untuk sinkronisasi');
                return;
            }

            const response = await fetch(`/api/get_peserta/${identifierForBpjs}`);
            if (response.ok) {
                const result = await response.json();

                if (result.status === 'success' && result.data) {
                    const bpjsData = result.data;

                    const convertDate = (dateStr: string) => {
                        if (!dateStr) return '';
                        const [day, month, year] = dateStr.split('-');
                        return `${year}-${month}-${day}`;
                    };

                    setFormLengkapi(prev => ({
                        ...prev,
                        nama: bpjsData.nama || prev.nama,
                        nik: bpjsData.noKTP || prev.nik,
                        noka: bpjsData.noKartu || prev.noka,
                        noihs: prev.noihs,
                        tanggal_lahir: convertDate(bpjsData.tglLahir) || prev.tanggal_lahir,
                        seks: bpjsData.sex === 'L' ? '1' : bpjsData.sex === 'P' ? '2' : prev.seks,
                        jenis_kartu: bpjsData.jnsPeserta?.nama || prev.jenis_kartu,
                        kelas: bpjsData.jnsKelas?.nama || prev.kelas,
                        provide: bpjsData.kdProviderPst?.nmProvider || prev.provide,
                        kodeprovide: bpjsData.kdProviderPst?.kdProvider || prev.kodeprovide,
                        hubungan_keluarga: bpjsData.hubunganKeluarga || prev.hubungan_keluarga,
                        tgl_exp_bpjs: convertDate(bpjsData.tglAkhirBerlaku) || prev.tgl_exp_bpjs,
                        pst_prol: bpjsData.pstProl ? bpjsData.pstProl.toString() : prev.pst_prol,
                        pst_prb: bpjsData.pstPrb ? bpjsData.pstPrb.toString() : prev.pst_prb,
                    }));

                    if (bpjsData.tglLahir) {
                        const convertedDate = convertDate(bpjsData.tglLahir);
                        if (convertedDate) {
                            setDate(new Date(convertedDate));
                        }
                    }

                    toast.success('Data BPJS berhasil disinkronkan!');
                } else {
                    toast.error('Data BPJS tidak ditemukan');
                }
            } else {
                toast.error('Gagal mengambil data BPJS');
            }
        } catch (error) {
            console.error('Error fetching BPJS data:', error);
            toast.error('Terjadi kesalahan saat mengambil data BPJS');
        } finally {
            setIsSyncing(false);
        }
    };

    // Fetch data on mount
    useEffect(() => {
        fetchInitialData();
    }, []);

    // Auto-fetch data when filter tanggal changes
    useEffect(() => {
        const fetchData = async () => {
            console.log('Filter tanggal changed to:', filterTanggal); // Debug
            setLoading(true);
            setCurrentPage(1);

            try {
                await fetchPendaftaranData(filterTanggal);
            } finally {
                setLoading(false);
            }
        };

        fetchData();
    }, [filterTanggal]); // Re-fetch when filterTanggal changes

    // Auto set hari based on tanggal
    useEffect(() => {
        if (tanggalKujungan) {
            const date = new Date(tanggalKujungan);
            const dayNames = ['minggu', 'senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu'];
            const dayName = dayNames[date.getDay()];
            setHariKunjungan(dayName);
        }
    }, [tanggalKujungan]);

    // Fetch doctors when poli, hari, or waktu changes
    useEffect(() => {
        if (selectedPoli && hariKunjungan && waktuKunjungan) {
            fetchDokterByPoli(selectedPoli, hariKunjungan, waktuKunjungan);
        } else {
            setDokterList([]);
            setSelectedDokter('');
        }
    }, [selectedPoli, hariKunjungan, waktuKunjungan]);

    // Auto-set Perawatan ke Rawat Jalan jika Jenis Kunjungan adalah Sehat
    useEffect(() => {
        if (selectedJenisKunjungan === 'sehat') {
            setSelectedPerawatan('Rawat Jalan');
        }
    }, [selectedJenisKunjungan]);

    // Cek ketersediaan permintaan untuk data yang sedang terlihat (status 2 dan 3)
    useEffect(() => {
        const visibleItems = getCurrentPageData().filter(
            (i) => String(i?.status?.status_pendaftaran) === '2' || String(i?.status?.status_pendaftaran) === '3',
        );



        if (visibleItems.length === 0) return;

        // Hindari request berulang jika sudah ada di cache
        const itemsToCheck = visibleItems.filter(
            (i) => permintaanAvailability[i.nomor_register] === undefined,
        );


        if (itemsToCheck.length === 0) return;

        checkPermintaanAvailability(itemsToCheck);

    }, [pendaftaranData, currentPage, itemsPerPage, permintaanAvailability]);

    // Load data pasien saat modal dibuka (lazy loading)
    useEffect(() => {
        if (showAddModal && !pasienDataLoaded) {
            // Load data pasien pertama kali saat modal dibuka
            fetchPasienList(1, '');
        }
    }, [showAddModal]);

    // Search pasien dengan server-side search (debounced)
    useEffect(() => {
        // Hanya jalankan jika modal terbuka dan data sudah pernah di-load
        if (!showAddModal || !pasienDataLoaded) return;

        const timeoutId = setTimeout(() => {
            const trimmedSearch = searchPasien.trim();

            // Jika search kosong, load halaman pertama tanpa filter
            if (trimmedSearch === '') {
                fetchPasienList(1, '');
            } else if (trimmedSearch.length >= 2) {
                // Jika ada search term (minimal 2 karakter), cari dari server
                fetchPasienList(1, trimmedSearch);
            }
        }, 500); // Debounce 500ms untuk mengurangi request ke server

        return () => clearTimeout(timeoutId);
    }, [searchPasien, showAddModal, pasienDataLoaded]);

    // Filter pendaftaran data based on search with debounce
    useEffect(() => {
        const timeoutId = setTimeout(() => {
            if (searchPendaftaran.trim() === '') {
                setFilteredPendaftaranData(pendaftaranData);
            } else {
                const query = searchPendaftaran.toLowerCase();
                const filtered = pendaftaranData.filter((item) => {
                    // Safe access to properties with null/undefined checks
                    const namaPasien = (item?.pasien?.nama ?? '').toLowerCase();
                    const noRm = (item?.pasien?.no_rm ?? '').toLowerCase();
                    const nik = (item?.pasien?.nik ?? '').toLowerCase();
                    const noBpjs = (item?.pasien?.no_bpjs ?? '').toLowerCase();
                    const nomorRegister = (item?.nomor_register ?? '').toLowerCase();
                    const antrian = (item?.antrian ?? '').toLowerCase();
                    const namaPoli = (item?.poli?.nama ?? '').toLowerCase();
                    const namaDokter = (item?.dokter?.nama ?? '').toLowerCase();
                    const namaPenjamin = (item?.penjamin?.nama ?? '').toLowerCase();

                    return (
                        namaPasien.includes(query) ||
                        noRm.includes(query) ||
                        nik.includes(query) ||
                        noBpjs.includes(query) ||
                        nomorRegister.includes(query) ||
                        antrian.includes(query) ||
                        namaPoli.includes(query) ||
                        namaDokter.includes(query) ||
                        namaPenjamin.includes(query)
                    );
                });
                setFilteredPendaftaranData(filtered);
            }
        }, 300); // Debounce 300ms

        return () => clearTimeout(timeoutId);
    }, [searchPendaftaran, pendaftaranData]);

    // Auto-refresh data when rekap modal is open (every 15 seconds)
    useEffect(() => {
        if (!showRekapModal) return;

        // Refresh immediately when modal opens
        fetchPendaftaranData(filterTanggal);

        // Set up interval to refresh every 15 seconds while modal is open
        const intervalId = setInterval(() => {
            fetchPendaftaranData(filterTanggal);
        }, 15000); // Refresh every 15 seconds (optimized from 5s for better INP)

        // Cleanup interval when modal closes
        return () => clearInterval(intervalId);
    }, [showRekapModal, filterTanggal]);

    const fetchPasienList = async (page = 1, search = '', append = false) => {
        try {
            if (!append) {
                setSearchingPasien(true);
            } else {
                setLoadingMorePasien(true);
            }

            const params = new URLSearchParams({
                page: page.toString(),
                per_page: '50',
                ...(search && { search })
            });

            const response = await fetch(`/api/master/pasien?${params}`);
            const data = await response.json();

            if (data.success) {
                const newData = data.data || [];

                if (append) {
                    // Append untuk load more
                    setPasienList(prev => [...prev, ...newData]);
                    setFilteredPasienList(prev => [...prev, ...newData]);
                } else {
                    // Replace untuk search atau initial load
                    setPasienList(newData);
                    setFilteredPasienList(newData);
                }

                setPasienPagination(data.pagination || {
                    current_page: 1,
                    last_page: 1,
                    per_page: 50,
                    total: 0,
                });
                setPasienDataLoaded(true);
            }
        } catch (error) {
            console.error('Error fetching pasien list:', error);
            toast.error('Gagal memuat data pasien');
        } finally {
            setSearchingPasien(false);
            setLoadingMorePasien(false);
        }
    };

    const fetchPoliList = async () => {
        try {
            const response = await fetch('/api/master/poli', {
                method: 'GET',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            });

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const data = await response.json();
            if (data.success) {
                setPoliList(data.data || []);
            } else {
                console.error('Failed to fetch poli list:', data.message);
                setPoliList([]);
            }
        } catch (error) {
            console.error('Error fetching poli list:', error);
            setPoliList([]);
        }
    };

    const fetchPenjaminList = async () => {
        try {
            const response = await fetch('/api/master/penjamin', {
                method: 'GET',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            });

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const data = await response.json();
            if (data.success) {
                setPenjaminList(data.data || []);
            } else {
                console.error('Failed to fetch penjamin list:', data.message);
                setPenjaminList([]);
            }
        } catch (error) {
            console.error('Error fetching penjamin list:', error);
            setPenjaminList([]);
        }
    };

    const fetchInitialData = async () => {
        setLoading(true);
        try {
            // Jangan load pasien list di sini, load saat modal dibuka
            await Promise.all([
                fetchPoliList(),
                fetchPenjaminList(),
                fetchHariList(),
                fetchPendaftaranData(),
            ]);
        } catch (error) {
            console.error('Error fetching initial data:', error);
            toast.error('Gagal memuat data');
        } finally {
            setLoading(false);
        }
    };



    const fetchHariList = async () => {
        try {
            const hariResponse = await fetch('/api/master/hari', {
                method: 'GET',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            });

            if (!hariResponse.ok) {
                throw new Error(`HTTP error! status: ${hariResponse.status}`);
            }

            const hariData = await hariResponse.json();
            setHariList(hariData.data || []);
        } catch (error) {
            console.error('Error fetching hari data:', error);
        }
    };

    const fetchPendaftaranData = async (tanggal?: Date) => {
        try {
            // Format tanggal untuk query parameter (YYYY-MM-DD)
            const dateToUse = tanggal || filterTanggal;

            // Format tanggal dengan timezone lokal, bukan UTC
            const year = dateToUse.getFullYear();
            const month = String(dateToUse.getMonth() + 1).padStart(2, '0');
            const day = String(dateToUse.getDate()).padStart(2, '0');
            const formattedDate = `${year}-${month}-${day}`;

            console.log('Fetching data for date:', formattedDate, 'from date object:', dateToUse); // Debug log

            const pendaftaranResponse = await fetch(`/api/pendaftaran/data?tanggal=${formattedDate}`, {
                method: 'GET',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            });

            if (!pendaftaranResponse.ok) {
                throw new Error(`HTTP error! status: ${pendaftaranResponse.status}`);
            }

            const pendaftaranData = await pendaftaranResponse.json();

            if (pendaftaranData.success) {
                setPendaftaranData(pendaftaranData.data.pendaftaran || []);
                setFilteredPendaftaranData(pendaftaranData.data.pendaftaran || []);
                setRekapDokter(pendaftaranData.data.rekap_dokter || []);
                setStatistics(pendaftaranData.data.statistics || statistics);
                setTotalItems(pendaftaranData.data.pendaftaran?.length || 0);
                // Reset cache ketersediaan ketika dataset berubah signifikan
                setPermintaanAvailability({});
            } else {
                console.error('API returned error:', pendaftaranData.message);
            }
        } catch (error) {
            console.error('Error fetching pendaftaran data:', error);
        }
    };

    // Mengecek ketersediaan data permintaan cetak untuk beberapa item sekaligus
    const checkPermintaanAvailability = async (items: PendaftaranData[]) => {
        const updates: Record<string, boolean> = {};
        await Promise.allSettled(
            items.map(async (item) => {
                try {
                    const encodedNorawat = btoa(item.nomor_register);
                    const res = await fetch(`/api/pelayanan/permintaan/cetak-data/${encodedNorawat}`, {
                        method: 'GET',
                        headers: {
                            Accept: 'application/json',
                            'Content-Type': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                    });
                    if (!res.ok) {
                        updates[item.nomor_register] = false;
                        return;
                    }
                    const json = await res.json();
                    // Data bisa berupa array atau object tunggal
                    const hasData = Boolean(
                        json?.success &&
                        json?.data &&
                        (
                            (Array.isArray(json.data) && json.data.length > 0) ||
                            (!Array.isArray(json.data) && Object.keys(json.data).length > 0)
                        )
                    );
                    updates[item.nomor_register] = hasData;
                } catch (error) {
                    console.error(`Error checking permintaan for ${item.nomor_register}:`, error);
                    updates[item.nomor_register] = false;
                }
            }),
        );
        if (Object.keys(updates).length > 0) {
            setPermintaanAvailability((prev) => ({ ...prev, ...updates }));
        }
    };

    const fetchDokterByPoli = async (poliId: string, hari: string, jam: string) => {
        try {
            const response = await fetch('/api/master/dokter/by-poli', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                },
                body: JSON.stringify({
                    poli_id: parseInt(poliId),
                    hari: hari,
                    jam: jam,
                }),
            });

            const data = await response.json();
            if (data.success) {
                setDokterList(data.data || []);
            } else {
                setDokterList([]);
                console.error('No doctors available for this schedule');
            }
        } catch (error) {
            console.error('Error fetching doctors:', error);
            setDokterList([]);
            toast.error('Gagal memuat data dokter');
        }
    };

    // Form handlers
    const handleAddPendaftaran = async (e: React.FormEvent) => {
        e.preventDefault();

        if (!selectedPasien || !selectedJenisKunjungan || !selectedPerawatan || !selectedPoli || !selectedDokter || !selectedPenjamin) {
            toast.error('Mohon lengkapi semua field yang diperlukan');
            return;
        }

        // Validasi pasien yang dipilih
        const selectedPasienData = pasienList.find((p) => p.id.toString() === selectedPasien);
        if (!selectedPasienData) {
            toast.error('Data pasien tidak valid, silakan pilih ulang');
            return;
        }

        // Validasi untuk penjamin BPJS
        const selectedPenjaminData = penjaminList.find((p) => p.id.toString() === selectedPenjamin);
        if (selectedPenjaminData && selectedPenjaminData.nama.toLowerCase().includes('bpjs')) {
            if (!selectedPasienData.no_bpjs || selectedPasienData.no_bpjs.trim() === '') {
                toast.error('Pasien belum memiliki nomor BPJS. Mohon lengkapi data pasien terlebih dahulu.');
                return;
            }
            if (!selectedPasienData.kodeprovide || selectedPasienData.kodeprovide.trim() === '') {
                toast.error('Pasien belum memiliki kode provider BPJS. Mohon sinkronkan data pasien dengan sistem BPJS terlebih dahulu.');
                return;
            }
        }

        // Validasi untuk Kasus KLL
        if (isKasusKLL) {
            if (!kllPenyebab || !kllLokasi || !kllKeterangan || !kllTanggal) {
                toast.error('Mohon lengkapi semua field Kasus KLL');
                return;
            }
        }

        setLoading(true);

        const selectedPoliData = poliList.find((p) => p.id.toString() === selectedPoli);

        const payload: any = {
            pasien_id: parseInt(selectedPasien),
            jenis_kunjungan: selectedJenisKunjungan,
            perawatan: selectedPerawatan,
            poli_id: parseInt(selectedPoli),
            dokter_id: parseInt(selectedDokter),
            penjamin_id: parseInt(selectedPenjamin),
            tanggal: tanggalKujungan,
            jam: waktuKunjungan,
            kode_loket: selectedPoliData?.kode_loket,
            pasien_info: {
                nama: selectedPasienData.nama,
                no_rm: selectedPasienData.no_rm,
                nik: selectedPasienData.nik,
                no_bpjs: selectedPasienData.no_bpjs,
            },
        };

        // Tambahkan data KLL jika checkbox dicentang
        if (isKasusKLL) {
            payload.kasus_kll = {
                is_kll: true,
                penyebab: kllPenyebab,
                lokasi: kllLokasi,
                keterangan: kllKeterangan,
                tanggal_kejadian: kllTanggal,
            };
        }

        try {
            const response = await fetch('/api/pendaftaran', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                },
                body: JSON.stringify(payload),
            });

            const result = await response.json();

            if (result.success) {
                // Tampilkan nomor antrian dari sistem lama
                const nomorAntrian = result.data?.antrian;
                const successMessage = nomorAntrian
                    ? `Pendaftaran berhasil! Nomor Antrian: ${nomorAntrian} - ${selectedPasienData.nama} (RM: ${selectedPasienData.no_rm})`
                    : `Pendaftaran berhasil ditambahkan untuk ${selectedPasienData.nama} (RM: ${selectedPasienData.no_rm})`;

                toast.success(successMessage, {
                    duration: 5000, // Tampilkan lebih lama agar user bisa baca nomor antrian
                });
                setShowAddModal(false);
                resetForm();
                fetchPendaftaranData();

                // Alur per jenis perawatan (backend mengirim tujuan):
                // rawat inap → pilih tempat tidur; IGD → triase; ranap
                // kebidanan → catatan persalinan.
                const tujuan = result.data?.tujuan;

                if (tujuan && tujuan !== '/pendaftaran') {
                    router.visit(tujuan);
                }
            } else {
                throw new Error(result.message || 'Gagal menyimpan pendaftaran');
            }
        } catch (error: any) {
            console.error('Error saving pendaftaran:', error);
            toast.error((error as Error).message || 'Terjadi kesalahan saat menyimpan');
        } finally {
            setLoading(false);
        }
    };

    const handleBatalPendaftaran = async () => {
        if (!selectedAction || !alasanBatal.trim()) {
            toast.error('Mohon masukkan alasan pembatalan');
            return;
        }

        setLoading(true);
        try {
            const encodedNorawat = btoa(selectedAction.nomor_register);
            const response = await fetch(`/api/pelayanan/batal/${encodedNorawat}`, {
                method: 'DELETE',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                },
                body: JSON.stringify({
                    alasan_batal: alasanBatal,
                }),
            });

            const result = await response.json();

            if (result.success) {
                toast.success('Pendaftaran berhasil dibatalkan');
                setShowBatalModal(false);
                resetActionState();
                fetchPendaftaranData();
            } else {
                throw new Error(result.message || 'Gagal membatalkan pendaftaran');
            }
        } catch (error: any) {
            console.error('Error cancelling pendaftaran:', error);
            toast.error((error as Error).message || 'Gagal membatalkan pendaftaran');
        } finally {
            setLoading(false);
        }
    };

    const handleHadirPendaftaran = async () => {
        if (!selectedAction) {
            toast.error('Tidak ada data yang dipilih');
            return;
        }

        setLoading(true);
        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            if (!csrfToken) {
                throw new Error('CSRF token tidak ditemukan');
            }

            const response = await fetch('/api/pendaftaran/hadir', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ hadirid_delete: selectedAction.id }),
            });

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const result = await response.json();

            if (result.success) {
                toast.success('Status kehadiran berhasil diupdate');
                setShowHadirModal(false);
                resetActionState();
                fetchPendaftaranData();
            } else {
                throw new Error(result.message || 'Gagal mengupdate status kehadiran');
            }
        } catch (error: any) {
            console.error('Error updating attendance:', error);
            toast.error((error as Error).message || 'Gagal mengupdate status kehadiran');
        } finally {
            setLoading(false);
        }
    };

    const handlePanggilUlang = async (nomorRegister: string, antrian: string) => {
        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            if (!csrfToken) {
                throw new Error('CSRF token tidak ditemukan');
            }

            const response = await fetch('/api/antrian/panggil-ulang', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ nomor_register: nomorRegister }),
            });

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const result = await response.json();

            if (result.success) {
                toast.success(`Panggil ulang antrian ${antrian} berhasil`);
            } else {
                throw new Error(result.message || 'Gagal panggil ulang');
            }
        } catch (error: any) {
            console.error('Error panggil ulang:', error);
            toast.error((error as Error).message || 'Gagal panggil ulang antrian');
        }
    };

    const handleUbahDokter = async () => {
        if (!selectedAction || !selectedDokter) {
            toast.error('Mohon pilih dokter baru');
            return;
        }
        setLoading(true);
        try {
            const response = await fetch('/api/pendaftaran/dokter/update', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                },
                body: JSON.stringify({
                    rubahdokter_id: selectedAction.id,
                    dokter_id_update: selectedDokter,
                }),
            });

            const result = await response.json();

            if (result.success) {
                toast.success('Dokter berhasil diupdate');
                setShowUbahDokterModal(false);
                resetActionState();
                fetchPendaftaranData();
            } else {
                throw new Error(result.message || 'Gagal mengupdate dokter');
            }
        } catch (error: any) {
            console.error('Error updating doctor:', error);
            toast.error(error.message || 'Gagal mengupdate dokter');
        } finally {
            setLoading(false);
        }
    };

    const loadMorePasien = () => {
        if (loadingMorePasien || pasienPagination.current_page >= pasienPagination.last_page) {
            return;
        }

        const nextPage = pasienPagination.current_page + 1;
        const currentSearch = searchPasien.trim();
        fetchPasienList(nextPage, currentSearch, true); // append = true
    };

    const resetForm = () => {
        try {
            setSelectedPasien('');
            setSelectedJenisKunjungan('');
            setSelectedPerawatan('');
            setSelectedPoli('');
            setSelectedDokter('');
            setSelectedPenjamin('');
            const hariIni = new Date().toISOString().split('T')[0];

            // Set tanggal kunjungan
            setTanggalKunjungan(hariIni);

            // Set hari kunjungan berdasarkan tanggal
            const daftarHari = ['minggu', 'senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu'];
            const namaHari = daftarHari[new Date(hariIni).getDay()];
            setHariKunjungan(namaHari);

            // Set waktu kunjungan ke waktu sekarang (HH:MM)
            const now = new Date();
            const jam = String(now.getHours()).padStart(2, '0');
            const menit = String(now.getMinutes()).padStart(2, '0');
            setWaktuKunjungan(`${jam}:${menit}`);
            setSearchPasien('');
            setLastSearchTerm('');

            // Reset KLL fields
            setIsKasusKLL(false);
            setKllPenyebab('');
            setKllLokasi('');
            setKllKeterangan('');
            setKllTanggal('');
        } catch (error) {
            console.error('Error in resetForm:', error);
        }
    };

    const resetActionState = () => {
        setSelectedAction(null);
        setAlasanBatal('');
        setSelectedDokter('');
        setAvailablePermintaan([]);
        setSelectedPermintaan('');
    };

    const handleCetakPermintaanSelected = async () => {
        if (!selectedAction || !selectedPermintaan) {
            toast.error('Pilih surat yang akan dicetak');
            return;
        }

        const permintaan = availablePermintaan.find(p => p.id.toString() === selectedPermintaan);
        if (!permintaan) {
            toast.error('Data surat tidak valid');
            return;
        }

        const encodedNorawat = btoa(selectedAction.nomor_register);
        await cetakSuratPermintaan(permintaan, encodedNorawat);

        setShowCetakPermintaanModal(false);
        resetActionState();
    };

    // Pagination functions
    const getTotalPages = () => Math.ceil(filteredPendaftaranData.length / itemsPerPage);

    const getCurrentPageData = () => {
        // Urutkan data berdasarkan status: Menunggu (1), Hadir (2), Sudah Diperiksa Perawat (3)
        const sortedData = [...filteredPendaftaranData].sort((a, b) => {
            const statusA = a?.status?.status_pendaftaran || 0;
            const statusB = b?.status?.status_pendaftaran || 0;
            return statusA - statusB;
        });

        const startIndex = (currentPage - 1) * itemsPerPage;
        const endIndex = startIndex + itemsPerPage;
        return sortedData.slice(startIndex, endIndex);
    };

    const handlePageChange = (page: number) => {
        setCurrentPage(page);
    };

    const handleItemsPerPageChange = (newItemsPerPage: number) => {
        setItemsPerPage(newItemsPerPage);
        setCurrentPage(1); // Reset to first page when changing items per page
    };

    const getPageNumbers = () => {
        const totalPages = getTotalPages();
        const pages = [];
        const maxVisiblePages = 5;

        if (totalPages <= maxVisiblePages) {
            for (let i = 1; i <= totalPages; i++) {
                pages.push(i);
            }
        } else {
            const startPage = Math.max(1, currentPage - 2);
            const endPage = Math.min(totalPages, startPage + maxVisiblePages - 1);

            if (startPage > 1) {
                pages.push(1);
                if (startPage > 2) {
                    pages.push('...');
                }
            }

            for (let i = startPage; i <= endPage; i++) {
                pages.push(i);
            }

            if (endPage < totalPages) {
                if (endPage < totalPages - 1) {
                    pages.push('...');
                }
                pages.push(totalPages);
            }
        }

        return pages;
    };

    const buildTicketHtml = (item: PendaftaranData) => {
        return `
            <div id="printArea">
                <h1 style="font-size: 3rem; text-align: center;">${item.antrian}</h1>
            </div>
        `;
    };

    const handleCetak = (item: PendaftaranData) => {
        try {
            const ticketHtml = buildTicketHtml(item);
            // Cetak via iframe (tanpa buka tab baru) dan cleanup onafterprint
            const iframe = document.createElement('iframe');
            iframe.style.position = 'fixed';
            iframe.style.right = '0';
            iframe.style.bottom = '0';
            iframe.style.width = '0';
            iframe.style.height = '0';
            iframe.style.border = '0';
            document.body.appendChild(iframe);
            iframe.onload = () => {
                try {
                    const cw = iframe.contentWindow;
                    if (!cw) return;
                    const cleanup = () => { try { document.body.removeChild(iframe); } catch { } };
                    (cw as any).onafterprint = cleanup;
                    window.setTimeout(cleanup, 60000);
                    window.setTimeout(() => { try { cw.focus(); cw.print(); } catch { } }, 150);
                } catch { try { document.body.removeChild(iframe); } catch { } }
            };
            const doc = iframe.contentWindow?.document || iframe.contentDocument;
            doc?.open();
            doc?.write('<html><head><title>Cetak Nomor Antrian</title></head><body style="text-align:center; font-family:sans-serif;">');
            doc?.write(ticketHtml);
            doc?.write('</body></html>');
            doc?.close();
        } catch (err) {
            console.error('Print error:', err);
            toast.error('Gagal mencetak tiket');
        }
    };

    const handleCetakPermintaan = async (item: PendaftaranData, selectedPermintaan?: any) => {
        try {
            setLoading(true);

            // Ambil data permintaan cetak dari database
            const encodedNorawat = btoa(item.nomor_register);
            const response = await fetch(`/api/pelayanan/permintaan/cetak-data/${encodedNorawat}`, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            });

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const result = await response.json();

            // Handle data bisa berupa array atau object tunggal
            const hasValidData = result.success && result.data && (
                (Array.isArray(result.data) && result.data.length > 0) ||
                (!Array.isArray(result.data) && Object.keys(result.data).length > 0)
            );

            if (hasValidData) {
                // Jika data object tunggal, convert ke array untuk konsistensi
                const dataArray = Array.isArray(result.data) ? result.data : [result.data];

                // Jika ada surat yang dipilih, gunakan surat tersebut
                // Jika tidak, tampilkan modal pilihan
                if (selectedPermintaan) {
                    await cetakSuratPermintaan(selectedPermintaan, encodedNorawat);
                } else if (dataArray.length === 1) {
                    // Jika hanya 1 surat, langsung cetak tanpa modal
                    await cetakSuratPermintaan(dataArray[0], encodedNorawat);
                } else {
                    // Jika lebih dari 1 surat, tampilkan modal pilihan
                    setAvailablePermintaan(dataArray);
                    setSelectedAction({
                        id: item.id,
                        nomor_register: item.nomor_register,
                        nama: item.pasien.nama,
                        type: 'cetak-permintaan',
                        data: dataArray
                    });
                    setShowCetakPermintaanModal(true);
                }
            } else {
                toast.error('Tidak ada data permintaan cetak tersimpan untuk pasien ini');
            }
        } catch (error) {
            console.error('Error fetching permintaan data:', error);
            toast.error('Gagal mengambil data permintaan cetak: ' + (error as Error).message);
        } finally {
            setLoading(false);
        }
    };

    const printDocument = (url: string) => {
        try {
            // Buat iframe tersembunyi untuk print dengan onafterprint
            const iframe = document.createElement('iframe');
            iframe.style.position = 'fixed';
            iframe.style.right = '0';
            iframe.style.bottom = '0';
            iframe.style.width = '0';
            iframe.style.height = '0';
            iframe.style.border = '0';
            document.body.appendChild(iframe);
            iframe.onload = () => {
                try {
                    const cw = iframe.contentWindow;
                    if (!cw) return;
                    const cleanup = () => { try { document.body.removeChild(iframe); } catch { } };

                    // CSS A5 sudah diatur di backend controller (setPaper('a5', 'portrait'))
                    // Tidak perlu inject CSS di frontend karena akan konflik dengan backend PDF

                    // Firefox-compatible: proteksi akses cross-origin onafterprint
                    try {
                        (cw as any).onafterprint = cleanup;
                    } catch (crossOriginError) {
                        // Fallback untuk Firefox: gunakan timeout cleanup
                        console.warn('Cross-origin onafterprint blocked, using fallback cleanup');
                        window.setTimeout(cleanup, 5000); // cleanup setelah 5 detik
                    }

                    // Backup cleanup timeout
                    window.setTimeout(cleanup, 60000);
                    window.setTimeout(() => { try { cw.focus(); cw.print(); } catch { } }, 150);
                } catch (e) {
                    console.error('Print error:', e);
                    try { document.body.removeChild(iframe); } catch { }
                }
            };
            iframe.onerror = () => {
                console.error('Failed to load print document');
                try { document.body.removeChild(iframe); } catch { }
                toast.error('Gagal memuat dokumen untuk dicetak');
            };
            iframe.src = url;
        } catch (error) {
            console.error('Print setup error:', error);
            toast.error('Gagal menyiapkan dokumen untuk dicetak');
        }
    };

    const cetakSuratPermintaan = async (permintaan: any, encodedNorawat: string) => {
        try {
            // Print langsung tanpa buka tab baru
            const cetakUrl = `/pelayanan/permintaan/cetak/${encodedNorawat}?jenis=${permintaan.jenis_permintaan}&detail=${encodeURIComponent(JSON.stringify(permintaan.detail_permintaan))}&judul=${encodeURIComponent(permintaan.judul || '')}&keterangan=${encodeURIComponent(permintaan.keterangan || '')}`;

            printDocument(cetakUrl);
            toast.success('Surat permintaan sedang dicetak');
        } catch (error) {
            console.error('Error printing permintaan:', error);
            toast.error('Gagal mencetak surat permintaan: ' + (error as Error).message);
        }
    };

    const markAsPrinted = async (cetakId: number) => {
        try {
            const response = await fetch(`/api/pelayanan/permintaan/mark-printed/${cetakId}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                },
            });

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const result = await response.json();
            if (!result.success) {
                console.warn('Failed to mark as printed:', result.message);
            }
        } catch (error) {
            console.error('Error marking as printed:', error);
        }
    };

    const getStatusPendaftaran = (status: number | string) => {
        // Convert to number for comparison
        const statusNum = Number(status);
        switch (statusNum) {
            case 1:
                return 'Aplikasi Offline';
            case 2:
                return 'Aplikasi Online';
            case 3:
                return 'Sistem BPJS / MJKN';
            default:
                return `Tidak diketahui (${status})`;
        }
    };

    const getStatusPeriksaBadge = (status: number) => {
        switch (status) {
            case 1:
                return (
                    <Badge variant="secondary" className="bg-yellow-100 text-yellow-800">
                        <Activity className="mr-1 h-4 w-4" />
                        Menunggu
                    </Badge>
                );
            case 2:
                return (
                    <Badge variant="secondary" className="bg-blue-100 text-blue-800">
                        <Stethoscope className="mr-1 h-4 w-4" />
                        Sedang melayani
                    </Badge>
                );
            case 3:
                return (
                    <Badge variant="secondary" className="bg-gray-100 text-gray-800">
                        <X className="mr-1 h-4 w-4" />
                        Sedang kosong
                    </Badge>
                );
            default:
                return <Badge variant="secondary">Tidak diketahui</Badge>;
        }
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            {/* Main Content */}
            <div className="space-y-6 p-6">
                {/* Statistics Cards */}
                <div className="grid grid-cols-1 gap-4 md:grid-cols-4">
                    <Card>
                        <CardContent className="p-6">
                            <div className="flex items-center justify-between">
                                <div>
                                    <p className="text-sm font-medium text-muted-foreground">Total Pasien Terdaftar</p>
                                    <p className="text-2xl font-bold">{statistics.total_terdaftar}</p>
                                </div>
                                <Users className="h-8 w-8 text-blue-500" />
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardContent className="p-6">
                            <div className="flex items-center justify-between">
                                <div>
                                    <p className="text-sm font-medium text-muted-foreground">Jumlah Dokter</p>
                                    <p className="text-2xl font-bold">{statistics.jumlah_dokter}</p>
                                </div>
                                <Stethoscope className="h-8 w-8 text-green-500" />
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardContent className="p-6">
                            <div className="flex items-center justify-between">
                                <div>
                                    <p className="text-sm font-medium text-muted-foreground">Total Pasien</p>
                                    <p className="text-2xl font-bold">{statistics.total_pasien}</p>
                                </div>
                                <Users className="h-8 w-8 text-orange-500" />
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardContent className="p-6">
                            <div className="flex items-center justify-between">
                                <div>
                                    <p className="text-sm font-medium text-muted-foreground">Pasien Selesai</p>
                                    <p className="text-2xl font-bold">{statistics.pasien_selesai}</p>
                                </div>
                                <UserCheck className="h-8 w-8 text-purple-500" />
                            </div>
                        </CardContent>
                    </Card>
                </div>

                {/* Action Buttons */}
                <div className="mt-6 flex justify-between">
                    <Button onClick={() => setShowRekapModal(true)} variant="outline">
                        <FileText className="mr-2 h-4 w-4" />
                        Lihat status Dokter
                    </Button>
                    <Button onClick={() => setShowAddModal(true)} className="text-white dark:text-white">
                        <Plus className="mr-2 h-4 w-4" />
                        Tambah Pendaftaran Pasien
                    </Button>
                </div>


                {/* Search and Filter Section */}
                <Card className="mt-6">
                    <CardHeader>
                        <div className="flex items-center justify-between">
                            <CardTitle>
                                Daftar Pendaftaran - {format(filterTanggal, 'dd MMMM yyyy', { locale: localeId })}
                            </CardTitle>
                            <div className="flex items-center gap-2">
                                {/* Date Filter */}
                                <Popover open={isDatePickerOpen} onOpenChange={setIsDatePickerOpen}>
                                    <PopoverTrigger asChild>
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            className="w-[200px] justify-start text-left font-normal"
                                        >
                                            <CalendarIcon className="mr-2 h-4 w-4" />
                                            {filterTanggal ? format(filterTanggal, 'dd MMM yyyy') : 'Pilih tanggal'}
                                        </Button>
                                    </PopoverTrigger>
                                    <PopoverContent className="w-auto p-0" align="end">
                                        <Calendar
                                            mode="single"
                                            selected={filterTanggal}
                                            onSelect={(date) => {
                                                if (date) {
                                                    setFilterTanggal(date);
                                                    setIsDatePickerOpen(false);
                                                }
                                            }}
                                            disabled={(date) => {
                                                // Disable tanggal kemarin dan sebelumnya
                                                const today = new Date();
                                                today.setHours(0, 0, 0, 0);
                                                return date < today;
                                            }}
                                            initialFocus
                                        />
                                    </PopoverContent>
                                </Popover>

                                {/* Search Input */}
                                <div className="relative">
                                    <Search className="absolute left-2 top-2.5 h-4 w-4 text-muted-foreground" />
                                    <Input
                                        placeholder="Cari pasien, no. RM, antrian..."
                                        value={searchPendaftaran}
                                        onChange={(e) => {
                                            setSearchPendaftaran(e.target.value);
                                            setCurrentPage(1); // Reset to first page when searching
                                        }}
                                        className="pl-8 w-64"
                                    />
                                </div>

                                {/* Reset Filter Button */}
                                <Button
                                    variant="outline"
                                    size="sm"
                                    onClick={() => {
                                        setSearchPendaftaran('');
                                        setFilterTanggal(new Date());
                                        setCurrentPage(1);
                                    }}
                                    disabled={loading}
                                    title="Reset filter ke hari ini"
                                >
                                    <X className="mr-2 h-4 w-4" />
                                    Reset Filter
                                </Button>

                                {/* Refresh Button */}
                                <Button
                                    variant="outline"
                                    size="sm"
                                    onClick={() => {
                                        setPermintaanAvailability({});
                                        fetchPendaftaranData();
                                    }}
                                    disabled={loading}
                                >
                                    <RefreshCw className={`mr-2 h-4 w-4 ${loading ? 'animate-spin' : ''}`} />
                                    Refresh
                                </Button>
                            </div>
                        </div>
                    </CardHeader>
                    <CardContent>
                        {loading ? (
                            <div className="p-8 text-center text-muted-foreground">Memuat data...</div>
                        ) : (
                            <div className="overflow-x-auto">
                                <table className="w-full border-collapse">
                                    <thead>
                                        <tr className="border-b">
                                            <th className="p-2 text-left text-sm font-semibold">Pasien</th>
                                            <th className="p-2 text-center text-sm font-semibold">Sumber</th>
                                            <th className="p-2 text-center text-sm font-semibold">Status Pelayanan</th>
                                            <th className="p-2 text-center text-sm font-semibold">No.Register</th>
                                            <th className="p-2 text-center text-sm font-semibold">Tanggal</th>
                                            <th className="p-2 text-left text-sm font-semibold">No.RM</th>
                                            <th className="p-2 text-center text-sm font-semibold">Antrian</th>
                                            <th className="p-2 text-left text-sm font-semibold">Poli & Loket</th>
                                            <th className="p-2 text-left text-sm font-semibold">Penjamin</th>
                                            <th className="p-2 text-center text-sm font-semibold">Dokter</th>
                                            <th className="p-2 text-center text-sm font-semibold">Tindakan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {getCurrentPageData().length > 0 ? (
                                            getCurrentPageData().map((item) => (
                                                <tr key={item.id} className="border-b hover:bg-muted/50">
                                                    <td className="p-2">
                                                        <div className="flex flex-col">
                                                            <span className="text-sm font-medium">{item.pasien.nama}</span>
                                                        </div>
                                                    </td>
                                                    <td className="p-2 text-center">
                                                        <div className="flex flex-col items-center gap-1">
                                                            {(() => {
                                                                const statusVal =
                                                                    typeof item.status === 'number'
                                                                        ? item.status
                                                                        : Number(item.status?.Status_aplikasi ?? 1);
                                                                const badgeClass =
                                                                    statusVal === 2
                                                                        ? 'bg-green-100 text-green-800 border border-green-200'
                                                                        : statusVal === 3
                                                                            ? 'bg-blue-100 text-blue-800 border border-blue-200'
                                                                            : 'bg-gray-100 text-gray-800 border border-gray-200';
                                                                return (
                                                                    <Badge className={`text-xs ${badgeClass}`}>
                                                                        {getStatusPendaftaran(statusVal)}
                                                                    </Badge>
                                                                );
                                                            })()}
                                                            {/* Jika loket KIA (kode 'K'), tampilkan badge status bidan */}
                                                            {String(item?.poli?.kode || '').toUpperCase() === 'K'
                                                                ? (() => {
                                                                    const sb = Number(item?.status?.status_bidan ?? -1);
                                                                    if (sb === 0) {
                                                                        return (
                                                                            <Badge variant="secondary" className="bg-yellow-100 text-yellow-800">
                                                                                <Activity className="mr-1 h-3 w-3" /> Menunggu (Bidan)
                                                                            </Badge>
                                                                        );
                                                                    }
                                                                    if (sb === 1) {
                                                                        return (
                                                                            <Badge variant="secondary" className="bg-blue-100 text-blue-800">
                                                                                <Stethoscope className="mr-1 h-3 w-3" /> Dilayani (Bidan)
                                                                            </Badge>
                                                                        );
                                                                    }
                                                                    return null;
                                                                })()
                                                                : null}
                                                        </div>
                                                    </td>
                                                    <td className="p-2 text-center">
                                                        <div className="flex flex-col items-center gap-1">
                                                            {/* Status berdasarkan pelayanan_statuses */}
                                                            {(() => {
                                                                const statusDaftar = Number(item?.status?.status_pendaftaran ?? 1);
                                                                const statusPerawat = Number(item?.status?.status_perawat ?? 0);

                                                                const isBPJS = item.penjamin.nama.toLowerCase().includes('bpjs');
                                                                const genConstValue = item.pasien.gen_const;
                                                                const hasGenConstIssue = genConstValue == 0 || genConstValue === 0 || genConstValue === null || genConstValue === undefined;
                                                                const hasIncompleteData = item.pasien.verifikasi === 1 || (isBPJS && (!item.pasien.no_bpjs || !item.pasien.kodeprovide || item.pasien.kodeprovide === '-')) || hasGenConstIssue;

                                                                // Jika data belum lengkap, tampilkan status khusus
                                                                if (hasIncompleteData) {
                                                                    return (
                                                                        <Badge variant="destructive" className="bg-red-100 text-red-800">
                                                                            <AlertCircle className="mr-1 h-3 w-3" /> Data Tidak Lengkap
                                                                        </Badge>
                                                                    );
                                                                }

                                                                // Prioritas: status_perawat != 0 → sudah diperiksa perawat
                                                                if (statusDaftar === 3 && statusPerawat !== 0) {
                                                                    return (
                                                                        <Badge variant="secondary" className="bg-green-100 text-green-800">
                                                                            <UserCheck className="mr-1 h-3 w-3" /> Sudah Diperiksa Perawat
                                                                        </Badge>
                                                                    );
                                                                }

                                                                // status_daftar = 1 → menunggu
                                                                if (statusDaftar === 1) {
                                                                    return (
                                                                        <Badge variant="secondary" className="bg-yellow-100 text-yellow-800">
                                                                            <Clock className="mr-1 h-3 w-3" /> Menunggu
                                                                        </Badge>
                                                                    );
                                                                }

                                                                // status_daftar = 2 atau 3 → hadir
                                                                if (statusDaftar === 2 || (statusDaftar === 3 && statusPerawat === 0)) {
                                                                    return (
                                                                        <Badge variant="secondary" className="bg-blue-100 text-blue-800">
                                                                            <CheckCircle className="mr-1 h-3 w-3" /> Hadir
                                                                        </Badge>
                                                                    );
                                                                }

                                                                return null;
                                                            })()}

                                                            {/* Status BPJS - hanya tampil jika ada masalah */}
                                                            {(() => {
                                                                // Cek apakah penjamin adalah BPJS
                                                                if (item.penjamin?.nama?.toLowerCase().includes('bpjs')) {
                                                                    const pasien = item.pasien;
                                                                    // Hanya tampilkan jika data tidak lengkap
                                                                    if (!pasien.no_bpjs || !pasien.kodeprovide || pasien.verifikasi === 1) {
                                                                        if (pasien.no_bpjs && !pasien.kodeprovide) {
                                                                            return (
                                                                                <div className="mt-1">
                                                                                    <Badge variant="secondary" className="bg-amber-100 text-amber-800 text-xs">
                                                                                        <AlertCircle className="mr-1 h-2 w-2" /> Perlu Dilengkapi
                                                                                    </Badge>
                                                                                </div>
                                                                            );
                                                                        } else if (item.pasien.verifikasi === 1) {
                                                                            return (
                                                                                <div className="mt-1">
                                                                                    <Badge variant="secondary" className="bg-amber-100 text-amber-800 text-xs">
                                                                                        <AlertCircle className="mr-1 h-2 w-2" /> Perlu Dilengkapi
                                                                                    </Badge>
                                                                                </div>
                                                                            );
                                                                        } else {
                                                                            return (
                                                                                <div className="mt-1">
                                                                                    <Badge variant="secondary" className="bg-red-100 text-red-800 text-xs">
                                                                                        <AlertCircle className="mr-1 h-2 w-2" /> Data Kurang
                                                                                    </Badge>
                                                                                </div>
                                                                            );
                                                                        }
                                                                    }
                                                                }
                                                                return null;
                                                            })()}
                                                        </div>
                                                    </td>
                                                    <td className="p-2 text-center text-sm">{item.nomor_register}</td>
                                                    <td className="p-2 text-center text-sm">{formatDate(item.tanggal_kujungan)}</td>
                                                    <td className="p-2 text-sm">{item.nomor_rm}</td>
                                                    <td className="p-2" align="center">
                                                        <Badge className="bg-blue-100 text-xs text-blue-800">{item.antrian}</Badge>
                                                    </td>
                                                    <td className="p-2">
                                                        <div className="flex flex-col">
                                                            <span className="text-sm font-medium">{item.poli?.nama}</span>
                                                            {item.poli?.kode_loket && (
                                                                <span className="text-xs text-muted-foreground">
                                                                    Loket:{' '}
                                                                    <span className="rounded bg-blue-50 px-1 font-mono text-blue-700">
                                                                        {item.poli?.kode_loket}
                                                                    </span>
                                                                </span>
                                                            )}
                                                        </div>
                                                    </td>
                                                    <td className="p-2 text-sm">{item.penjamin?.nama}</td>
                                                    <td className="p-2 text-center text-sm">{item.dokter.namauser?.name || item.dokter.nama}</td>
                                                    <td className="p-2 text-center">
                                                        <div className="flex flex-col items-center justify-center gap-1">
                                                            {(() => {
                                                                const isBPJS = item.penjamin?.nama?.toLowerCase().includes('bpjs');
                                                                const hasIncompleteData = isBPJS && (!item.pasien.no_bpjs || !item.pasien.kodeprovide || item.pasien.verifikasi === 1);

                                                                // Jika data tidak lengkap, HANYA tampilkan button Lengkapi Data Pasien
                                                                if (hasIncompleteData) {
                                                        <DialogFinalisasiKunjungan
                                                            pendaftaranId={item.id}
                                                            nomorRegister={item.nomor_register}
                                                            sudahFinal={item.final_hasil === true}
                                                            dapatFinal={pageProps.auth?.permissions?.includes('pelayanan.kunjungan_final') ?? false}
                                                            dapatBatalFinal={pageProps.auth?.permissions?.includes('pelayanan.kunjungan_batal_final') ?? false}
                                                        />
                                                                    return (
                                                                        <Button
                                                                            variant="outline"
                                                                            size="sm"
                                                                            className="h-8 w-8 p-0"
                                                                            onClick={() => {
                                                                                handleOpenVerifikasi(item.pasien);
                                                                            }}
                                                                            title="Lengkapi Data Pasien"
                                                                        >
                                                                            <UserCheck className="h-4 w-4 text-blue-600 dark:text-white" />
                                                                        </Button>
                                                                    );
                                                                }

                                                                return null;
                                                            })()}



                                                            {/* Untuk status 1: tampilkan dropdown dengan banyak opsi - HANYA jika data lengkap */}
                                                            {(() => {
                                                                const isBPJS = item.penjamin?.nama?.toLowerCase().includes('bpjs');
                                                                const hasIncompleteData = isBPJS && (!item.pasien.no_bpjs || !item.pasien.kodeprovide || item.pasien.verifikasi === 1);

                                                                // Jangan tampilkan dropdown jika data belum lengkap
                                                                if (hasIncompleteData) return null;

                                                                // Cek apakah general consent sudah diisi (0, "0", null, atau undefined)
                                                                const genConstValue = item.pasien.gen_const;
                                                                const isGenConstNotFilled = genConstValue == 0 || genConstValue === 0 || genConstValue === null || genConstValue === undefined;

                                                                return String(item.status?.status_pendaftaran) === '1' && Number(item?.status?.status_dokter ?? 0) === 0 && (
                                                                    <div className="flex items-center gap-1">

                                                                        {/* Dropdown Menu */}
                                                                        <DropdownMenu>
                                                                            <DropdownMenuTrigger asChild>
                                                                                <Button variant="outline" size="sm" className="h-8 w-8 p-0">
                                                                                    <MoreVertical className="h-4 w-4" />
                                                                                </Button>
                                                                            </DropdownMenuTrigger>
                                                                            <DropdownMenuContent align="end" className="w-48">
                                                                                <DropdownMenuItem
                                                                                    onClick={() => {
                                                                                        setSelectedAction({
                                                                                            id: item.id,
                                                                                            nomor_register: item.nomor_register,
                                                                                            nama: item.pasien.nama,
                                                                                            type: 'dokter',
                                                                                        });
                                                                                        // Load dokter untuk poli yang sama
                                                                                        if (hariKunjungan && waktuKunjungan) {
                                                                                            fetchDokterByPoli(
                                                                                                item.poli?.id?.toString() ?? '',
                                                                                                hariKunjungan,
                                                                                                waktuKunjungan,
                                                                                            );
                                                                                        }
                                                                                        setShowUbahDokterModal(true);
                                                                                    }}
                                                                                >
                                                                                    <UserIcon className="h-4 w-4 text-purple-600" />
                                                                                    Ubah Dokter
                                                                                </DropdownMenuItem>
                                                                                <DropdownMenuItem
                                                                                    onClick={() => {
                                                                                        setSelectedAction({
                                                                                            id: item.id,
                                                                                            nomor_register: item.nomor_register,
                                                                                            nama: item.pasien.nama,
                                                                                            type: 'hadir',
                                                                                        });
                                                                                        setShowHadirModal(true);
                                                                                    }}
                                                                                >
                                                                                    <UserCheck className="h-4 w-4 text-green-600" />
                                                                                    Hadir
                                                                                </DropdownMenuItem>
                                                                                <DropdownMenuItem
                                                                                    onClick={() => handlePanggilUlang(item.nomor_register, item.antrian)}
                                                                                >
                                                                                    <Volume2 className="h-4 w-4 text-blue-600" />
                                                                                    Panggil Ulang
                                                                                </DropdownMenuItem>
                                                                                <DropdownMenuItem
                                                                                    onClick={() => handleCetak(item)}
                                                                                >
                                                                                    <Printer className="h-4 w-4 text-gray-600" />
                                                                                    Cetak Antrian
                                                                                </DropdownMenuItem>
                                                                                <DropdownMenuSeparator />
                                                                                <DropdownMenuItem
                                                                                    onClick={() => {
                                                                                        setSelectedAction({
                                                                                            id: item.id,
                                                                                            nomor_register: item.nomor_register,
                                                                                            nama: item.pasien.nama,
                                                                                            type: 'batal',
                                                                                        });
                                                                                        setShowBatalModal(true);
                                                                                    }}
                                                                                    variant="destructive"
                                                                                >
                                                                                    <X className="h-4 w-4 text-red-600" />
                                                                                    Batal
                                                                                </DropdownMenuItem>
                                                                            </DropdownMenuContent>
                                                                        </DropdownMenu>
                                                                    </div>
                                                                );
                                                            })()}

                                                            {/* Untuk status 2/3: tampilkan button X di atas - HANYA jika data lengkap */}
                                                            {(() => {
                                                                const isBPJS = item.penjamin?.nama?.toLowerCase().includes('bpjs');
                                                                const hasIncompleteData = isBPJS && (!item.pasien.no_bpjs || !item.pasien.kodeprovide || item.pasien.verifikasi === 1);

                                                                // Jangan tampilkan button status jika data belum lengkap
                                                                if (hasIncompleteData) return null;

                                                                return (String(item.status?.status_pendaftaran) === '2' || String(item.status?.status_pendaftaran) === '3') && Number(item?.status?.status_dokter ?? 0) === 0 && (
                                                                    <Button
                                                                        variant="outline"
                                                                        size="sm"
                                                                        className="h-8 w-8 p-0 border-red-500 hover:bg-red-50"
                                                                        onClick={() => {
                                                                            setSelectedAction({
                                                                                id: item.id,
                                                                                nomor_register: item.nomor_register,
                                                                                nama: item.pasien.nama,
                                                                                type: 'batal',
                                                                            });
                                                                            setShowBatalModal(true);
                                                                        }}
                                                                    >
                                                                        <X className="h-4 w-4 text-red-600" />
                                                                    </Button>
                                                                );
                                                            })()}

                                                            {/* Button Cetak Permintaan di bawah - hanya untuk status 2/3 yang ada data - HANYA jika data lengkap */}
                                                            {(() => {
                                                                const isBPJS = item.penjamin?.nama?.toLowerCase().includes('bpjs');
                                                                const hasIncompleteData = isBPJS && (!item.pasien.no_bpjs || !item.pasien.kodeprovide || item.pasien.verifikasi === 1);

                                                                // Jangan tampilkan button jika data belum lengkap
                                                                if (hasIncompleteData) return null;

                                                                return (String(item.status?.status_pendaftaran) === '2' || String(item.status?.status_pendaftaran) === '3') &&
                                                                    permintaanAvailability[item.nomor_register] && (
                                                                        <Button
                                                                            variant="outline"
                                                                            size="sm"
                                                                            className="h-8 px-3"
                                                                            onClick={() => handleCetakPermintaan(item)}
                                                                            disabled={loading}
                                                                        >
                                                                            <Printer className="mr-1 h-4 w-4 text-blue-600" />
                                                                            Cetak Surat
                                                                        </Button>
                                                                    );
                                                            })()}
                                                        </div>
                                                    </td>
                                                </tr>
                                            ))
                                        ) : (
                                            <tr>
                                                <td colSpan={10} className="p-8 text-center text-muted-foreground">
                                                    Belum ada data pendaftaran hari ini
                                                </td>
                                            </tr>
                                        )}
                                    </tbody>
                                </table>
                            </div>
                        )}

                        {/* Pagination */}
                        {filteredPendaftaranData.length > 0 && (
                            <div className="flex items-center justify-between border-t px-6 py-4">
                                <div className="flex items-center gap-4">
                                    <div className="flex items-center gap-2">
                                        <Label htmlFor="items-per-page" className="text-sm">
                                            Tampilkan:
                                        </Label>
                                        <Select value={itemsPerPage.toString()} onValueChange={(value) => handleItemsPerPageChange(Number(value))}>
                                            <SelectTrigger id="items-per-page" className="w-20">
                                                <SelectValue />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem value="5">5</SelectItem>
                                                <SelectItem value="10">10</SelectItem>
                                                <SelectItem value="20">20</SelectItem>
                                                <SelectItem value="50">50</SelectItem>
                                            </SelectContent>
                                        </Select>
                                    </div>
                                    <span className="text-sm text-gray-500">
                                        Halaman {currentPage} dari {getTotalPages()}
                                        {searchPendaftaran && (
                                            <span className="ml-2 text-blue-600">
                                                ({filteredPendaftaranData.length} dari {pendaftaranData.length} data)
                                            </span>
                                        )}
                                    </span>
                                </div>

                                {getTotalPages() > 1 && (
                                    <div className="flex items-center space-x-2">
                                        {/* Previous Button */}
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            onClick={() => handlePageChange(currentPage - 1)}
                                            disabled={currentPage === 1}
                                            className="flex items-center gap-1"
                                        >
                                            <ChevronLeft className="h-4 w-4" />
                                            Sebelumnya
                                        </Button>

                                        {/* Page Numbers */}
                                        <div className="flex items-center space-x-1">
                                            {/* First page */}
                                            {currentPage > 3 && (
                                                <>
                                                    <Button variant="outline" size="sm" onClick={() => handlePageChange(1)} className="h-8 w-8 p-0">
                                                        1
                                                    </Button>
                                                    {currentPage > 4 && <span className="px-2 text-gray-500">...</span>}
                                                </>
                                            )}

                                            {/* Pages around current page */}
                                            {Array.from({ length: Math.min(5, getTotalPages()) }, (_, i) => {
                                                let pageNumber: number;
                                                if (getTotalPages() <= 5) {
                                                    pageNumber = i + 1;
                                                } else if (currentPage <= 3) {
                                                    pageNumber = i + 1;
                                                } else if (currentPage >= getTotalPages() - 2) {
                                                    pageNumber = getTotalPages() - 4 + i;
                                                } else {
                                                    pageNumber = currentPage - 2 + i;
                                                }

                                                if (pageNumber < 1 || pageNumber > getTotalPages()) return null;

                                                return (
                                                    <Button
                                                        key={pageNumber}
                                                        variant={pageNumber === currentPage ? 'default' : 'outline'}
                                                        size="sm"
                                                        onClick={() => handlePageChange(pageNumber)}
                                                        className="h-8 w-8 p-0"
                                                    >
                                                        {pageNumber}
                                                    </Button>
                                                );
                                            })}

                                            {/* Last page */}
                                            {currentPage < getTotalPages() - 2 && (
                                                <>
                                                    {currentPage < getTotalPages() - 3 && <span className="px-2 text-gray-500">...</span>}
                                                    <Button
                                                        variant="outline"
                                                        size="sm"
                                                        onClick={() => handlePageChange(getTotalPages())}
                                                        className="h-8 w-8 p-0"
                                                    >
                                                        {getTotalPages()}
                                                    </Button>
                                                </>
                                            )}
                                        </div>

                                        {/* Next Button */}
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            onClick={() => handlePageChange(currentPage + 1)}
                                            disabled={currentPage === getTotalPages()}
                                            className="flex items-center gap-1"
                                        >
                                            Selanjutnya
                                            <ChevronRight className="h-4 w-4" />
                                        </Button>
                                    </div>
                                )}
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>

            {/* Add Patient Modal */}
            <AnimatePresence>
                {showAddModal && (
                    <Dialog open={showAddModal} onOpenChange={setShowAddModal}>
                        <DialogContent className="!max-w-4xl p-0 overflow-hidden">
                            <motion.div
                                className="p-6"
                            >
                                <DialogHeader>
                                    <DialogTitle className="flex items-center gap-2 mb-5">
                                        <Plus className="h-5 w-5" />
                                        Tambah Pendaftaran Pasien
                                    </DialogTitle>
                                </DialogHeader>

                                <form onSubmit={handleAddPendaftaran} className="space-y-8">
                                    <div className="grid grid-cols-1 gap-6 xl:grid-cols-3">
                                        {/* Form Pendaftaran */}
                                        <div className="xl:col-span-2">
                                            <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
                                                {/* Pasien */}
                                                <div className="md:col-span-2">
                                                    <div className="mb-2 flex items-center justify-between">
                                                        <Label htmlFor="pasien">Pasien</Label>
                                                        <span className="text-xs text-muted-foreground">
                                                            {pasienDataLoaded ? (
                                                                <>
                                                                    Menampilkan {pasienList.length} dari {pasienPagination.total} pasien
                                                                    {searchingPasien && <span className="ml-1 text-blue-600">(mencari...)</span>}
                                                                </>
                                                            ) : (
                                                                'Memuat...'
                                                            )}
                                                        </span>
                                                    </div>
                                                    <Select value={selectedPasien} onValueChange={setSelectedPasien} disabled={loading}>
                                                        <SelectTrigger>
                                                            <SelectValue
                                                                placeholder={
                                                                    loading
                                                                        ? 'Memuat data pasien...'
                                                                        : pasienList.length === 0
                                                                            ? 'Tidak ada data pasien'
                                                                            : 'Pilih Pasien'
                                                                }
                                                            />
                                                        </SelectTrigger>
                                                        <SelectContent>
                                                            <div className="p-2">
                                                                <div className="relative">
                                                                    <Search className="absolute top-1/2 left-2 h-4 w-4 -translate-y-1/2 transform text-muted-foreground" />
                                                                    <Input
                                                                        placeholder="Cari pasien berdasarkan nama, RM, NIK, atau BPJS..."
                                                                        value={searchPasien}
                                                                        onChange={(e) => setSearchPasien(e.target.value)}
                                                                        className="mb-2 pl-8"
                                                                        autoComplete="off"
                                                                        onKeyDown={(e) => {
                                                                            // Keep typing inside the search without triggering Select typeahead or form submit
                                                                            e.stopPropagation();
                                                                            if (e.key === 'Enter') {
                                                                                e.preventDefault();
                                                                            }
                                                                        }}
                                                                        onKeyUp={(e) => e.stopPropagation()}
                                                                        onKeyPress={(e) => e.stopPropagation()}
                                                                    />
                                                                </div>
                                                                {searchPasien && (
                                                                    <div className="mb-2 flex items-center justify-between">
                                                                        <p className="text-xs text-muted-foreground">
                                                                            Ditemukan {filteredPasienList.length} pasien
                                                                        </p>
                                                                        <Button
                                                                            type="button"
                                                                            variant="ghost"
                                                                            size="sm"
                                                                            onClick={() => setSearchPasien('')}
                                                                            className="h-6 px-2 text-xs"
                                                                        >
                                                                            Reset
                                                                        </Button>
                                                                    </div>
                                                                )}
                                                            </div>
                                                            <div className="max-h-[400px] overflow-y-auto">
                                                                {filteredPasienList.length > 0 ? (
                                                                    <>
                                                                        {filteredPasienList.map((pasien) => (
                                                                            <SelectItem key={pasien.id} value={pasien.id.toString()}>
                                                                                <div className="flex flex-col">
                                                                                    <div className="font-medium">{pasien.nama}</div>
                                                                                </div>
                                                                            </SelectItem>
                                                                        ))}
                                                                        {pasienPagination.current_page < pasienPagination.last_page && (
                                                                            <div className="sticky bottom-0 border-t bg-background p-2">
                                                                                <Button
                                                                                    type="button"
                                                                                    variant="outline"
                                                                                    size="sm"
                                                                                    onClick={loadMorePasien}
                                                                                    disabled={loadingMorePasien}
                                                                                    className="w-full"
                                                                                >
                                                                                    {loadingMorePasien ? (
                                                                                        <>
                                                                                            <RefreshCw className="mr-2 h-4 w-4 animate-spin" />
                                                                                            Memuat...
                                                                                        </>
                                                                                    ) : (
                                                                                        <>
                                                                                            Muat Lebih Banyak ({pasienPagination.current_page} / {pasienPagination.last_page})
                                                                                        </>
                                                                                    )}
                                                                                </Button>
                                                                            </div>
                                                                        )}
                                                                    </>
                                                                ) : (
                                                                    <div className="p-2 text-center text-muted-foreground">
                                                                        {searchingPasien
                                                                            ? 'Mencari pasien...'
                                                                            : searchPasien
                                                                                ? 'Tidak ada pasien ditemukan'
                                                                                : !pasienDataLoaded
                                                                                    ? 'Memuat data pasien...'
                                                                                    : 'Tidak ada data pasien'}
                                                                    </div>
                                                                )}
                                                            </div>
                                                        </SelectContent>
                                                    </Select>
                                                    {pasienList.length === 0 && !loading && (
                                                        <div className="mt-2 rounded-lg border border-amber-200 bg-amber-50 p-3">
                                                            <p className="text-sm text-amber-800">
                                                                <strong>Perhatian:</strong> Tidak ada data pasien tersedia. Silakan tambahkan data pasien terlebih
                                                                dahulu.
                                                            </p>
                                                        </div>
                                                    )}
                                                    {searchPasien && filteredPasienList.length === 0 && pasienList.length > 0 && !searchingPasien && (
                                                        <p className="mt-1 text-xs text-amber-600">Tidak ada pasien yang cocok dengan pencarian</p>
                                                    )}
                                                </div>

                                                {/* Jenis Kunjungan */}
                                                <div>
                                                    <Label htmlFor="jenis_kunjungan">Jenis Kunjungan</Label>
                                                    <Select value={selectedJenisKunjungan} onValueChange={setSelectedJenisKunjungan}>
                                                        <SelectTrigger>
                                                            <SelectValue placeholder="Pilih Jenis Kunjungan" />
                                                        </SelectTrigger>
                                                        <SelectContent>
                                                            {jenisKunjunganOptions.map((jenis) => (
                                                                <SelectItem key={jenis.id} value={jenis.id}>
                                                                    {jenis.nama}
                                                                </SelectItem>
                                                            ))}
                                                        </SelectContent>
                                                    </Select>
                                                </div>

                                                {/* Perawatan */}
                                                <div>
                                                    <Label htmlFor="perawatan">Perawatan</Label>
                                                    <Select
                                                        value={selectedPerawatan}
                                                        onValueChange={setSelectedPerawatan}
                                                        disabled={selectedJenisKunjungan === 'sehat'}
                                                    >
                                                        <SelectTrigger>
                                                            <SelectValue placeholder="Pilih Perawatan" />
                                                        </SelectTrigger>
                                                        <SelectContent>
                                                            {perawatanOptions.map((perawatan) => (
                                                                <SelectItem key={perawatan.id} value={perawatan.id}>
                                                                    {perawatan.nama}
                                                                </SelectItem>
                                                            ))}
                                                        </SelectContent>
                                                    </Select>
                                                </div>

                                                {/* Tanggal Kunjungan */}
                                                <div>
                                                    <Label htmlFor="tanggal">Tanggal Kunjungan</Label>
                                                    <Input
                                                        type="date"
                                                        value={tanggalKujungan}
                                                        onChange={(e) => setTanggalKunjungan(e.target.value)}
                                                        min={new Date().toISOString().split('T')[0]}
                                                        className="dark:[&::-webkit-calendar-picker-indicator]:invert"
                                                    />
                                                    <p className="mt-1 text-xs text-muted-foreground">
                                                        Hari: {hariKunjungan ? convertDayToIndonesian(hariKunjungan) : '-'}
                                                    </p>
                                                </div>

                                                {/* Waktu Kunjungan */}
                                                <div>
                                                    <Label htmlFor="waktu">Waktu Kunjungan</Label>
                                                    <Input type="time" value={waktuKunjungan} onChange={(e) => setWaktuKunjungan(e.target.value)}
                                                        className="dark:[&::-webkit-calendar-picker-indicator]:invert" />
                                                </div>

                                                {/* Poli */}
                                                <div>
                                                    <div className="mb-2 flex items-center justify-between">
                                                        <Label htmlFor="poli">Poli (dengan Loket)</Label>
                                                        <span className="text-xs text-muted-foreground">Total: {poliList.length} poli</span>
                                                    </div>
                                                    <Select value={selectedPoli} onValueChange={setSelectedPoli}>
                                                        <SelectTrigger>
                                                            <SelectValue
                                                                placeholder={
                                                                    loading
                                                                        ? 'Memuat data poli...'
                                                                        : poliList.length === 0
                                                                            ? 'Tidak ada poli tersedia'
                                                                            : 'Pilih Poli & Loket'
                                                                }
                                                            />
                                                        </SelectTrigger>
                                                        <SelectContent>
                                                            {poliList.map((poli) => (
                                                                <SelectItem key={poli.id} value={poli.id.toString()}>
                                                                    <div className="flex flex-col">
                                                                        <div className="font-medium">{poli.nama}</div>
                                                                    </div>
                                                                </SelectItem>
                                                            ))}
                                                        </SelectContent>
                                                    </Select>
                                                    {poliList.length === 0 && !loading && (
                                                        <p className="mt-1 text-xs text-amber-600">
                                                            Tidak ada poli yang tersedia. Silakan konfigurasi loket terlebih dahulu.
                                                        </p>
                                                    )}
                                                </div>

                                                {/* Dokter */}
                                                <div>
                                                    <div className="mb-2 flex items-center justify-between">
                                                        <Label htmlFor="dokter">Dokter</Label>
                                                        <span className="text-xs text-muted-foreground">
                                                            Total: {dokterList.length} dokter
                                                            {selectedPoli && hariKunjungan && waktuKunjungan && !loading && (
                                                                <span className="ml-1 text-blue-600">(untuk jadwal ini)</span>
                                                            )}
                                                        </span>
                                                    </div>
                                                    <Select
                                                        value={selectedDokter}
                                                        onValueChange={setSelectedDokter}
                                                        disabled={!selectedPoli || !hariKunjungan || !waktuKunjungan}
                                                    >
                                                        <SelectTrigger>
                                                            <SelectValue
                                                                placeholder={
                                                                    !selectedPoli
                                                                        ? 'Pilih poli dulu'
                                                                        : !hariKunjungan || !waktuKunjungan
                                                                            ? 'Tentukan jadwal dulu'
                                                                            : dokterList.length === 0
                                                                                ? 'Tidak ada dokter lain yang tersedia'
                                                                                : 'Pilih Dokter'
                                                                }
                                                            />
                                                        </SelectTrigger>
                                                        <SelectContent>
                                                            {dokterList.map((dokter) => (
                                                                <SelectItem key={dokter.id} value={dokter.id.toString()}>
                                                                    {dokter.nama}
                                                                </SelectItem>
                                                            ))}
                                                        </SelectContent>
                                                    </Select>
                                                    {dokterList.length === 0 && selectedPoli && hariKunjungan && waktuKunjungan && !loading && (
                                                        <p className="mt-1 text-xs text-amber-600">Tidak ada dokter lain yang tersedia pada jadwal ini</p>
                                                    )}
                                                </div>

                                                {/* Penjamin */}
                                                <div className="md:col-span-2">
                                                    <div className="mb-2 flex items-center justify-between">
                                                        <Label htmlFor="penjamin">Penjamin</Label>
                                                    </div>
                                                    <Select value={selectedPenjamin} onValueChange={setSelectedPenjamin}>
                                                        <SelectTrigger>
                                                            <SelectValue
                                                                placeholder={
                                                                    loading
                                                                        ? 'Memuat data penjamin...'
                                                                        : penjaminList.length === 0
                                                                            ? 'Tidak ada data penjamin'
                                                                            : 'Pilih Penjamin'
                                                                }
                                                            />
                                                        </SelectTrigger>
                                                        <SelectContent>
                                                            {penjaminList.map((penjamin) => (
                                                                <SelectItem key={penjamin.id} value={penjamin.id.toString()}>
                                                                    {penjamin.nama}
                                                                </SelectItem>
                                                            ))}
                                                        </SelectContent>
                                                    </Select>
                                                    {penjaminList.length === 0 && !loading && (
                                                        <p className="mt-1 text-xs text-amber-600">
                                                            Tidak ada data penjamin tersedia. Silakan tambahkan data penjamin terlebih dahulu.
                                                        </p>
                                                    )}

                                                    {/* Peringatan untuk BPJS */}
                                                    {selectedPenjamin && selectedPasien && (() => {
                                                        const selectedPenjaminData = penjaminList.find((p) => p.id.toString() === selectedPenjamin);
                                                        const selectedPasienData = pasienList.find((p) => p.id.toString() === selectedPasien);

                                                        if (selectedPenjaminData && selectedPenjaminData.nama.toLowerCase().includes('bpjs') && selectedPasienData) {
                                                            if (!selectedPasienData.no_bpjs || selectedPasienData.no_bpjs.trim() === '') {
                                                                return (
                                                                    <div className="mt-2 rounded-md border border-red-200 bg-red-50 p-2">
                                                                        <div className="flex items-center gap-2">
                                                                            <AlertCircle className="h-4 w-4 text-red-600" />
                                                                            <p className="text-xs text-red-700 font-medium">
                                                                                Pasien belum memiliki nomor BPJS. Mohon lengkapi data pasien terlebih dahulu.
                                                                            </p>
                                                                        </div>
                                                                    </div>
                                                                );
                                                            } else if (!selectedPasienData.kodeprovide || selectedPasienData.kodeprovide.trim() === '') {
                                                                return (
                                                                    <div className="mt-2 rounded-md border border-amber-200 bg-amber-50 p-2">
                                                                        <div className="flex items-center gap-2">
                                                                            <AlertCircle className="h-4 w-4 text-amber-600" />
                                                                            <p className="text-xs text-amber-700 font-medium">
                                                                                Pasien belum memiliki kode provider BPJS. Mohon sinkronkan data dengan sistem BPJS terlebih dahulu.
                                                                            </p>
                                                                        </div>
                                                                    </div>
                                                                );
                                                            }
                                                        }
                                                        return null;
                                                    })()}
                                                </div>

                                                {/* Checkbox Kasus KLL - hanya muncul untuk Sakit + Rawat Inap */}
                                                {selectedJenisKunjungan === 'sakit' && selectedPerawatan === 'rawat_inap' && (
                                                    <div className="md:col-span-2 space-y-4 rounded-lg border border-amber-200 bg-amber-50 dark:bg-card p-4">
                                                        <div className="flex items-center space-x-2">
                                                            <Checkbox
                                                                id="kasus_kll"
                                                                checked={isKasusKLL}
                                                                onCheckedChange={(checked) => setIsKasusKLL(checked as boolean)}
                                                            />
                                                            <Label
                                                                htmlFor="kasus_kll"
                                                                className="text-sm font-medium leading-none peer-disabled:cursor-not-allowed peer-disabled:opacity-70"
                                                            >
                                                                Kasus KLL (Kecelakaan Lalu Lintas)
                                                            </Label>
                                                        </div>

                                                        {/* Field KLL - muncul ketika checkbox dicentang */}
                                                        {isKasusKLL && (
                                                            <div className="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2 border-t border-amber-300">
                                                                {/* Penyebab KLL */}
                                                                <div>
                                                                    <Label htmlFor="kll_penyebab">Penyebab</Label>
                                                                    <Select value={kllPenyebab} onValueChange={setKllPenyebab}>
                                                                        <SelectTrigger>
                                                                            <SelectValue placeholder="Pilih Penyebab" />
                                                                        </SelectTrigger>
                                                                        <SelectContent>
                                                                            {kllPenyebabOptions.map((option) => (
                                                                                <SelectItem key={option.id} value={option.id}>
                                                                                    {option.nama}
                                                                                </SelectItem>
                                                                            ))}
                                                                        </SelectContent>
                                                                    </Select>
                                                                </div>

                                                                {/* Lokasi KLL */}
                                                                <div>
                                                                    <Label htmlFor="kll_lokasi">Lokasi Kejadian</Label>
                                                                    <Select value={kllLokasi} onValueChange={setKllLokasi}>
                                                                        <SelectTrigger>
                                                                            <SelectValue placeholder="Pilih Lokasi" />
                                                                        </SelectTrigger>
                                                                        <SelectContent>
                                                                            {kllLokasiOptions.map((option) => (
                                                                                <SelectItem key={option.id} value={option.id}>
                                                                                    {option.nama}
                                                                                </SelectItem>
                                                                            ))}
                                                                        </SelectContent>
                                                                    </Select>
                                                                </div>

                                                                {/* Keterangan/Tingkat Keparahan */}
                                                                <div>
                                                                    <Label htmlFor="kll_keterangan">Tingkat Keparahan</Label>
                                                                    <Select value={kllKeterangan} onValueChange={setKllKeterangan}>
                                                                        <SelectTrigger>
                                                                            <SelectValue placeholder="Pilih Tingkat Keparahan" />
                                                                        </SelectTrigger>
                                                                        <SelectContent>
                                                                            {kllKeteranganOptions.map((option) => (
                                                                                <SelectItem key={option.id} value={option.id}>
                                                                                    {option.nama}
                                                                                </SelectItem>
                                                                            ))}
                                                                        </SelectContent>
                                                                    </Select>
                                                                </div>

                                                                {/* Tanggal Kejadian */}
                                                                <div>
                                                                    <Label htmlFor="kll_tanggal">Tanggal Kejadian</Label>
                                                                    <Input
                                                                        type="date"
                                                                        value={kllTanggal}
                                                                        onChange={(e) => setKllTanggal(e.target.value)}
                                                                        max={new Date().toISOString().split('T')[0]}
                                                                        className="dark:[&::-webkit-calendar-picker-indicator]:invert"
                                                                    />
                                                                </div>
                                                            </div>
                                                        )}
                                                    </div>
                                                )}
                                            </div>
                                        </div>

                                        {/* Informasi Pasien Terpilih & Ringkasan Pendaftaran */}
                                        <div className="xl:col-span-1">
                                            <div className="space-y-4">
                                                {/* Tampilkan informasi pasien yang dipilih */}
                                                {selectedPasien && (
                                                    <div className="rounded-lg border border-blue-200 bg-blue-50 dark:border-border dark:bg-card p-3 transition-all duration-200 hover:shadow-md">
                                                        <div className="mb-2 flex items-center justify-between">
                                                            <div className="flex items-center gap-2">
                                                                <UserCheck className="h-4 w-4 text-blue-600 dark:text-primary" />
                                                                <p className="text-sm font-medium text-blue-900 dark:text-card-foreground">Pasien Terpilih:</p>
                                                            </div>
                                                            <Badge className="bg-blue-100 dark:bg-primary/20 text-xs text-blue-800 dark:text-primary">Terpilih</Badge>
                                                        </div>
                                                        {(() => {
                                                            const pasien = pasienList.find((p) => p.id.toString() === selectedPasien);
                                                            return pasien ? (
                                                                <div className="space-y-1 text-sm text-blue-800 dark:text-card-foreground">
                                                                    <p>
                                                                        <strong>Nama:</strong> {pasien.nama}
                                                                    </p>
                                                                    <p>
                                                                        <strong>No. RM:</strong> {pasien.no_rm}
                                                                    </p>
                                                                    <p>
                                                                        <strong>NIK:</strong> {pasien.nik}
                                                                    </p>
                                                                    {pasien.no_bpjs && (
                                                                        <p>
                                                                            <strong>No. BPJS:</strong> {pasien.no_bpjs}
                                                                        </p>
                                                                    )}
                                                                    {pasien.kodeprovide && pasien.kodeprovide !== '-' && (
                                                                        <p>
                                                                            <strong>Kode Provider:</strong> {pasien.kodeprovide}
                                                                        </p>
                                                                    )}
                                                                    {pasien.provide && (
                                                                        <p>
                                                                            <strong>Nama Provider:</strong> {pasien.provide}
                                                                        </p>
                                                                    )}
                                                                    {pasien.pst_prol && (
                                                                        <p>
                                                                            <strong>Pst Prol:</strong> {pasien.pst_prol}
                                                                        </p>
                                                                    )}
                                                                    {pasien.pst_prb && (
                                                                        <p>
                                                                            <strong>Pst Prb:</strong> {pasien.pst_prb}
                                                                        </p>
                                                                    )}

                                                                    {/* Status Sinkronisasi Data */}
                                                                    <div className="mt-2 pt-2 border-t border-blue-200 dark:border-border">
                                                                        <div className="flex items-center gap-2">
                                                                            {pasien.no_bpjs && pasien.kodeprovide && pasien.kodeprovide !== '-' ? (
                                                                                <>
                                                                                    <CheckCircle className="h-4 w-4 text-green-600 dark:text-primary" />
                                                                                    <span className="text-xs text-green-700 dark:text-primary font-medium">Data BPJS Sudah Lengkap</span>
                                                                                </>
                                                                            ) : pasien.no_bpjs && (!pasien.kodeprovide || pasien.kodeprovide === '-') ? (
                                                                                <>
                                                                                    <AlertCircle className="h-4 w-4 text-amber-600 dark:text-destructive" />
                                                                                    <span className="text-xs text-amber-700 dark:text-destructive font-medium">Data BPJS Belum Lengkap</span>
                                                                                </>
                                                                            ) : (
                                                                                <>
                                                                                    <AlertCircle className="h-4 w-4 text-gray-500 dark:text-muted-foreground" />
                                                                                    <span className="text-xs text-gray-600 dark:text-muted-foreground font-medium">Data BPJS Belum Lengkap</span>
                                                                                </>
                                                                            )}
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            ) : null;
                                                        })()}
                                                    </div>
                                                )}

                                                {/* Ringkasan Pendaftaran */}
                                                {selectedPasien ? (
                                                    selectedJenisKunjungan && selectedPerawatan && selectedPoli && selectedDokter && selectedPenjamin ? (
                                                        <div className="rounded-lg border border-green-200 dark:border-border bg-green-50 dark:bg-card p-3 transition-all duration-200 hover:shadow-md">
                                                            <div className="mb-2 flex items-center justify-between">
                                                                <div className="flex items-center gap-2">
                                                                    <CheckCircle className="h-4 w-4 text-green-600 dark:text-primary" />
                                                                    <p className="text-sm font-medium text-green-900 dark:text-card-foreground">Ringkasan Pendaftaran:</p>
                                                                </div>
                                                                <Badge className="bg-green-100 dark:bg-primary/20 text-xs text-green-800 dark:text-primary">Lengkap</Badge>
                                                            </div>
                                                            <div className="space-y-2 text-sm text-green-800 dark:text-card-foreground">
                                                                {/* Jenis Kunjungan & Perawatan */}
                                                                <div className="flex gap-2">
                                                                    <div className="flex-1">
                                                                        <p className="text-xs text-muted-foreground mb-1">Jenis Kunjungan</p>
                                                                        <Badge className="bg-blue-100 dark:bg-primary/20 text-blue-800 dark:text-primary">
                                                                            {jenisKunjunganOptions.find((j) => j.id === selectedJenisKunjungan)?.nama}
                                                                        </Badge>
                                                                    </div>
                                                                    <div className="flex-1">
                                                                        <p className="text-xs text-muted-foreground mb-1">Perawatan</p>
                                                                        <Badge className="bg-purple-100 dark:bg-purple-500/20 text-purple-800 dark:text-purple-300">
                                                                            {perawatanOptions.find((p) => p.id === selectedPerawatan)?.nama}
                                                                        </Badge>
                                                                    </div>
                                                                </div>

                                                                {/* Info KLL jika ada */}
                                                                {isKasusKLL && (
                                                                    <div className="rounded-md border border-amber-200 bg-amber-50 dark:bg-amber-900/20 p-2">
                                                                        <p className="text-xs font-semibold text-amber-900 dark:text-amber-300 mb-1">⚠️ Kasus KLL</p>
                                                                        <div className="text-xs space-y-0.5 text-amber-800 dark:text-amber-200">
                                                                            <p><strong>Penyebab:</strong> {kllPenyebabOptions.find((o) => o.id === kllPenyebab)?.nama}</p>
                                                                            <p><strong>Lokasi:</strong> {kllLokasiOptions.find((o) => o.id === kllLokasi)?.nama}</p>
                                                                            <p><strong>Keparahan:</strong> {kllKeteranganOptions.find((o) => o.id === kllKeterangan)?.nama}</p>
                                                                            <p><strong>Tanggal Kejadian:</strong> {kllTanggal}</p>
                                                                        </div>
                                                                    </div>
                                                                )}

                                                                <div className="border-t border-green-200 dark:border-border pt-2 space-y-1">
                                                                    <p>
                                                                        <strong>Poli:</strong> {poliList.find((p) => p.id.toString() === selectedPoli)?.nama}
                                                                        {poliList.find((p) => p.id.toString() === selectedPoli)?.kode_loket && (
                                                                            <span className="ml-2 rounded bg-blue-100 dark:bg-primary/20 px-2 py-1 font-mono text-xs text-blue-800 dark:text-primary">
                                                                                Loket {poliList.find((p) => p.id.toString() === selectedPoli)?.kode_loket}
                                                                            </span>
                                                                        )}
                                                                    </p>
                                                                    <p>
                                                                        <strong>Dokter:</strong> {dokterList.find((d) => d.id.toString() === selectedDokter)?.nama}
                                                                    </p>
                                                                    <p>
                                                                        <strong>Penjamin:</strong>{' '}
                                                                        {penjaminList.find((p) => p.id.toString() === selectedPenjamin)?.nama}
                                                                    </p>
                                                                    <p>
                                                                        <strong>Tanggal:</strong> {tanggalKujungan} ({convertDayToIndonesian(hariKunjungan)})
                                                                    </p>
                                                                    <p>
                                                                        <strong>Waktu:</strong> {waktuKunjungan}
                                                                    </p>
                                                                    <p>
                                                                        <strong>Kode Antrian:</strong>{' '}
                                                                        <span className="rounded bg-blue-100 dark:bg-primary/20 px-2 py-1 font-mono text-sm text-blue-800 dark:text-primary">
                                                                            {poliList.find((p) => p.id.toString() === selectedPoli)?.kode_loket}-XX
                                                                        </span>
                                                                        <span className="ml-2 text-xs text-muted-foreground">(akan di-generate otomatis)</span>
                                                                    </p>
                                                                </div>
                                                            </div>
                                                            <div className="mt-2 h-2 w-full rounded-full bg-gray-200 dark:bg-muted">
                                                                <div
                                                                    className="h-2 rounded-full bg-green-600 dark:bg-primary transition-all duration-300"
                                                                    style={{ width: '100%' }}
                                                                ></div>
                                                            </div>
                                                        </div>
                                                    ) : (
                                                        <div className="rounded-lg border border-yellow-200 dark:border-border bg-yellow-50 dark:bg-card p-3 transition-all duration-200 hover:shadow-sm">
                                                            <div className="mb-2 flex items-center justify-between">
                                                                <div className="flex items-center gap-2">
                                                                    <Clock className="h-4 w-4 text-yellow-600 dark:text-muted-foreground" />
                                                                    <p className="text-sm font-medium text-yellow-900 dark:text-card-foreground">Ringkasan Pendaftaran:</p>
                                                                </div>
                                                                <Badge className="bg-yellow-100 dark:bg-accent text-xs text-yellow-800 dark:text-accent-foreground">Progress</Badge>
                                                            </div>
                                                            <div className="space-y-2 text-sm">
                                                                {/* Checklist field yang sudah/belum terisi */}
                                                                <div className="space-y-1">
                                                                    <div className="flex items-center gap-2">
                                                                        {selectedJenisKunjungan ? (
                                                                            <CheckCircle className="h-4 w-4 text-green-600" />
                                                                        ) : (
                                                                            <div className="h-4 w-4 rounded-full border-2 border-gray-300" />
                                                                        )}
                                                                        <span className={selectedJenisKunjungan ? "text-green-700 dark:text-green-400" : "text-gray-500"}>
                                                                            Jenis Kunjungan {selectedJenisKunjungan && `(${jenisKunjunganOptions.find((j) => j.id === selectedJenisKunjungan)?.nama})`}
                                                                        </span>
                                                                    </div>
                                                                    <div className="flex items-center gap-2">
                                                                        {selectedPerawatan ? (
                                                                            <CheckCircle className="h-4 w-4 text-green-600" />
                                                                        ) : (
                                                                            <div className="h-4 w-4 rounded-full border-2 border-gray-300" />
                                                                        )}
                                                                        <span className={selectedPerawatan ? "text-green-700 dark:text-green-400" : "text-gray-500"}>
                                                                            Perawatan {selectedPerawatan && `(${perawatanOptions.find((p) => p.id === selectedPerawatan)?.nama})`}
                                                                        </span>
                                                                    </div>
                                                                    <div className="flex items-center gap-2">
                                                                        {selectedPoli ? (
                                                                            <CheckCircle className="h-4 w-4 text-green-600" />
                                                                        ) : (
                                                                            <div className="h-4 w-4 rounded-full border-2 border-gray-300" />
                                                                        )}
                                                                        <span className={selectedPoli ? "text-green-700 dark:text-green-400" : "text-gray-500"}>
                                                                            Poli {selectedPoli && `(${poliList.find((p) => p.id.toString() === selectedPoli)?.nama})`}
                                                                        </span>
                                                                    </div>
                                                                    <div className="flex items-center gap-2">
                                                                        {selectedDokter ? (
                                                                            <CheckCircle className="h-4 w-4 text-green-600" />
                                                                        ) : (
                                                                            <div className="h-4 w-4 rounded-full border-2 border-gray-300" />
                                                                        )}
                                                                        <span className={selectedDokter ? "text-green-700 dark:text-green-400" : "text-gray-500"}>
                                                                            Dokter {selectedDokter && `(${dokterList.find((d) => d.id.toString() === selectedDokter)?.nama})`}
                                                                        </span>
                                                                    </div>
                                                                    <div className="flex items-center gap-2">
                                                                        {selectedPenjamin ? (
                                                                            <CheckCircle className="h-4 w-4 text-green-600" />
                                                                        ) : (
                                                                            <div className="h-4 w-4 rounded-full border-2 border-gray-300" />
                                                                        )}
                                                                        <span className={selectedPenjamin ? "text-green-700 dark:text-green-400" : "text-gray-500"}>
                                                                            Penjamin {selectedPenjamin && `(${penjaminList.find((p) => p.id.toString() === selectedPenjamin)?.nama})`}
                                                                        </span>
                                                                    </div>
                                                                </div>

                                                                {/* Progress bar */}
                                                                <div className="mt-2 h-2 w-full rounded-full bg-gray-200 dark:bg-muted">
                                                                    <div
                                                                        className="h-2 rounded-full bg-yellow-600 dark:bg-primary/70 transition-all duration-300"
                                                                        style={{
                                                                            width: `${((selectedJenisKunjungan ? 1 : 0) +
                                                                                (selectedPerawatan ? 1 : 0) +
                                                                                (selectedPoli ? 1 : 0) +
                                                                                (selectedDokter ? 1 : 0) +
                                                                                (selectedPenjamin ? 1 : 0)) / 5 * 100
                                                                                }%`
                                                                        }}
                                                                    ></div>
                                                                </div>
                                                                <p className="text-xs text-center text-muted-foreground">
                                                                    {((selectedJenisKunjungan ? 1 : 0) +
                                                                        (selectedPerawatan ? 1 : 0) +
                                                                        (selectedPoli ? 1 : 0) +
                                                                        (selectedDokter ? 1 : 0) +
                                                                        (selectedPenjamin ? 1 : 0))} dari 5 field terisi
                                                                </p>
                                                            </div>
                                                        </div>
                                                    )
                                                ) : (
                                                    <div className="rounded-lg border border-gray-200 dark:border-border bg-gray-50 dark:bg-card p-3 transition-all duration-200 hover:shadow-sm">
                                                        <div className="mb-2 flex items-center justify-between">
                                                            <div className="flex items-center gap-2">
                                                                <AlertCircle className="h-4 w-4 text-gray-600 dark:text-muted-foreground" />
                                                                <p className="text-sm font-medium text-gray-900 dark:text-card-foreground">Ringkasan Pendaftaran:</p>
                                                            </div>
                                                            <Badge className="bg-gray-100 dark:bg-muted text-xs text-gray-800 dark:text-muted-foreground">Belum Dimulai</Badge>
                                                        </div>
                                                        <div className="space-y-1 text-sm text-gray-600 dark:text-muted-foreground">
                                                            <p>Pilih pasien terlebih dahulu untuk memulai pendaftaran</p>
                                                            <div className="mt-2 h-2 w-full rounded-full bg-gray-200 dark:bg-muted">
                                                                <div
                                                                    className="h-2 rounded-full bg-gray-400 dark:bg-muted-foreground transition-all duration-300"
                                                                    style={{ width: '0%' }}
                                                                ></div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                )}
                                            </div>
                                        </div>
                                    </div>

                                    <DialogFooter>
                                        <Button type="button" variant="outline" onClick={() => setShowAddModal(false)}>
                                            Batal
                                        </Button>
                                        <SafeButton
                                            onClick={handleAddPendaftaran}
                                            isLoading={loading}
                                            variant="default"
                                            disabled={loading}
                                        >
                                            Simpan Pendaftaran
                                        </SafeButton>
                                    </DialogFooter>
                                </form>
                            </motion.div>
                        </DialogContent>
                    </Dialog>
                )}
            </AnimatePresence>

            {/* Recap Modal */}
            <Dialog open={showRekapModal} onOpenChange={setShowRekapModal} modal={true}>
                <DialogContent className="!max-w-6xl" style={{ zIndex: 9999 }}>
                    <DialogHeader>
                        <DialogTitle className="flex items-center gap-2">
                            <Stethoscope className="h-5 w-5 text-blue-600" />
                            Status Dokter Hari Ini
                        </DialogTitle>
                        <Button
                            variant="outline"
                            size="sm"
                            onClick={() => fetchPendaftaranData(filterTanggal)}
                            disabled={loading}
                            className="h-8 absolute right-12 top-4"
                        >
                            <RefreshCw className={`h-3 w-3 mr-1 ${loading ? 'animate-spin' : ''}`} />
                            Refresh
                        </Button>
                    </DialogHeader>

                    <div className="overflow-x-auto">
                        <table className="w-full">
                            <thead>
                                <tr className="border-b">
                                    <th className="text-left p-3 font-medium text-sm">Dokter</th>
                                    <th className="text-left p-3 font-medium text-sm">Poli</th>
                                    <th className="text-center p-3 font-medium text-sm">
                                        <div className="flex flex-col items-center gap-1">
                                            <span>Pendaftaran</span>
                                        </div>
                                    </th>
                                    <th className="text-center p-3 font-medium text-sm">
                                        <div className="flex flex-col items-center gap-1">
                                            <span>Menunggu Dokter</span>
                                        </div>
                                    </th>
                                    <th className="text-center p-3 font-medium text-sm">
                                        <div className="flex flex-col items-center gap-1">
                                            <span>Sedang Diperiksa</span>
                                        </div>
                                    </th>
                                    <th className="text-center p-3 font-medium text-sm">
                                        <div className="flex flex-col items-center gap-1">
                                            <span>Total Dilayani</span>
                                        </div>
                                    </th>
                                    <th className="text-center p-3 font-medium text-sm">Status Dokter</th>
                                    <th className="text-center p-3 font-medium text-sm">No. Antrian</th>
                                </tr>
                            </thead>
                            <tbody>
                                {rekapDokter.length > 0 ? (
                                    rekapDokter.map((dokter, index) => (
                                        <tr key={index} className="border-b">
                                            <td className="p-3">
                                                <div className="font-medium text-sm">
                                                    {dokter.dokter?.namauser?.name || dokter.dokter?.nama || '-'}
                                                </div>
                                            </td>
                                            <td className="p-3">
                                                <div className="text-sm">
                                                    {dokter.poli?.nama || '-'}
                                                </div>
                                            </td>
                                            <td className="p-3 text-center">
                                                <div className="flex flex-col items-center gap-1">
                                                    <Badge variant="outline" className="bg-blue-50 text-blue-700 border-blue-200 font-semibold">
                                                        {dokter.pendaftaran || 0}
                                                    </Badge>
                                                </div>
                                            </td>
                                            <td className="p-3 text-center">
                                                <div className="flex flex-col items-center gap-1">
                                                    <Badge variant="outline" className="bg-yellow-50 text-yellow-700 border-yellow-200 font-semibold">
                                                        {dokter.menunggu_perawat || 0}
                                                    </Badge>
                                                </div>
                                            </td>
                                            <td className="p-3 text-center">
                                                <div className="flex flex-col items-center gap-1">
                                                    <Badge variant="outline" className="bg-orange-50 text-orange-700 border-orange-200 font-semibold">
                                                        {dokter.sedang_diperiksa || 0}
                                                    </Badge>
                                                </div>
                                            </td>
                                            <td className="p-3 text-center">
                                                <div className="flex flex-col items-center gap-1">
                                                    <Badge variant="outline" className="bg-green-50 text-green-700 border-green-200 font-semibold">
                                                        {dokter.dilayani || 0}
                                                    </Badge>
                                                </div>
                                            </td>
                                            <td className="p-3 text-center">
                                                {dokter.status_periksa === 'sedang memeriksa' ? (
                                                    <Badge className="bg-green-100 text-green-800">
                                                        <Activity className="mr-1 h-3 w-3" />
                                                        Sedang Memeriksa
                                                    </Badge>
                                                ) : dokter.status_periksa === 'menunggu' ? (
                                                    <Badge variant="secondary" className="bg-yellow-100 text-yellow-800">
                                                        <Clock className="mr-1 h-3 w-3" />
                                                        Menunggu
                                                    </Badge>
                                                ) : (
                                                    <Badge variant="outline" className="bg-gray-50 text-gray-600">
                                                        <AlertCircle className="mr-1 h-3 w-3" />
                                                        Kosong
                                                    </Badge>
                                                )}
                                            </td>
                                            <td className="text-center">
                                                {dokter.no_antrian !== '-' ? (
                                                    <div className="flex flex-col items-center gap-1">
                                                        <Badge
                                                            variant="outline"
                                                            className={`text-base ${dokter.status_periksa === 'sedang memeriksa'
                                                                ? 'text-green-700'
                                                                : 'text-blue-700'
                                                                }`}
                                                        >
                                                            {dokter.no_antrian}
                                                        </Badge>
                                                    </div>
                                                ) : (
                                                    <div className="flex flex-col items-center gap-1">
                                                        <span className="text-gray-400 text-sm">-</span>
                                                        <span className="text-xs text-gray-400">Tidak ada antrian</span>
                                                    </div>
                                                )}
                                            </td>
                                        </tr>
                                    ))
                                ) : (
                                    <tr>
                                        <td colSpan={8} className="p-6 text-center text-gray-500">
                                            Tidak ada data dokter hari ini
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                </DialogContent>
            </Dialog>

            {/* Cancel Modal */}
            <Dialog open={showBatalModal} onOpenChange={setShowBatalModal}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Konfirmasi Pembatalan</DialogTitle>
                    </DialogHeader>
                    <div className="space-y-4">
                        <div className="rounded-lg border border-red-200 bg-red-50 p-4">
                            <p className="text-sm text-red-800">
                                Apakah Anda yakin ingin membatalkan pendaftaran pasien <strong>{selectedAction?.nama}</strong>?
                            </p>
                        </div>
                        <div>
                            <Label htmlFor="alasan">Alasan Pembatalan *</Label>
                            <Input
                                id="alasan"
                                value={alasanBatal}
                                onChange={(e) => setAlasanBatal(e.target.value)}
                                placeholder="Masukkan alasan pembatalan"
                            />
                        </div>
                    </div>
                    <DialogFooter>
                        <Button variant="outline" onClick={() => setShowBatalModal(false)}>
                            Batal
                        </Button>
                        <Button variant="destructive" onClick={handleBatalPendaftaran} disabled={loading || !alasanBatal.trim()}>
                            {loading ? 'Membatalkan...' : 'Batalkan Pendaftaran'}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>

            {/* Attendance Modal */}
            <Dialog open={showHadirModal} onOpenChange={setShowHadirModal}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Konfirmasi Kehadiran</DialogTitle>
                    </DialogHeader>
                    <div className="space-y-4">
                        <div className="rounded-lg border bg-card p-4">
                            <p className="text-sm text-foreground">
                                Apakah pasien <strong>{selectedAction?.nama}</strong> sudah hadir dan siap dilayani?
                            </p>
                        </div>
                        <div className="rounded-lg border bg-card p-4">
                            <p className="text-sm text-foreground">Status akan diubah menjadi "Hadir" dan pasien akan masuk antrian untuk dilayani.</p>
                        </div>
                    </div>
                    <DialogFooter>
                        <Button variant="outline" onClick={() => setShowHadirModal(false)}>
                            Belum Hadir
                        </Button>
                        <Button onClick={handleHadirPendaftaran} disabled={loading} className="text-white dark:text-white">
                            {loading ? 'Memproses...' : 'Ya, Sudah Hadir'}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>

            {/* Change Doctor Modal */}
            <Dialog open={showUbahDokterModal} onOpenChange={setShowUbahDokterModal}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Ubah Dokter</DialogTitle>
                    </DialogHeader>
                    <div className="space-y-4">
                        <div className="rounded-lg border border-yellow-200 bg-yellow-50 p-4">
                            <p className="text-sm text-yellow-800">
                                <strong>Pasien:</strong> {selectedAction?.nama}
                            </p>
                        </div>
                        <div>
                            <div className="mb-2 flex items-center justify-between">
                                <Label htmlFor="dokter-baru">Pilih Dokter Baru</Label>
                                <span className="text-xs text-muted-foreground">Total: {dokterList.length} dokter</span>
                            </div>
                            <Select value={selectedDokter} onValueChange={setSelectedDokter}>
                                <SelectTrigger>
                                    <SelectValue placeholder={dokterList.length === 0 ? 'Tidak ada dokter lain yang tersedia' : 'Pilih Dokter'} />
                                </SelectTrigger>
                                <SelectContent>
                                    {dokterList.map((dokter) => (
                                        <SelectItem key={dokter.id} value={dokter.id.toString()}>
                                            {dokter.namauser?.name || dokter.nama}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            {dokterList.length === 0 && !loading && (
                                <p className="mt-1 text-xs text-amber-600">Tidak ada dokter lain yang tersedia untuk poli ini</p>
                            )}
                        </div>
                    </div>
                    <DialogFooter>
                        <Button variant="outline" onClick={() => setShowUbahDokterModal(false)}>
                            Batal
                        </Button>
                        <Button onClick={handleUbahDokter} disabled={loading || !selectedDokter} className="text-white dark:text-white">
                            {loading ? 'Mengupdate...' : 'Update Dokter'}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>

            {/* Cetak Permintaan Modal */}
            <Dialog open={showCetakPermintaanModal} onOpenChange={setShowCetakPermintaanModal}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle className="flex items-center gap-2">
                            <Printer className="h-5 w-5" />
                            Pilih Surat Permintaan
                        </DialogTitle>
                    </DialogHeader>
                    <div className="space-y-4">
                        <div className="rounded-lg border border-blue-200 bg-blue-50 p-4">
                            <p className="text-sm text-blue-800">
                                <strong>Pasien:</strong> {selectedAction?.nama}
                            </p>
                            <p className="text-sm text-blue-800">
                                <strong>Total Surat:</strong> {availablePermintaan.length} surat tersedia
                            </p>
                        </div>
                        <div>
                            <div className="mb-2 flex items-center justify-between">
                                <Label htmlFor="surat-permintaan">Pilih Surat yang Akan Dicetak</Label>
                            </div>
                            <Select value={selectedPermintaan} onValueChange={setSelectedPermintaan}>
                                <SelectTrigger>
                                    <SelectValue placeholder="Pilih Surat Permintaan" />
                                </SelectTrigger>
                                <SelectContent>
                                    {availablePermintaan.map((permintaan) => (
                                        <SelectItem key={permintaan.id} value={permintaan.id.toString()}>
                                            <div className="flex flex-col w-full max-w-full">
                                                <div className="font-medium truncate">
                                                    {permintaan.jenis_permintaan === 'radiologi' && 'Permintaan Radiologi'}
                                                    {permintaan.jenis_permintaan === 'laboratorium' && 'Permintaan Laboratorium'}
                                                    {permintaan.jenis_permintaan === 'surat_sakit' && 'Surat Sakit'}
                                                    {permintaan.jenis_permintaan === 'surat_sehat' && 'Surat Sehat'}
                                                    {permintaan.jenis_permintaan === 'surat_kematian' && 'Surat Kematian'}
                                                    {permintaan.jenis_permintaan === 'skdp' && 'SKDP'}
                                                </div>
                                                <div className="text-xs text-muted-foreground truncate">
                                                    {permintaan.judul && `Judul: ${permintaan.judul}`}
                                                    {permintaan.status === 'printed' && ' (Sudah Dicetak)'}
                                                    {permintaan.status === 'draft' && ' (Draft)'}
                                                </div>
                                                <div className="text-xs text-muted-foreground truncate">
                                                    Dibuat: {new Date(permintaan.created_at).toLocaleDateString('id-ID')}
                                                </div>
                                            </div>
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>
                    </div>
                    <DialogFooter>
                        <Button variant="outline" onClick={() => setShowCetakPermintaanModal(false)}>
                            Batal
                        </Button>
                        <Button onClick={handleCetakPermintaanSelected} disabled={loading || !selectedPermintaan} className="text-white dark:text-white">
                            {loading ? 'Mencetak...' : 'Cetak Surat'}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>

            {/* Modal Verifikasi Pasien */}
            <ModalVerifikasiPasien
                open={showVerifikasiModal}
                onOpenChange={setShowVerifikasiModal}
                pasien={selectedPasienForVerifikasi}
                provinsi={provinsi}
                kelamin={kelamin}
                goldar={goldar}
                pernikahan={pernikahan}
                agama={agama}
                pendidikan={pendidikan}
                pekerjaan={pekerjaan}
                suku={suku}
                bangsa={bangsa}
                bahasa={bahasa}
                asuransi={asuransi}
                onSuccess={() => {
                    setShowVerifikasiModal(false);

                    // Check if gen_const is not filled, then open signature modal
                    if (selectedPasienForVerifikasi) {
                        const genConstValue = selectedPasienForVerifikasi.gen_const;
                        const isGenConstNotFilled = genConstValue == 0 || genConstValue === null || genConstValue === undefined;

                        if (isGenConstNotFilled) {
                            setSelectedPasienForSignature({
                                id: selectedPasienForVerifikasi.id,
                                nama: selectedPasienForVerifikasi.nama
                            });
                            setShowSignatureModal(true);
                        }
                    }

                    fetchPendaftaranData();
                }}
            />

            {/* Modal Tanda Tangan General Consent */}
            {selectedPasienForSignature && (
                <ModalTandaTangan
                    open={showSignatureModal}
                    onOpenChange={setShowSignatureModal}
                    pasienId={selectedPasienForSignature.id}
                    pasienNama={selectedPasienForSignature.nama}
                    pdfUrl={`/pasien/surat-persetujuan-umum/${selectedPasienForSignature.id}`}
                />
            )}

            <Toaster position="top-right" />
        </AppLayout>
    );
};
