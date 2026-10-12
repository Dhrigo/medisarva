'use client';

import { Head, router, usePage } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { toast } from 'sonner';

// UI Components
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog, DialogContent, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';

// Icons
import { ChevronDown, ChevronRight, Pencil, Plus, Search, Trash2 } from 'lucide-react';

// Layouts & Types
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';

// Interfaces
interface Pemeriksaan {
    id: number;
    nama: string;
    id_jenis: number;
}

interface Jenis {
    id: number;
    nama: string;
    pemeriksaans: Pemeriksaan[];
}

interface PageProps {
    jenises: Jenis[];
    flash?: {
        success?: string;
        error?: string;
    };
}

// Constants
const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Data Master', href: '' },
    { title: 'Medis', href: '' },
    { title: 'Radiologi', href: '' },
];

export default function Index() {
    const { jenises, flash } = usePage().props as unknown as PageProps;

    // State Management
    const [search, setSearch] = useState('');
    const [searchPemeriksaan, setSearchPemeriksaan] = useState('');
    const [selectedJenis, setSelectedJenis] = useState<Jenis | null>(null);

    // Modal State - Jenis
    const [open, setOpen] = useState(false);
    const [editId, setEditId] = useState<number | null>(null);
    const [namaJenis, setNamaJenis] = useState('');

    // Modal State - Pemeriksaan
    const [pemeriksaanOpen, setPemeriksaanOpen] = useState(false);
    const [pemeriksaanEditId, setPemeriksaanEditId] = useState<number | null>(null);
    const [namaPemeriksaan, setNamaPemeriksaan] = useState('');
    const [selectedJenisId, setSelectedJenisId] = useState<number | null>(null);

    // Modal State - Delete
    const [deleteOpen, setDeleteOpen] = useState(false);
    const [deleteId, setDeleteId] = useState<number | null>(null);
    const [deleteNama, setDeleteNama] = useState('');
    const [deleteType, setDeleteType] = useState<'jenis' | 'pemeriksaan'>('jenis');

    // Computed Values
    const filteredJenises = jenises.filter((jenis) => jenis.nama.toLowerCase().includes(search.toLowerCase()));

    const filteredPemeriksaans = selectedJenis?.pemeriksaans?.filter(
        (pemeriksaan) => pemeriksaan.nama.toLowerCase().includes(searchPemeriksaan.toLowerCase()),
    ) || [];

    // Effects
    useEffect(() => {
        if (flash?.success) {
            toast.success(flash.success);
        }
        if (flash?.error) {
            toast.error(flash.error);
        }
    }, [flash]);

    // Event Handlers - Jenis
    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();

        if (editId) {
            router.put(
                `/datamaster/medis/radiologi-jenis/${editId}`,
                { nama: namaJenis },
                {
                    preserveScroll: true,
                    onSuccess: () => {
                        setOpen(false);
                        setNamaJenis('');
                        setEditId(null);
                    },
                },
            );
        } else {
            router.post(
                '/datamaster/medis/radiologi-jenis',
                { nama: namaJenis },
                {
                    preserveScroll: true,
                    onSuccess: () => {
                        setOpen(false);
                        setNamaJenis('');
                        setEditId(null);
                    },
                },
            );
        }
    };

    const handleOpenEdit = (jenis: Jenis) => {
        setEditId(jenis.id);
        setNamaJenis(jenis.nama);
        setOpen(true);
    };

    // Event Handlers - Pemeriksaan
    const handlePemeriksaanSubmit = (e: React.FormEvent) => {
        e.preventDefault();

        if (!selectedJenisId) {
            toast.error('Pilih jenis terlebih dahulu');
            return;
        }

        if (pemeriksaanEditId) {
            router.put(
                `/datamaster/medis/radiologi-pemeriksaan/${pemeriksaanEditId}`,
                {
                    nama: namaPemeriksaan,
                    id_jenis: selectedJenisId,
                },
                {
                    preserveScroll: true,
                    onSuccess: () => {
                        setPemeriksaanOpen(false);
                        setNamaPemeriksaan('');
                        setPemeriksaanEditId(null);
                        setSelectedJenisId(null);
                    },
                },
            );
        } else {
            router.post(
                '/datamaster/medis/radiologi-pemeriksaan',
                {
                    nama: namaPemeriksaan,
                    id_jenis: selectedJenisId,
                },
                {
                    preserveScroll: true,
                    onSuccess: () => {
                        setPemeriksaanOpen(false);
                        setNamaPemeriksaan('');
                        setPemeriksaanEditId(null);
                        setSelectedJenisId(null);
                    },
                },
            );
        }
    };

    const handleOpenPemeriksaanEdit = (pemeriksaan: Pemeriksaan) => {
        setPemeriksaanEditId(pemeriksaan.id);
        setNamaPemeriksaan(pemeriksaan.nama);
        setSelectedJenisId(pemeriksaan.id_jenis);
        setPemeriksaanOpen(true);
    };

    // Event Handlers - Delete
    const handleOpenDelete = (item: Jenis | Pemeriksaan, type: 'jenis' | 'pemeriksaan') => {
        setDeleteId(item.id);
        setDeleteType(type);
        if (type === 'jenis') {
            setDeleteNama((item as Jenis).nama);
        } else {
            setDeleteNama((item as Pemeriksaan).nama);
        }
        setDeleteOpen(true);
    };

    const handleDelete = () => {
        if (!deleteId) return;

        if (deleteType === 'jenis') {
            router.delete(`/datamaster/medis/radiologi-jenis/${deleteId}`, { preserveScroll: true });
        } else {
            router.delete(`/datamaster/medis/radiologi-pemeriksaan/${deleteId}`, { preserveScroll: true });
        }

        setDeleteOpen(false);
        setDeleteId(null);
    };

    // Event Handlers - UI
    const handleSelectJenis = (jenis: Jenis) => {
        setSelectedJenis(jenis);
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Radiologi Jenis dan Pemeriksaan" />

            <div className="p-6">
                <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    {/* Card 1: Jenis Radiologi */}
                    <Card className="border-border bg-card">
                        <CardHeader className="flex flex-row items-center justify-between">
                            <CardTitle>Jenis Radiologi</CardTitle>
                            <Button
                                size="sm"
                                onClick={() => {
                                    setEditId(null);
                                    setNamaJenis('');
                                    setOpen(true);
                                }}
                            >
                                <Plus className="mr-2 h-4 w-4" /> Tambah
                            </Button>
                        </CardHeader>

                        <CardContent>
                            <div className="mb-4">
                                <div className="relative">
                                    <Search className="absolute top-2.5 left-2 h-4 w-4 text-gray-400" />
                                    <Input
                                        placeholder="Cari jenis..."
                                        value={search}
                                        onChange={(e) => setSearch(e.target.value)}
                                        className="pl-8"
                                    />
                                </div>
                            </div>

                            <div className="space-y-2 max-h-[600px] overflow-y-auto">
                                {filteredJenises.length > 0 ? (
                                    filteredJenises.map((jenis) => (
                                        <div
                                            key={jenis.id}
                                            onClick={() => handleSelectJenis(jenis)}
                                            className={`p-4 rounded-lg border cursor-pointer transition-all ${
                                                selectedJenis?.id === jenis.id
                                                    ? 'border-primary bg-primary/10'
                                                    : 'border-border bg-card hover:bg-muted/50'
                                            }`}
                                        >
                                            <div className="flex items-center justify-between">
                                                <div className="flex-1">
                                                    <h3 className="font-medium text-foreground">{jenis.nama}</h3>
                                                    <p className="text-xs text-muted-foreground mt-1">
                                                        {jenis.pemeriksaans?.length || 0} Pemeriksaan
                                                    </p>
                                                </div>
                                                <div className="flex items-center gap-1">
                                                    <Button
                                                        size="sm"
                                                        variant="ghost"
                                                        onClick={(e) => {
                                                            e.stopPropagation();
                                                            handleOpenEdit(jenis);
                                                        }}
                                                        className="h-8 w-8 p-0"
                                                    >
                                                        <Pencil className="h-4 w-4" />
                                                    </Button>
                                                    <Button
                                                        size="sm"
                                                        variant="ghost"
                                                        onClick={(e) => {
                                                            e.stopPropagation();
                                                            handleOpenDelete(jenis, 'jenis');
                                                        }}
                                                        className="h-8 w-8 p-0 text-destructive hover:text-destructive"
                                                    >
                                                        <Trash2 className="h-4 w-4" />
                                                    </Button>
                                                </div>
                                            </div>
                                        </div>
                                    ))
                                ) : (
                                    <div className="text-center py-8 text-muted-foreground">
                                        Tidak ada data jenis radiologi.
                                    </div>
                                )}
                            </div>
                        </CardContent>
                    </Card>

                    {/* Card 2: Pemeriksaan Radiologi */}
                    <Card className="border-border bg-card">
                        <CardHeader className="flex flex-row items-center justify-between">
                            <div>
                                <CardTitle>Pemeriksaan Radiologi</CardTitle>
                                {selectedJenis && (
                                    <p className="text-sm text-muted-foreground mt-1">
                                        dari <span className="font-medium">{selectedJenis.nama}</span>
                                    </p>
                                )}
                            </div>
                            {selectedJenis && (
                                <Button
                                    size="sm"
                                    onClick={() => {
                                        setSelectedJenisId(selectedJenis.id);
                                        setNamaPemeriksaan('');
                                        setPemeriksaanEditId(null);
                                        setPemeriksaanOpen(true);
                                    }}
                                >
                                    <Plus className="mr-2 h-4 w-4" /> Tambah
                                </Button>
                            )}
                        </CardHeader>

                        <CardContent>
                            {selectedJenis ? (
                                <>
                                    <div className="mb-4">
                                        <div className="relative">
                                            <Search className="absolute top-2.5 left-2 h-4 w-4 text-gray-400" />
                                            <Input
                                                placeholder="Cari pemeriksaan..."
                                                value={searchPemeriksaan}
                                                onChange={(e) => setSearchPemeriksaan(e.target.value)}
                                                className="pl-8"
                                            />
                                        </div>
                                    </div>

                                    <div className="space-y-2 max-h-[600px] overflow-y-auto">
                                        {filteredPemeriksaans.length > 0 ? (
                                            filteredPemeriksaans.map((pemeriksaan) => (
                                                <div
                                                    key={pemeriksaan.id}
                                                    className="p-4 rounded-lg border border-border bg-card hover:bg-muted/50 transition-all"
                                                >
                                                    <div className="flex items-center justify-between">
                                                        <div className="flex-1">
                                                            <h3 className="font-medium text-foreground">{pemeriksaan.nama}</h3>
                                                        </div>
                                                        <div className="flex items-center gap-1">
                                                            <Button
                                                                size="sm"
                                                                variant="ghost"
                                                                onClick={() => handleOpenPemeriksaanEdit(pemeriksaan)}
                                                                className="h-8 w-8 p-0"
                                                            >
                                                                <Pencil className="h-4 w-4" />
                                                            </Button>
                                                            <Button
                                                                size="sm"
                                                                variant="ghost"
                                                                onClick={() => handleOpenDelete(pemeriksaan, 'pemeriksaan')}
                                                                className="h-8 w-8 p-0 text-destructive hover:text-destructive"
                                                            >
                                                                <Trash2 className="h-4 w-4" />
                                                            </Button>
                                                        </div>
                                                    </div>
                                                </div>
                                            ))
                                        ) : (
                                            <div className="text-center py-8 text-muted-foreground">
                                                {searchPemeriksaan ? 'Tidak ada pemeriksaan yang cocok.' : 'Belum ada pemeriksaan.'}
                                            </div>
                                        )}
                                    </div>
                                </>
                            ) : (
                                <div className="flex flex-col items-center justify-center py-16 text-center">
                                    <ChevronRight className="h-12 w-12 text-muted-foreground/50 mb-4" />
                                    <p className="text-muted-foreground">Pilih jenis radiologi untuk melihat pemeriksaan</p>
                                </div>
                            )}
                        </CardContent>
                    </Card>
                </div>
            </div>

            {/* Modal Tambah/Edit Jenis */}
            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader className="pb-4">
                        <DialogTitle className="text-lg">{editId ? 'Edit Jenis Radiologi' : 'Tambah Jenis Radiologi'}</DialogTitle>
                    </DialogHeader>

                    <form onSubmit={handleSubmit} className="space-y-4">
                        <div className="space-y-3">
                            <label className="text-sm font-medium">Nama Jenis</label>
                            <Input
                                placeholder="Masukkan nama jenis"
                                value={namaJenis}
                                onChange={(e) => setNamaJenis(e.target.value)}
                                className="w-full"
                                required
                            />
                        </div>

                        <DialogFooter className="flex justify-end space-x-3 pt-4">
                            <Button type="button" variant="outline" onClick={() => setOpen(false)}>
                                Batal
                            </Button>
                            <Button type="submit" className="min-w-[100px]">
                                {editId ? 'Update' : 'Simpan'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Modal Tambah/Edit Pemeriksaan */}
            <Dialog open={pemeriksaanOpen} onOpenChange={setPemeriksaanOpen}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader className="pb-4">
                        <DialogTitle className="text-lg">{pemeriksaanEditId ? 'Edit Pemeriksaan' : 'Tambah Pemeriksaan'}</DialogTitle>
                    </DialogHeader>

                    <form onSubmit={handlePemeriksaanSubmit} className="space-y-4">
                        <div className="space-y-3">
                            <label className="text-sm font-medium">Jenis Radiologi</label>
                            <Select
                                value={selectedJenisId?.toString() || ''}
                                onValueChange={(value) => setSelectedJenisId(parseInt(value))}
                                disabled={!!pemeriksaanEditId}
                            >
                                <SelectTrigger className="w-full">
                                    <SelectValue placeholder="Pilih Jenis" />
                                </SelectTrigger>
                                <SelectContent>
                                    {jenises.map((jenis) => (
                                        <SelectItem key={jenis.id} value={jenis.id.toString()}>
                                            {jenis.nama}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>

                        <div className="space-y-3">
                            <label className="text-sm font-medium">Nama Pemeriksaan</label>
                            <Input
                                placeholder="Masukkan nama pemeriksaan"
                                value={namaPemeriksaan}
                                onChange={(e) => setNamaPemeriksaan(e.target.value)}
                                className="w-full"
                                required
                            />
                        </div>

                        <DialogFooter className="flex justify-end space-x-3 pt-4">
                            <Button type="button" variant="outline" onClick={() => setPemeriksaanOpen(false)}>
                                Batal
                            </Button>
                            <Button type="submit" className="min-w-[100px]">
                                {pemeriksaanEditId ? 'Update' : 'Simpan'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Modal Konfirmasi Hapus */}
            <Dialog open={deleteOpen} onOpenChange={setDeleteOpen}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader className="pb-4">
                        <DialogTitle className="text-lg">Konfirmasi Hapus</DialogTitle>
                    </DialogHeader>

                    <div className="py-4">
                        <p className="text-muted-foreground">
                            Apakah Anda yakin ingin menghapus {deleteType === 'jenis' ? 'Jenis' : 'Pemeriksaan'}{' '}
                            <span className="font-medium">{deleteNama}</span>?
                        </p>
                        {deleteType === 'jenis' && <p className="mt-2 text-sm text-muted-foreground">Semua pemeriksaan terkait juga akan dihapus.</p>}
                    </div>

                    <DialogFooter className="flex justify-end space-x-3 pt-4">
                        <Button type="button" variant="outline" onClick={() => setDeleteOpen(false)}>
                            Batal
                        </Button>
                        <Button type="button" variant="destructive" onClick={handleDelete} className="min-w-[100px]">
                            Hapus
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </AppLayout>
    );
}
