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

interface PenjaminOption {
    id: number;
    nama: string;
}

interface TarifFarmasi {
    id: number;
    penjamin_id: number | null;
    margin_percent: number;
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
    daftar: PaginatedData<TarifFarmasi>;
    penjamins: PenjaminOption[];
    flash?: {
        success?: string;
        error?: string;
    };
}

const breadcrumbs: BreadcrumbItem[] = [
    { title: "Data Master", href: "" },
    { title: "Medis", href: "" },
    { title: "Tarif Farmasi", href: "" },
];

export default function Index() {
    const { daftar, penjamins, flash, errors } = usePage().props as unknown as PageProps & { errors?: any };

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
    const [penjaminId, setPenjaminId] = useState("none");
    const [marginPercent, setMarginPercent] = useState("");
    const [nomorSk, setNomorSk] = useState("");
    const [tanggalSk, setTanggalSk] = useState("");

    // Modal Hapus
    const [deleteOpen, setDeleteOpen] = useState(false);
    const [deleteId, setDeleteId] = useState<number | null>(null);
    const [deleteNama, setDeleteNama] = useState("");

    const penjaminNama = (penjamin_id: number | null): string => {
        if (!penjamin_id) return "-";
        return penjamins.find((p) => p.id === penjamin_id)?.nama ?? `Penjamin #${penjamin_id}`;
    };

    const resetForm = () => {
        setPenjaminId("none");
        setMarginPercent("");
        setNomorSk("");
        setTanggalSk("");
    };

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();

        if (penjaminId === "none") {
            toast.error("Pilih penjamin terlebih dahulu.");
            return;
        }

        setSaving(true);
        router.post(
            route("datamaster.medis.tarif.farmasi.store"),
            {
                penjamin_id: Number(penjaminId),
                margin_percent: marginPercent,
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

    const handleOpenDelete = (row: TarifFarmasi) => {
        setDeleteId(row.id);
        setDeleteNama(penjaminNama(row.penjamin_id));
        setDeleteOpen(true);
    };

    const handleDelete = () => {
        if (!deleteId) return;
        router.delete(route("datamaster.medis.tarif.farmasi.destroy", deleteId), {
            preserveScroll: true,
            onFinish: () => setDeleteId(null),
        });
        setDeleteOpen(false);
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Data Tarif Farmasi" />
            <div className="p-6">
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between">
                        <CardTitle>Tarif Farmasi</CardTitle>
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
                                    <TableHead>Margin (%)</TableHead>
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
                                            <TableCell>{penjaminNama(item.penjamin_id)}</TableCell>
                                            <TableCell>{item.margin_percent}%</TableCell>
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
                                        <TableCell colSpan={6} className="text-center">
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
                                                route("datamaster.medis.tarif.farmasi.index"),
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
                                                route("datamaster.medis.tarif.farmasi.index"),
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
                        <DialogTitle>Tambah Tarif Farmasi</DialogTitle>
                    </DialogHeader>
                    <form onSubmit={handleSubmit} className="space-y-4">
                        {/* Penjamin */}
                        <div className="space-y-2">
                            <Label>Penjamin *</Label>
                            <Select value={penjaminId} onValueChange={setPenjaminId}>
                                <SelectTrigger className="w-full">
                                    <SelectValue placeholder="Pilih Penjamin" />
                                </SelectTrigger>
                                <SelectContent>
                                    {penjamins.map((p) => (
                                        <SelectItem key={p.id} value={String(p.id)}>
                                            {p.nama}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>

                        {/* Margin */}
                        <div className="space-y-2">
                            <Label>Margin (%) *</Label>
                            <Input
                                type="number"
                                min={0}
                                max={100}
                                placeholder="0 - 100"
                                value={marginPercent}
                                onChange={(e) => setMarginPercent(e.target.value)}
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
                        Apakah Anda yakin ingin menghapus margin farmasi penjamin{" "}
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
