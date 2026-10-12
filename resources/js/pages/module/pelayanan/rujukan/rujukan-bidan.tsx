import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Command, CommandEmpty, CommandGroup, CommandInput, CommandItem, CommandList } from '@/components/ui/command';
import { Dialog, DialogContent, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from '@/components/ui/tooltip';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, usePage, router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import React, { useEffect, useMemo, useState } from 'react';
import { toast, Toaster } from 'sonner';

interface PatientData {
    nomor_rm: string;
    nama: string;
    nomor_register: string;
    jenis_kelamin: string;
    penjamin: string;
    tanggal_lahir: string;
    umur: string;
    no_bpjs: string;
    kode_icd10?: string;
    nama_icd10?: string;
}

interface Subspesialis {
    kode: string;
    nama: string;
    id_spesialis?: number;
}

interface Sarana {
    kode: string;
    nama: string;
}

interface Spesialis {
    id: number;
    kode: string;
    nama: string;
}

interface PageProps {
    pelayanan: PatientData;
    subspesialis?: Subspesialis[];
    sarana?: Sarana[];
    spesialis?: Spesialis[];
    existingRujukan?: any;
    isKia?: boolean;
    errors?: Record<string, string>;
    flash?: {
        success?: string;
        error?: string;
    };
}

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Pelayanan', href: '/pelayanan' },
    { title: 'Rujukan', href: '' },
];

export default function RujukanBidan() {
    // Component for Bidan Rujukan
    const props = usePage().props as unknown as PageProps;
    const { pelayanan, existingRujukan, isKia } = props;

    // Provide default empty arrays if not provided from backend
    const subspesialis = props.subspesialis || [];
    const sarana = props.sarana || [];
    const spesialis = props.spesialis || [];

    const [activeTab, setActiveTab] = useState('opsi-rujukan');
    const [errorOpen, setErrorOpen] = useState(false);
    const [errorMessage, setErrorMessage] = useState('');
    const [showConfirmModal, setShowConfirmModal] = useState(false);
    const [showTaccModal, setShowTaccModal] = useState(false);
    const [taccRules, setTaccRules] = useState<any[]>([]);
    const [taccInputs, setTaccInputs] = useState<Record<string, string>>({});
    const [icd10List, setIcd10List] = useState<any[]>([]);
    const [formData, setFormData] = useState({
        // Step 1
        jenis_rujukan: '',
        tujuan_rujukan: 'vertikal',

        // Step 2
        opsi_rujukan: '',

        // Step 3 - Rujukan Khusus
        igd_rujukan_khusus: '',
        subspesialis_khusus: '',
        tanggal_rujukan_khusus: '',
        tujuan_rujukan_khusus: '',

        // Step 3 - Spesialis
        aktifkan_sarana: false,
        sarana: '',
        kategori_rujukan: '',
        alasan_rujukan: '',
        spesialis: '',
        sub_spesialis: '',
        tanggal_rujukan: '',
        tujuan_rujukan_spesialis: '',
    });

    const [subSpesialisOptions, setSubSpesialisOptions] = useState<Subspesialis[]>([]);
    const [alasanRujukanOptions, setAlasanRujukanOptions] = useState<string[]>([]);
    interface ProviderData {
        kdppk: string;
        nmppk: string;
        alamatPpk?: string;
        telpPpk?: string;
        kelas?: string;
        nmkc?: string;
        distance?: string;
        jadwal?: string;
        jmlRujuk?: string;
        kapasitas?: string;
        persentase?: string;
    }
    const [tujuanRujukanKhususOptions, setTujuanRujukanKhususOptions] = useState<ProviderData[]>([]);
    const [tujuanRujukanSpesialisOptions, setTujuanRujukanSpesialisOptions] = useState<ProviderData[]>([]);

    // State untuk menyimpan detail faskes yang dipilih
    const [selectedFaskesSpesialis, setSelectedFaskesSpesialis] = useState<ProviderData | null>(null);
    const [selectedFaskesKhusus, setSelectedFaskesKhusus] = useState<ProviderData | null>(null);

    const isSubspesialisKhususEnabled = useMemo(
        () => formData.igd_rujukan_khusus === 'THA' || formData.igd_rujukan_khusus === 'HEM',
        [formData.igd_rujukan_khusus],
    );
    const [saranaQuery, setSaranaQuery] = useState('');
    const saranaOptions = useMemo(() => {
        const q = saranaQuery.trim().toLowerCase();
        const filtered = q ? sarana.filter((s) => s.nama.toLowerCase().includes(q) || s.kode.toLowerCase().includes(q)) : sarana;
        return filtered.slice(0, 5);
    }, [sarana, saranaQuery]);
    const [spesialisQuery, setSpesialisQuery] = useState('');
    const spesialisOptions = useMemo(() => {
        const q = spesialisQuery.trim().toLowerCase();
        return q ? spesialis.filter((s) => s.nama.toLowerCase().includes(q) || s.kode.toLowerCase().includes(q)) : spesialis;
    }, [spesialis, spesialisQuery]);
    const limitedSpesialis = useMemo(() => spesialisOptions.slice(0, 5), [spesialisOptions]);

    const [subSpesialisQuery, setSubSpesialisQuery] = useState('');
    const subSpesialisFilteredOptions = useMemo(() => {
        const q = subSpesialisQuery.trim().toLowerCase();
        return q ? subSpesialisOptions.filter((s) => s.nama.toLowerCase().includes(q) || s.kode.toLowerCase().includes(q)) : subSpesialisOptions;
    }, [subSpesialisOptions, subSpesialisQuery]);
    const limitedSubSpesialis = useMemo(() => subSpesialisFilteredOptions.slice(0, 5), [subSpesialisFilteredOptions]);

    const [subspesialisKhususQuery, setSubspesialisKhususQuery] = useState('');
    const subspesialisKhususOptions = useMemo(() => {
        const q = subspesialisKhususQuery.trim().toLowerCase();
        return q ? subspesialis.filter((s) => s.nama.toLowerCase().includes(q) || s.kode.toLowerCase().includes(q)) : subspesialis;
    }, [subspesialis, subspesialisKhususQuery]);
    const limitedSubspesialisKhusus = useMemo(() => subspesialisKhususOptions.slice(0, 5), [subspesialisKhususOptions]);

    // ICD10 search for TACC modal
    const [icd10Query, setIcd10Query] = useState('');
    const icd10Options = useMemo(() => {
        const q = icd10Query.trim().toLowerCase();
        return q ? icd10List.filter((icd) => icd.nama.toLowerCase().includes(q) || icd.kode.toLowerCase().includes(q)) : icd10List;
    }, [icd10List, icd10Query]);
    const limitedIcd10 = useMemo(() => icd10Options.slice(0, 4), [icd10Options]);


    // Prevent empty detail screen: force user to choose opsi terlebih dahulu
    useEffect(() => {
        if (activeTab === 'detail-rujukan' && !formData.opsi_rujukan) {
            setActiveTab('opsi-rujukan');
        }
    }, [activeTab, formData.opsi_rujukan]);

    // Load existing rujukan data if available
    useEffect(() => {
        if (existingRujukan) {
            console.log('Loading existing rujukan data:', existingRujukan);
            setFormData({
                jenis_rujukan: existingRujukan.jenis_rujukan || '',
                tujuan_rujukan: existingRujukan.tujuan_rujukan || '',
                opsi_rujukan: existingRujukan.opsi_rujukan || '',
                igd_rujukan_khusus: existingRujukan.igd_rujukan_khusus || '',
                subspesialis_khusus: existingRujukan.subspesialis_khusus || '',
                tanggal_rujukan_khusus: existingRujukan.tanggal_rujukan_khusus || '',
                tujuan_rujukan_khusus: existingRujukan.tujuan_rujukan_khusus || '',
                aktifkan_sarana: !!existingRujukan.sarana,
                sarana: existingRujukan.sarana || '',
                kategori_rujukan: existingRujukan.kategori_rujukan || '',
                alasan_rujukan: existingRujukan.alasanTacc || '',
                spesialis: existingRujukan.spesialis || '',
                sub_spesialis: existingRujukan.sub_spesialis || '',
                tanggal_rujukan: existingRujukan.tanggal_rujukan || '',
                tujuan_rujukan_spesialis: existingRujukan.tujuan_rujukan_spesialis || '',
            });

            // Show toast if data exists
            toast.success('Data rujukan sudah tersimpan di database. Anda dapat mengedit atau mencetak ulang.');
        }
    }, [existingRujukan]);

    // Handle input changes
    const handleInputChange = (name: string, value: string | boolean) => {
        setFormData((prev) => ({
            ...prev,
            [name]: value,
        }));
    };

    // Handle jenis rujukan change
    const handleJenisRujukanChange = (value: string) => {
        handleInputChange('jenis_rujukan', value);
        handleInputChange('tujuan_rujukan', '');
        handleInputChange('opsi_rujukan', '');
    };

    // Handle tujuan rujukan change
    const handleTujuanRujukanChange = (value: string) => {
        handleInputChange('tujuan_rujukan', value);
        handleInputChange('opsi_rujukan', '');
    };

    // Handle spesialis change (fetch subspesialis from API to match Blade logic)
    const handleSpesialisChange = async (value: string) => {
        handleInputChange('spesialis', value);
        handleInputChange('sub_spesialis', '');

        try {
            // Find spesialis ID from kode
            const selectedSpesialis = spesialis.find(s => s.kode === value);
            if (!selectedSpesialis) {
                setSubSpesialisOptions([]);
                return;
            }

            const res = await fetch(`/api/get-subspesialis/${selectedSpesialis.id}`);
            if (!res.ok) throw new Error('Gagal mengambil subspesialis');
            const data = (await res.json()) as Subspesialis[];
            setSubSpesialisOptions(data);
        } catch (e) {
            setSubSpesialisOptions([]);
        }
    };

    // Handle kategori rujukan change
    const handleKategoriRujukanChange = (value: string) => {
        handleInputChange('kategori_rujukan', value);
        // Alasan rujukan options can be set based on kategori if needed
        setAlasanRujukanOptions([]);
    };

    // Handle aktifkan sarana change
    const handleAktifkanSaranaChange = (checked: boolean) => {
        handleInputChange('aktifkan_sarana', checked);
        if (!checked) {
            handleInputChange('sarana', '');
        }
    };

    // Fungsi untuk print document dengan iframe (sama seperti di permintaan)
    const printDocument = (url: string, onComplete?: () => void) => {
        try {
            // Buat iframe tersembunyi untuk print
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
                    // Tunggu sebentar untuk memastikan konten terload
                    setTimeout(() => {
                        iframe.contentWindow?.focus();
                        iframe.contentWindow?.print();

                        // Deteksi kapan print dialog ditutup
                        let printCompleted = false;

                        const cleanup = () => {
                            if (!printCompleted && document.body.contains(iframe)) {
                                printCompleted = true;
                                if (onComplete) onComplete();
                                setTimeout(() => {
                                    if (document.body.contains(iframe)) {
                                        document.body.removeChild(iframe);
                                    }
                                }, 2000); // Tunggu 2 detik setelah print
                            }
                        };

                        // Event listener untuk mendeteksi print dialog
                        iframe.contentWindow?.addEventListener('afterprint', cleanup);
                        iframe.contentWindow?.addEventListener('beforeprint', () => {
                            console.log('Print dialog opened');
                        });

                        // Fallback jika event tidak terdeteksi - tunggu lebih lama
                        setTimeout(() => {
                            if (!printCompleted) {
                                cleanup();
                            }
                        }, 60000); // Fallback setelah 60 detik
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
                setErrorMessage('Gagal memuat dokumen untuk dicetak');
                setErrorOpen(true);
            };

            iframe.src = url;
        } catch (error) {
            console.error('Print setup error:', error);
            setErrorMessage('Gagal menyiapkan dokumen untuk dicetak');
            setErrorOpen(true);
        }
    };

    // Build payload untuk submit
    const buildPayload = () => {
        const payload: Record<string, unknown> = {
            nomor_rm: pelayanan.nomor_rm,
            no_rawat: pelayanan.nomor_register,
            penjamin: pelayanan.penjamin,
            jenis_rujukan: formData.jenis_rujukan,
            tujuan_rujukan: formData.tujuan_rujukan,
            opsi_rujukan: formData.opsi_rujukan,
        };

        if (formData.opsi_rujukan === 'spesialis') {
            payload['sarana'] = formData.aktifkan_sarana ? formData.sarana || null : null;
            payload['kategori_rujukan'] = formData.kategori_rujukan;
            payload['alasanTacc'] = formData.alasan_rujukan || null;
            payload['spesialis'] = formData.spesialis;
            payload['sub_spesialis'] = formData.sub_spesialis;
            payload['tanggal_rujukan'] = formData.tanggal_rujukan;
            payload['tujuan_rujukan_spesialis'] = formData.tujuan_rujukan_spesialis;

            // Kirim detail faskes spesialis
            if (selectedFaskesSpesialis) {
                payload['faskes_detail'] = {
                    kdppk: selectedFaskesSpesialis.kdppk,
                    nmppk: selectedFaskesSpesialis.nmppk,
                    alamatPpk: selectedFaskesSpesialis.alamatPpk || null,
                    telpPpk: selectedFaskesSpesialis.telpPpk || null,
                    kelas: selectedFaskesSpesialis.kelas || null,
                    nmkc: selectedFaskesSpesialis.nmkc || null,
                    distance: selectedFaskesSpesialis.distance || null,
                    jadwal: selectedFaskesSpesialis.jadwal || null,
                    jmlRujuk: selectedFaskesSpesialis.jmlRujuk || null,
                    kapasitas: selectedFaskesSpesialis.kapasitas || null,
                    persentase: selectedFaskesSpesialis.persentase || null,
                };
            }
        }

        if (formData.opsi_rujukan === 'rujukan_khusus') {
            payload['igd_rujukan_khusus'] = formData.igd_rujukan_khusus;
            payload['subspesialis_khusus'] = formData.subspesialis_khusus || null;
            payload['tanggal_rujukan_khusus'] = formData.tanggal_rujukan_khusus;
            payload['tujuan_rujukan_khusus'] = formData.tujuan_rujukan_khusus;

            // Kirim detail faskes khusus
            if (selectedFaskesKhusus) {
                payload['faskes_detail'] = {
                    kdppk: selectedFaskesKhusus.kdppk,
                    nmppk: selectedFaskesKhusus.nmppk,
                    alamatPpk: selectedFaskesKhusus.alamatPpk || null,
                    telpPpk: selectedFaskesKhusus.telpPpk || null,
                    kelas: selectedFaskesKhusus.kelas || null,
                    nmkc: selectedFaskesKhusus.nmkc || null,
                    distance: selectedFaskesKhusus.distance || null,
                    jadwal: selectedFaskesKhusus.jadwal || null,
                    jmlRujuk: selectedFaskesKhusus.jmlRujuk || null,
                    kapasitas: selectedFaskesKhusus.kapasitas || null,
                    persentase: selectedFaskesKhusus.persentase || null,
                };
            }
        }

        return payload;
    };


    // Handle simpan saja (database) - menggunakan Inertia.post
    const handleSimpan = () => {
        const payload = buildPayload();
        console.log('Saving rujukan data:', payload);

        setShowConfirmModal(false);

        // Gunakan Inertia.post agar controller menangani redirect
        router.post('/pelayanan/soap-bidan/rujukan', payload as any, {
            onSuccess: () => {
                toast.success('Rujukan berhasil disimpan!');
                // Redirect ke halaman daftar SOAP bidan
                router.visit('/pelayanan/soap-bidan');
            },
            onError: (errors) => {
                console.error('Save error:', errors);
                toast.error('Gagal menyimpan rujukan: ' + (errors?.message || 'Unknown error'));
            }
        });
    };


    // Handle simpan + print - menggunakan Inertia.post
    const handlePrint = () => {
        const payload = buildPayload();
        // Tambahkan flag print
        (payload as any).print_after_save = true;

        console.log('Saving and printing rujukan data:', payload);
        setShowConfirmModal(false);

        // Gunakan Inertia.post agar controller menangani redirect
        router.post('/pelayanan/soap-bidan/rujukan', payload as any, {
            onSuccess: () => {
                toast.success('Rujukan berhasil disimpan!');

                // Buka print dialog
                setTimeout(() => {
                    const printUrl = `/rujukan/cetak/${pelayanan.nomor_register}`;
                    printDocument(printUrl, () => {
                        // Redirect ke halaman daftar SOAP bidan setelah print selesai
                        router.visit('/pelayanan/soap-bidan');
                    });
                }, 500);
            },
            onError: (errors) => {
                console.error('Print error:', errors);
                toast.error('Gagal menyimpan dan mencetak rujukan: ' + (errors?.message || 'Unknown error'));
            }
        });
    };

    // Handle form submission - validasi dulu, baru cek TACC rules
    const handleSubmit = async (e: React.FormEvent) => {
        e.preventDefault();

        // Validasi field wajib berdasarkan opsi rujukan
        if (formData.opsi_rujukan === 'rujukan_khusus') {
            // Validasi Rujukan Khusus
            if (!formData.igd_rujukan_khusus) {
                toast.error('Harap pilih Tujuan Rujukan Khusus');
                return;
            }

            // Validasi subspesialis khusus jika THA atau HEM
            if (isSubspesialisKhususEnabled && !formData.subspesialis_khusus) {
                toast.error('Harap pilih Subspesialis Khusus untuk rujukan THA/HEM');
                return;
            }

            if (!formData.tanggal_rujukan_khusus) {
                toast.error('Harap isi Tanggal Rujukan');
                return;
            }

            if (!formData.tujuan_rujukan_khusus) {
                toast.error('Harap pilih Tujuan Rujukan (Faskes). Klik tombol cari untuk memuat daftar faskes.');
                return;
            }
        } else if (formData.opsi_rujukan === 'spesialis') {
            // Validasi Spesialis
            if (!formData.spesialis) {
                toast.error('Harap pilih Spesialis');
                return;
            }

            if (!formData.sub_spesialis) {
                toast.error('Harap pilih Sub Spesialis');
                return;
            }

            // Validasi sarana jika diaktifkan
            if (formData.aktifkan_sarana && !formData.sarana) {
                toast.error('Harap pilih Sarana atau nonaktifkan pilihan sarana');
                return;
            }

            if (!formData.tanggal_rujukan) {
                toast.error('Harap isi Tanggal Rujukan');
                return;
            }

            if (!formData.tujuan_rujukan_spesialis) {
                toast.error('Harap pilih Tujuan Rujukan (Faskes). Klik tombol cari untuk memuat daftar faskes.');
                return;
            }
        } else {
            // Jika opsi rujukan belum dipilih
            toast.error('Harap pilih Opsi Rujukan terlebih dahulu');
            return;
        }

        // Cek apakah ICD10 memiliki rules
        const icd10Code = pelayanan.kode_icd10;
        if (icd10Code) {
            try {
                // Fetch rules
                const rulesResponse = await fetch(`/api/icd10/${icd10Code}/rules`);
                const rulesData = await rulesResponse.json();

                if (rulesData.rules && rulesData.rules.length > 0) {
                    // Fetch ICD10 list untuk dropdown
                    try {
                        const icd10Response = await fetch('/api/icd10/list');
                        const icd10Data = await icd10Response.json();
                        if (icd10Data.success) {
                            setIcd10List(icd10Data.data);
                        }
                    } catch (error) {
                        console.error('Error fetching ICD10 list:', error);
                    }

                    // Ada rules, tampilkan modal TACC
                    setTaccRules(rulesData.rules);
                    setShowTaccModal(true);
                    return;
                }
            } catch (error) {
                console.error('Error fetching ICD10 rules:', error);
            }
        }

        // Tidak ada rules atau error, langsung ke confirm modal
        setShowConfirmModal(true);
    };

    const formatTanggal = (raw: string) => {
        // Backend expects Y-m-d; input type="date" already provides this
        return raw || '';
    };

    // Validasi TACC rules
    // const validateTaccRules = () => {
    //     // Cek apakah user sudah mengisi semua field
    //     if (!taccInputs.type) {
    //         toast.error('Harap pilih tipe rule');
    //         return false;
    //     }

    //     if (taccInputs.type === 'time' && !taccInputs.operator) {
    //         toast.error('Harap pilih operator');
    //         return false;
    //     }

    //     if (!taccInputs.value) {
    //         toast.error('Harap isi nilai');
    //         return false;
    //     }

    //     // Cari rule yang sesuai dengan input user di database
    //     console.log('=== TACC Validation Debug ===');
    //     console.log('User Inputs:', taccInputs);
    //     console.log('Available Rules:', taccRules);

    //     const matchingRule = taccRules.find(rule => {
    //         console.log(`\nChecking rule:`, rule);

    //         if (rule.type !== taccInputs.type) {
    //             console.log(`❌ Type mismatch: rule.type="${rule.type}" !== taccInputs.type="${taccInputs.type}"`);
    //             return false;
    //         }

    //         if (taccInputs.value === rule.value) {
    //             console.log(`✅ Exact match found: taccInputs.value="${taccInputs.value}" === rule.value="${rule.value}"`);
    //             return true;
    //         }

    //         if (rule.type === 'time') {
    //             console.log('Checking TIME rule...');
    //             // Format database: ">|5", ">=|5", dll
    //             const [dbOperator, dbThreshold] = rule.value.split('|');
    //             const userValue = parseInt(taccInputs.value);
    //             const dbThresholdNum = parseInt(dbThreshold);

    //             console.log(`  DB Operator: "${dbOperator}", DB Threshold: ${dbThresholdNum}`);
    //             console.log(`  User Operator: "${taccInputs.operator}", User Value: ${userValue}`);

    //             // Cek apakah operator sama
    //             if (dbOperator !== taccInputs.operator) {
    //                 console.log(`  ❌ Operator mismatch: "${dbOperator}" !== "${taccInputs.operator}"`);
    //                 return false;
    //             }

    //             // Validasi apakah nilai user memenuhi rule
    //             if (dbOperator === '>' && userValue <= dbThresholdNum) {
    //                 console.log(`  ❌ Failed: ${userValue} <= ${dbThresholdNum} (operator: >)`);
    //                 return false;
    //             }
    //             if (dbOperator === '>=' && userValue < dbThresholdNum) {
    //                 console.log(`  ❌ Failed: ${userValue} < ${dbThresholdNum} (operator: >=)`);
    //                 return false;
    //             }
    //             if (dbOperator === '<' && userValue >= dbThresholdNum) {
    //                 console.log(`  ❌ Failed: ${userValue} >= ${dbThresholdNum} (operator: <)`);
    //                 return false;
    //             }
    //             if (dbOperator === '<=' && userValue > dbThresholdNum) {
    //                 console.log(`  ❌ Failed: ${userValue} > ${dbThresholdNum} (operator: <=)`);
    //                 return false;
    //             }

    //             console.log(`  ✅ TIME rule matched!`);
    //             return true;
    //         } else if (rule.type === 'age') {
    //             console.log('Checking AGE rule...');
    //             // Age: minimal value
    //             const userAge = parseInt(taccInputs.value);
    //             const requiredAge = parseInt(rule.value);
    //             console.log(`  User Age: ${userAge}, Required Age: ${requiredAge}`);

    //             const result = userAge >= requiredAge;
    //             console.log(`  ${result ? '✅' : '❌'} ${userAge} >= ${requiredAge} = ${result}`);
    //             return result;
    //         } else if (rule.type === 'complication' || rule.type === 'comorbidity') {
    //             console.log(`Checking ${rule.type.toUpperCase()} rule...`);
    //             // Exact match ICD10
    //             const userValueUpper = taccInputs.value.toUpperCase();
    //             const ruleValueUpper = rule.value.toUpperCase();
    //             console.log(`  User Value: "${userValueUpper}", Rule Value: "${ruleValueUpper}"`);

    //             const result = userValueUpper === ruleValueUpper;
    //             console.log(`  ${result ? '✅' : '❌'} Match result: ${result}`);
    //             return result;
    //         }

    //         console.log('❌ No matching condition');
    //         return false;
    //     });

    //     console.log('\n=== Validation Result ===');
    //     console.log('Matching Rule:', matchingRule);

    //     if (!matchingRule) {
    //         console.log('❌ No matching rule found!');
    //         toast.error('Kriteria TACC tidak sesuai dengan rules yang ada');
    //         return false;
    //     }

    //     console.log('✅ Validation passed!');
    //     return true;
    // };

    const getRuleLabel = (type: string) => {
        switch (type) {
            case 'time': return 'Waktu (Hari)';
            case 'age': return 'Umur (Tahun)';
            case 'complication': return 'Komplikasi';
            case 'comorbidity': return 'Komorbid';
            default: return type;
        }
    };

    const handleTaccSubmit = () => {
        // if (validateTaccRules()) {
        setShowTaccModal(false);
        setShowConfirmModal(true);
        // }
    };

    const handleCariProviderSpesialis = async () => {
        const spes = formData.sub_spesialis;
        const sar = formData.sarana || '0';
        const tgl = formatTanggal(formData.tanggal_rujukan);
        if (!spes || !sar || !tgl) {
            toast.error('Harap isi Sub Spesialis, Sarana, dan Tanggal Rujukan terlebih dahulu.');
            return;
        }
        try {
            const res = await fetch(
                `/api/pelayanan-rujukan/get-faskes-rujukan-subspesialis?subspesialis=${encodeURIComponent(spes)}&sarana=${encodeURIComponent(sar)}&tgl=${encodeURIComponent(tgl)}`,
            );
            let json: any = null;
            try {
                json = await res.json();
            } catch (_) { }
            if (!res.ok || json?.status === 'error') {
                throw new Error(json?.message || 'Gagal mengambil data provider');
            }
            const list = (json?.data?.list || []) as ProviderData[];
            setTujuanRujukanSpesialisOptions(list);
            toast.success(`Berhasil! Ditemukan ${list.length} provider.`);
        } catch (e: any) {
            toast.error(e?.message || 'Terjadi kesalahan saat mengambil data provider.');
        }
    };

    const handleCariProviderKhusus = async () => {
        const tujuan = formData.igd_rujukan_khusus;
        const subkhusus = formData.subspesialis_khusus;
        const nobpjs = pelayanan.no_bpjs || '0';
        const tgl = formatTanggal(formData.tanggal_rujukan_khusus);
        if (!tujuan || !nobpjs || !tgl) {
            toast.error('Harap isi Spesialis, No BPJS, dan Tanggal Rujukan terlebih dahulu.');
            return;
        }
        let url = '';
        if (subkhusus) {
            url = `/api/pelayanan-rujukan/get-faskes-rujukan-khusus-subspesialis?khusus=${encodeURIComponent(tujuan)}&subspesialis=${encodeURIComponent(subkhusus)}&nokartu=${encodeURIComponent(nobpjs)}&tgl=${encodeURIComponent(tgl)}`;
        } else {
            url = `/api/pelayanan-rujukan/get-faskes-rujukan-khusus?khusus=${encodeURIComponent(tujuan)}&nokartu=${encodeURIComponent(nobpjs)}&tgl=${encodeURIComponent(tgl)}`;
        }
        try {
            const res = await fetch(url);
            let json: any = null;
            try {
                json = await res.json();
            } catch (_) { }
            if (!res.ok || json?.status === 'error') {
                throw new Error(json?.message || 'Gagal mengambil data provider');
            }
            const list = (json?.data?.list || []) as ProviderData[];
            setTujuanRujukanKhususOptions(list);
            toast.success(`Berhasil! Ditemukan ${list.length} provider.`);
        } catch (e: any) {
            toast.error(e?.message || 'Terjadi kesalahan saat mengambil data provider.');
        }
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Pelayanan Rujuk" />

            <div className="space-y-6 p-6">
                {errorOpen && (
                    <div className="fixed inset-0 z-50 flex items-center justify-center">
                        <div className="absolute inset-0 bg-black/50" onClick={() => setErrorOpen(false)}></div>
                        <div className="relative z-10 w-full max-w-md rounded-lg border border-border bg-card p-5 shadow-lg">
                            <h3 className="mb-2 text-lg font-semibold text-card-foreground">Terjadi Kesalahan</h3>
                            <p className="mb-4 text-sm text-muted-foreground">{errorMessage}</p>
                            <div className="flex justify-end gap-2">
                                <Button variant="outline" onClick={() => setErrorOpen(false)}>
                                    Tutup
                                </Button>
                            </div>
                        </div>
                    </div>
                )}

                {/* Modal Validasi TACC */}
                <Dialog open={showTaccModal} onOpenChange={setShowTaccModal}>
                    <DialogContent className="max-w-xl">
                        <DialogHeader>
                            <DialogTitle>Validasi TACC Rules</DialogTitle>
                        </DialogHeader>
                        <div className="grid gap-3 py-4 grid-cols-2">
                            {/* Rule Type Selector */}
                            <div className="space-y-1">
                                <Label htmlFor="tacc-type" className="text-xs">Tipe Rule</Label>
                                <Select
                                    value={taccInputs.type || ''}
                                    onValueChange={(value) => setTaccInputs({
                                        ...taccInputs,
                                        type: value,
                                        operator: '',
                                        value: ''
                                    })}
                                >
                                    <SelectTrigger className="h-9">
                                        <SelectValue placeholder="Pilih" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="time">Time (Waktu)</SelectItem>
                                        <SelectItem value="age">Age (Umur)</SelectItem>
                                        <SelectItem value="complication">Complication</SelectItem>
                                        <SelectItem value="comorbidity">Comorbidity</SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>



                            {/* Value Input */}
                            <div className="space-y-1">
                                <Label htmlFor="tacc-value" className="text-xs">
                                    {taccInputs.type === 'time' ? 'Hari' :
                                        taccInputs.type === 'age' ? 'Tahun' : 'Kode ICD10'}
                                </Label>
                                {(taccInputs.type === 'complication' || taccInputs.type === 'comorbidity' || taccInputs.type === 'time' || taccInputs.type === 'age') ? (
                                    (() => {
                                        // Filter rules based on selected type
                                        const relevantRules = taccRules.filter(r => r.type === taccInputs.type);

                                        // If rules exist OR if it's Time/Age (strict select), restrict selection
                                        if (relevantRules.length > 0 || taccInputs.type === 'time' || taccInputs.type === 'age') {
                                            return (
                                                <Select
                                                    value={taccInputs.value || ''}
                                                    onValueChange={(value) => setTaccInputs({
                                                        ...taccInputs,
                                                        value: value
                                                    })}
                                                >
                                                    <SelectTrigger className="h-9">
                                                        <SelectValue placeholder="Pilih Opsi (Sesuai Rule)" />
                                                    </SelectTrigger>
                                                    <SelectContent>
                                                        {relevantRules.map((rule, idx) => {
                                                            let label = rule.value;
                                                            if (taccInputs.type === 'complication' || taccInputs.type === 'comorbidity') {
                                                                const icd = icd10List.find(i => i.kode === rule.value);
                                                                label = icd ? `${rule.value} - ${icd.nama}` : rule.value;
                                                            } else if (taccInputs.type === 'time') {
                                                                // Format time rule label widely used in BPJS: Operator|Value
                                                                const [op, val] = rule.value.split('|');
                                                                label = `${op} ${val} Hari`;
                                                            } else if (taccInputs.type === 'age') {
                                                                label = `>= ${rule.value} Tahun`;
                                                            }

                                                            return (
                                                                <SelectItem key={`${rule.value}-${idx}`} value={rule.value}>
                                                                    {label}
                                                                </SelectItem>
                                                            );
                                                        })}
                                                    </SelectContent>
                                                </Select>
                                            );
                                        }

                                        // If no specific rules (or "bebas pilih"), show normal inputs based on type
                                        if (taccInputs.type === 'complication' || taccInputs.type === 'comorbidity') {
                                            return (
                                                <Popover>
                                                    <PopoverTrigger asChild>
                                                        <Button
                                                            variant="outline"
                                                            role="combobox"
                                                            className="h-9 w-full justify-between font-normal"
                                                        >
                                                            <span className="truncate">
                                                                {taccInputs.value ? (() => {
                                                                    const selected = icd10List.find(icd => icd.kode === taccInputs.value);
                                                                    return selected ? `${selected.kode} - ${selected.nama}` : taccInputs.value;
                                                                })() : "Pilih ICD10"}
                                                            </span>
                                                            <i className="fas fa-chevron-down ml-2 h-4 w-4 shrink-0 opacity-50"></i>
                                                        </Button>
                                                    </PopoverTrigger>
                                                    <PopoverContent className="w-[250px] p-0">
                                                        <TooltipProvider>
                                                            <Command>
                                                                <CommandInput
                                                                    placeholder="Cari ICD10..."
                                                                    value={icd10Query}
                                                                    onValueChange={setIcd10Query}
                                                                    className="h-8"
                                                                />
                                                                <CommandList>
                                                                    <CommandEmpty>Tidak ada ICD10 ditemukan.</CommandEmpty>
                                                                    <CommandGroup>
                                                                        {limitedIcd10.map((icd: any) => (
                                                                            <Tooltip key={icd.kode}>
                                                                                <TooltipTrigger asChild>
                                                                                    <CommandItem
                                                                                        value={icd.kode}
                                                                                        onSelect={() => {
                                                                                            setTaccInputs({
                                                                                                ...taccInputs,
                                                                                                value: icd.kode
                                                                                            });
                                                                                            setIcd10Query('');
                                                                                        }}
                                                                                        className={`py-1.5 ${icd.kode === taccInputs.value ? 'bg-accent' : ''}`}
                                                                                    >
                                                                                        <div className="flex flex-col gap-0.5 w-full">
                                                                                            <div className="font-medium text-xs">{icd.kode}</div>
                                                                                            <div className="text-[10px] text-muted-foreground truncate">{icd.nama}</div>
                                                                                        </div>
                                                                                    </CommandItem>
                                                                                </TooltipTrigger>
                                                                                <TooltipContent side="right" className="max-w-xs">
                                                                                    <p className="text-xs font-semibold">{icd.kode}</p>
                                                                                    <p className="text-xs">{icd.nama}</p>
                                                                                </TooltipContent>
                                                                            </Tooltip>
                                                                        ))}
                                                                    </CommandGroup>
                                                                </CommandList>
                                                            </Command>
                                                        </TooltipProvider>
                                                    </PopoverContent>
                                                </Popover>
                                            );
                                        }

                                        // Fallback for independent Time/Age inputs
                                        return (
                                            <Input
                                                id="tacc-value"
                                                type="number"
                                                min="1"
                                                placeholder="..."
                                                value={taccInputs.value || ''}
                                                onChange={(e) => setTaccInputs({
                                                    ...taccInputs,
                                                    value: e.target.value
                                                })}
                                                className="h-9"
                                                disabled={!taccInputs.type || (taccInputs.type === 'time' && !taccInputs.operator)}
                                            />
                                        );
                                    })()
                                ) : (
                                    <Input
                                        id="tacc-value"
                                        type="number"
                                        min="1"
                                        placeholder="..."
                                        value={taccInputs.value || ''}
                                        onChange={(e) => setTaccInputs({
                                            ...taccInputs,
                                            value: e.target.value
                                        })}
                                        className="h-9"
                                        disabled={!taccInputs.type || (taccInputs.type === 'time' && !taccInputs.operator)}
                                    />
                                )}
                            </div>
                        </div>
                        <DialogFooter>
                            <Button
                                variant="ghost"
                                onClick={() => {
                                    setShowTaccModal(false);
                                    setTaccInputs({});
                                }}
                            >
                                Batal
                            </Button>
                            <Button onClick={handleTaccSubmit}>
                                <i className="fas fa-check mr-2"></i>
                                Validasi
                            </Button>
                        </DialogFooter>
                    </DialogContent>
                </Dialog>

                {/* Modal Konfirmasi Simpan */}
                <Dialog open={showConfirmModal} onOpenChange={setShowConfirmModal}>
                    <DialogContent>
                        <DialogHeader>
                            <DialogTitle>Konfirmasi Rujukan</DialogTitle>
                        </DialogHeader>
                        <div className="space-y-4">
                            <p className="text-sm text-muted-foreground">
                                Apakah Anda yakin Pasien harus di rujukan?
                            </p>
                        </div>
                        <DialogFooter>
                            <Button
                                variant="ghost"
                                onClick={() => setShowConfirmModal(false)}
                            >
                                Batal
                            </Button>
                            <Button
                                onClick={handleSimpan}
                            >
                                <i className="fas fa-save mr-2"></i>
                                Simpan
                            </Button>
                        </DialogFooter>
                    </DialogContent>
                </Dialog>
                <Card>
                    <CardHeader>
                        <CardTitle className="flex items-center justify-between">
                            <span>Pelayanan Rujuk</span>
                            {existingRujukan && (
                                <div className="flex items-center gap-2 text-sm text-green-600">
                                    <div className="w-2 h-2 bg-green-500 rounded-full"></div>
                                    <span>Data tersimpan di database</span>
                                </div>
                            )}
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        {/* Patient Information */}
                        <div className="mb-6 rounded-lg border border-border bg-card p-4">
                            <h3 className="mb-3 text-lg font-semibold text-card-foreground">Informasi Pasien</h3>
                            <div className="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
                                <div>
                                    <Label className="text-sm font-medium">Nomor RM</Label>
                                    <Input value={pelayanan.nomor_rm || ''} readOnly />
                                </div>
                                <div>
                                    <Label className="text-sm font-medium">Nama</Label>
                                    <Input value={pelayanan.nama || ''} readOnly />
                                </div>
                                <div>
                                    <Label className="text-sm font-medium">Nomor Rawat</Label>
                                    <Input value={pelayanan.nomor_register || ''} readOnly />
                                </div>
                                <div>
                                    <Label className="text-sm font-medium">Jenis Kelamin</Label>
                                    <Input value={pelayanan.jenis_kelamin || ''} readOnly />
                                </div>
                                <div>
                                    <Label className="text-sm font-medium">Penjamin</Label>
                                    <Input value={pelayanan.penjamin || ''} readOnly />
                                </div>
                                <div>
                                    <Label className="text-sm font-medium">Tanggal Lahir</Label>
                                    <Input value={pelayanan.tanggal_lahir || ''} readOnly />
                                </div>
                                <div>
                                    <Label className="text-sm font-medium">Umur</Label>
                                    <Input value={pelayanan.umur || ''} readOnly />
                                </div>
                                <div>
                                    <Label className="text-sm font-medium">Diagnosa</Label>
                                    <Input
                                        value={pelayanan.kode_icd10 && pelayanan.nama_icd10
                                            ? `(${pelayanan.kode_icd10}) ${pelayanan.nama_icd10}`
                                            : pelayanan.kode_icd10 || pelayanan.nama_icd10 || '-'
                                        }
                                        readOnly
                                        className="text-sm"
                                    />
                                </div>
                                <div className="hidden">
                                    <Input type="hidden" value={pelayanan.no_bpjs || ''} readOnly />
                                </div>
                            </div>
                        </div>

                        {/* Rujukan Form */}
                        <form onSubmit={handleSubmit}>
                            <Tabs value={activeTab} onValueChange={setActiveTab} className="w-full">
                                <TabsList className="grid w-full grid-cols-2">
                                    <TabsTrigger value="opsi-rujukan">Opsi Rujukan</TabsTrigger>
                                    <TabsTrigger value="detail-rujukan">Detail Rujukan</TabsTrigger>
                                </TabsList>

                                <TabsContent value="opsi-rujukan">
                                    <div className="mt-4 space-y-4">
                                        <div>
                                            <Label htmlFor="tujuan_rujukan">Tujuan Rujukan</Label>
                                            <Select
                                                value={formData.tujuan_rujukan}
                                                onValueChange={handleTujuanRujukanChange}
                                            >
                                                <SelectTrigger>
                                                    <SelectValue placeholder="Pilih Tujuan Rujukan" />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    <SelectItem value="vertikal">Vertikal</SelectItem>
                                                </SelectContent>
                                            </Select>
                                        </div>

                                        <div>
                                            <Label htmlFor="opsi_rujukan">Opsi Rujukan</Label>
                                            <Select
                                                value={formData.opsi_rujukan}
                                                onValueChange={(value) => handleInputChange('opsi_rujukan', value)}
                                                disabled={!formData.tujuan_rujukan}
                                            >
                                                <SelectTrigger>
                                                    <SelectValue placeholder="Pilih Opsi Rujukan" />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    {formData.tujuan_rujukan === 'vertikal' && (
                                                        <>
                                                            <SelectItem value="rujukan_khusus">Rujukan Khusus</SelectItem>
                                                            <SelectItem value="spesialis">Spesialis</SelectItem>
                                                        </>
                                                    )}
                                                </SelectContent>
                                            </Select>
                                        </div>

                                        <div className="flex justify-end">
                                            <Button type="button" onClick={() => setActiveTab('detail-rujukan')} disabled={!formData.opsi_rujukan}>
                                                Next
                                            </Button>
                                        </div>
                                    </div>
                                </TabsContent>

                                <TabsContent value="detail-rujukan">
                                    <div className="mt-4 space-y-6">
                                        {/* Rujukan Khusus */}
                                        {formData.opsi_rujukan === 'rujukan_khusus' && (
                                            <div className="space-y-4 rounded-lg border p-4">
                                                <h3 className="text-lg font-semibold">Rujukan Khusus</h3>

                                                {/* Tujuan dan Subspesialis Khusus - Side by Side */}
                                                <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                                    <div>
                                                        <Label htmlFor="igd_rujukan_khusus">Tujuan</Label>
                                                        <Select
                                                            value={formData.igd_rujukan_khusus}
                                                            onValueChange={(value) => handleInputChange('igd_rujukan_khusus', value)}
                                                        >
                                                            <SelectTrigger>
                                                                <SelectValue placeholder="Pilih Tujuan" />
                                                            </SelectTrigger>
                                                            <SelectContent>
                                                                <SelectItem value="IGD">IGD</SelectItem>
                                                                <SelectItem value="HDL">HDL</SelectItem>
                                                                <SelectItem value="JIW">JIW</SelectItem>
                                                                <SelectItem value="KLT">KLT</SelectItem>
                                                                <SelectItem value="PAR">PAR</SelectItem>
                                                                <SelectItem value="KEM">KEM</SelectItem>
                                                                <SelectItem value="RAT">RAT</SelectItem>
                                                                <SelectItem value="HIV">HIV</SelectItem>
                                                                <SelectItem value="THA">THA</SelectItem>
                                                                <SelectItem value="HEM">HEM</SelectItem>
                                                            </SelectContent>
                                                        </Select>
                                                    </div>

                                                    <div>
                                                        <Label htmlFor="subspesialis_khusus">Subspesialis Khusus</Label>
                                                        <Select
                                                            value={formData.subspesialis_khusus}
                                                            onValueChange={(value) => handleInputChange('subspesialis_khusus', value)}
                                                            disabled={!isSubspesialisKhususEnabled}
                                                        >
                                                            <SelectTrigger>
                                                                <SelectValue placeholder="Pilih Subspesialis Khusus" />
                                                            </SelectTrigger>
                                                            <SelectContent onCloseAutoFocus={(e) => e.preventDefault()}>
                                                                <div className="p-2">
                                                                    <div className="relative">
                                                                        <Search className="absolute top-1/2 left-2 h-4 w-4 -translate-y-1/2 transform text-muted-foreground" />
                                                                        <Input
                                                                            placeholder="Cari subspesialis berdasarkan kode atau nama..."
                                                                            value={subspesialisKhususQuery}
                                                                            onChange={(e) => setSubspesialisKhususQuery(e.target.value)}
                                                                            className="mb-2 pl-8"
                                                                            onKeyDown={(e) => e.stopPropagation()}
                                                                            onClick={(e) => e.stopPropagation()}
                                                                            onMouseDown={(e) => e.stopPropagation()}
                                                                        />
                                                                    </div>
                                                                    {subspesialisKhususQuery && (
                                                                        <div className="mb-2 flex items-center justify-between">
                                                                            <p className="text-xs text-muted-foreground">
                                                                                Ditemukan {subspesialisKhususOptions.length} subspesialis
                                                                            </p>
                                                                            <Button
                                                                                type="button"
                                                                                variant="ghost"
                                                                                size="sm"
                                                                                onClick={() => setSubspesialisKhususQuery('')}
                                                                                className="h-6 px-2 text-xs"
                                                                                onMouseDown={(e) => e.stopPropagation()}
                                                                            >
                                                                                Reset
                                                                            </Button>
                                                                        </div>
                                                                    )}
                                                                </div>
                                                                {limitedSubspesialisKhusus.map((item) => (
                                                                    <SelectItem key={item.kode} value={item.kode}>
                                                                        {item.nama}
                                                                    </SelectItem>
                                                                ))}
                                                            </SelectContent>
                                                        </Select>
                                                    </div>
                                                </div>

                                                {/* Tanggal Rujukan dengan Button Cari Provider dan Tujuan Rujukan - Side by Side */}
                                                <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                                    <div>
                                                        <Label htmlFor="tanggal_rujukan_khusus">Tanggal Rujukan</Label>
                                                        <div className="flex">
                                                            <Input
                                                                type="date"
                                                                id="tanggal_rujukan_khusus"
                                                                value={formData.tanggal_rujukan_khusus}
                                                                onChange={(e) => handleInputChange('tanggal_rujukan_khusus', e.target.value)}
                                                                className="rounded-r-none border-r-0 dark:[&::-webkit-calendar-picker-indicator]:invert"
                                                            />
                                                            <Button
                                                                type="button"
                                                                onClick={handleCariProviderKhusus}
                                                                size="icon"
                                                                className="rounded-l-none -ml-px bg-green-600 hover:bg-green-700 shrink-0"
                                                            >
                                                                <Search className="h-4 w-4" />
                                                            </Button>
                                                        </div>
                                                    </div>

                                                    <div>
                                                        <Label htmlFor="tujuan_rujukan_khusus">Tujuan Rujukan</Label>
                                                        <Select
                                                            value={formData.tujuan_rujukan_khusus}
                                                            onValueChange={(value) => {
                                                                handleInputChange('tujuan_rujukan_khusus', value);
                                                                // Simpan detail faskes yang dipilih
                                                                const selected = tujuanRujukanKhususOptions.find(item => item.kdppk === value);
                                                                if (selected) {
                                                                    setSelectedFaskesKhusus(selected);
                                                                }
                                                            }}
                                                        >
                                                            <SelectTrigger>
                                                                <SelectValue placeholder="Pilih Tujuan Rujukan">
                                                                    {formData.tujuan_rujukan_khusus && (() => {
                                                                        const selected = tujuanRujukanKhususOptions.find(item => item.kdppk === formData.tujuan_rujukan_khusus);
                                                                        return selected ? `${selected.nmppk} (${selected.kdppk})` : formData.tujuan_rujukan_khusus;
                                                                    })()}
                                                                </SelectValue>
                                                            </SelectTrigger>
                                                            <SelectContent className="max-w-2xl">
                                                                {tujuanRujukanKhususOptions.map((item) => (
                                                                    <SelectItem key={item.kdppk} value={item.kdppk} className="py-3">
                                                                        <div className="flex flex-col gap-2 w-full">
                                                                            {/* Header: Nama Faskes */}
                                                                            <div className="font-semibold text-sm">
                                                                                {item.nmppk}
                                                                            </div>
                                                                            <div className="text-xs text-muted-foreground">
                                                                                ID: {item.kdppk}
                                                                            </div>

                                                                            {/* Alamat */}
                                                                            {item.alamatPpk && (
                                                                                <div className="text-xs text-muted-foreground">
                                                                                    📍 {item.alamatPpk}
                                                                                </div>
                                                                            )}

                                                                            {/* Info Grid */}
                                                                            <div className="grid grid-cols-2 gap-x-4 gap-y-1 text-xs">
                                                                                {item.kelas && (
                                                                                    <div className="text-muted-foreground">
                                                                                        Kelas: <span className="font-medium text-foreground">{item.kelas}</span>
                                                                                    </div>
                                                                                )}
                                                                                {item.nmkc && (
                                                                                    <div className="text-muted-foreground">
                                                                                        Kec: <span className="font-medium text-foreground">{item.nmkc}</span>
                                                                                    </div>
                                                                                )}
                                                                                {item.distance && (
                                                                                    <div className="text-muted-foreground col-span-2">
                                                                                        Jarak: <span className="font-medium text-foreground">{(parseFloat(item.distance) / 1000).toFixed(2)} km</span>
                                                                                    </div>
                                                                                )}
                                                                            </div>

                                                                            {/* Jadwal */}
                                                                            {item.jadwal && (
                                                                                <div className="text-xs text-muted-foreground">
                                                                                    🕐 Jam: {item.jadwal}
                                                                                </div>
                                                                            )}

                                                                            {/* Kapasitas */}
                                                                            {item.kapasitas && item.jmlRujuk && (
                                                                                <div className="flex items-center gap-2 text-xs">
                                                                                    <span className="text-muted-foreground">
                                                                                        Kapasitas: <span className="font-medium text-foreground">{item.jmlRujuk}/{item.kapasitas}</span>
                                                                                    </span>
                                                                                    {item.persentase && (
                                                                                        <span className={`font-medium ${parseFloat(item.persentase) >= 80 ? 'text-red-600' : parseFloat(item.persentase) >= 50 ? 'text-yellow-600' : 'text-green-600'}`}>
                                                                                            ({item.persentase}%)
                                                                                        </span>
                                                                                    )}
                                                                                </div>
                                                                            )}
                                                                        </div>
                                                                    </SelectItem>
                                                                ))}
                                                            </SelectContent>
                                                        </Select>
                                                    </div>
                                                </div>
                                            </div>
                                        )}

                                        {/* Spesialis */}
                                        {formData.opsi_rujukan === 'spesialis' && (
                                            <div className="space-y-4 rounded-lg border p-4">
                                                <h3 className="text-lg font-semibold">Spesialis</h3>

                                                <div className="flex items-center space-x-2">
                                                    <input
                                                        type="checkbox"
                                                        id="aktifkan_sarana"
                                                        checked={formData.aktifkan_sarana}
                                                        onChange={(e) => handleAktifkanSaranaChange(e.target.checked)}
                                                        className="form-checkbox"
                                                    />
                                                    <Label htmlFor="aktifkan_sarana">Aktifkan Pilihan Sarana</Label>
                                                </div>

                                                {formData.aktifkan_sarana && (
                                                    <div>
                                                        <Label htmlFor="sarana">Sarana</Label>
                                                        <Select value={formData.sarana} onValueChange={(value) => handleInputChange('sarana', value)}>
                                                            <SelectTrigger>
                                                                <SelectValue placeholder="Pilih Sarana" />
                                                            </SelectTrigger>
                                                            <SelectContent onCloseAutoFocus={(e) => e.preventDefault()}>
                                                                <div className="p-2">
                                                                    <div className="relative">
                                                                        <Search className="absolute top-1/2 left-2 h-4 w-4 -translate-y-1/2 transform text-muted-foreground" />
                                                                        <Input
                                                                            placeholder="Cari sarana berdasarkan kode atau nama..."
                                                                            value={saranaQuery}
                                                                            onChange={(e) => setSaranaQuery(e.target.value)}
                                                                            className="mb-2 pl-8"
                                                                            onKeyDown={(e) => e.stopPropagation()}
                                                                            onClick={(e) => e.stopPropagation()}
                                                                            onMouseDown={(e) => e.stopPropagation()}
                                                                        />
                                                                    </div>
                                                                    {saranaQuery && (
                                                                        <div className="mb-2 flex items-center justify-between">
                                                                            <p className="text-xs text-muted-foreground">
                                                                                Ditemukan {saranaOptions.length} sarana
                                                                            </p>
                                                                            <Button
                                                                                type="button"
                                                                                variant="ghost"
                                                                                size="sm"
                                                                                onClick={() => setSaranaQuery('')}
                                                                                className="h-6 px-2 text-xs"
                                                                                onMouseDown={(e) => e.stopPropagation()}
                                                                            >
                                                                                Reset
                                                                            </Button>
                                                                        </div>
                                                                    )}
                                                                </div>
                                                                <SelectItem value="tidak ada">tidak ada</SelectItem>
                                                                {saranaOptions.length > 0 ? (
                                                                    saranaOptions.map((item, idx) => (
                                                                        <SelectItem key={`${item.kode}-${idx}`} value={item.kode}>
                                                                            <div className="flex flex-col">
                                                                                <div className="font-medium" title={item.nama}>
                                                                                    {item.nama.length > 40
                                                                                        ? `${item.nama.substring(0, 40)}...`
                                                                                        : item.nama}
                                                                                </div>
                                                                            </div>
                                                                        </SelectItem>
                                                                    ))
                                                                ) : (
                                                                    <div className="p-2 text-center text-muted-foreground">
                                                                        {saranaQuery ? 'Tidak ada sarana ditemukan' : 'Tidak ada data sarana'}
                                                                    </div>
                                                                )}
                                                            </SelectContent>
                                                        </Select>
                                                    </div>
                                                )}

                                                {/* Spesialis dan Sub Spesialis - Side by Side */}
                                                <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                                    <div>
                                                        <Label htmlFor="spesialis">Spesialis</Label>
                                                        <Select value={formData.spesialis} onValueChange={handleSpesialisChange}>
                                                            <SelectTrigger>
                                                                <SelectValue placeholder="Pilih Spesialis" />
                                                            </SelectTrigger>
                                                            <SelectContent onCloseAutoFocus={(e) => e.preventDefault()}>
                                                                <div className="p-2">
                                                                    <div className="relative">
                                                                        <Search className="absolute top-1/2 left-2 h-4 w-4 -translate-y-1/2 transform text-muted-foreground" />
                                                                        <Input
                                                                            placeholder="Cari spesialis berdasarkan kode atau nama..."
                                                                            value={spesialisQuery}
                                                                            onChange={(e) => setSpesialisQuery(e.target.value)}
                                                                            className="mb-2 pl-8"
                                                                            onKeyDown={(e) => e.stopPropagation()}
                                                                            onClick={(e) => e.stopPropagation()}
                                                                            onMouseDown={(e) => e.stopPropagation()}
                                                                        />
                                                                    </div>
                                                                    {spesialisQuery && (
                                                                        <div className="mb-2 flex items-center justify-between">
                                                                            <p className="text-xs text-muted-foreground">
                                                                                Ditemukan {spesialisOptions.length} spesialis
                                                                            </p>
                                                                            <Button
                                                                                type="button"
                                                                                variant="ghost"
                                                                                size="sm"
                                                                                onClick={() => setSpesialisQuery('')}
                                                                                className="h-6 px-2 text-xs"
                                                                                onMouseDown={(e) => e.stopPropagation()}
                                                                            >
                                                                                Reset
                                                                            </Button>
                                                                        </div>
                                                                    )}
                                                                </div>
                                                                {limitedSpesialis.map((item) => (
                                                                    <SelectItem key={item.kode} value={item.kode}>
                                                                        {item.nama}
                                                                    </SelectItem>
                                                                ))}
                                                            </SelectContent>
                                                        </Select>
                                                    </div>

                                                    <div>
                                                        <Label htmlFor="sub_spesialis">Sub Spesialis</Label>
                                                        <Select
                                                            value={formData.sub_spesialis}
                                                            onValueChange={(value) => handleInputChange('sub_spesialis', value)}
                                                            disabled={!formData.spesialis}
                                                        >
                                                            <SelectTrigger>
                                                                <SelectValue placeholder="Pilih Sub Spesialis" />
                                                            </SelectTrigger>
                                                            <SelectContent onCloseAutoFocus={(e) => e.preventDefault()}>
                                                                <div className="p-2">
                                                                    <div className="relative">
                                                                        <Search className="absolute top-1/2 left-2 h-4 w-4 -translate-y-1/2 transform text-muted-foreground" />
                                                                        <Input
                                                                            placeholder="Cari sub spesialis berdasarkan kode atau nama..."
                                                                            value={subSpesialisQuery}
                                                                            onChange={(e) => setSubSpesialisQuery(e.target.value)}
                                                                            className="mb-2 pl-8"
                                                                            onKeyDown={(e) => e.stopPropagation()}
                                                                            onClick={(e) => e.stopPropagation()}
                                                                            onMouseDown={(e) => e.stopPropagation()}
                                                                        />
                                                                    </div>
                                                                    {subSpesialisQuery && (
                                                                        <div className="mb-2 flex items-center justify-between">
                                                                            <p className="text-xs text-muted-foreground">
                                                                                Ditemukan {subSpesialisFilteredOptions.length} sub spesialis
                                                                            </p>
                                                                            <Button
                                                                                type="button"
                                                                                variant="ghost"
                                                                                size="sm"
                                                                                onClick={() => setSubSpesialisQuery('')}
                                                                                className="h-6 px-2 text-xs"
                                                                                onMouseDown={(e) => e.stopPropagation()}
                                                                            >
                                                                                Reset
                                                                            </Button>
                                                                        </div>
                                                                    )}
                                                                </div>
                                                                {limitedSubSpesialis.map((item) => (
                                                                    <SelectItem key={item.kode} value={item.kode}>
                                                                        {item.nama}
                                                                    </SelectItem>
                                                                ))}
                                                            </SelectContent>
                                                        </Select>
                                                    </div>
                                                </div>

                                                {/* Tanggal Rujukan dengan Button Cari Provider - Side by Side */}
                                                <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                                                    <div>
                                                        <Label htmlFor="tanggal_rujukan">Tanggal Rujukan</Label>
                                                        <div className="flex">
                                                            <Input
                                                                type="date"
                                                                id="tanggal_rujukan"
                                                                value={formData.tanggal_rujukan}
                                                                onChange={(e) => handleInputChange('tanggal_rujukan', e.target.value)}
                                                                className="rounded-r-none border-r-0 dark:[&::-webkit-calendar-picker-indicator]:invert"
                                                            />
                                                            <Button
                                                                type="button"
                                                                onClick={handleCariProviderSpesialis}
                                                                size="icon"
                                                                className="rounded-l-none -ml-px bg-green-600 hover:bg-green-700 shrink-0"
                                                            >
                                                                <Search className="h-4 w-4" />
                                                            </Button>
                                                        </div>
                                                    </div>

                                                    <div>
                                                        <Label htmlFor="tujuan_rujukan_spesialis">Tujuan Rujukan</Label>
                                                        <Select
                                                            value={formData.tujuan_rujukan_spesialis}
                                                            onValueChange={(value) => {
                                                                handleInputChange('tujuan_rujukan_spesialis', value);
                                                                // Simpan detail faskes yang dipilih
                                                                const selected = tujuanRujukanSpesialisOptions.find(item => item.kdppk === value);
                                                                if (selected) {
                                                                    setSelectedFaskesSpesialis(selected);
                                                                }
                                                            }}
                                                        >
                                                            <SelectTrigger>
                                                                <SelectValue placeholder="Pilih Tujuan Rujukan">
                                                                    {formData.tujuan_rujukan_spesialis && (() => {
                                                                        const selected = tujuanRujukanSpesialisOptions.find(item => item.kdppk === formData.tujuan_rujukan_spesialis);
                                                                        return selected ? `${selected.nmppk} (${selected.kdppk})` : formData.tujuan_rujukan_spesialis;
                                                                    })()}
                                                                </SelectValue>
                                                            </SelectTrigger>
                                                            <SelectContent className="max-w-2xl">
                                                                {tujuanRujukanSpesialisOptions.map((item) => (
                                                                    <SelectItem key={item.kdppk} value={item.kdppk} className="py-3">
                                                                        <div className="flex flex-col gap-2 w-full">
                                                                            {/* Header: Nama Faskes */}
                                                                            <div className="font-semibold text-sm">
                                                                                {item.nmppk}
                                                                            </div>
                                                                            <div className="text-xs text-muted-foreground">
                                                                                ID: {item.kdppk}
                                                                            </div>

                                                                            {/* Alamat */}
                                                                            {item.alamatPpk && (
                                                                                <div className="text-xs text-muted-foreground">
                                                                                    📍 {item.alamatPpk}
                                                                                </div>
                                                                            )}

                                                                            {/* Info Grid */}
                                                                            <div className="grid grid-cols-2 gap-x-4 gap-y-1 text-xs">
                                                                                {item.kelas && (
                                                                                    <div className="text-muted-foreground">
                                                                                        Kelas: <span className="font-medium text-foreground">{item.kelas}</span>
                                                                                    </div>
                                                                                )}
                                                                                {item.nmkc && (
                                                                                    <div className="text-muted-foreground">
                                                                                        Kec: <span className="font-medium text-foreground">{item.nmkc}</span>
                                                                                    </div>
                                                                                )}
                                                                                {item.distance && (
                                                                                    <div className="text-muted-foreground col-span-2">
                                                                                        Jarak: <span className="font-medium text-foreground">{(parseFloat(item.distance) / 1000).toFixed(2)} km</span>
                                                                                    </div>
                                                                                )}
                                                                            </div>

                                                                            {/* Jadwal */}
                                                                            {item.jadwal && (
                                                                                <div className="text-xs text-muted-foreground">
                                                                                    🕐 Jam: {item.jadwal}
                                                                                </div>
                                                                            )}

                                                                            {/* Kapasitas */}
                                                                            {item.kapasitas && item.jmlRujuk && (
                                                                                <div className="flex items-center gap-2 text-xs">
                                                                                    <span className="text-muted-foreground">
                                                                                        Kapasitas: <span className="font-medium text-foreground">{item.jmlRujuk}/{item.kapasitas}</span>
                                                                                    </span>
                                                                                    {item.persentase && (
                                                                                        <span className={`font-medium ${parseFloat(item.persentase) >= 80 ? 'text-red-600' : parseFloat(item.persentase) >= 50 ? 'text-yellow-600' : 'text-green-600'}`}>
                                                                                            ({item.persentase}%)
                                                                                        </span>
                                                                                    )}
                                                                                </div>
                                                                            )}
                                                                        </div>
                                                                    </SelectItem>
                                                                ))}
                                                            </SelectContent>
                                                        </Select>
                                                    </div>
                                                </div>
                                            </div>
                                        )}



                                        <div className="flex justify-between">
                                            <Button type="button" variant="outline" onClick={() => setActiveTab('opsi-rujukan')}>
                                                Previous
                                            </Button>
                                            <Button type="submit">Submit</Button>
                                        </div>
                                    </div>
                                </TabsContent>
                            </Tabs>
                        </form>
                    </CardContent>
                </Card>
            </div>
            <Toaster position="top-right" />
        </AppLayout>
    );
}