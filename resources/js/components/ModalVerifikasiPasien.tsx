import { Button } from '@/components/ui/button';
import { Calendar } from '@/components/ui/calendar';
import { Checkbox } from '@/components/ui/checkbox';
import { Dialog, DialogContent, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import LaravoltIndonesiaExample from '@/components/LaravoltIndonesiaExample';
import { ChevronDown, RefreshCcw, User } from 'lucide-react';
import { useState, useEffect } from 'react';
import { router } from '@inertiajs/react';
import { toast } from 'sonner';

interface Pasien {
    id: number;
    no_rm: string;
    nik?: string;
    nama: string;
    no_bpjs?: string;
    tempat_lahir?: string;
    tanggal_lahir: string;
    alamat?: string;
    telepon?: string;
    verifikasi?: number;
    rt?: string;
    rw?: string;
    kode_pos?: string;
    provinsi_kode?: string;
    kabupaten_kode?: string;
    kecamatan_kode?: string;
    desa_kode?: string;
    seks?: string;
    goldar?: string;
    goldar_relation?: { id: number; nama: string; rhesus: string };
    pernikahan?: string;
    kewarganegaraan?: string;
    agama?: string;
    pendidikan?: string;
    pekerjaan?: string;
    suku?: string;
    bangsa?: string;
    bahasa?: string;
    kode_ihs?: string;
    jenis_peserta_bpjs?: string;
    kelas_bpjs?: string;
    provide?: string;
    kodeprovide?: string;
    hubungan_keluarga?: string;
    tgl_exp_bpjs?: string;
    penjamin_2_nama?: string;
    penjamin_2_no?: string;
    penjamin_3_nama?: string;
    penjamin_3_no?: string;
    pst_prol?: string;
    pst_prb?: string;
}

interface ModalVerifikasiPasienProps {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    pasien: Pasien | null;
    provinsi: Array<{ id: number; name: string; code: string }>;
    kelamin: Array<{ id: number; nama: string }>;
    goldar: Array<{ id: number; nama: string; rhesus: string }>;
    pernikahan: Array<{ id: number; nama: string }>;
    agama: Array<{ id: number; nama: string }>;
    pendidikan: Array<{ id: number; nama: string }>;
    pekerjaan: Array<{ id: number; name: string }>;
    suku: Array<{ id: number; nama: string }>;
    bangsa: Array<{ id: number; nama: string }>;
    bahasa: Array<{ id: number; nama: string }>;
    asuransi: Array<{ id: number; nama: string }>;
    onSuccess?: () => void;
}

const steps = [
    { id: 1, label: 'Data Pribadi' },
    { id: 2, label: 'Alamat & BPJS' },
    { id: 3, label: 'Penjamin Tambahan' },
];

export default function ModalVerifikasiPasien({
    open,
    onOpenChange,
    pasien,
    provinsi,
    kelamin,
    goldar,
    pernikahan,
    agama,
    pendidikan,
    pekerjaan,
    suku,
    bangsa,
    bahasa,
    asuransi,
    onSuccess,
}: ModalVerifikasiPasienProps) {
    const [currentStep, setCurrentStep] = useState(1);
    const [previewImage, setPreviewImage] = useState<string | null>(null);
    const [openCalendar, setOpenCalendar] = useState(false);
    const [date, setDate] = useState<Date | undefined>(undefined);
    const [openBpjs, setOpenBpjs] = useState(false);
    const [isSyncing, setIsSyncing] = useState(false);

    const [formLengkapi, setFormLengkapi] = useState({
        nomor_rm: '',
        nama: '',
        nik: '',
        tempat_lahir: '',
        tanggal_lahir: '',
        provinsi: '',
        kabupaten: '',
        kecamatan: '',
        desa: '',
        rt: '',
        rw: '',
        kode_pos: '',
        alamat: '',
        noka: '',
        noihs: '',
        jenis_kartu: '',
        kelas: '',
        provide: '',
        kodeprovide: '',
        hubungan_keluarga: '',
        tgl_exp_bpjs: '',
        seks: '',
        goldar: '',
        pernikahan: '',
        kewarganegaraan: '',
        agama: '',
        pendidikan: '',
        status_kerja: '',
        telepon: '',
        suku: '',
        bangsa: '',
        bahasa: '',
        penjamin_2: '',
        penjamin_2_info: '',
        penjamin_3: '',
        penjamin_3_info: '',
        aktif_penjamin_2: false,
        aktif_penjamin_3: false,
        profile_image: null as File | null,
        pst_prol: '',
        pst_prb: '',
    });

    const resolveIdByValue = (list: Array<{ id: number; nama?: string; name?: string }>, value?: string | number) => {
        if (!value) return '';
        const normalized = value.toString().trim().toLowerCase();

        const byId = list.find((i) => i.id.toString() === normalized || i.id.toString() === value.toString());
        if (byId) return byId.id.toString();

        const byName = list.find((i) => {
            const itemName = i.nama || i.name || '';
            return itemName && itemName.toString().trim().toLowerCase() === normalized;
        });
        return byName ? byName.id.toString() : value.toString();
    };

    useEffect(() => {
        if (pasien && open && kelamin.length > 0) {
            setFormLengkapi({
                nomor_rm: pasien.no_rm,
                nama: pasien.nama,
                nik: pasien.nik || '',
                tempat_lahir: pasien.tempat_lahir || '',
                tanggal_lahir: pasien.tanggal_lahir || '',
                provinsi: pasien.provinsi_kode || '',
                kabupaten: pasien.kabupaten_kode || '',
                kecamatan: pasien.kecamatan_kode || '',
                desa: pasien.desa_kode || '',
                rt: pasien.rt || '',
                rw: pasien.rw || '',
                kode_pos: pasien.kode_pos || '',
                alamat: pasien.alamat || '',
                noka: pasien.no_bpjs || '',
                noihs: pasien.kode_ihs || '',
                jenis_kartu: pasien.jenis_peserta_bpjs || '',
                kelas: pasien.kelas_bpjs || '',
                provide: pasien.provide || '',
                kodeprovide: pasien.kodeprovide || '',
                hubungan_keluarga: pasien.hubungan_keluarga || '',
                tgl_exp_bpjs: pasien.tgl_exp_bpjs || '',
                seks: resolveIdByValue(kelamin, pasien.seks),
                goldar: pasien.goldar_relation ? pasien.goldar_relation.id.toString() : resolveIdByValue(goldar, pasien.goldar),
                pernikahan: resolveIdByValue(pernikahan, pasien.pernikahan),
                kewarganegaraan: pasien.kewarganegaraan || '',
                agama: resolveIdByValue(agama, pasien.agama),
                pendidikan: resolveIdByValue(pendidikan, pasien.pendidikan),
                status_kerja: resolveIdByValue(pekerjaan, pasien.pekerjaan),
                telepon: pasien.telepon || '',
                suku: resolveIdByValue(suku, pasien.suku),
                bangsa: resolveIdByValue(bangsa, pasien.bangsa),
                bahasa: resolveIdByValue(bahasa, pasien.bahasa),
                penjamin_2: pasien.penjamin_2_nama || '',
                penjamin_2_info: pasien.penjamin_2_no || '',
                penjamin_3: pasien.penjamin_3_nama || '',
                penjamin_3_info: pasien.penjamin_3_no || '',
                aktif_penjamin_2: !!pasien.penjamin_2_nama,
                aktif_penjamin_3: !!pasien.penjamin_3_nama,
                profile_image: null,
                pst_prol: pasien.pst_prol || '',
                pst_prb: pasien.pst_prb || '',
            });

            if (pasien.tanggal_lahir) {
                setDate(new Date(pasien.tanggal_lahir));
            }
        }
    }, [pasien, open, kelamin, goldar, pernikahan, agama, pendidikan, pekerjaan, suku, bangsa, bahasa]);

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

                    toast.success('Data BPJS berhasil disinkronkan! Mengecek Satu Sehat...');

                    // ---- START SEQUENTIAL SATU SEHAT SYNC ----
                    const nikForIhs = bpjsData.noKTP || formLengkapi.nik;
                    if (nikForIhs && nikForIhs.length === 16) {
                        try {
                            console.log('NIK used for IHS:', nikForIhs);
                            const responseIhs = await fetch(`/api/get_peserta_satu_sehat/${nikForIhs}`);
                            const resultIhs = await responseIhs.json();
                            console.log('IHS Result:', resultIhs);
                            if (resultIhs.data) {
                                setFormLengkapi((prev) => ({
                                    ...prev,
                                    noihs: resultIhs.data,
                                }));
                                toast.success(`IHS Ditemukan: ${resultIhs.data}`);
                            } else {
                                toast.warning('Data IHS tidak ditemukan di Satu Sehat');
                            }
                        } catch (errorIhs) {
                            console.error('Error fetching IHS:', errorIhs);
                            toast.error('Gagal mengambil data Satu Sehat');
                        }
                    } else {
                        toast.warning('NIK tidak valid untuk cek Satu Sehat, lewati.');
                    }
                    // ---- END SEQUENTIAL SATU SEHAT SYNC ----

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

    const nextStep = () => {
        if (currentStep < steps.length) {
            setCurrentStep(currentStep + 1);
        }
    };

    const prevStep = () => {
        if (currentStep > 1) {
            setCurrentStep(currentStep - 1);
        }
    };

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();

        const formData = new FormData();
        Object.entries(formLengkapi).forEach(([key, value]) => {
            if (key === 'profile_image' && value instanceof File) {
                formData.append(key, value);
            } else if (key !== 'profile_image' && value !== null) {
                if (key === 'aktif_penjamin_2' || key === 'aktif_penjamin_3') {
                    formData.append(key, value ? '1' : '0');
                } else {
                    formData.append(key, value.toString());
                }
            }
        });

        router.post('/pasien/verifikasi', formData, {
            onSuccess: (page) => {
                toast.success('Data pasien berhasil diverifikasi');
                onOpenChange(false);
                setCurrentStep(1);

                // Trigger signature modal after successful verification
                if (onSuccess) onSuccess();
            },
            onError: (errors) => {
                toast.error('Terjadi kesalahan saat memverifikasi data');
                console.error(errors);
            },
        });
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent aria-describedby={undefined} className="w-[70vw] !max-w-5xl rounded-lg max-h-[90vh] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>Lengkapi Data Pasien</DialogTitle>
                </DialogHeader>

                {/* Step Indicator */}
                <div className="px-4 py-3">
                    <div className="flex items-center justify-center">
                        <div className="flex items-center space-x-6">
                            {steps.map((step, idx, arr) => (
                                <div key={step.id} className="flex items-center">
                                    <div
                                        className={`flex items-center transition-colors ${currentStep >= step.id ? 'text-blue-600 dark:text-blue-400' : 'text-gray-400 dark:text-gray-500'
                                            }`}
                                    >
                                        <div
                                            className={`flex h-8 w-8 items-center justify-center rounded-full border-2 transition-all ${currentStep >= step.id
                                                ? 'border-blue-600 bg-blue-600 text-white dark:border-blue-500 dark:bg-blue-500'
                                                : 'border-gray-300 text-gray-400 dark:border-gray-600 dark:text-gray-500'
                                                }`}
                                        >
                                            {step.id}
                                        </div>
                                        <span className="ml-2 text-sm font-medium">{step.label}</span>
                                    </div>

                                    {idx < arr.length - 1 && (
                                        <div
                                            className={`mx-3 h-0.5 w-12 transition-colors ${currentStep > step.id ? 'bg-blue-600 dark:bg-blue-500' : 'bg-gray-300 dark:bg-gray-600'
                                                }`}
                                        />
                                    )}
                                </div>
                            ))}
                        </div>
                    </div>
                </div>

                {/* Step Content */}
                <form className="space-y-4 p-4" onSubmit={handleSubmit}>
                    {/* STEP 1: Data Pribadi */}
                    {currentStep === 1 && (
                        <div className="space-y-6">
                            <div className="flex flex-col gap-6 lg:flex-row">
                                {/* Left Column - Profile & Basic Info */}
                                <div className="space-y-4 lg:w-1/3">
                                    {/* Profile Image */}
                                    <div className="flex flex-col items-center">
                                        <div className="flex h-24 w-24 items-center justify-center overflow-hidden rounded-lg border-2 border-dashed">
                                            {previewImage ? (
                                                <img src={previewImage} alt="Preview" className="h-full w-full object-cover" />
                                            ) : (
                                                <div className="text-center">
                                                    <input
                                                        type="file"
                                                        accept="image/*"
                                                        onChange={handleImageChange}
                                                        className="hidden"
                                                        id="profile-image"
                                                    />
                                                    <label htmlFor="profile-image" className="cursor-pointer">
                                                        <div className="mx-auto mb-2 flex h-12 w-12 items-center justify-center rounded-full bg-muted">
                                                            <User className="h-6 w-6 text-muted-foreground" />
                                                        </div>
                                                        <p className="text-xs text-muted-foreground">Upload Foto</p>
                                                    </label>
                                                </div>
                                            )}
                                        </div>
                                    </div>

                                    {/* Basic Info */}
                                    <div className="space-y-3">
                                        <div>
                                            <Label htmlFor="nama">Nama Lengkap</Label>
                                            <Input id="nama" value={formLengkapi.nama} readOnly />
                                        </div>

                                        <div>
                                            <Label htmlFor="nik">NIK</Label>
                                            <Input
                                                id="nik"
                                                value={formLengkapi.nik}
                                                onChange={(e) => setFormLengkapi((prev) => ({ ...prev, nik: e.target.value }))}
                                                placeholder="Masukkan NIK"
                                            />
                                        </div>

                                        <div className="grid grid-cols-2 gap-3">
                                            <div>
                                                <Label htmlFor="tempat-lahir">Tempat Lahir</Label>
                                                <Input
                                                    id="tempat-lahir"
                                                    value={formLengkapi.tempat_lahir}
                                                    onChange={(e) =>
                                                        setFormLengkapi((prev) => ({
                                                            ...prev,
                                                            tempat_lahir: e.target.value,
                                                        }))
                                                    }
                                                    placeholder="Kota kelahiran"
                                                />
                                            </div>
                                            <div>
                                                <Label htmlFor="tgl-lahir">Tanggal Lahir</Label>
                                                <Popover open={openCalendar} onOpenChange={setOpenCalendar}>
                                                    <PopoverTrigger asChild>
                                                        <Button variant="outline" id="tgl-lahir" className="w-full justify-between">
                                                            {date
                                                                ? date.toLocaleDateString('id-ID', {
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
                                                            selected={date}
                                                            captionLayout="dropdown"
                                                            fromYear={1900}
                                                            toYear={new Date().getFullYear()}
                                                            onSelect={(selectedDate) => {
                                                                setDate(selectedDate);
                                                                setFormLengkapi((prev) => ({
                                                                    ...prev,
                                                                    tanggal_lahir: selectedDate
                                                                        ? selectedDate.toISOString().split('T')[0]
                                                                        : '',
                                                                }));
                                                                setOpenCalendar(false);
                                                            }}
                                                        />
                                                    </PopoverContent>
                                                </Popover>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {/* Right Column - Personal Details */}
                                <div className="lg:w-2/3 lg:border-l lg:pl-6">
                                    <h6 className="mb-4 text-base font-semibold">Informasi Pribadi</h6>

                                    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                        {/* Jenis Kelamin */}
                                        <div>
                                            <Label htmlFor="seks">Jenis Kelamin</Label>
                                            <Select
                                                value={formLengkapi.seks}
                                                onValueChange={(value) => setFormLengkapi((prev) => ({ ...prev, seks: value }))}
                                            >
                                                <SelectTrigger id="seks">
                                                    <SelectValue placeholder="Pilih Jenis Kelamin" />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    {kelamin.map((k) => (
                                                        <SelectItem key={k.id} value={k.id.toString()}>
                                                            {k.nama}
                                                        </SelectItem>
                                                    ))}
                                                </SelectContent>
                                            </Select>
                                        </div>

                                        {/* Golongan Darah */}
                                        <div>
                                            <Label htmlFor="goldar">Golongan Darah</Label>
                                            <Select
                                                value={formLengkapi.goldar}
                                                onValueChange={(value) => setFormLengkapi((prev) => ({ ...prev, goldar: value }))}
                                            >
                                                <SelectTrigger id="goldar">
                                                    <SelectValue placeholder="Pilih Golongan Darah" />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    {goldar && goldar.length > 0 ? (
                                                        goldar.map((g) => {
                                                            const displayText = g.rhesus === 'Tidak Ada' ? g.nama : `${g.nama}${g.rhesus}`;
                                                            return (
                                                                <SelectItem key={g.id} value={g.id.toString()}>
                                                                    {displayText}
                                                                </SelectItem>
                                                            );
                                                        })
                                                    ) : (
                                                        <SelectItem value="no-data" disabled>
                                                            Tidak ada data golongan darah
                                                        </SelectItem>
                                                    )}
                                                </SelectContent>
                                            </Select>
                                        </div>

                                        {/* Status Pernikahan */}
                                        <div>
                                            <Label htmlFor="pernikahan">Status Pernikahan</Label>
                                            <Select
                                                value={formLengkapi.pernikahan}
                                                onValueChange={(value) => setFormLengkapi((prev) => ({ ...prev, pernikahan: value }))}
                                            >
                                                <SelectTrigger id="pernikahan">
                                                    <SelectValue placeholder="Pilih Status" />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    {pernikahan.map((p) => (
                                                        <SelectItem key={p.id} value={p.id.toString()}>
                                                            {p.nama}
                                                        </SelectItem>
                                                    ))}
                                                </SelectContent>
                                            </Select>
                                        </div>

                                        {/* Kewarganegaraan */}
                                        <div>
                                            <Label htmlFor="kewarganegaraan">Kewarganegaraan</Label>
                                            <Select
                                                value={formLengkapi.kewarganegaraan}
                                                onValueChange={(value) => setFormLengkapi((prev) => ({ ...prev, kewarganegaraan: value }))}
                                            >
                                                <SelectTrigger id="kewarganegaraan">
                                                    <SelectValue placeholder="Pilih Kewarganegaraan" />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    <SelectItem value="wni">WNI</SelectItem>
                                                    <SelectItem value="wna">WNA</SelectItem>
                                                </SelectContent>
                                            </Select>
                                        </div>

                                        {/* Agama */}
                                        <div>
                                            <Label htmlFor="agama">Agama</Label>
                                            <Select
                                                value={formLengkapi.agama}
                                                onValueChange={(value) => setFormLengkapi((prev) => ({ ...prev, agama: value }))}
                                            >
                                                <SelectTrigger id="agama">
                                                    <SelectValue placeholder="Pilih Agama" />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    {agama.map((a) => (
                                                        <SelectItem key={a.id} value={a.id.toString()}>
                                                            {a.nama}
                                                        </SelectItem>
                                                    ))}
                                                </SelectContent>
                                            </Select>
                                        </div>

                                        {/* Pendidikan */}
                                        <div>
                                            <Label htmlFor="pendidikan">Pendidikan</Label>
                                            <Select
                                                value={formLengkapi.pendidikan}
                                                onValueChange={(value) => setFormLengkapi((prev) => ({ ...prev, pendidikan: value }))}
                                            >
                                                <SelectTrigger id="pendidikan">
                                                    <SelectValue placeholder="Pilih Pendidikan" />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    {pendidikan.map((p) => (
                                                        <SelectItem key={p.id} value={p.id.toString()}>
                                                            {p.nama}
                                                        </SelectItem>
                                                    ))}
                                                </SelectContent>
                                            </Select>
                                        </div>

                                        {/* Pekerjaan */}
                                        <div>
                                            <Label htmlFor="pekerjaan">Pekerjaan</Label>
                                            <Select
                                                value={formLengkapi.status_kerja}
                                                onValueChange={(value) => setFormLengkapi((prev) => ({ ...prev, status_kerja: value }))}
                                            >
                                                <SelectTrigger id="pekerjaan">
                                                    <SelectValue placeholder="Pilih Pekerjaan" />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    {pekerjaan.map((p) => (
                                                        <SelectItem key={p.id} value={p.id.toString()}>
                                                            {p.name}
                                                        </SelectItem>
                                                    ))}
                                                </SelectContent>
                                            </Select>
                                        </div>

                                        {/* Telepon */}
                                        <div>
                                            <Label htmlFor="telepon">Telepon</Label>
                                            <Input
                                                id="telepon"
                                                value={formLengkapi.telepon}
                                                onChange={(e) =>
                                                    setFormLengkapi((prev) => ({
                                                        ...prev,
                                                        telepon: e.target.value,
                                                    }))
                                                }
                                                placeholder="Nomor telepon"
                                            />
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    )}

                    {/* STEP 2: Alamat & BPJS */}
                    {currentStep === 2 && (
                        <div className="flex">
                            {/* Left Column - Address */}
                            <div className="w-1/2 space-y-4 pr-5">
                                <div>
                                    <h3 className="mb-3 text-base font-semibold">Alamat Lengkap</h3>
                                    <div className="space-y-3">
                                        <LaravoltIndonesiaExample
                                            key={`wilayah-${formLengkapi.provinsi}-${formLengkapi.kabupaten}-${formLengkapi.kecamatan}-${formLengkapi.desa}-${open ? 1 : 0}`}
                                            provinces={provinsi}
                                            selectedProvince={formLengkapi.provinsi}
                                            selectedRegency={formLengkapi.kabupaten}
                                            selectedDistrict={formLengkapi.kecamatan}
                                            selectedVillage={formLengkapi.desa}
                                            onProvinceChange={(value) =>
                                                setFormLengkapi((prev) => ({
                                                    ...prev,
                                                    provinsi: value,
                                                    kabupaten: '',
                                                    kecamatan: '',
                                                    desa: '',
                                                }))
                                            }
                                            onRegencyChange={(value) =>
                                                setFormLengkapi((prev) => ({
                                                    ...prev,
                                                    kabupaten: value,
                                                    kecamatan: '',
                                                    desa: '',
                                                }))
                                            }
                                            onDistrictChange={(value) =>
                                                setFormLengkapi((prev) => ({
                                                    ...prev,
                                                    kecamatan: value,
                                                    desa: '',
                                                }))
                                            }
                                            onVillageChange={(value) => setFormLengkapi((prev) => ({ ...prev, desa: value }))}
                                        />

                                        <div className="grid grid-cols-3 gap-3">
                                            <div>
                                                <Label>RT</Label>
                                                <Input
                                                    value={formLengkapi.rt}
                                                    onChange={(e) => setFormLengkapi((prev) => ({ ...prev, rt: e.target.value }))}
                                                    placeholder="000"
                                                />
                                            </div>
                                            <div>
                                                <Label>RW</Label>
                                                <Input
                                                    value={formLengkapi.rw}
                                                    onChange={(e) => setFormLengkapi((prev) => ({ ...prev, rw: e.target.value }))}
                                                    placeholder="000"
                                                />
                                            </div>
                                            <div>
                                                <Label>Kode Pos</Label>
                                                <Input
                                                    value={formLengkapi.kode_pos}
                                                    onChange={(e) =>
                                                        setFormLengkapi((prev) => ({
                                                            ...prev,
                                                            kode_pos: e.target.value,
                                                        }))
                                                    }
                                                    placeholder="12345"
                                                />
                                            </div>
                                        </div>

                                        <div>
                                            <Label>Alamat Lengkap</Label>
                                            <Textarea
                                                value={formLengkapi.alamat}
                                                onChange={(e) => setFormLengkapi((prev) => ({ ...prev, alamat: e.target.value }))}
                                                rows={3}
                                                placeholder="Jalan, Gang, Nama Gedung, dll"
                                            />
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {/* Right Column - BPJS */}
                            <div className="w-1/2 border-l pl-5">
                                <h3 className="mb-3 text-base font-semibold">Informasi BPJS</h3>
                                <div className="grid grid-cols-2 gap-3">
                                    <div>
                                        <Label>Nomor BPJS</Label>
                                        <Input
                                            value={formLengkapi.noka}
                                            onChange={(e) => setFormLengkapi((prev) => ({ ...prev, noka: e.target.value }))}
                                            placeholder="0000000000000"
                                        />
                                    </div>
                                    <div>
                                        <Label>Nomor IHS</Label>
                                        <Input
                                            value={formLengkapi.noihs}
                                            onChange={(e) => setFormLengkapi((prev) => ({ ...prev, noihs: e.target.value }))}
                                            placeholder="P000000000000"
                                        />
                                    </div>
                                    <div>
                                        <Label>Jenis Peserta</Label>
                                        <Input
                                            value={formLengkapi.jenis_kartu}
                                            onChange={(e) =>
                                                setFormLengkapi((prev) => ({
                                                    ...prev,
                                                    jenis_kartu: e.target.value,
                                                }))
                                            }
                                            placeholder="PBI/Non PBI"
                                        />
                                    </div>
                                    <div>
                                        <Label>Kelas BPJS</Label>
                                        <Input
                                            value={formLengkapi.kelas}
                                            onChange={(e) => setFormLengkapi((prev) => ({ ...prev, kelas: e.target.value }))}
                                            placeholder="I/II/III"
                                        />
                                    </div>
                                    <div>
                                        <Label>Nama Faskes</Label>
                                        <Input
                                            value={formLengkapi.provide}
                                            onChange={(e) => setFormLengkapi((prev) => ({ ...prev, provide: e.target.value }))}
                                            placeholder="Nama Puskesmas/Klinik"
                                        />
                                    </div>
                                    <div>
                                        <Label>Kode Faskes</Label>
                                        <Input
                                            value={formLengkapi.kodeprovide}
                                            onChange={(e) =>
                                                setFormLengkapi((prev) => ({
                                                    ...prev,
                                                    kodeprovide: e.target.value,
                                                }))
                                            }
                                            placeholder="Kode Faskes"
                                        />
                                    </div>
                                    <div>
                                        <Label>Hubungan Keluarga Peserta</Label>
                                        <Input
                                            value={formLengkapi.hubungan_keluarga}
                                            onChange={(e) =>
                                                setFormLengkapi((prev) => ({
                                                    ...prev,
                                                    hubungan_keluarga: e.target.value,
                                                }))
                                            }
                                            placeholder="Anak/Istri/Suami"
                                        />
                                    </div>
                                    <div>
                                        <Label htmlFor="masa-berlaku">Masa Berlaku</Label>
                                        <Popover open={openBpjs} onOpenChange={setOpenBpjs}>
                                            <PopoverTrigger asChild>
                                                <Button variant="outline" id="masa-berlaku" className="w-full justify-between">
                                                    {formLengkapi.tgl_exp_bpjs ? formLengkapi.tgl_exp_bpjs : 'Pilih tanggal'}
                                                    <ChevronDown className="h-4 w-4 opacity-50" />
                                                </Button>
                                            </PopoverTrigger>
                                            <PopoverContent className="w-auto overflow-hidden p-0" align="start">
                                                <Calendar
                                                    mode="single"
                                                    fromYear={1950}
                                                    toYear={new Date().getFullYear() + 50}
                                                    selected={formLengkapi.tgl_exp_bpjs ? new Date(formLengkapi.tgl_exp_bpjs) : undefined}
                                                    captionLayout="dropdown"
                                                    onSelect={(selectedDate) => {
                                                        setFormLengkapi((prev) => ({
                                                            ...prev,
                                                            tgl_exp_bpjs: selectedDate ? selectedDate.toISOString().split('T')[0] : '',
                                                        }));
                                                        setOpenBpjs(false);
                                                    }}
                                                />
                                            </PopoverContent>
                                        </Popover>
                                    </div>
                                    <div>
                                        <Label>Pst Prol</Label>
                                        <Input
                                            value={formLengkapi.pst_prol}
                                            onChange={(e) =>
                                                setFormLengkapi((prev) => ({
                                                    ...prev,
                                                    pst_prol: e.target.value,
                                                }))
                                            }
                                        />
                                    </div>
                                    <div>
                                        <Label>Pst Prb</Label>
                                        <Input
                                            value={formLengkapi.pst_prb}
                                            onChange={(e) =>
                                                setFormLengkapi((prev) => ({
                                                    ...prev,
                                                    pst_prb: e.target.value,
                                                }))
                                            }
                                        />
                                    </div>
                                </div>
                            </div>
                        </div>
                    )}

                    {/* STEP 3: Penjamin Tambahan */}
                    {currentStep === 3 && (
                        <div className="flex gap-6">
                            {/* Left Column - Additional Info */}
                            <div className="w-1/2 space-y-4">
                                <div>
                                    <h3 className="mb-3 text-base font-semibold">Informasi Tambahan</h3>
                                    <div className="grid grid-cols-1 gap-3">
                                        {/* SUKU */}
                                        <div>
                                            <Label>Suku</Label>
                                            <Select
                                                value={formLengkapi.suku}
                                                onValueChange={(value) => setFormLengkapi((prev) => ({ ...prev, suku: value }))}
                                            >
                                                <SelectTrigger>
                                                    <SelectValue placeholder="Pilih Suku" />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    {suku.map((s) => (
                                                        <SelectItem key={s.id} value={s.id.toString()}>
                                                            {s.nama}
                                                        </SelectItem>
                                                    ))}
                                                </SelectContent>
                                            </Select>
                                        </div>

                                        {/* BANGSA */}
                                        <div>
                                            <Label>Bangsa</Label>
                                            <Select
                                                value={formLengkapi.bangsa}
                                                onValueChange={(value) => setFormLengkapi((prev) => ({ ...prev, bangsa: value }))}
                                            >
                                                <SelectTrigger>
                                                    <SelectValue placeholder="Pilih Bangsa" />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    {bangsa.map((b) => (
                                                        <SelectItem key={b.id} value={b.id.toString()}>
                                                            {b.nama}
                                                        </SelectItem>
                                                    ))}
                                                </SelectContent>
                                            </Select>
                                        </div>

                                        {/* BAHASA */}
                                        <div>
                                            <Label>Bahasa</Label>
                                            <Select
                                                value={formLengkapi.bahasa}
                                                onValueChange={(value) => setFormLengkapi((prev) => ({ ...prev, bahasa: value }))}
                                            >
                                                <SelectTrigger>
                                                    <SelectValue placeholder="Pilih Bahasa" />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    {bahasa.map((b) => (
                                                        <SelectItem key={b.id} value={b.id.toString()}>
                                                            {b.nama}
                                                        </SelectItem>
                                                    ))}
                                                </SelectContent>
                                            </Select>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {/* Right Column - Guarantor */}
                            <div className="w-1/2 border-l pl-6">
                                <h3 className="mb-3 text-base font-semibold">Informasi Penjamin</h3>
                                <div className="space-y-3">
                                    {/* PENJAMIN 2 */}
                                    <div className="rounded-lg border p-3">
                                        <div className="mb-2 flex items-center gap-2">
                                            <Checkbox
                                                id="penjamin2"
                                                checked={formLengkapi.aktif_penjamin_2}
                                                onCheckedChange={(checked) =>
                                                    setFormLengkapi((prev) => ({
                                                        ...prev,
                                                        aktif_penjamin_2: !!checked,
                                                        ...(checked ? {} : { penjamin_2: '', penjamin_2_info: '' }),
                                                    }))
                                                }
                                            />
                                            <Label htmlFor="penjamin2" className="text-sm font-medium">
                                                Aktifkan Penjamin 2
                                            </Label>
                                        </div>
                                        <div className="grid grid-cols-1 gap-2">
                                            <Select
                                                value={formLengkapi.penjamin_2}
                                                onValueChange={(value) => setFormLengkapi((prev) => ({ ...prev, penjamin_2: value }))}
                                                disabled={!formLengkapi.aktif_penjamin_2}
                                            >
                                                <SelectTrigger>
                                                    <SelectValue placeholder="Pilih Penjamin 2" />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    {asuransi.map((a) => (
                                                        <SelectItem key={a.id} value={a.id.toString()}>
                                                            {a.nama}
                                                        </SelectItem>
                                                    ))}
                                                </SelectContent>
                                            </Select>
                                            <Input
                                                placeholder="No. Penjamin 2"
                                                value={formLengkapi.penjamin_2_info}
                                                onChange={(e) =>
                                                    setFormLengkapi((prev) => ({
                                                        ...prev,
                                                        penjamin_2_info: e.target.value,
                                                    }))
                                                }
                                                disabled={!formLengkapi.aktif_penjamin_2}
                                            />
                                        </div>
                                    </div>

                                    {/* PENJAMIN 3 */}
                                    <div className="rounded-lg border p-3">
                                        <div className="mb-2 flex items-center gap-2">
                                            <Checkbox
                                                id="penjamin3"
                                                checked={formLengkapi.aktif_penjamin_3}
                                                onCheckedChange={(checked) =>
                                                    setFormLengkapi((prev) => ({
                                                        ...prev,
                                                        aktif_penjamin_3: !!checked,
                                                        ...(checked ? {} : { penjamin_3: '', penjamin_3_info: '' }),
                                                    }))
                                                }
                                            />
                                            <Label htmlFor="penjamin3" className="text-sm font-medium">
                                                Aktifkan Penjamin 3
                                            </Label>
                                        </div>
                                        <div className="grid grid-cols-1 gap-2">
                                            <Select
                                                value={formLengkapi.penjamin_3}
                                                onValueChange={(value) => setFormLengkapi((prev) => ({ ...prev, penjamin_3: value }))}
                                                disabled={!formLengkapi.aktif_penjamin_3}
                                            >
                                                <SelectTrigger>
                                                    <SelectValue placeholder="Pilih Penjamin 3" />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    {asuransi.map((a) => (
                                                        <SelectItem key={a.id} value={a.id.toString()}>
                                                            {a.nama}
                                                        </SelectItem>
                                                    ))}
                                                </SelectContent>
                                            </Select>
                                            <Input
                                                placeholder="No. Penjamin 3"
                                                value={formLengkapi.penjamin_3_info}
                                                onChange={(e) =>
                                                    setFormLengkapi((prev) => ({
                                                        ...prev,
                                                        penjamin_3_info: e.target.value,
                                                    }))
                                                }
                                                disabled={!formLengkapi.aktif_penjamin_3}
                                            />
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    )}

                    {/* Dialog Footer */}
                    <DialogFooter>
                        <div className="flex items-center gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={handleSync}
                                disabled={isSyncing}
                                className="p-2"
                                title="Sinkronisasi Data BPJS"
                            >
                                <RefreshCcw className={`h-4 w-4 ${isSyncing ? 'animate-spin' : ''}`} />
                            </Button>
                            <Button type="button" variant="outline" onClick={prevStep} disabled={currentStep === 1}>
                                Kembali
                            </Button>
                        </div>

                        {currentStep < steps.length && (
                            <Button type="button" onClick={nextStep}>
                                Lanjut
                            </Button>
                        )}

                        {currentStep === steps.length && <Button type="submit">Simpan</Button>}
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
