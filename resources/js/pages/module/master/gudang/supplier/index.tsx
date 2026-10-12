"use client"

import { useState, useEffect } from "react";
import { usePage, router, Head } from "@inertiajs/react";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from "@/components/ui/table";
import { Plus, Pencil, Trash2, Search, RefreshCw } from "lucide-react";
import AppLayout from "@/layouts/app-layout";
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
    DialogFooter,
} from "@/components/ui/dialog";
import { Input } from "@/components/ui/input";
import { toast } from "sonner"; // ✅ pakai sonner
import { type BreadcrumbItem } from "@/types";


interface suppliers {
    id: number;
    nama: string;
    nama_pic: string;
    telepon_pic: string;
    kode: string;
}

interface PageProps {
    suppliers: suppliers[];
    flash?: {
        success?: string;
        error?: string;
    };
}

const breadcrumbs: BreadcrumbItem[] = [
    { title: "Data Master", href: "" },
    { title: "Gudang", href: "" },
    { title: "Supplier", href: "" },
];

export default function Index() {
    const { suppliers, flash, errors } = usePage().props as unknown as PageProps & { errors?: any };

    useEffect(() => {
        if (flash?.success) {
            toast.success(flash.success);
        }
        if (flash?.error) {
            toast.error(flash.error);
        }
        if (errors?.nama) {
            toast.error(errors.nama);
        }
    }, [flash, errors]);

    // State modal Tambah/Edit
    const [open, setOpen] = useState(false);
    const [editId, setEditId] = useState<number | null>(null);
    const [nama, setNama] = useState("");
    const [pic, setPic] = useState("");
    const [noTelp, setNoTelp] = useState("");
    const [kode, setKode] = useState("");

    // Modal Hapus
    const [deleteOpen, setDeleteOpen] = useState(false);
    const [deleteId, setDeleteId] = useState<number | null>(null);
    const [deleteNama, setDeleteNama] = useState("");

    // Pencarian
    const [search, setSearch] = useState("");

    // Pagination
    const [currentPage, setCurrentPage] = useState(1);
    const itemsPerPage = 10;

    const filteredsuppliers = suppliers.filter((a) => {
        const q = search.toLowerCase();
        return (
            a.nama?.toLowerCase().includes(q) ||
            a.nama_pic?.toLowerCase().includes(q) ||
            a.telepon_pic?.toLowerCase().includes(q) ||
            a.kode?.toLowerCase().includes(q)
        );
    }
    );

    // Calculate pagination
    const totalPages = Math.ceil(filteredsuppliers.length / itemsPerPage);
    const startIndex = (currentPage - 1) * itemsPerPage;
    const endIndex = startIndex + itemsPerPage;
    const paginatedsuppliers = filteredsuppliers.slice(startIndex, endIndex);

    // Reset to page 1 when search changes
    useEffect(() => {
        setCurrentPage(1);
    }, [search]);

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();

        if (editId) {
            router.put(
                `/datamaster/gudang/supplier/${editId}`,
                { nama, nama_pic: pic, telepon_pic: noTelp, kode },
                {
                    preserveScroll: true,
                    onSuccess: () => {
                        setOpen(false);
                        setNama("");
                        setPic("");
                        setNoTelp("");
                        setKode("");
                        setEditId(null);
                    },
                }
            );
        } else {
            router.post(
                "/datamaster/gudang/supplier",
                { nama, nama_pic: pic, telepon_pic: noTelp, kode },
                {
                    preserveScroll: true,
                    onSuccess: () => {
                        setOpen(false);
                        setNama("");
                        setPic("");
                        setNoTelp("");
                        setKode("");
                        setEditId(null);
                    },
                    onError: (e) => {
                        console.error("Error saving supplier", e);
                        // modal tetap terbuka
                    },
                }
            );
        }
    };

    const handleOpenEdit = (suppliers: suppliers) => {
        setEditId(suppliers.id);
        setNama(suppliers.nama);
        setPic(suppliers.nama_pic || "");
        setNoTelp(suppliers.telepon_pic || "");
        setKode(suppliers.kode || "");
        setOpen(true);
    };

    const handleOpenDelete = (suppliers: suppliers) => {
        setDeleteId(suppliers.id);
        setDeleteNama(suppliers.nama);
        setDeleteOpen(true);
    };

    const handleDelete = () => {
        if (deleteId) {
            router.delete(`/datamaster/gudang/supplier/${deleteId}`, {
                preserveScroll: true,
                onSuccess: () => {
                    setDeleteOpen(false);
                    setDeleteId(null);
                    setDeleteNama("");
                },
            });
        }
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Data Supplier" />
            <div className="p-6">
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between">
                        <CardTitle>Data Supplier</CardTitle>
                        <div className="flex items-center gap-2">
                            <div className="relative">
                                <Search className="absolute left-2 top-2.5 w-4 h-4 text-gray-400" />
                                <Input
                                    placeholder="Cari Supplier..."
                                    value={search}
                                    onChange={(e) => setSearch(e.target.value)}
                                    className="pl-8 w-48"
                                />
                            </div>
                            <Button
                                onClick={() => {
                                    setEditId(null);
                                    setNama("");
                                    setOpen(true);
                                }}
                            >
                                <Plus className="w-4 h-4 mr-2" /> Tambah
                            </Button>
                        </div>
                    </CardHeader>

                    <CardContent>
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead className="w-16">#</TableHead>
                                    <TableHead>Kode</TableHead>
                                    <TableHead>Nama Supplier</TableHead>
                                    <TableHead>Nama PIC</TableHead>
                                    <TableHead>No.Telepon PIC</TableHead>
                                    <TableHead className="w-40 text-right">Aksi</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {paginatedsuppliers.length > 0 ? (
                                    paginatedsuppliers.map((item, index) => (
                                        <TableRow key={item.id}>
                                            <TableCell>{startIndex + index + 1}</TableCell>
                                            <TableCell>{item.kode}</TableCell>
                                            <TableCell>{item.nama}</TableCell>
                                            <TableCell>{item.nama_pic}</TableCell>
                                            <TableCell>{item.telepon_pic}</TableCell>
                                            <TableCell className="text-right space-x-2">
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() => handleOpenEdit(item)}
                                                >
                                                    <Pencil className="w-4 h-4" />
                                                </Button>
                                                <Button
                                                    size="sm"
                                                    variant="destructive"
                                                    onClick={() => handleOpenDelete(item)}
                                                >
                                                    <Trash2 className="w-4 h-4" />
                                                </Button>
                                            </TableCell>
                                        </TableRow>
                                    ))
                                ) : (
                                    <TableRow>
                                        <TableCell colSpan={3} className="text-center">
                                            Tidak ada data.
                                        </TableCell>
                                    </TableRow>
                                )}
                            </TableBody>
                        </Table>

                        {/* Pagination Controls */}
                        {filteredsuppliers.length > 0 && (
                            <div className="mt-4 flex items-center justify-between">
                                <div className="text-sm text-gray-600">
                                    Menampilkan {startIndex + 1} - {Math.min(endIndex, filteredsuppliers.length)} dari {filteredsuppliers.length} data
                                </div>
                                <div className="flex items-center gap-2">
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        onClick={() => setCurrentPage(currentPage - 1)}
                                        disabled={currentPage === 1}
                                    >
                                        Sebelumnya
                                    </Button>
                                    <div className="text-sm">
                                        Halaman {currentPage} dari {totalPages}
                                    </div>
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        onClick={() => setCurrentPage(currentPage + 1)}
                                        disabled={currentPage === totalPages}
                                    >
                                        Selanjutnya
                                    </Button>
                                </div>
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>

            {/* Modal Tambah/Edit */}
            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>{editId ? "Edit Supplier" : "Tambah Supplier"}</DialogTitle>
                    </DialogHeader>
                    <form onSubmit={handleSubmit} className="space-y-4">
                        <Input
                            placeholder="Nama Supplier"
                            value={nama}
                            onChange={(e) => setNama(e.target.value)}
                            required
                        />
                        <Input
                            placeholder="Nama PIC"
                            value={pic}
                            onChange={(e) => setPic(e.target.value)}
                            required
                        />
                        <Input
                            placeholder="No. Telepon PIC"
                            value={noTelp}
                            onChange={(e) => setNoTelp(e.target.value)}
                            required
                        />
                        <Input
                            placeholder="Kode Supplier"
                            value={kode}
                            onChange={(e) => setKode(e.target.value)}
                            required
                        />
                        <DialogFooter>
                            <Button type="button" variant="outline" onClick={() => setOpen(false)}>
                                Batal
                            </Button>
                            <Button type="submit">Simpan</Button>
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
                        Apakah Anda yakin ingin menghapus Supplier{" "}
                        <span className="font-semibold">{deleteNama}</span>?
                    </p>
                    <DialogFooter>
                        <Button type="button" variant="outline" onClick={() => setDeleteOpen(false)}>
                            Batal
                        </Button>
                        <Button type="button" variant="destructive" onClick={handleDelete}>
                            Hapus
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </AppLayout>
    )
}
