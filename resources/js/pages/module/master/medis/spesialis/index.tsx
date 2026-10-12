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

// Icons
import { ChevronRight, Pencil, Plus, RefreshCw, Search, Trash2 } from 'lucide-react';

// Layouts & Types
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';

// Interfaces
interface Subspesialis {
    id: number;
    nama: string;
    kode: string;
    kode_rujukan: string;
    id_spesialis: number;
}

interface Spesialis {
    id: number;
    nama: string;
    kode: string;
    subspesialis: Subspesialis[];
}

interface PageProps {
    spesialis: Spesialis[];
    flash?: {
        success?: string;
        error?: string;
    };
}

// Constants
const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Data Master', href: '' },
    { title: 'Medis', href: '' },
    { title: 'Spesialis', href: '' },
];

export default function Index() {
    const { spesialis, flash } = usePage().props as unknown as PageProps;

    // State Management
    const [search, setSearch] = useState('');
    const [searchSub, setSearchSub] = useState('');
    const [selectedSpesialis, setSelectedSpesialis] = useState<Spesialis | null>(null);

    // Modal State - Spesialis
    const [open, setOpen] = useState(false);
    const [editId, setEditId] = useState<number | null>(null);
    const [namaSpesialis, setNamaSpesialis] = useState('');
    const [kodeSpesialis, setKodeSpesialis] = useState('');

    // Modal State - Sub Spesialis
    const [subOpen, setSubOpen] = useState(false);
    const [subEditId, setSubEditId] = useState<number | null>(null);
    const [subNama, setSubNama] = useState('');
    const [subKode, setSubKode] = useState('');
    const [subKodeRujukan, setSubKodeRujukan] = useState('');
    const [selectedSpesialisId, setSelectedSpesialisId] = useState<number | null>(null);

    // Modal State - Delete
    const [deleteOpen, setDeleteOpen] = useState(false);
    const [deleteId, setDeleteId] = useState<number | null>(null);
    const [deleteNama, setDeleteNama] = useState('');
    const [deleteType, setDeleteType] = useState<'spesialis' | 'subspesialis'>('spesialis');

    // Modal State - Sync
    const [syncSpesialisLoading, setSyncSpesialisLoading] = useState(false);
    const [syncingSubId, setSyncingSubId] = useState<string | null>(null);

    // Computed Values
    const filteredSpesialis = spesialis.filter(
        (a) => a.nama.toLowerCase().includes(search.toLowerCase()) || a.kode.toLowerCase().includes(search.toLowerCase()),
    );

    const filteredSubspesialis = selectedSpesialis?.subspesialis?.filter(
        (sub) => sub.nama.toLowerCase().includes(searchSub.toLowerCase()) || sub.kode.toLowerCase().includes(searchSub.toLowerCase()),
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

    // Event Handlers - Spesialis
    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();

        if (editId) {
            router.put(
                `/datamaster/medis/spesialis/${editId}`,
                { nama: namaSpesialis, kode: kodeSpesialis },
                {
                    preserveScroll: true,
                    onSuccess: () => {
                        setOpen(false);
                        setNamaSpesialis('');
                        setKodeSpesialis('');
                        setEditId(null);
                    },
                },
            );
        } else {
            router.post(
                '/datamaster/medis/spesialis',
                { nama: namaSpesialis, kode: kodeSpesialis },
                {
                    preserveScroll: true,
                    onSuccess: () => {
                        setOpen(false);
                        setNamaSpesialis('');
                        setKodeSpesialis('');
                        setEditId(null);
                    },
                },
            );
        }
    };

    const handleOpenEdit = (spesialisItem: Spesialis) => {
        setEditId(spesialisItem.id);
        setNamaSpesialis(spesialisItem.nama);
        setKodeSpesialis(spesialisItem.kode);
        setOpen(true);
    };

    // Event Handlers - Sub Spesialis
    const handleSubSubmit = (e: React.FormEvent) => {
        e.preventDefault();

        if (!selectedSpesialisId) {
            toast.error('Pilih spesialis terlebih dahulu');
            return;
        }

        if (subEditId) {
            router.put(
                `/datamaster/medis/subspesialis/${subEditId}`,
                {
                    nama: subNama,
                    kode: subKode,
                    kode_rujukan: subKodeRujukan,
                    id_spesialis: selectedSpesialisId,
                },
                {
                    preserveScroll: true,
                    onSuccess: () => {
                        setSubOpen(false);
                        setSubNama('');
                        setSubKode('');
                        setSubKodeRujukan('');
                        setSubEditId(null);
                        setSelectedSpesialisId(null);
                    },
                },
            );
        } else {
            router.post(
                '/datamaster/medis/subspesialis',
                {
                    nama: subNama,
                    kode: subKode,
                    kode_rujukan: subKodeRujukan,
                    id_spesialis: selectedSpesialisId,
                },
                {
                    preserveScroll: true,
                    onSuccess: () => {
                        setSubOpen(false);
                        setSubNama('');
                        setSubKode('');
                        setSubKodeRujukan('');
                        setSubEditId(null);
                        setSelectedSpesialisId(null);
                    },
                },
            );
        }
    };

    const handleOpenSubEdit = (subspesialis: Subspesialis) => {
        setSubEditId(subspesialis.id);
        setSubNama(subspesialis.nama);
        setSubKode(subspesialis.kode);
        setSubKodeRujukan(subspesialis.kode_rujukan);
        setSelectedSpesialisId(subspesialis.id_spesialis);
        setSubOpen(true);
    };

    // Event Handlers - Delete
    const handleOpenDelete = (item: Spesialis | Subspesialis, type: 'spesialis' | 'subspesialis') => {
        setDeleteId(item.id);
        setDeleteType(type);
        if (type === 'spesialis') {
            setDeleteNama((item as Spesialis).nama);
        } else {
            setDeleteNama((item as Subspesialis).nama);
        }
        setDeleteOpen(true);
    };

    const handleDelete = () => {
        if (!deleteId) return;

        if (deleteType === 'spesialis') {
            router.delete(`/datamaster/medis/spesialis/${deleteId}`, { preserveScroll: true });
        } else {
            router.delete(`/datamaster/medis/subspesialis/${deleteId}`, { preserveScroll: true });
        }

        setDeleteOpen(false);
        setDeleteId(null);
    };

    // Event Handlers - Sync
    const handleSyncSpesialis = () => {
        setSyncSpesialisLoading(true);
        router.post(
            '/datamaster/medis/spesialis/sync',
            {},
            {
                preserveScroll: true,
                onSuccess: () => {
                    setSyncSpesialisLoading(false);
                },
                onError: () => {
                    setSyncSpesialisLoading(false);
                },
            },
        );
    };

    const handleSyncSubspesialis = (spesialisKode: string) => {
        setSyncingSubId(spesialisKode);
        router.post(
            '/datamaster/medis/subspesialis/sync/' + spesialisKode,
            {},
            {
                preserveScroll: true,
                onSuccess: () => {
                    setSyncingSubId(null);
                },
                onError: () => {
                    setSyncingSubId(null);
                },
            },
        );
    };

    // Event Handlers - UI
    const handleSelectSpesialis = (spesialisItem: Spesialis) => {
        setSelectedSpesialis(spesialisItem);
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Data Spesialis" />

            <div className="p-6">
                <div className="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    {/* Card 1: Spesialis */}
                    <Card className="border-border bg-card">
                        <CardHeader className="flex flex-row items-center justify-between">
                            <CardTitle>Spesialis</CardTitle>
                            <div className="flex items-center gap-2">
                                <Button
                                    size="sm"
                                    onClick={() => {
                                        setEditId(null);
                                        setNamaSpesialis('');
                                        setKodeSpesialis('');
                                        setOpen(true);
                                    }}
                                >
                                    <Plus className="mr-2 h-4 w-4" /> Tambah
                                </Button>
                                <Button
                                    size="sm"
                                    variant="outline"
                                    onClick={handleSyncSpesialis}
                                    disabled={syncSpesialisLoading}
                                    title="Sinkron dari BPJS"
                                >
                                    <RefreshCw className={`h-4 w-4 ${syncSpesialisLoading ? 'animate-spin' : ''}`} />
                                </Button>
                            </div>
                        </CardHeader>

                        <CardContent>
                            <div className="mb-4">
                                <div className="relative">
                                    <Search className="absolute top-2.5 left-2 h-4 w-4 text-gray-400" />
                                    <Input
                                        placeholder="Cari spesialis..."
                                        value={search}
                                        onChange={(e) => setSearch(e.target.value)}
                                        className="pl-8"
                                    />
                                </div>
                            </div>

                            <div className="space-y-2 max-h-[600px] overflow-y-auto">
                                {filteredSpesialis.length > 0 ? (
                                    filteredSpesialis.map((item) => (
                                        <div
                                            key={item.id}
                                            onClick={() => handleSelectSpesialis(item)}
                                            className={`p-4 rounded-lg border cursor-pointer transition-all ${selectedSpesialis?.id === item.id
                                                    ? 'border-primary bg-primary/10'
                                                    : 'border-border bg-card hover:bg-muted/50'
                                                }`}
                                        >
                                            <div className="flex items-center justify-between">
                                                <div className="flex-1">
                                                    <h3 className="font-medium text-foreground">{item.nama}</h3>
                                                    <p className="text-xs text-muted-foreground mt-1">
                                                        Kode: {item.kode} • {item.subspesialis?.length || 0} Subspesialis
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
                                                            handleSyncSubspesialis(item.kode);
                                                        }}
                                                        className="h-8 w-8 p-0"
                                                        disabled={syncingSubId === item.kode}
                                                        title="Sinkron Subspesialis dari BPJS"
                                                    >
                                                        <RefreshCw className={`h-4 w-4 ${syncingSubId === item.kode ? 'animate-spin' : ''}`} />
                                                    </Button>
                                                    <Button
                                                        size="sm"
                                                        variant="ghost"
                                                        onClick={(e) => {
                                                            e.stopPropagation();
                                                            handleOpenDelete(item, 'spesialis');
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
                                        Tidak ada data spesialis.
                                    </div>
                                )}
                            </div>
                        </CardContent>
                    </Card>

                    {/* Card 2: Subspesialis */}
                    <Card className="border-border bg-card">
                        <CardHeader className="flex flex-row items-center justify-between">
                            <div>
                                <CardTitle>Subspesialis</CardTitle>
                                {selectedSpesialis && (
                                    <p className="text-sm text-muted-foreground mt-1">
                                        dari <span className="font-medium">{selectedSpesialis.nama}</span>
                                    </p>
                                )}
                            </div>
                            {selectedSpesialis && (
                                <Button
                                    size="sm"
                                    onClick={() => {
                                        setSelectedSpesialisId(selectedSpesialis.id);
                                        setSubNama('');
                                        setSubKode('');
                                        setSubKodeRujukan('');
                                        setSubEditId(null);
                                        setSubOpen(true);
                                    }}
                                >
                                    <Plus className="mr-2 h-4 w-4" /> Tambah
                                </Button>
                            )}
                        </CardHeader>

                        <CardContent>
                            {selectedSpesialis ? (
                                <>
                                    <div className="mb-4">
                                        <div className="relative">
                                            <Search className="absolute top-2.5 left-2 h-4 w-4 text-gray-400" />
                                            <Input
                                                placeholder="Cari subspesialis..."
                                                value={searchSub}
                                                onChange={(e) => setSearchSub(e.target.value)}
                                                className="pl-8"
                                            />
                                        </div>
                                    </div>

                                    <div className="space-y-2 max-h-[600px] overflow-y-auto">
                                        {filteredSubspesialis.length > 0 ? (
                                            filteredSubspesialis.map((sub) => (
                                                <div
                                                    key={sub.id}
                                                    className="p-4 rounded-lg border border-border bg-card hover:bg-muted/50 transition-all"
                                                >
                                                    <div className="flex items-center justify-between">
                                                        <div className="flex-1">
                                                            <h3 className="font-medium text-foreground">{sub.nama}</h3>
                                                            <p className="text-xs text-muted-foreground mt-1">
                                                                Kode: {sub.kode} • Rujukan: {sub.kode_rujukan}
                                                            </p>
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
                                                                onClick={() => handleOpenDelete(sub, 'subspesialis')}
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
                                                {searchSub ? 'Tidak ada subspesialis yang cocok.' : 'Belum ada subspesialis.'}
                                            </div>
                                        )}
                                    </div>
                                </>
                            ) : (
                                <div className="flex flex-col items-center justify-center py-16 text-center">
                                    <ChevronRight className="h-12 w-12 text-muted-foreground/50 mb-4" />
                                    <p className="text-muted-foreground">Pilih spesialis untuk melihat subspesialis</p>
                                </div>
                            )}
                        </CardContent>
                    </Card>
                </div>
            </div>

            {/* Modal Tambah/Edit Spesialis */}
            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent className="border-border bg-background">
                    <DialogHeader>
                        <DialogTitle className="text-foreground">
                            {editId ? 'Edit Spesialis' : 'Tambah Spesialis'}
                        </DialogTitle>
                    </DialogHeader>

                    <form onSubmit={handleSubmit} className="space-y-4">
                        <Input
                            placeholder="Nama Spesialis"
                            value={namaSpesialis}
                            onChange={(e) => setNamaSpesialis(e.target.value)}
                            required
                            className="border-border bg-background text-foreground placeholder:text-muted-foreground"
                        />

                        <Input
                            placeholder="Kode Spesialis"
                            value={kodeSpesialis}
                            onChange={(e) => setKodeSpesialis(e.target.value)}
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

            {/* Modal Tambah/Edit Subspesialis */}
            <Dialog open={subOpen} onOpenChange={setSubOpen}>
                <DialogContent className="border-border bg-background">
                    <DialogHeader>
                        <DialogTitle className="text-foreground">{subEditId ? 'Edit Subspesialis' : 'Tambah Subspesialis'}</DialogTitle>
                    </DialogHeader>

                    <form onSubmit={handleSubSubmit} className="space-y-4">
                        <Select
                            value={selectedSpesialisId?.toString() || ''}
                            onValueChange={(value) => setSelectedSpesialisId(parseInt(value))}
                            disabled={!!subEditId}
                        >
                            <SelectTrigger className="border-border bg-background text-foreground">
                                <SelectValue placeholder="Pilih Spesialis" />
                            </SelectTrigger>
                            <SelectContent className="border-border bg-background">
                                {spesialis.map((spesialisItem) => (
                                    <SelectItem key={spesialisItem.id} value={spesialisItem.id.toString()} className="text-foreground hover:bg-muted">
                                        {spesialisItem.nama}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>

                        <Input
                            placeholder="Nama Subspesialis"
                            value={subNama}
                            onChange={(e) => setSubNama(e.target.value)}
                            required
                            className="border-border bg-background text-foreground placeholder:text-muted-foreground"
                        />

                        <Input
                            placeholder="Kode Subspesialis"
                            value={subKode}
                            onChange={(e) => setSubKode(e.target.value)}
                            required
                            className="border-border bg-background text-foreground placeholder:text-muted-foreground"
                        />

                        <Input
                            placeholder="Kode Rujukan"
                            value={subKodeRujukan}
                            onChange={(e) => setSubKodeRujukan(e.target.value)}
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
                        Apakah Anda yakin ingin menghapus {deleteType === 'spesialis' ? 'Spesialis' : 'Subspesialis'}{' '}
                        <span className="font-semibold">{deleteNama}</span>?
                        {deleteType === 'spesialis' && ' Semua subspesialis terkait juga akan dihapus.'}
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
