import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, router, usePage } from '@inertiajs/react';
import { format } from 'date-fns';
import { id } from 'date-fns/locale';
import { Bell, CheckCircle, ChevronLeft, ChevronRight, Edit, FileText, MoreVertical, Search, Send, UserCheck, Volume2, X } from 'lucide-react';
import { useCallback, useEffect, useRef, useState } from 'react';
import { SafeButton } from '@/components/SafeButton';
import { toast } from 'sonner';

interface Pasien {
    nama: string;
    jenis_kelamin: string;
    tanggal_lahir: string;
    umur: string;
}

interface Poli {
    nama: string;
}

interface Dokter {
    id: number;
    namauser: {
        name: string;
    };
}

interface Pendaftaran {
    antrian: string;
    penjamin: string;
    poli_id: number;
    tanggal_kujungan: string;
}

interface PelayananData {
    id: number;
    nomor_rm: string;
    nomor_register: string;
    tanggal_kujungan: string;
    poli_id: number;
    dokter_id: number;
    bidan_id?: number;
    tindakan_button: 'panggil' | 'soap' | 'edit' | 'half_complete' | 'Complete';
    pasien: Pasien;
    poli: Poli;
    dokter: Dokter; // Tetap gunakan 'dokter' atau 'bidan' sesuai data response
    bidan?: Dokter; // Optional jika controller kirim 'bidan'
    pendaftaran: Pendaftaran;
    status_daftar?: number;

    // status_perawat tdk dipakai logikanya di bidan, tapi mungkin ada di data
    status_perawat?: number;

    status_bidan?: number; // Ganti status_dokter -> status_bidan
    perlu_rujuk?: boolean;
    penjamin?: string;
}

interface PageProps {
    pelayananData: {
        data: PelayananData[];
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
    };
    filters?: {
        search?: string;
        per_page?: number;
    };
    flash?: {
        success?: string;
        error?: string;
    };
}

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Pelayanan', href: '' },
    { title: 'SOAP Bidan', href: '' },
];

export default function PelayananSoapBidan() {
    const { pelayananData, filters, flash } = usePage().props as unknown as PageProps;
    const [loading, setLoading] = useState(false);
    const [search, setSearch] = useState(filters?.search || '');
    const [debouncedSearch, setDebouncedSearch] = useState(filters?.search || '');
    const [isSearching, setIsSearching] = useState(false);
    const [isBusy, setIsBusy] = useState(false);
    const [itemsPerPage, setItemsPerPage] = useState(filters?.per_page || 25);
    const [isLoadingMore, setIsLoadingMore] = useState(false);
    const prevDebouncedSearchRef = useRef(filters?.search || '');

    // Debounce search - with immediate clear handling (pure SSR)
    useEffect(() => {
        // If search is empty, immediately update debounced search
        if (search.trim() === '') {
            const hadPreviousSearch = prevDebouncedSearchRef.current !== '';
            setDebouncedSearch('');
            prevDebouncedSearchRef.current = '';

            // Trigger server request if we're clearing from a previous search
            if (hadPreviousSearch) {
                setIsLoadingMore(true);
                router.get(route('pelayanan.soap-bidan.index'), {
                    per_page: itemsPerPage,
                    page: 1
                }, {
                    preserveState: false,
                    preserveScroll: true,
                    replace: true,
                    only: ['pelayananData'],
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

    // Show flash messages from server if any
    useEffect(() => {
        if (flash?.success) toast.success(flash.success);
        if (flash?.error) toast.error(flash.error);
    }, [flash]);

    const reloadPelayanan = () => {
        router.reload({
            only: ['pelayananData'],
            onStart: () => setLoading(true),
            onFinish: () => setLoading(false),
            onError: () => toast.error('Gagal memuat ulang data pelayanan'),
        });
    };

    // Silent reload untuk polling agar tidak mengganggu UI
    const reloadPelayananSilent = () => {
        router.reload({
            only: ['pelayananData'],
            // Note: preserveState/preserveScroll tidak tersedia di ReloadOptions tipe Inertia
            // Kita tetap "silent" dengan tidak mengubah loading state dan hanya memuat prop 'pelayanan'
            onError: () => toast.error('Gagal memuat ulang data pelayanan'),
        });
    };

    // Current page from server response
    const currentPage = pelayananData?.current_page || 1;
    const totalPages = pelayananData?.last_page || 1;
    const pelayanan = pelayananData?.data || [];

    // Server-side pagination handler
    const handlePageChange = useCallback((page: number) => {
        router.get(route('pelayanan.soap-bidan.index'), {
            page: page,
            search: debouncedSearch,
            per_page: itemsPerPage
        }, {
            preserveState: true,
            preserveScroll: false,
            onSuccess: () => {
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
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
        router.get(route('pelayanan.soap-bidan.index'), {
            per_page: itemsPerPage,
            page: 1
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

        router.get(route('pelayanan.soap-bidan.index'), {
            search: debouncedSearch || undefined,
            per_page: newPerPage,
            page: 1
        }, {
            preserveState: true,
            preserveScroll: true,
            only: ['pelayananData']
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
        router.get(route('pelayanan.soap-bidan.index'), {
            search: debouncedSearch,
            per_page: itemsPerPage,
            page: 1 // Reset to page 1 on search
        }, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            only: ['pelayananData'],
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

    const handlePanggilPasien = async (norawat: string) => {
        try {
            setIsBusy(true);
            const encodedNorawat = btoa(norawat);
            // Ganti endpoint ke 'hadir-bidan' (Harus implement di backend)
            const res = await fetch(`/api/pelayanan/hadir-bidan/${encodedNorawat}`, {
                method: 'GET',
                headers: { Accept: 'application/json' },
            });
            const data = await res.json().catch(() => ({}));
            if (res.ok && data?.success) {
                toast.success(data.message || 'Pasien dipanggil');
                reloadPelayananSilent();
            } else {
                toast.error(data?.message || 'Gagal memanggil pasien');
            }
        } catch (error) {
            toast.error('Gagal memanggil pasien');
        } finally {
            setIsBusy(false);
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

    const handlePasienSelesai = async (norawat: string) => {
        try {
            setIsBusy(true);
            const encodedNorawat = btoa(norawat);
            const csrf = (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content || '';
            // Ganti endpoint slesai-dokter ke selesai-bidan
            const res = await fetch(`/api/pelayanan/selesai-bidan/${encodedNorawat}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
            });
            const data = await res.json().catch(() => ({}));
            if (res.ok && data?.success) {
                toast.success(data.message || 'Pasien selesai diperiksa');
                reloadPelayananSilent();
            } else {
                toast.error(data?.message || 'Gagal menandai pasien selesai');
            }
        } catch (error) {
            toast.error('Gagal menandai pasien selesai');
        } finally {
            setIsBusy(false);
        }
    };

    // Custom sorting logic for queue management
    const sortPelayananData = (data: PelayananData[]) => {
        return data.sort((a, b) => {
            // Priority mapping for status
            const getStatusPriority = (status: string) => {
                switch (status) {
                    case 'panggil': return 1; // Belum Hadir - highest priority
                    case 'soap': return 2;    // Pemeriksaan
                    case 'edit': return 3;    // Menunggu Konfirmasi
                    case 'half_complete': return 4; // Half Complete
                    case 'Complete': return 5; // Sudah Dicek - lowest priority
                    default: return 6;
                }
            };

            const priorityA = getStatusPriority(a.tindakan_button);
            const priorityB = getStatusPriority(b.tindakan_button);

            // If different status priorities, sort by priority
            if (priorityA !== priorityB) {
                return priorityA - priorityB;
            }

            // Same status - sort by alternating queue logic
            const antrianA = a.pendaftaran?.antrian || '';
            const antrianB = b.pendaftaran?.antrian || '';

            // Parse queue format (A-1, B-2, etc.)
            const parseQueue = (antrian: string) => {
                const match = antrian.match(/^([A-Z]+)-?(\d+)$/);
                return {
                    prefix: match?.[1] || '',
                    number: parseInt(match?.[2] || '0', 10)
                };
            };

            const queueA = parseQueue(antrianA);
            const queueB = parseQueue(antrianB);

            // For "Complete" status, use simple queue order (no alternating)
            if (priorityA === 5) {
                if (queueA.prefix !== queueB.prefix) {
                    return queueA.prefix.localeCompare(queueB.prefix);
                }
                return queueA.number - queueB.number;
            }

            // For active statuses, use alternating logic
            const getAlternatingOrder = (prefix: string, number: number) => {
                const prefixOrder = prefix.charCodeAt(0) - 'A'.charCodeAt(0);
                return (number - 1) * 26 + prefixOrder;
            };

            const orderA = getAlternatingOrder(queueA.prefix, queueA.number);
            const orderB = getAlternatingOrder(queueB.prefix, queueB.number);

            return orderA - orderB;
        });
    };

    const filteredPelayanan = sortPelayananData([...pelayanan]);

    useEffect(() => {
        let timer: number | undefined;

        const isTyping = () => {
            const ae = document.activeElement as HTMLElement | null;
            const tag = ae?.tagName;
            return tag === 'INPUT' || tag === 'TEXTAREA';
        };

        const tick = () => {
            if (document.visibilityState !== 'visible') return;
            if (isBusy) return;
            if (isTyping()) return;
            if (isSearching || isLoadingMore) return; // Don't reload during search
            reloadPelayananSilent();
        };

        const start = () => {
            if (document.visibilityState === 'visible') {
                tick();
                timer = window.setInterval(tick, 8000);
            }
        };

        const stop = () => {
            if (timer) {
                clearInterval(timer);
                timer = undefined;
            }
        };

        const onVisibilityChange = () => {
            stop();
            start();
        };

        start();
        document.addEventListener('visibilitychange', onVisibilityChange);
        return () => {
            stop();
            document.removeEventListener('visibilitychange', onVisibilityChange);
        };
    }, [isBusy, isSearching, isLoadingMore]);

    // Revalidate on focus
    useEffect(() => {
        const onFocus = () => {
            if (!isBusy && !isSearching && !isLoadingMore) reloadPelayananSilent();
        };
        window.addEventListener('focus', onFocus);
        return () => window.removeEventListener('focus', onFocus);
    }, [isBusy, isSearching, isLoadingMore]);

    const getStatusBadge = (status: string) => {
        switch (status) {
            case 'panggil':
                return (
                    <Badge variant="secondary" className="bg-yellow-100 text-yellow-800">
                        Belum Hadir
                    </Badge>
                );
            case 'soap':
                return (
                    <Badge variant="default" className="bg-blue-100 text-blue-800">
                        Pemeriksaan
                    </Badge>
                );
            case 'edit':
                return (
                    <Badge variant="outline" className="bg-cyan-100 text-cyan-800">
                        Menunggu Konfirmasi
                    </Badge>
                );
            case 'half_complete':
                return (
                    <Badge variant="outline" className="bg-purple-100 text-purple-800">
                        Half Complete
                    </Badge>
                );
            case 'Complete':
                return (
                    <Badge variant="default" className="bg-green-100 text-green-800">
                        Sudah Dicek Bidan
                    </Badge>
                );
            default:
                return <Badge variant="outline">Unknown</Badge>;
        }
    };

    const getActionButtons = (row: PelayananData) => {
        const norawat = btoa(row.nomor_register);

        switch (row.tindakan_button) {
            case 'panggil':
                return (
                    <div className="flex flex-col gap-1">
                        <SafeButton
                            variant="outline"
                            size="xs"
                            className="border-yellow-600 text-yellow-600 hover:bg-yellow-50 disabled:opacity-50"
                            onClick={() => handlePanggilPasien(row.nomor_register)}
                            // Modified logic: Bidan flow doesn't rely on status_perawat. Valid when status_daftar >= 2 and status_bidan = 0
                            disabled={!(((row.status_daftar ?? 0) >= 2) && (row.status_bidan ?? 0) === 0)}
                        >
                            <Bell className="mr-1 h-4 w-4" />
                            Panggil
                        </SafeButton>
                        <Button
                            variant="outline"
                            size="xs"
                            className="border-blue-600 text-blue-600 hover:bg-blue-50"
                            onClick={() => handlePanggilUlang(row.nomor_register, row.pendaftaran?.antrian || row.nomor_register)}
                        >
                            <Volume2 className="mr-1 h-4 w-4" />
                            Panggil Ulang
                        </Button>
                    </div>
                );
            case 'soap':
                return (
                    <div className="flex flex-col gap-1">
                        <Button
                            variant="outline"
                            size="xs"
                            className="border-blue-600 text-blue-600 hover:bg-blue-50"
                            onClick={() => {
                                try {
                                    router.visit(`/pelayanan/soap-bidan/${norawat}`);
                                } catch (error) {
                                    console.error('Error navigating to pemeriksaan:', error);
                                    toast.error('Gagal membuka halaman pemeriksaan');
                                }
                            }}
                        >
                            <FileText className="mr-1 h-4 w-4" />
                            Pemeriksaan
                        </Button>
                        <Button
                            variant="outline"
                            size="xs"
                            className="border-blue-600 text-blue-600 hover:bg-blue-50"
                            onClick={() => handlePanggilUlang(row.nomor_register, row.pendaftaran?.antrian || row.nomor_register)}
                        >
                            <Volume2 className="mr-1 h-4 w-4" />
                            Panggil Ulang
                        </Button>
                    </div>
                );
            case 'edit':
                return (
                    <DropdownMenu>
                        <DropdownMenuTrigger asChild>
                            <Button variant="outline" size="xs" className="border-gray-300 text-gray-600 hover:bg-gray-50">
                                <MoreVertical className="h-4 w-4" />
                            </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end" className="w-48">
                            <DropdownMenuItem
                                onClick={() => router.visit(`/pelayanan/soap-bidan/edit/${norawat}`)}
                                className="text-yellow-600 focus:text-yellow-600"
                            >
                                <Edit className="mr-2 h-4 w-4" />
                                Edit
                            </DropdownMenuItem>
                            {/* Tampilkan Rujukan jika perlu_rujuk = true, tanpa batasan BPJS */}
                            {/* Tampilkan Rujukan jika penjamin BPJS/JKN */}
                            {row.penjamin && (row.penjamin.toUpperCase().includes('BPJS') || row.penjamin.toUpperCase().includes('JKN')) && (
                                <DropdownMenuItem
                                    onClick={() => router.visit(`/pelayanan/soap-bidan/rujukan/${norawat}`)}
                                    className="text-blue-600 focus:text-blue-600"
                                >
                                    <Send className="mr-2 h-4 w-4" />
                                    Surat Rujukan
                                </DropdownMenuItem>
                            )}
                            <DropdownMenuItem
                                onClick={() => router.visit(`/pelayanan/soap-bidan/permintaan/${norawat}`)}
                                className="text-cyan-600 focus:text-cyan-600"
                            >
                                <FileText className="mr-2 h-4 w-4" />
                                Surat Permintaan
                            </DropdownMenuItem>
                            {/* Tambah aksi Konfirmasi saat status_bidan === 3 */}
                            <DropdownMenuItem
                                onClick={() => router.visit(`/pelayanan/soap-bidan/konfirmasi/${norawat}`)}
                                disabled={(row.status_bidan ?? 0) !== 3}
                                className="text-purple-600 focus:text-purple-600"
                            >
                                <FileText className="mr-2 h-4 w-4" />
                                Konfirmasi
                            </DropdownMenuItem>
                            {/* status_bidan === 2 -> tombol Selesai aktif; jika 1 tetap ada, opsional */}
                            <DropdownMenuItem
                                disabled={(row.status_bidan ?? 0) !== 2}
                                onClick={() => handlePasienSelesai(row.nomor_register)}
                                className="text-green-600 focus:text-green-600"
                            >
                                <UserCheck className="mr-2 h-4 w-4" />
                                Selesai
                            </DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                );
            case 'half_complete':
                return (
                    <div className="flex gap-2">
                        <Button
                            variant="outline"
                            size="xs"
                            className="border-purple-600 text-purple-600 hover:bg-purple-50"
                            onClick={() => router.visit(`/pelayanan/soap-bidan/konfirmasi/${norawat}`)}
                        >
                            <FileText className="mr-1 h-4 w-4" />
                            Konfirmasi
                        </Button>
                        <Button
                            variant="outline"
                            size="xs"
                            className="border-green-600 text-green-600 hover:bg-green-50"
                            onClick={() => handlePasienSelesai(row.nomor_register)}
                        >
                            <UserCheck className="mr-1 h-4 w-4" />
                            Selesai
                        </Button>
                    </div>
                );
            case 'Complete':
                return (
                    <Button variant="outline" size="xs" className="border-green-600 text-green-600 hover:bg-green-50" disabled>
                        <CheckCircle className="mr-1 h-4 w-4" />
                        Dicek
                    </Button>
                );
            default:
                return null;
        }
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Pelayanan Bidan" />

            <div className="space-y-6 p-6">
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between">
                        <div className="flex items-center gap-2">
                            <div className="relative">
                                <Search className={`absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-gray-400 ${isSearching || isLoadingMore ? 'animate-pulse' : ''}`} />
                                <Input
                                    placeholder="Cari pasien, nomor RM, atau registrasi..."
                                    value={search}
                                    onChange={handleSearchChange}
                                    className="w-64 pl-10 pr-10"
                                />
                                {search && (
                                    <Button
                                        variant="ghost"
                                        size="sm"
                                        className="absolute top-1/2 right-1 h-6 w-6 -translate-y-1/2 p-0 hover:bg-gray-100"
                                        onClick={handleClearSearch}
                                        disabled={isLoadingMore}
                                    >
                                        <X className="h-4 w-4 text-gray-400" />
                                    </Button>
                                )}
                            </div>
                        </div>
                    </CardHeader>
                    <CardContent>
                        {loading || isSearching ? (
                            <div className="p-8 text-center text-muted-foreground">
                                {isSearching ? 'Mencari data...' : 'Memuat data...'}
                            </div>
                        ) : (
                            <div className="overflow-x-auto">
                                <table className="w-full border-collapse">
                                    <thead>
                                        <tr className="border-b">
                                            <th className="p-2 text-center text-sm font-semibold">Status</th>
                                            <th className="p-2 text-left text-sm font-semibold">No.RM</th>
                                            <th className="p-2 text-left text-sm font-semibold">Pasien</th>
                                            <th className="p-2 text-center text-sm font-semibold">No.Antrian</th>
                                            <th className="p-2 text-center text-sm font-semibold">No.Registrasi</th>
                                            <th className="p-2 text-center text-sm font-semibold">Tanggal Kunjungan</th>
                                            <th className="p-2 text-left text-sm font-semibold">Poli</th>
                                            <th className="p-2 text-left text-sm font-semibold">Bidan</th>
                                            <th className="p-2 text-center text-sm font-semibold">Tindakan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {filteredPelayanan.length > 0 ? (
                                            filteredPelayanan.map((row: PelayananData) => (
                                                <tr key={row.id} className="border-b hover:bg-muted/50">
                                                    <td className="p-2 text-center">{getStatusBadge(row.tindakan_button)}</td>
                                                    <td className="p-2 font-mono">{row.nomor_rm}</td>
                                                    <td className="p-2">{row.pasien?.nama}</td>
                                                    <td className="p-2 text-center font-mono">{row.pendaftaran?.antrian}</td>
                                                    <td className="p-2 text-center font-mono">{row.nomor_register}</td>
                                                    <td className="p-2 text-center">
                                                        {row.tanggal_kujungan ? format(new Date(row.tanggal_kujungan), 'dd-MM-yyyy', { locale: id }) : '-'}
                                                    </td>
                                                    <td className="p-2">{row.poli?.nama}</td>
                                                    {/* Display bidan name (can falback to dokter field if populated there) */}
                                                    <td className="p-2">{row.bidan?.namauser?.name || row.dokter?.namauser?.name}</td>
                                                    <td className="p-2 text-center">
                                                        <div className="flex flex-col items-center gap-2">{getActionButtons(row)}</div>
                                                    </td>
                                                </tr>
                                            ))
                                        ) : (
                                            <tr>
                                                <td colSpan={9} className="p-8 text-center text-muted-foreground">
                                                    {debouncedSearch.trim()
                                                        ? `Tidak ditemukan hasil untuk "${debouncedSearch}"`
                                                        : 'Tidak ada data pelayanan'
                                                    }
                                                </td>
                                            </tr>
                                        )}
                                    </tbody>
                                </table>
                            </div>
                        )}

                        {/* Pagination */}
                        {filteredPelayanan.length > 0 && (
                            <div className="flex items-center justify-between border-t px-6 py-4">
                                <div className="flex items-center gap-4">
                                    <div className="flex items-center gap-2">
                                        <Label htmlFor="items-per-page" className="text-sm">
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
                                                    <Button variant="outline" size="sm" onClick={() => handlePageChange(totalPages)} className="h-8 w-8 p-0">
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
            </div>
        </AppLayout>
    );
}
