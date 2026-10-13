"use client";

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
import { Plus, Trash2, ChevronLeft, ChevronRight } from "lucide-react";
import AppLayout from "@/layouts/app-layout";
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
    DialogFooter,
} from "@/components/ui/dialog";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { toast } from "sonner"; // ✅ pakai sonner
import { type BreadcrumbItem } from "@/types";
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select";

interface TarifO2 {
    id: number;
    jenis: string;
    tarif_per_jam: number;
    tarif_per_hari: number;
    nomor_sk: string | null;
    tanggal_sk: string | null;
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
    daftar: PaginatedData<TarifO2>;
    flash?: {
        success?: string;
        error?: string;
    };
}

const jenisOptions = [
    { value: "nasal_kateter", label: "Nasal Kateter" },
    { value: "mask_dewasa", label: "Mask Dewasa" },
    { value: "mask_anak", label: "Mask Anak" },
    { value: "t_tengah", label: "T-Tengah" },
    { value: "niv", label: "NIV" },
];

const jenisLabel = (jenis: string): string =>
    jenisOptions.find((option) => option.value === jenis)?.label ?? jenis;

const formatRupiah = (value: number): string =>
    new Intl.NumberFormat("id-ID", { style: "currency", currency: "IDR", maximumFractionDigits: 0 }).format(value);

const breadcrumbs: BreadcrumbItem[] = [
    { title: "Data Master", href: "" },
    { title: "Medis", href: "" },
    { title: "Tarif Oksigen", href: "" },
];

export default function Index() {
    const { daftar, flash, errors } = usePage().props as unknown as PageProps & { errors?: any };

    useEffect(() => {
        if (flash?.success) toast.success(flash.success);
        if (flash?.error) toast.error(flash.error);
        if (errors && Object.keys(errors).length > 0) {
            Object.values(errors)
                .filter((message) => typeof message === "string")
                .slice(0, 3)
                .forEach((message) => toast.error(message as string));
        }
    }, [flash, errors]);

    // State modal Tambah
    const [open, setOpen] = useState(false);
    const [saving, setSaving] = useState(false);

    // State field form
    const [jenis, setJenis] = useState("none");
    const [tarifPerJam, setTarifPerJam] = useState("");
    const [tarifPerHari, setTarifPerHari] = useState("");
    const [nomorSk, setNomorSk] = useState("");
    const [tanggalSk, setTanggalSk] = useState("");

    // Modal Hapus
    const [deleteOpen, setDeleteOpen] = useState(false);
    const [deleteId, setDeleteId] = useState<number | null>(null);
    const [deleteNama, setDeleteNama] = useState("");

    const resetForm = () => {
        setJenis("none");
        setTarifPerJam("");
        setTarifPerHari("");
        setNomorSk("");
        setTanggalSk("");
    };

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();

        if (jenis === "none") {
            toast.error("Pilih jenis oksigen terlebih dahulu.");
            return;
        }

        setSaving(true);
        router.post(
            route("datamaster.medis.tarif.o2.store"),
            {
                jenis: jenis,
                tarif_per_jam: tarifPerJam,
                tarif_per_hari: tarifPerHari,
                nomor_sk: nomorSk || null,
                tanggal_sk: tanggalSk || null,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setOpen(false);
                    resetForm();
                },
                onError: () => {
                    // modal tetap terbuka
                },
                onFinish: () => setSaving(false),
            },
        );
    };

    const handleOpenAdd = () => {
        resetForm();
        setOpen(true);
    };

    const handleOpenDelete = (row: TarifO2) => {
        setDeleteId(row.id);
        setDeleteNama(jenisLabel(row.jenis));
        setDeleteOpen(true);
    };

    const handleDelete = () => {
        if (!deleteId) return;
        router.delete(route("datamaster.medis.tarif.o2.destroy", deleteId), {
            preserveScroll: true,
            onFinish: () => setDeleteId(null),
        });
        setDeleteOpen(false);
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Data Tarif Oksigen" />
            <div className="p-6">
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between">
                        <CardTitle>Tarif Oksigen</CardTitle>
                        <Button onClick={handleOpenAdd}>
                            <Plus className="mr-2 h-4 w-4" /> Tambah
                        </Button>
                    </CardHeader>

                    <CardContent>
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead className="w-16">#</TableHead>
                                    <TableHead>Jenis</TableHead>
                                    <TableHead>Tarif / Jam</TableHead>
                                    <TableHead>Tarif / Hari</TableHead>
                                    <TableHead>Nomor SK</TableHead>
                                    <TableHead>Tanggal SK</TableHead>
                                    <TableHead className="w-20 text-right">Aksi</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {daftar.data.length > 0 ? (
                                    daftar.data.map((item, index) => (
                                        <TableRow key={item.id}>
                                            <TableCell>{daftar.from + index}</TableCell>
                                            <TableCell>{jenisLabel(item.jenis)}</TableCell>
                                            <TableCell>
                                                {item.tarif_per_jam !== null ? formatRupiah(Number(item.tarif_per_jam)) : "-"}
                                            </TableCell>
                                            <TableCell>
                                                {item.tarif_per_hari !== null ? formatRupiah(Number(item.tarif_per_hari)) : "-"}
                                            </TableCell>
                                            <TableCell>{item.nomor_sk ?? "-"}</TableCell>
                                            <TableCell>{item.tanggal_sk ?? "-"}</TableCell>
                                            <TableCell className="text-right">
                                                <Button size="sm" variant="destructive" onClick={() => handleOpenDelete(item)}>
                                                    <Trash2 className="h-4 w-4" />
                                                </Button>
                                            </TableCell>
                                        </TableRow>
                                    ))
                                ) : (
                                    <TableRow>
                                        <TableCell colSpan={7} className="text-center">
                                            Tidak ada data.
                                        </TableCell>
                                    </TableRow>
                                )}
                            </TableBody>
                        </Table>

                        {/* Pagination Controls */}
                        {daftar.last_page > 1 && (
                            <div className="mt-4 flex items-center justify-between">
                                <div className="text-sm text-muted-foreground">
                                    Menampilkan {daftar.from} sampai {daftar.to} dari {daftar.total} data
                                </div>
                                <div className="flex items-center gap-2">
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        onClick={() =>
                                            router.get(
                                                route("datamaster.medis.tarif.o2.index"),
                                                { page: daftar.current_page - 1 },
                                                { preserveState: true, preserveScroll: true },
                                            )
                                        }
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
                                        onClick={() =>
                                            router.get(
                                                route("datamaster.medis.tarif.o2.index"),
                                                { page: daftar.current_page + 1 },
                                                { preserveState: true, preserveScroll: true },
                                            )
                                        }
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
                        <DialogTitle>Tambah Tarif Oksigen</DialogTitle>
                    </DialogHeader>
                    <form onSubmit={handleSubmit} className="space-y-4">
                        {/* Jenis */}
                        <div className="space-y-2">
                            <Label>Jenis *</Label>
                            <Select value={jenis} onValueChange={setJenis}>
                                <SelectTrigger className="w-full">
                                    <SelectValue placeholder="Pilih Jenis" />
                                </SelectTrigger>
                                <SelectContent>
                                    {jenisOptions.map((option) => (
                                        <SelectItem key={option.value} value={option.value}>
                                            {option.label}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>

                        {/* Tarif per jam */}
                        <div className="space-y-2">
                            <Label>Tarif / Jam *</Label>
                            <Input
                                type="number"
                                min={0}
                                placeholder="Masukkan nominal Rp"
                                value={tarifPerJam}
                                onChange={(e) => setTarifPerJam(e.target.value)}
                                required
                            />
                        </div>

                        {/* Tarif per hari */}
                        <div className="space-y-2">
                            <Label>Tarif / Hari *</Label>
                            <Input
                                type="number"
                                min={0}
                                placeholder="Masukkan nominal Rp"
                                value={tarifPerHari}
                                onChange={(e) => setTarifPerHari(e.target.value)}
                                required
                            />
                        </div>

                        {/* Nomor SK */}
                        <div className="space-y-2">
                            <Label>Nomor SK</Label>
                            <Input placeholder="Nomor SK" value={nomorSk} onChange={(e) => setNomorSk(e.target.value)} />
                        </div>

                        {/* Tanggal SK */}
                        <div className="space-y-2">
                            <Label>Tanggal SK</Label>
                            <Input type="date" value={tanggalSk} onChange={(e) => setTanggalSk(e.target.value)} />
                        </div>

                        <DialogFooter>
                            <Button type="button" variant="outline" disabled={saving} onClick={() => setOpen(false)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={saving}>
                                {saving ? "Menyimpan..." : "Simpan"}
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
                        Apakah Anda yakin ingin menghapus tarif oksigen{" "}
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
    );
}
