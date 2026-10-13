"use client";

import { useState, useMemo, useEffect } from "react";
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
import { Popover, PopoverContent, PopoverTrigger } from "@/components/ui/popover";
import { Command, CommandEmpty, CommandGroup, CommandInput, CommandItem, CommandList } from "@/components/ui/command";

interface TindakanOption {
    id: number;
    nama: string;
}

interface TarifTindakan {
    id: number;
    tarif: number;
    kelas_rawat: string | number | null;
    penjamin_id: number | null;
    tindakan: { id: number; nama: string };
    penjamin: { id: number; nama: string } | null;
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
    daftar: PaginatedData<TarifTindakan>;
    tindakans: TindakanOption[];
    flash?: {
        success?: string;
        error?: string;
    };
}

const formatRupiah = (value: number): string =>
    new Intl.NumberFormat("id-ID", { style: "currency", currency: "IDR", maximumFractionDigits: 0 }).format(value);

const kelasLabel = (kelas: string | number | null): string =>
    kelas ? `Kelas ${kelas}` : "Umum";

const breadcrumbs: BreadcrumbItem[] = [
    { title: "Data Master", href: "" },
    { title: "Medis", href: "" },
    { title: "Tarif Tindakan", href: "" },
];

export default function Index() {
    const { daftar, tindakans, penjamins, flash, errors } = usePage().props as unknown as PageProps & {
        penjamins?: { id: number; nama: string }[];
        errors?: any;
    };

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
    const [tindakanId, setTindakanId] = useState("");
    const [tindakanOpen, setTindakanOpen] = useState(false);
    const [tindakanQuery, setTindakanQuery] = useState("");
    const [kelasRawat, setKelasRawat] = useState("none");
    const [penjaminId, setPenjaminId] = useState("none");
    const [tarif, setTarif] = useState("");
    const [nomorSk, setNomorSk] = useState("");
    const [tanggalSk, setTanggalSk] = useState("");

    // Opsi tindakan untuk combobox pencarian
    const filteredTindakans = useMemo(() => {
        const q = tindakanQuery.trim().toLowerCase();
        if (!q) return tindakans.slice(0, 100);
        return tindakans.filter((t) => t.nama.toLowerCase().includes(q)).slice(0, 100);
    }, [tindakans, tindakanQuery]);

    const selectedTindakan = tindakans.find((t) => String(t.id) === tindakanId);

    // Modal Hapus
    const [deleteOpen, setDeleteOpen] = useState(false);
    const [deleteId, setDeleteId] = useState<number | null>(null);
    const [deleteNama, setDeleteNama] = useState("");

    const resetForm = () => {
        setTindakanId("");
        setTindakanQuery("");
        setKelasRawat("none");
        setPenjaminId("none");
        setTarif("");
        setNomorSk("");
        setTanggalSk("");
    };

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();

        setSaving(true);
        router.post(
            route("datamaster.medis.tarif.tindakan.store"),
            {
                tindakan_id: Number(tindakanId),
                kelas_rawat: kelasRawat !== "none" ? Number(kelasRawat) : null,
                penjamin_id: penjaminId !== "none" ? Number(penjaminId) : null,
                tarif: tarif,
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

    const handleOpenDelete = (row: TarifTindakan) => {
        setDeleteId(row.id);
        setDeleteNama(row.tindakan?.nama ?? "-");
        setDeleteOpen(true);
    };

    const handleDelete = () => {
        if (!deleteId) return;
        router.delete(route("datamaster.medis.tarif.tindakan.destroy", deleteId), {
            preserveScroll: true,
            onFinish: () => setDeleteId(null),
        });
        setDeleteOpen(false);
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Data Tarif Tindakan" />
            <div className="p-6">
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between">
                        <CardTitle>Tarif Tindakan</CardTitle>
                        <Button onClick={handleOpenAdd}>
                            <Plus className="mr-2 h-4 w-4" /> Tambah
                        </Button>
                    </CardHeader>

                    <CardContent>
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead className="w-16">#</TableHead>
                                    <TableHead>Tindakan</TableHead>
                                    <TableHead>Kelas</TableHead>
                                    <TableHead>Penjamin</TableHead>
                                    <TableHead>Tarif</TableHead>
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
                                            <TableCell>{item.tindakan?.nama ?? "-"}</TableCell>
                                            <TableCell>{kelasLabel(item.kelas_rawat)}</TableCell>
                                            <TableCell>{item.penjamin?.nama ?? "-"}</TableCell>
                                            <TableCell>{formatRupiah(Number(item.tarif))}</TableCell>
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
                                        <TableCell colSpan={8} className="text-center">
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
                                                route("datamaster.medis.tarif.tindakan.index"),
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
                                                route("datamaster.medis.tarif.tindakan.index"),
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
                        <DialogTitle>Tambah Tarif Tindakan</DialogTitle>
                    </DialogHeader>
                    <form onSubmit={handleSubmit} className="space-y-4">
                        {/* Tindakan (searchable combobox) */}
                        <div className="space-y-2">
                            <Label>Tindakan *</Label>
                            <Popover open={tindakanOpen} onOpenChange={setTindakanOpen}>
                                <PopoverTrigger asChild>
                                    <Button variant="outline" role="combobox" aria-expanded={tindakanOpen} className="w-full justify-between font-normal">
                                        <span className="truncate">{selectedTindakan ? selectedTindakan.nama : "Pilih Tindakan"}</span>
                                        <i className="fas fa-chevron-down ml-2 h-4 w-4 shrink-0 opacity-50"></i>
                                    </Button>
                                </PopoverTrigger>
                                <PopoverContent className="w-[350px] p-0" align="start">
                                    <Command shouldFilter={false}>
                                        <CommandInput
                                            placeholder="Cari tindakan..."
                                            value={tindakanQuery}
                                            onValueChange={setTindakanQuery}
                                            className="h-8"
                                        />
                                        <CommandList>
                                            <CommandEmpty>Tidak ada tindakan ditemukan.</CommandEmpty>
                                            <CommandGroup>
                                                {filteredTindakans.map((t) => (
                                                    <CommandItem
                                                        key={t.id}
                                                        value={String(t.id)}
                                                        onSelect={() => {
                                                            setTindakanId(String(t.id));
                                                            setTindakanQuery("");
                                                            setTindakanOpen(false);
                                                        }}
                                                        className={`py-1.5 ${String(t.id) === tindakanId ? "bg-accent" : ""}`}
                                                    >
                                                        <div className="truncate text-sm">{t.nama}</div>
                                                    </CommandItem>
                                                ))}
                                            </CommandGroup>
                                        </CommandList>
                                    </Command>
                                </PopoverContent>
                            </Popover>
                        </div>

                        {/* Kelas rawat (nullable) */}
                        <div className="space-y-2">
                            <Label>Kelas Rawat</Label>
                            <Select value={kelasRawat} onValueChange={setKelasRawat}>
                                <SelectTrigger className="w-full">
                                    <SelectValue placeholder="Pilih Kelas" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="none">Umum (Tanpa Kelas)</SelectItem>
                                    <SelectItem value="1">Kelas 1</SelectItem>
                                    <SelectItem value="2">Kelas 2</SelectItem>
                                    <SelectItem value="3">Kelas 3</SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        {/* Penjamin (nullable) */}
                        <div className="space-y-2">
                            <Label>Penjamin</Label>
                            {penjamins && penjamins.length > 0 ? (
                                <Select value={penjaminId} onValueChange={setPenjaminId}>
                                    <SelectTrigger className="w-full">
                                        <SelectValue placeholder="Semua Penjamin" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="none">Semua Penjamin</SelectItem>
                                        {penjamins.map((p) => (
                                            <SelectItem key={p.id} value={String(p.id)}>
                                                {p.nama}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            ) : (
                                <Input
                                    type="number"
                                    min={0}
                                    placeholder="ID Penjamin (kosongkan bila tidak ditentukan)"
                                    value={penjaminId === "none" ? "" : penjaminId}
                                    onChange={(e) => setPenjaminId(e.target.value === "" ? "none" : e.target.value)}
                                />
                            )}
                        </div>

                        {/* Tarif */}
                        <div className="space-y-2">
                            <Label>Tarif *</Label>
                            <Input
                                type="number"
                                min={0}
                                placeholder="Masukkan nominal Rp"
                                value={tarif}
                                onChange={(e) => setTarif(e.target.value)}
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
                            <Button type="button" variant="outline"disabled={saving} onClick={() => setOpen(false)}>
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
                        Apakah Anda yakin ingin menghapus tarif tindakan{" "}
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
