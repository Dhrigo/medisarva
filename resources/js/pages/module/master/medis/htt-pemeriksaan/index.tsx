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
interface Htt_Subpemeriksaan {
    id: number;
    nama: string;
    id_htt_pemeriksaan: number;
}

interface Htt_Pemeriksaan {
    id: number;
    nama_pemeriksaan: string;
    htt_subpemeriksaans: Htt_Subpemeriksaan[];
}

interface PageProps {
    htt_pemeriksaans: Htt_Pemeriksaan[];
    flash?: {
        success?: string;
        error?: string;
    };
}

// Constants
const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Data Master', href: '' },
    { title: 'Medis', href: '' },
    { title: 'Head To Toe Pemeriksaan', href: '' },
];

export default function Index() {
    const { htt_pemeriksaans, flash } = usePage().props as unknown as PageProps;

    // State Management
    const [search, setSearch] = useState('');
    const [searchSub, setSearchSub] = useState('');
    const [selectedPemeriksaan, setSelectedPemeriksaan] = useState<Htt_Pemeriksaan | null>(null);

    // Modal State - Pemeriksaan
    const [open, setOpen] = useState(false);
    const [editId, setEditId] = useState<number | null>(null);
    const [namaPemeriksaan, setNamaPemeriksaan] = useState('');

    // Modal State - Sub Pemeriksaan
    const [subOpen, setSubOpen] = useState(false);
    const [subEditId, setSubEditId] = useState<number | null>(null);
    const [subNama, setSubNama] = useState('');
    const [selectedPemeriksaanId, setSelectedPemeriksaanId] = useState<number | null>(null);

    // Modal State - Delete
    const [deleteOpen, setDeleteOpen] = useState(false);
    const [deleteId, setDeleteId] = useState<number | null>(null);
    const [deleteNama, setDeleteNama] = useState('');
    const [deleteType, setDeleteType] = useState<'pemeriksaan' | 'subpemeriksaan'>('pemeriksaan');

    // Computed Values
    const filteredHtt_pemeriksaans = htt_pemeriksaans.filter((a) => a.nama_pemeriksaan.toLowerCase().includes(search.toLowerCase()));

    const filteredSubpemeriksaans = selectedPemeriksaan?.htt_subpemeriksaans?.filter(
        (sub) => sub.nama.toLowerCase().includes(searchSub.toLowerCase()),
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

    // Event Handlers - Pemeriksaan
    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();

        if (editId) {
            router.put(
                `/datamaster/medis/htt-pemeriksaan/${editId}`,
                { nama_pemeriksaan: namaPemeriksaan },
                {
                    preserveScroll: true,
                    onSuccess: () => {
                        setOpen(false);
                        setNamaPemeriksaan('');
                        setEditId(null);
                    },
                },
            );
        } else {
            router.post(
                '/datamaster/medis/htt-pemeriksaan',
                { nama_pemeriksaan: namaPemeriksaan },
                {
                    preserveScroll: true,
                    onSuccess: () => {
                        setOpen(false);
                        setNamaPemeriksaan('');
                        setEditId(null);
                    },
                },
            );
        }
    };

    const handleOpenEdit = (htt_pemeriksaan: Htt_Pemeriksaan) => {
        setEditId(htt_pemeriksaan.id);
        setNamaPemeriksaan(htt_pemeriksaan.nama_pemeriksaan);
        setOpen(true);
    };

    // Event Handlers - Sub Pemeriksaan
    const handleSubSubmit = (e: React.FormEvent) => {
        e.preventDefault();

        if (!selectedPemeriksaanId) {
            toast.error('Pilih pemeriksaan terlebih dahulu');
            return;
        }

        if (subEditId) {
            router.put(
                `/datamaster/medis/htt-subpemeriksaan/${subEditId}`,
                {
                    nama: subNama,
                    id_htt_pemeriksaan: selectedPemeriksaanId,
                },
                {
                    preserveScroll: true,
                    onSuccess: () => {
                        setSubOpen(false);
                        setSubNama('');
                        setSubEditId(null);
                        setSelectedPemeriksaanId(null);
                    },
                },
            );
        } else {
            router.post(
                '/datamaster/medis/htt-subpemeriksaan',
                {
                    nama: subNama,
                    id_htt_pemeriksaan: selectedPemeriksaanId,
                },
                {
                    preserveScroll: true,
                    onSuccess: () => {
                        setSubOpen(false);
                        setSubNama('');
                        setSubEditId(null);
                        setSelectedPemeriksaanId(null);
                    },
                },
            );
        }
    };

    const handleOpenSubEdit = (subpemeriksaan: Htt_Subpemeriksaan) => {
        setSubEditId(subpemeriksaan.id);
        setSubNama(subpemeriksaan.nama);
        setSelectedPemeriksaanId(subpemeriksaan.id_htt_pemeriksaan);
        setSubOpen(true);
    };

    // Event Handlers - Delete
    const handleOpenDelete = (item: Htt_Pemeriksaan | Htt_Subpemeriksaan, type: 'pemeriksaan' | 'subpemeriksaan') => {
        setDeleteId(item.id);
        setDeleteType(type);
        if (type === 'pemeriksaan') {
            setDeleteNama((item as Htt_Pemeriksaan).nama_pemeriksaan);
        } else {
            setDeleteNama((item as Htt_Subpemeriksaan).nama);
        }
        setDeleteOpen(true);
    };

    const handleDelete = () => {
        if (!deleteId) return;

        if (deleteType === 'pemeriksaan') {
            router.delete(`/datamaster/medis/htt-pemeriksaan/${deleteId}`, { preserveScroll: true });
        } else {
            router.delete(`/datamaster/medis/htt-subpemeriksaan/${deleteId}`, { preserveScroll: true });
        }

        setDeleteOpen(false);
        setDeleteId(null);
    };

    // Event Handlers - UI
    const handleSelectPemeriksaan = (pemeriksaan: Htt_Pemeriksaan) => {
        setSelectedPemeriksaan(pemeriksaan);
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Data HTT Pemeriksaan" />

            <div className="p-6">
                <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    {/* Card 1: Pemeriksaan */}
                    <Card className="border-border bg-card">
                        <CardHeader className="flex flex-row items-center justify-between">
                            <CardTitle>Head To Toe Pemeriksaan</CardTitle>
                            <Button
                                size="sm"
                                onClick={() => {
                                    setEditId(null);
                                    setNamaPemeriksaan('');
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
                                        placeholder="Cari pemeriksaan..."
                                        value={search}
                                        onChange={(e) => setSearch(e.target.value)}
                                        className="pl-8"
                                    />
                                </div>
                            </div>

                            <div className="space-y-2 max-h-[600px] overflow-y-auto">
                                {filteredHtt_pemeriksaans.length > 0 ? (
                                    filteredHtt_pemeriksaans.map((item) => (
                                        <div
                                            key={item.id}
                                            onClick={() => handleSelectPemeriksaan(item)}
                                            className={`p-4 rounded-lg border cursor-pointer transition-all ${
                                                selectedPemeriksaan?.id === item.id
                                                    ? 'border-primary bg-primary/10'
                                                    : 'border-border bg-card hover:bg-muted/50'
                                            }`}
                                        >
                                            <div className="flex items-center justify-between">
                                                <div className="flex-1">
                                                    <h3 className="font-medium text-foreground">{item.nama_pemeriksaan}</h3>
                                                    <p className="text-xs text-muted-foreground mt-1">
                                                        {item.htt_subpemeriksaans?.length || 0} Sub-pemeriksaan
                                                    </p>
                                                </div>
                                                <div className="flex items-center gap-1">
                                                    <Button
                                                        size="sm"
                                                        variant="ghost"
                                                        onClick={(e) => {
                                                            e.stopPropagation();
                                                            handleOpenEdit(item);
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
                                                            handleOpenDelete(item, 'pemeriksaan');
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
                                        Tidak ada data pemeriksaan.
                                    </div>
                                )}
                            </div>
                        </CardContent>
                    </Card>

                    {/* Card 2: Subpemeriksaan */}
                    <Card className="border-border bg-card">
                        <CardHeader className="flex flex-row items-center justify-between">
                            <div>
                                <CardTitle>Sub-pemeriksaan</CardTitle>
                                {selectedPemeriksaan && (
                                    <p className="text-sm text-muted-foreground mt-1">
                                        dari <span className="font-medium">{selectedPemeriksaan.nama_pemeriksaan}</span>
                                    </p>
                                )}
                            </div>
                            {selectedPemeriksaan && (
                                <Button
                                    size="sm"
                                    onClick={() => {
                                        setSelectedPemeriksaanId(selectedPemeriksaan.id);
                                        setSubNama('');
                                        setSubEditId(null);
                                        setSubOpen(true);
                                    }}
                                >
                                    <Plus className="mr-2 h-4 w-4" /> Tambah
                                </Button>
                            )}
                        </CardHeader>

                        <CardContent>
                            {selectedPemeriksaan ? (
                                <>
                                    <div className="mb-4">
                                        <div className="relative">
                                            <Search className="absolute top-2.5 left-2 h-4 w-4 text-gray-400" />
                                            <Input
                                                placeholder="Cari sub-pemeriksaan..."
                                                value={searchSub}
                                                onChange={(e) => setSearchSub(e.target.value)}
                                                className="pl-8"
                                            />
                                        </div>
                                    </div>

                                    <div className="space-y-2 max-h-[600px] overflow-y-auto">
                                        {filteredSubpemeriksaans.length > 0 ? (
                                            filteredSubpemeriksaans.map((sub) => (
                                                <div
                                                    key={sub.id}
                                                    className="p-4 rounded-lg border border-border bg-card hover:bg-muted/50 transition-all"
                                                >
                                                    <div className="flex items-center justify-between">
                                                        <div className="flex-1">
                                                            <h3 className="font-medium text-foreground">{sub.nama}</h3>
                                                        </div>
                                                        <div className="flex items-center gap-1">
                                                            <Button
                                                                size="sm"
                                                                variant="ghost"
                                                                onClick={() => handleOpenSubEdit(sub)}
                                                                className="h-8 w-8 p-0"
                                                            >
                                                                <Pencil className="h-4 w-4" />
                                                            </Button>
                                                            <Button
                                                                size="sm"
                                                                variant="ghost"
                                                                onClick={() => handleOpenDelete(sub, 'subpemeriksaan')}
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
                                                {searchSub ? 'Tidak ada sub-pemeriksaan yang cocok.' : 'Belum ada sub-pemeriksaan.'}
                                            </div>
                                        )}
                                    </div>
                                </>
                            ) : (
                                <div className="flex flex-col items-center justify-center py-16 text-center">
                                    <ChevronRight className="h-12 w-12 text-muted-foreground/50 mb-4" />
                                    <p className="text-muted-foreground">Pilih pemeriksaan untuk melihat sub-pemeriksaan</p>
                                </div>
                            )}
                        </CardContent>
                    </Card>
                </div>
            </div>

            {/* Modal Tambah/Edit Pemeriksaan */}
            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent className="border-border bg-background">
                    <DialogHeader>
                        <DialogTitle className="text-foreground">
                            {editId ? 'Edit Pemeriksaan Head To Toe' : 'Tambah Pemeriksaan Head To Toe'}
                        </DialogTitle>
                    </DialogHeader>

                    <form onSubmit={handleSubmit} className="space-y-4">
                        <Input
                            placeholder="Nama Pemeriksaan"
                            value={namaPemeriksaan}
                            onChange={(e) => setNamaPemeriksaan(e.target.value)}
                            required
                            className="border-border bg-background text-foreground placeholder:text-muted-foreground"
                        />

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setOpen(false)}
                                className="border-border text-foreground hover:bg-muted"
                            >
                                Batal
                            </Button>
                            <Button type="submit" className="bg-primary text-primary-foreground hover:bg-primary/90">
                                Simpan
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Modal Tambah/Edit Sub-pemeriksaan */}
            <Dialog open={subOpen} onOpenChange={setSubOpen}>
                <DialogContent className="border-border bg-background">
                    <DialogHeader>
                        <DialogTitle className="text-foreground">{subEditId ? 'Edit Sub Pemeriksaan' : 'Tambah Sub Pemeriksaan'}</DialogTitle>
                    </DialogHeader>

                    <form onSubmit={handleSubSubmit} className="space-y-4">
                        <Select
                            value={selectedPemeriksaanId?.toString() || ''}
                            onValueChange={(value) => setSelectedPemeriksaanId(parseInt(value))}
                            disabled={!!subEditId}
                        >
                            <SelectTrigger className="border-border bg-background text-foreground">
                                <SelectValue placeholder="Pilih Pemeriksaan" />
                            </SelectTrigger>
                            <SelectContent className="border-border bg-background">
                                {htt_pemeriksaans.map((pemeriksaan) => (
                                    <SelectItem key={pemeriksaan.id} value={pemeriksaan.id.toString()} className="text-foreground hover:bg-muted">
                                        {pemeriksaan.nama_pemeriksaan}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>

                        <Input
                            placeholder="Nama Sub Pemeriksaan"
                            value={subNama}
                            onChange={(e) => setSubNama(e.target.value)}
                            required
                            className="border-border bg-background text-foreground placeholder:text-muted-foreground"
                        />

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setSubOpen(false)}
                                className="border-border text-foreground hover:bg-muted"
                            >
                                Batal
                            </Button>
                            <Button type="submit" className="bg-primary text-primary-foreground hover:bg-primary/90">
                                Simpan
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Modal Konfirmasi Hapus */}
            <Dialog open={deleteOpen} onOpenChange={setDeleteOpen}>
                <DialogContent className="border-border bg-background">
                    <DialogHeader>
                        <DialogTitle className="text-foreground">Konfirmasi Hapus</DialogTitle>
                    </DialogHeader>

                    <p className="text-foreground">
                        Apakah Anda yakin ingin menghapus {deleteType === 'pemeriksaan' ? 'Pemeriksaan' : 'Sub Pemeriksaan'}{' '}
                        <span className="font-semibold">{deleteNama}</span>?
                        {deleteType === 'pemeriksaan' && ' Semua sub-pemeriksaan terkait juga akan dihapus.'}
                    </p>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => setDeleteOpen(false)}
                            className="border-border text-foreground hover:bg-muted"
                        >
                            Batal
                        </Button>
                        <Button
                            type="button"
                            variant="destructive"
                            onClick={handleDelete}
                            className="bg-destructive text-destructive-foreground hover:bg-destructive/90"
                        >
                            Hapus
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </AppLayout>
    );
}
