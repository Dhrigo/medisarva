'use client';

import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog, DialogContent, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, router, usePage } from '@inertiajs/react';
import { ChevronLeft, ChevronRight, Plus, Trash2 } from 'lucide-react';
import { useEffect, useState } from 'react';
import { toast } from 'sonner';

interface Penjamin {
    id: number;
    nama: string;
}

interface JenisPeserta {
    id: number;
    jenis: string;
    nomor_sk: string | null;
    tanggal_sk: string | null;
    penjamin: Penjamin | null;
}

interface PaginatedData<T> {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number;
    to: number;
}

interface PageProps {
    daftar: PaginatedData<JenisPeserta>;
    penjamins: Penjamin[];
    flash?: {
        success?: string;
        error?: string;
    };
}

const jenisOptions: { value: string; label: string }[] = [
    { value: 'DiriSendiri', label: 'Diri Sendiri' },
    { value: 'Keluarga', label: 'Keluarga' },
    { value: 'PBI', label: 'PBI' },
    { value: 'Keluarga_Miskin', label: 'Keluarga Miskin' },
    { value: 'kombinasi', label: 'Kombinasi' },
];

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Data Master', href: '' },
    { title: 'Umum', href: '' },
    { title: 'Penjamin', href: '' },
    { title: 'Jenis Peserta', href: '' },
];

export default function Index() {
    const { daftar, penjamins, flash, errors } = usePage().props as unknown as PageProps & {
        errors?: Record<string, string>;
    };

    useEffect(() => {
        if (flash?.success) {
            toast.success(flash.success);
        }
        if (flash?.error) {
            toast.error(flash.error);
        }
        if (errors) {
            const first = Object.values(errors)[0];
            if (first) {
                toast.error(first);
            }
        }
    }, [flash, errors]);

    // State modal Tambah
    const [open, setOpen] = useState(false);
    const [saving, setSaving] = useState(false);
    const [penjaminId, setPenjaminId] = useState('');
    const [jenis, setJenis] = useState('');
    const [nomorSk, setNomorSk] = useState('');
    const [tanggalSk, setTanggalSk] = useState('');

    // Modal Hapus
    const [deleteOpen, setDeleteOpen] = useState(false);
    const [deleteId, setDeleteId] = useState<number | null>(null);
    const [deleteNama, setDeleteNama] = useState('');
    const [deleteSaving, setDeleteSaving] = useState(false);

    const jenisLabel = (jenis: string) => jenisOptions.find((o) => o.value === jenis)?.label ?? jenis;

    const handleOpenAdd = () => {
        setPenjaminId('');
        setJenis('');
        setNomorSk('');
        setTanggalSk('');
        setOpen(true);
    };

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();

        router.post(
            route('datamaster.medis.jenis-peserta.store'),
            {
                penjamin_id: Number(penjaminId),
                jenis,
                nomor_sk: nomorSk === '' ? null : nomorSk,
                tanggal_sk: tanggalSk === '' ? null : tanggalSk,
            },
            {
                preserveScroll: true,
                onStart: () => setSaving(true),
                onSuccess: () => {
                    setOpen(false);
                    setPenjaminId('');
                    setJenis('');
                    setNomorSk('');
                    setTanggalSk('');
                },
                onError: () => {
                    // modal tetap terbuka
                },
                onFinish: () => setSaving(false),
            },
        );
    };

    const handleOpenDelete = (row: JenisPeserta) => {
        setDeleteId(row.id);
        setDeleteNama(row.jenis);
        setDeleteOpen(true);
    };

    const handleDelete = () => {
        if (!deleteId) return;
        router.delete(route('datamaster.medis.jenis-peserta.destroy', deleteId), {
            preserveScroll: true,
            onStart: () => setDeleteSaving(true),
            onFinish: () => {
                setDeleteSaving(false);
                setDeleteOpen(false);
                setDeleteId(null);
            },
        });
    };

    const gantiHalaman = (page: number) => {
        router.get(
            route('datamaster.medis.jenis-peserta.index'),
            { page },
            { preserveState: true, preserveScroll: true },
        );
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Jenis Peserta Penjamin" />
            <div className="p-6">
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between">
                        <CardTitle>Jenis Peserta Penjamin</CardTitle>
                        <Button onClick={handleOpenAdd}>
                            <Plus className="mr-2 h-4 w-4" /> Tambah
                        </Button>
                    </CardHeader>

                    <CardContent>
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead className="w-16">#</TableHead>
                                    <TableHead>Penjamin</TableHead>
                                    <TableHead>Jenis</TableHead>
                                    <TableHead>Nomor SK</TableHead>
                                    <TableHead>Tanggal SK</TableHead>
                                    <TableHead className="w-40 text-right">Aksi</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {daftar.data.length > 0 ? (
                                    daftar.data.map((item, index) => (
                                        <TableRow key={item.id}>
                                            <TableCell>{daftar.from + index}</TableCell>
                                            <TableCell>{item.penjamin?.nama ?? '-'}</TableCell>
                                            <TableCell>{jenisLabel(item.jenis)}</TableCell>
                                            <TableCell>{item.nomor_sk ?? '-'}</TableCell>
                                            <TableCell>{item.tanggal_sk ?? '-'}</TableCell>
                                            <TableCell className="space-x-2 text-right">
                                                <Button
                                                    size="sm"
                                                    variant="destructive"
                                                    onClick={() => handleOpenDelete(item)}
                                                >
                                                    <Trash2 className="h-4 w-4" />
                                                </Button>
                                            </TableCell>
                                        </TableRow>
                                    ))
                                ) : (
                                    <TableRow>
                                        <TableCell colSpan={6} className="text-center">
                                            Tidak ada data.
                                        </TableCell>
                                    </TableRow>
                                )}
                            </TableBody>
                        </Table>

                        {daftar.last_page > 1 && (
                            <div className="mt-4 flex items-center justify-between">
                                <div className="text-sm text-muted-foreground">
                                    Menampilkan {daftar.from} sampai {daftar.to} dari {daftar.total} data
                                </div>
                                <div className="flex items-center gap-2">
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        onClick={() => gantiHalaman(daftar.current_page - 1)}
                                        disabled={daftar.current_page === 1}
                                    >
                                        <ChevronLeft className="h-4 w-4" /> Sebelumnya
                                    </Button>
                                    <div className="text-sm">
                                        Halaman {daftar.current_page} dari {daftar.last_page}
                                    </div>
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        onClick={() => gantiHalaman(daftar.current_page + 1)}
                                        disabled={daftar.current_page === daftar.last_page}
                                    >
                                        Selanjutnya <ChevronRight className="h-4 w-4" />
                                    </Button>
                                </div>
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>

            {/* Modal Tambah */}
            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Tambah Jenis Peserta</DialogTitle>
                    </DialogHeader>
                    <form onSubmit={handleSubmit} className="space-y-4">
                        <Select
                            value={penjaminId}
                            onValueChange={setPenjaminId}
                            required
                        >
                            <SelectTrigger className="w-full">
                                <SelectValue placeholder="Pilih penjamin" />
                            </SelectTrigger>
                            <SelectContent>
                                {penjamins.map((penjamin) => (
                                    <SelectItem key={penjamin.id} value={String(penjamin.id)}>
                                        {penjamin.nama}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                        <Select value={jenis} onValueChange={setJenis} required>
                            <SelectTrigger className="w-full">
                                <SelectValue placeholder="Pilih jenis peserta" />
                            </SelectTrigger>
                            <SelectContent>
                                {jenisOptions.map((option) => (
                                    <SelectItem key={option.value} value={option.value}>
                                        {option.label}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                        <Input
                            placeholder="Nomor SK (opsional)"
                            value={nomorSk}
                            onChange={(e) => setNomorSk(e.target.value)}
                        />
                        <Input
                            type="date"
                            placeholder="Tanggal SK (opsional)"
                            value={tanggalSk}
                            onChange={(e) => setTanggalSk(e.target.value)}
                        />
                        <DialogFooter>
                            <Button type="button" variant="outline" onClick={() => setOpen(false)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={saving}>
                                {saving ? 'Menyimpan...' : 'Simpan'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Modal Konfirmasi Hapus */}
            <Dialog open={deleteOpen} onOpenChange={setDeleteOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Konfirmasi Hapus</DialogTitle>
                    </DialogHeader>
                    <p>
                        Apakah Anda yakin ingin menghapus jenis peserta{' '}
                        <span className="font-semibold">{deleteNama}</span>?
                    </p>
                    <DialogFooter>
                        <Button type="button" variant="outline" onClick={() => setDeleteOpen(false)}>
                            Batal
                        </Button>
                        <Button
                            type="button"
                            variant="destructive"
                            onClick={handleDelete}
                            disabled={deleteSaving}
                        >
                            {deleteSaving ? 'Menghapus...' : 'Hapus'}
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </AppLayout>
    );
}
