'use client';

import LaravoltIndonesiaExample from '@/components/LaravoltIndonesiaExample';
import ModalVerifikasiPasien from '@/components/ModalVerifikasiPasien';
import ModalTandaTangan from '@/components/ModalTandaTangan';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Calendar } from '@/components/ui/calendar';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import AppLayout from '@/layouts/app-layout';
import type { BreadcrumbItem } from '@/types';
import { Head, router, usePage } from '@inertiajs/react';
import { ChevronDown, ChevronLeft, ChevronRight, Edit, FileSignature, History, Plus, RefreshCcw, Search, User, UserCheck, UserX, Users, X } from 'lucide-react';
import React, { useEffect, useState, useMemo, useCallback, useRef } from 'react';
import { toast } from 'sonner';

import { Dialog, DialogContent, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';

interface Pasien {
    id: number;
    no_rm: string;
    nik?: string;
    nama: string;
    no_bpjs: string;
    tempat_lahir?: string;
    tanggal_lahir: string;
    alamat?: string;
    telepon: string;
    verifikasi: number;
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
    foto?: string;
    gen_const?: number | null;
}

interface PageProps {
    pasiensData: {
        data: Pasien[];
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
    };
    pasienallold: number;
    pasienallnewnow: number;
    pasienall: number;
    pasiennoverif: number;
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
    filters?: {
        search?: string;
        verifikasi?: string;
        per_page?: number;
    };
    flash?: {
        success?: string;
        error?: string;
    };
    [key: string]: unknown; // Index signature to satisfy Inertia.js PageProps constraint
}

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Pasien', href: '/pasien' }];

export default function PendaftaranPasien() {
    const {
        pasiensData,
        pasienallold,
        pasienallnewnow,
        pasienall,
        pasiennoverif,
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
        filters,
        flash,
    } = usePage().props as unknown as PageProps & { errors?: any };

    // Validasi data pasien
    useEffect(() => {
        if (!pasiensData || !pasiensData.data) {
            console.warn('Data pasien tidak tersedia atau kosong:', pasiensData);
        }
    }, [pasiensData]);

    const [search, setSearch] = useState(filters?.search || '');
    const [debouncedSearch, setDebouncedSearch] = useState(filters?.search || '');
    const [isLoadingMore, setIsLoadingMore] = useState(false);
    const [itemsPerPage, setItemsPerPage] = useState(filters?.per_page || 25);
    const [isSearching, setIsSearching] = useState(false);
    const prevDebouncedSearchRef = useRef(filters?.search || '');

    // Debounce search - with immediate clear handling
    useEffect(() => {
        // If search is empty, immediately update debounced search
        if (search.trim() === '') {
            const hadPreviousSearch = prevDebouncedSearchRef.current !== '';
            setDebouncedSearch('');
            prevDebouncedSearchRef.current = '';

            // Trigger server request if we're clearing from a previous search
            if (hadPreviousSearch) {
                setIsLoadingMore(true);
                router.get(route('pasien.index'), {
                    per_page: itemsPerPage,
                    page: 1
                }, {
                    preserveState: false,
                    preserveScroll: true,
                    replace: true,
                    only: ['pasiensData'],
                    onFinish: () => setIsLoadingMore(false)
                });
            }
            return;
        }

        // For non-empty search, use debounce
        const timer = setTimeout(() => {
            setDebouncedSearch(search);
            prevDebouncedSearchRef.current = search;
        }, 500);

        return () => clearTimeout(timer);
    }, [search, itemsPerPage]);

    const [selectedPasien, setSelectedPasien] = useState<Pasien | null>(null);
    // Gunakan currentPage dari server response
    const currentPage = pasiensData?.current_page || 1;
    const [openTambah, setOpenTambah] = useState(false);
    const [baruStep, setBaruStep] = useState(1);
    const [namaBaru, setNamaBaru] = useState('');
    const [nikBaru, setNikBaru] = useState('');
    const [noBpjsBaru, setNoBpjsBaru] = useState('');
    const [tglLahirBaru, setTglLahirBaru] = useState('');
    const [kelaminBaru, setKelaminBaru] = useState<string>('');
    const [teleponBaru, setTeleponBaru] = useState('');
    const [alamatBaru, setAlamatBaru] = useState('');
    const [goldarBaru, setGoldarBaru] = useState<string>('');
    const [pernikahanBaru, setPernikahanBaru] = useState<string>('');
    const [fotoBaru, setFotoBaru] = useState<File | null>(null);
    const [umumTanpaNik, setUmumTanpaNik] = useState(false);

    useEffect(() => {
        if (flash?.success) {
            toast.success(flash.success);
        }
        if (flash?.error) {
            toast.error(flash.error);
        }
    }, [flash]);

    const stats = [
        { label: 'Total Pasien Lama', value: pasienallold, icon: User, color: 'bg-cyan-500' },
        { label: 'Total Pasien Baru Bulan Ini', value: pasienallnewnow, icon: UserCheck, color: 'bg-green-500' },
        { label: 'Total Pasien', value: pasienall, icon: Users, color: 'bg-yellow-500' },
        { label: 'Pasien Belum Verifikasi', value: pasiennoverif, icon: UserX, color: 'bg-red-500' },
    ];

    // Use server data directly - no client-side filtering to avoid conflicts
    const filteredPasiens = useMemo(() => {
        return pasiensData?.data || [];
    }, [pasiensData?.data]);

    // Server-side pagination - gunakan data dari backend
    const paginationData = useMemo(() => {
        return {
            totalPages: pasiensData?.last_page || 1,
            currentPasiens: filteredPasiens,
            currentPage: pasiensData?.current_page || 1,
            total: pasiensData?.total || 0,
            perPage: pasiensData?.per_page || 25
        };
    }, [pasiensData, filteredPasiens]);

    const { totalPages, currentPasiens } = paginationData;

    // Server-side pagination handler
    const handlePageChange = useCallback((page: number) => {
        // Reset loading states
        setIsLoadingMore(true);

        router.get(route('pasien.index'), {
            page: page,
            search: debouncedSearch,
            per_page: itemsPerPage
        }, {
            preserveState: true,
            preserveScroll: false,
            onStart: () => setIsLoadingMore(true),
            onFinish: () => setIsLoadingMore(false),
            onSuccess: () => {
                window.scrollTo({ top: 0, behavior: 'smooth' });
            },
            onError: () => setIsLoadingMore(false)
        });
    }, [debouncedSearch, itemsPerPage]);

    const handleSearchChange = useCallback((e: React.ChangeEvent<HTMLInputElement>) => {
        const value = e.target.value;
        setSearch(value);

        // Show loading indicator immediately when typing
        if (value.trim() !== '') {
            setIsSearching(true);
        } else {
            setIsSearching(false);
        }
    }, []);

    const handleClearSearch = useCallback(() => {
        setSearch('');
        setDebouncedSearch('');
        setIsSearching(false);
        setIsLoadingMore(false);

        // Force refresh from server to get original data WITHOUT search parameter
        router.get(route('pasien.index'), {
            per_page: itemsPerPage,
            page: 1
            // Explicitly NOT including search parameter to clear it from URL
        }, {
            preserveState: false,
            preserveScroll: true,
            replace: true,
            onStart: () => setIsSearching(true),
            onFinish: () => setIsSearching(false)
        });
    }, [itemsPerPage]);

    const handleItemsPerPageChange = useCallback((value: string) => {
        const newPerPage = Number(value);
        setItemsPerPage(newPerPage);

        router.get(route('pasien.index'), {
            search: debouncedSearch,
            per_page: newPerPage,
            page: 1 // Reset ke halaman 1 saat mengubah per_page
        }, {
            preserveState: true,
            preserveScroll: true,
            only: ['pasiensData']
        });
    }, [debouncedSearch]);

    // Server-side search effect - triggers when debounced search changes
    useEffect(() => {
        // Skip initial load if search matches current filter
        if (debouncedSearch === (filters?.search || '')) {
            return;
        }

        // Skip if debounced search is empty (already handled in debounce effect)
        if (debouncedSearch === '') {
            return;
        }

        setIsLoadingMore(true);
        setIsSearching(true);

        // Make server request with search parameter
        router.get(route('pasien.index'), {
            search: debouncedSearch,
            per_page: itemsPerPage,
            page: 1 // Reset to page 1 on search
        }, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            only: ['pasiensData'],
            onFinish: () => {
                setIsLoadingMore(false);
                setIsSearching(false);
            },
            onError: () => {
                setIsLoadingMore(false);
                setIsSearching(false);
            }
        });
    }, [debouncedSearch, itemsPerPage, filters?.search]);

    const [lengkapiOpen, setLengkapiOpen] = useState(false);
    const [signatureModalOpen, setSignatureModalOpen] = useState(false);
    const [signaturePasienId, setSignaturePasienId] = useState<number | null>(null);
    const [signaturePasienNama, setSignaturePasienNama] = useState<string>('');
    const [signaturePdfUrl, setSignaturePdfUrl] = useState<string>('');

    const handleOpenEdit = (pasien: Pasien) => {
        setSelectedPasien(pasien);
        setLengkapiOpen(true);
    };

    const handleOpenLengkapi = (pasien: Pasien) => {
        setSelectedPasien(pasien);
        setLengkapiOpen(true);
    };

    const handleOpenSignature = (pasien: Pasien) => {
        setSignaturePasienId(pasien.id);
        setSignaturePasienNama(pasien.nama);
        setSignaturePdfUrl(`/pasien/surat-persetujuan-umum/${pasien.id}`);
        setSignatureModalOpen(true);
    };

    const handleSubmitTambahPasien = (e: React.FormEvent) => {
        e.preventDefault();
        const formData = new FormData();
        formData.append('nama', namaBaru);
        formData.append('umum_tanpa_nik', umumTanpaNik ? '1' : '0');
        if (!umumTanpaNik) {
            if (nikBaru) formData.append('nik', nikBaru);
            if (noBpjsBaru) formData.append('no_bpjs', noBpjsBaru);
        }
        formData.append('tgl_lahir', tglLahirBaru);
        formData.append('kelamin', kelaminBaru);
        formData.append('telepon', teleponBaru);
        formData.append('alamat', alamatBaru);
        formData.append('goldar', goldarBaru);
        formData.append('pernikahan', pernikahanBaru);
        if (fotoBaru) formData.append('foto', fotoBaru);

        router.post('/pasien/store', formData, {
            onSuccess: () => {
                toast.success('Pasien baru berhasil ditambahkan');
                setOpenTambah(false);
                setBaruStep(1);
                setNamaBaru('');
                setNikBaru('');
                setNoBpjsBaru('');
                setTglLahirBaru('');
                setKelaminBaru('');
                setTeleponBaru('');
                setAlamatBaru('');
                setGoldarBaru('');
                setPernikahanBaru('');
                setFotoBaru(null);
                setUmumTanpaNik(false);
            },
            onError: (errors) => {
                // errors handled by inertia props toast elsewhere if provided
                toast.error('Gagal menambahkan pasien');
            },
        });
    };



    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Modul Pendaftaran Pasien" />
            <div className="space-y-6 p-6">
                {/* Stats */}
                <div className="grid grid-cols-1 gap-4 md:grid-cols-4">
                    {stats.map((s, i) => (
                        <Card key={i} className="rounded-2xl shadow-md">
                            <CardHeader className="flex flex-row items-center justify-between pb-2">
                                <CardTitle className="text-sm font-medium">{s.label}</CardTitle>
                                <s.icon className={`h-6 w-6 rounded-md p-1 text-white ${s.color}`} />
                            </CardHeader>
                            <CardContent>
                                <div className="text-2xl font-bold">{s.value}</div>
                            </CardContent>
                        </Card>
                    ))}
                </div>

                {/* Search and Table */}
                <Card className="rounded-2xl shadow-md">
                    <CardHeader className="flex flex-row items-center justify-between">
                        <CardTitle>Daftar Pasien</CardTitle>
                        <div className="flex items-center gap-2">
                            <div className="relative">
                                <Search className={`absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-gray-400 ${isSearching || isLoadingMore ? 'animate-pulse' : ''}`} />
                                <Input
                                    placeholder="Cari pasien..."
                                    value={search}
                                    onChange={handleSearchChange}
                                    className="w-64 pr-10 pl-10"
                                />
                                {search && (
                                    <Button
                                        variant="ghost"
                                        size="sm"
                                        onClick={handleClearSearch}
                                        className="absolute top-1/2 right-1 h-6 w-6 -translate-y-1/2 p-0 hover:bg-gray-200"
                                        disabled={isLoadingMore}
                                    >
                                        <X className="h-3 w-3" />
                                    </Button>
                                )}
                            </div>
                            <Button size="sm" onClick={() => setOpenTambah(true)}>
                                <Plus className="mr-2 h-4 w-4" /> Tambah Pasien
                            </Button>
                            <Button size="sm" variant="outline" onClick={() => router.visit('/pasien/singkron')}>
                                <RefreshCcw className="mr-2 h-4 w-4" /> Singkron Pasien
                            </Button>
                        </div>
                    </CardHeader>
                    <CardContent>
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>No. RM</TableHead>
                                    <TableHead>Nama</TableHead>
                                    <TableHead>NIK</TableHead>
                                    <TableHead>No. BPJS</TableHead>
                                    <TableHead>Telepon</TableHead>
                                    <TableHead>Status</TableHead>
                                    <TableHead>Aksi</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {currentPasiens.length > 0 ? (
                                    currentPasiens.map((pasien) => (
                                        <TableRow key={pasien.id}>
                                            <TableCell className="font-medium">{pasien.no_rm}</TableCell>
                                            <TableCell>{pasien.nama}</TableCell>
                                            <TableCell>{pasien.nik || '-'}</TableCell>
                                            <TableCell>{pasien.no_bpjs}</TableCell>
                                            <TableCell>{pasien.telepon}</TableCell>
                                            <TableCell>
                                                <Badge variant={pasien.verifikasi === 2 ? 'default' : 'secondary'}>
                                                    {pasien.verifikasi === 2 ? 'Terverifikasi' : 'Belum Verifikasi'}
                                                </Badge>
                                            </TableCell>
                                            <TableCell>
                                                <div className="flex items-center gap-2">
                                                    {pasien.verifikasi !== 2 ? (
                                                        <Button size="sm" onClick={() => handleOpenLengkapi(pasien)}>
                                                            <Plus className="h-4 w-4" />
                                                        </Button>
                                                    ) : (
                                                        <Button size="sm" variant="outline" onClick={() => handleOpenEdit(pasien)} className="p-2">
                                                            <Edit className="h-4 w-4" />
                                                        </Button>
                                                    )}
                                                    {pasien.verifikasi === 2 && (
                                                        <>
                                                            <Button
                                                                size="sm"
                                                                variant="outline"
                                                                onClick={() => router.visit(`/pasien/riwayat/${pasien.no_rm}`)}
                                                                className="p-2"
                                                                title="Riwayat Pasien"
                                                            >
                                                                <History className="h-4 w-4" />
                                                            </Button>
                                                            {(pasien.gen_const == 0 || pasien.gen_const === null) && (
                                                                <Button
                                                                    size="sm"
                                                                    variant="outline"
                                                                    onClick={() => handleOpenSignature(pasien)}
                                                                    className="p-2"
                                                                    title="Tanda Tangan Persetujuan Umum"
                                                                >
                                                                    <FileSignature className="h-4 w-4" />
                                                                </Button>
                                                            )}
                                                        </>
                                                    )}
                                                </div>
                                            </TableCell>
                                        </TableRow>
                                    ))
                                ) : (
                                    <TableRow>
                                        <TableCell colSpan={7} className="py-8 text-center text-gray-500">
                                            {debouncedSearch ?
                                                `Tidak ada pasien yang cocok dengan pencarian "${debouncedSearch}"` :
                                                'Tidak ada data pasien'
                                            }
                                        </TableCell>
                                    </TableRow>
                                )}
                            </TableBody>
                        </Table>

                        {/* Pagination */}
                        {filteredPasiens.length > 0 && (
                            <div className="flex items-center justify-between border-t px-6 py-4">
                                <div className="flex items-center gap-4">
                                    <div className="flex items-center gap-2">
                                        <Label htmlFor="items-per-page" className="text-sm ">
                                            Tampilkan:
                                        </Label>
                                        <Select value={itemsPerPage.toString()} onValueChange={handleItemsPerPageChange}>
                                            <SelectTrigger id="items-per-page" className="w-20">
                                                <SelectValue />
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
                                    <span className="text-sm text-gray-500">
                                        Halaman {currentPage} dari {totalPages}
                                    </span>
                                </div>

                                {totalPages > 1 && (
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
                                            {Array.from({ length: Math.min(5, totalPages) }, (_, i) => {
                                                let pageNumber: number;
                                                if (totalPages <= 5) {
                                                    pageNumber = i + 1;
                                                } else if (currentPage <= 3) {
                                                    pageNumber = i + 1;
                                                } else if (currentPage >= totalPages - 2) {
                                                    pageNumber = totalPages - 4 + i;
                                                } else {
                                                    pageNumber = currentPage - 2 + i;
                                                }

                                                if (pageNumber < 1 || pageNumber > totalPages) return null;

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
                                            {currentPage < totalPages - 2 && (
                                                <>
                                                    {currentPage < totalPages - 3 && <span className="px-2 text-gray-500">...</span>}
                                                    <Button
                                                        variant="outline"
                                                        size="sm"
                                                        onClick={() => handlePageChange(totalPages)}
                                                        className="h-8 w-8 p-0"
                                                    >
                                                        {totalPages}
                                                    </Button>
                                                </>
                                            )}
                                        </div>

                                        {/* Next Button */}
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            onClick={() => handlePageChange(currentPage + 1)}
                                            disabled={currentPage === totalPages}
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

                {/* Modal Verifikasi Pasien */}
                <ModalVerifikasiPasien
                    open={lengkapiOpen}
                    onOpenChange={setLengkapiOpen}
                    pasien={selectedPasien}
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
                        setLengkapiOpen(false);

                        // Open signature modal after verification
                        if (selectedPasien) {
                            setSignaturePasienId(selectedPasien.id);
                            setSignaturePasienNama(selectedPasien.nama);
                            setSignaturePdfUrl(`/pasien/surat-persetujuan-umum/${selectedPasien.id}`);
                            setSignatureModalOpen(true);
                        }

                        setSelectedPasien(null);
                    }}
                />

                {/* Modal Tanda Tangan */}
                {signaturePasienId && (
                    <ModalTandaTangan
                        open={signatureModalOpen}
                        onOpenChange={setSignatureModalOpen}
                        pasienId={signaturePasienId}
                        pasienNama={signaturePasienNama}
                        pdfUrl={signaturePdfUrl}
                    />
                )}

                {/* Modal Tambah Pasien Baru */}
                <Dialog open={openTambah} onOpenChange={setOpenTambah}>
                    <DialogContent aria-describedby={undefined} className="sm:max-w-lg">
                        <DialogHeader>
                            <DialogTitle>Tambah Pasien Baru</DialogTitle>
                        </DialogHeader>

                        <form className="mt-2 space-y-4" onSubmit={handleSubmitTambahPasien}>
                            {/* Stepper */}
                            <div className="mb-2 flex items-center justify-center gap-2">
                                {[1, 2, 3].map((s, idx) => (
                                    <div key={s} className="flex items-center">
                                        <div
                                            className={`flex h-8 w-8 items-center justify-center rounded-full border-2 text-base font-bold ${baruStep === s
                                                ? 'border-cyan-500 bg-cyan-500 text-white'
                                                : 'border-gray-300 bg-gray-200 text-gray-700 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300'
                                                }`}
                                        >
                                            {s}
                                        </div>
                                        {idx < 2 && <div className="mx-2 h-1 w-8 rounded bg-gray-300 dark:bg-gray-600"></div>}
                                    </div>
                                ))}
                            </div>

                            {baruStep === 1 && (
                                <>
                                    <div>
                                        <Label>Nama</Label>
                                        <Input placeholder="Nama" value={namaBaru} onChange={(e) => setNamaBaru(e.target.value)} />
                                    </div>
                                    <div>
                                        <div className="flex items-center justify-between">
                                            <Label>NIK/NOKA</Label>
                                            <div className="flex items-center gap-3">
                                                <Checkbox
                                                    id="umumTanpaNik"
                                                    checked={umumTanpaNik}
                                                    onCheckedChange={(v) => {
                                                        const checked = !!v;
                                                        setUmumTanpaNik(checked);
                                                        if (checked) setNikBaru('');
                                                    }}
                                                />
                                                <Label htmlFor="umumTanpaNik" className="text-xs">Pasien Umum tanpa NIK</Label>
                                            </div>
                                        </div>
                                    </div>
                                    <div className="flex gap-2">
                                        <Input
                                            placeholder="NIK / No BPJS"
                                            value={noBpjsBaru || nikBaru}
                                            onChange={(e) => {
                                                const value = e.target.value;
                                                const numericValue = value.replace(/\D/g, ''); // Hanya angka

                                                if (numericValue.length === 13) {
                                                    // 13 digit = No BPJS
                                                    setNoBpjsBaru(numericValue);
                                                    setNikBaru('');
                                                } else if (numericValue.length === 16) {
                                                    // 16 digit = NIK
                                                    setNikBaru(numericValue);
                                                    setNoBpjsBaru('');
                                                } else {
                                                    // Belum lengkap, simpan di NIK dulu
                                                    setNikBaru(numericValue);
                                                    setNoBpjsBaru('');
                                                }
                                            }}
                                            type="text"
                                            disabled={umumTanpaNik}
                                        />
                                    </div>
                                    <div>
                                        <Label>Tanggal Lahir</Label>
                                        <Input
                                            type="date"
                                            placeholder="Tanggal Lahir"
                                            value={tglLahirBaru}
                                            onChange={(e) => setTglLahirBaru(e.target.value)}
                                            className='dark:[&::-webkit-calendar-picker-indicator]:invert'
                                        />
                                    </div>
                                    <div>
                                        <Label>Kelamin</Label>
                                        <Select value={kelaminBaru} onValueChange={setKelaminBaru}>
                                            <SelectTrigger>
                                                <SelectValue placeholder="Pilih Kelamin" />
                                            </SelectTrigger>
                                            <SelectContent>
                                                {kelamin.map((k) => (
                                                    <SelectItem key={k.id} value={String(k.id)}>
                                                        {k.nama}
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                    </div>
                                    <div className="mt-2 flex justify-end gap-2">
                                        <Button type="button" variant="outline" onClick={() => setOpenTambah(false)}>
                                            Batal
                                        </Button>
                                        <Button type="button" className="bg-cyan-500 hover:bg-cyan-600" onClick={() => setBaruStep(2)}>
                                            Lanjut
                                        </Button>
                                    </div>
                                </>
                            )}

                            {baruStep === 2 && (
                                <>
                                    <div>
                                        <Label>Nomor Telepon</Label>
                                        <Input
                                            placeholder="Nomor Telepon"
                                            type="tel"
                                            value={teleponBaru}
                                            onChange={(e) => setTeleponBaru(e.target.value)}
                                        />
                                    </div>
                                    <div>
                                        <Label>Alamat</Label>
                                        <Input placeholder="Alamat" value={alamatBaru} onChange={(e) => setAlamatBaru(e.target.value)} />
                                    </div>
                                    <div className="mt-2 flex justify-between gap-2">
                                        <Button type="button" variant="outline" onClick={() => setBaruStep(1)}>
                                            Kembali
                                        </Button>
                                        <Button type="button" className="bg-cyan-500 hover:bg-cyan-600" onClick={() => setBaruStep(3)}>
                                            Lanjut
                                        </Button>
                                    </div>
                                </>
                            )}

                            {baruStep === 3 && (
                                <>
                                    <div>
                                        <Label>Golongan Darah</Label>
                                        <Select value={goldarBaru} onValueChange={setGoldarBaru}>
                                            <SelectTrigger>
                                                <SelectValue placeholder="Pilih Golongan Darah" />
                                            </SelectTrigger>
                                            <SelectContent>
                                                {goldar.map((g) => (
                                                    <SelectItem key={g.id} value={String(g.id)}>
                                                        {g.nama}
                                                        {g.rhesus && g.rhesus !== 'Tidak Ada' ? ` ${g.rhesus}` : ''}
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                    </div>
                                    <div>
                                        <Label>Status Pernikahan</Label>
                                        <Select value={pernikahanBaru} onValueChange={setPernikahanBaru}>
                                            <SelectTrigger>
                                                <SelectValue placeholder="Status Pernikahan" />
                                            </SelectTrigger>
                                            <SelectContent>
                                                {pernikahan.map((p) => (
                                                    <SelectItem key={p.id} value={String(p.id)}>
                                                        {p.nama}
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                    </div>
                                    <div>
                                        <Label>Foto</Label>
                                        <Input type="file" accept="image/*" onChange={(e) => setFotoBaru(e.target.files?.[0] ?? null)} />
                                    </div>
                                    <div className="mt-2 flex justify-between gap-2">
                                        <Button type="button" variant="outline" onClick={() => setBaruStep(2)}>
                                            Kembali
                                        </Button>
                                        <Button type="submit" className="bg-cyan-500 hover:bg-cyan-600">
                                            Simpan
                                        </Button>
                                    </div>
                                </>
                            )}
                        </form>
                    </DialogContent>
                </Dialog>
            </div>
        </AppLayout>
    );
}
