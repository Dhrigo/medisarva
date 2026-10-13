"use client";

import { useState, useEffect, useMemo } from "react";
import { usePage, router, Head } from "@inertiajs/react";
import { Button } from "@/components/ui/button";
import { Badge } from "@/components/ui/badge";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from "@/components/ui/table";
import {
    Plus,
    CheckCircle2,
    Pause,
    ChevronLeft,
    ChevronRight,
    ListPlus,
    Layers,
} from "lucide-react";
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
import { Textarea } from "@/components/ui/textarea";
import { toast } from "sonner"; // ✅ pakai sonner
import { type BreadcrumbItem } from "@/types";
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select";
import { Popover, PopoverContent, PopoverTrigger } from "@/components/ui/popover";
import { Command, CommandEmpty, CommandGroup, CommandInput, CommandItem, CommandList } from "@/components/ui/command";

interface TindakanOption {
    id: number;
    nama: string;
}

interface PaketDetil {
    id: number;
    jenis: string;
    label: string;
    tindakan: { nama: string } | null;
    qty: number;
    harga: number;
}

interface PaketDistribusi {
    id: number;
    jenis: string;
    persen: number;
}

interface Paket {
    id: number;
    nama: string;
    deskripsi: string;
    total: number | null;
    aktif: boolean;
    detils: PaketDetil[];
    distribusis: PaketDistribusi[];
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
    daftar: PaginatedData<Paket>;
    tindakans: TindakanOption[];
    flash?: {
        success?: string;
        error?: string;
    };
}

const jenisDetilOptions = [
    { value: "tindakan", label: "Tindakan" },
    { value: "farmasi", label: "Farmasi" },
    { value: "akomodasi", label: "Akomodasi" },
    { value: "alat", label: "Alat" },
    { value: "lainnya", label: "Lainnya" },
];

const jenisDetilLabel = (jenis: string): string =>
    jenisDetilOptions.find((option) => option.value === jenis)?.label ?? jenis;

const formatRupiah = (value: number): string =>
    new Intl.NumberFormat("id-ID", { style: "currency", currency: "IDR", maximumFractionDigits: 0 }).format(value);

const breadcrumbs: BreadcrumbItem[] = [
    { title: "Data Master", href: "" },
    { title: "Medis", href: "" },
    { title: "Paket", href: "" },
];

export default function Index() {
    const { daftar, tindakans, flash, errors } = usePage().props as unknown as PageProps & { errors?: any };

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

    // ===== Modal Tambah Paket =====
    const [paketOpen, setPaketOpen] = useState(false);
    const [savingPaket, setSavingPaket] = useState(false);
    const [nama, setNama] = useState("");
    const [deskripsi, setDeskripsi] = useState("");

    // ===== Modal Tambah Detil =====
    const [detilOpen, setDetilOpen] = useState(false);
    const [savingDetil, setSavingDetil] = useState(false);
    const [detilPaketId, setDetilPaketId] = useState<number | null>(null);
    const [detilPaketNama, setDetilPaketNama] = useState("");
    const [detilJenis, setDetilJenis] = useState("tindakan");
    const [tindakanOpen, setTindakanOpen] = useState(false);
    const [tindakanId, setTindakanId] = useState("");
    const [tindakanQuery, setTindakanQuery] = useState("");
    const [detilLabel, setDetilLabel] = useState("");
    const [detilQty, setDetilQty] = useState("1");
    const [detilHarga, setDetilHarga] = useState("");

    // Opsi tindakan untuk combobox pencarian
    const filteredTindakans = useMemo(() => {
        const q = tindakanQuery.trim().toLowerCase();
        if (!q) return tindakans.slice(0, 100);
        return tindakans.filter((t) => t.nama.toLowerCase().includes(q)).slice(0, 100);
    }, [tindakans, tindakanQuery]);

    const selectedTindakan = tindakans.find((t) => String(t.id) === tindakanId);

    // ===== Modal Tambah Distribusi =====
    const [distribusiOpen, setDistribusiOpen] = useState(false);
    const [savingDistribusi, setSavingDistribusi] = useState(false);
    const [distribusiPaketId, setDistribusiPaketId] = useState<number | null>(null);
    const [distribusiPaketNama, setDistribusiPaketNama] = useState("");
    const [distribusiJenis, setDistribusiJenis] = useState("");
    const [persen, setPersen] = useState("");

    // ===== Nonaktifkan =====
    const [nonaktifId, setNonaktifId] = useState<number | null>(null);

    const resetPaketForm = () => {
        setNama("");
        setDeskripsi("");
    };

    const resetDetilForm = () => {
        setDetilJenis("tindakan");
        setTindakanId("");
        setTindakanQuery("");
        setDetilLabel("");
        setDetilQty("1");
        setDetilHarga("");
    };

    const resetDistribusiForm = () => {
        setDistribusiJenis("");
        setPersen("");
    };

    const handlePaketSubmit = (e: React.FormEvent) => {
        e.preventDefault();

        setSavingPaket(true);
        router.post(
            route("datamaster.medis.paket.store"),
            { nama, deskripsi },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setPaketOpen(false);
                    resetPaketForm();
                },
                onError: () => {
                    // modal tetap terbuka
                },
                onFinish: () => setSavingPaket(false),
            },
        );
    };

    const handleDetilSubmit = (e: React.FormEvent) => {
        e.preventDefault();

        if (!detilPaketId) return;

        setSavingDetil(true);
        router.post(
            route("datamaster.medis.paket.detil.store", detilPaketId),
            {
                jenis: detilJenis,
                tindakan_id: detilJenis === "tindakan" ? Number(tindakanId) || null : null,
                label: detilLabel,
                qty: detilQty,
                harga: detilHarga,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setDetilOpen(false);
                    resetDetilForm();
                },
                onError: () => {
                    // modal tetap terbuka
                },
                onFinish: () => setSavingDetil(false),
            },
        );
    };

    const handleDistribusiSubmit = (e: React.FormEvent) => {
        e.preventDefault();

        if (!distribusiPaketId) return;

        setSavingDistribusi(true);
        router.post(
            route("datamaster.medis.paket.distribusi.store", distribusiPaketId),
            {
                jenis: distribusiJenis,
                persen: persen,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setDistribusiOpen(false);
                    resetDistribusiForm();
                },
                onError: () => {
                    // modal tetap terbuka
                },
                onFinish: () => setSavingDistribusi(false),
            },
        );
    };

    const handleNonaktifkan = (paket: Paket) => {
        setNonaktifId(paket.id);
        router.post(
            route("datamaster.medis.paket.nonaktifkan", paket.id),
            {},
            {
                preserveScroll: true,
                onFinish: () => setNonaktifId(null),
            },
        );
    };

    // Total terhitung dari detil (qty * harga)
    const totalTerhitung = (paket: Paket): number =>
        paket.detils.reduce((sum, detil) => sum + Number(detil.qty) * Number(detil.harga), 0);

    // Jumlah persen distribusi
    const totalPersen = (paket: Paket): number =>
        paket.distribusis.reduce((sum, distribusi) => sum + Number(distribusi.persen), 0);

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Data Paket" />
            <div className="p-6">
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between">
                        <CardTitle>Paket</CardTitle>
                        <Button
                            onClick={() => {
                                resetPaketForm();
                                setPaketOpen(true);
                            }}
                        >
                            <Plus className="mr-2 h-4 w-4" /> Tambah Paket
                        </Button>
                    </CardHeader>

                    <CardContent>
                        {daftar.data.length > 0 ? (
                            <div className="space-y-4">
                                {daftar.data.map((paket) => {
                                    const persenTotal = totalPersen(paket);
                                    const distribusiSeimbang = persenTotal === 100;
                                    return (
                                        <div key={paket.id} className="rounded-lg border">
                                            <div className="flex flex-col gap-2 border-b p-4 sm:flex-row sm:items-start sm:justify-between">
                                                <div className="space-y-1">
                                                    <div className="flex items-center gap-2">
                                                        <p className="font-semibold">{paket.nama}</p>
                                                        {paket.aktif ? (
                                                            <Badge variant="default">Aktif</Badge>
                                                        ) : (
                                                            <Badge variant="secondary">Nonaktif</Badge>
                                                        )}
                                                    </div>
                                                    {paket.deskripsi && (
                                                        <p className="text-sm text-muted-foreground">{paket.deskripsi}</p>
                                                    )}
                                                </div>
                                                <div className="flex flex-wrap items-center gap-2">
                                                    <Button
                                                        size="sm"
                                                        variant="outline"
                                                        disabled={!paket.aktif || nonaktifId === paket.id}
                                                        onClick={() => handleNonaktifkan(paket)}
                                                    >
                                                        <Pause className="mr-1 h-4 w-4" />
                                                        {nonaktifId === paket.id ? "Memproses..." : "Nonaktifkan"}
                                                    </Button>
                                                    <Button
                                                        size="sm"
                                                        variant="outline"
                                                        onClick={() => {
                                                            setDetilPaketId(paket.id);
                                                            setDetilPaketNama(paket.nama);
                                                            resetDetilForm();
                                                            setDetilOpen(true);
                                                        }}
                                                        disabled={!paket.aktif}
                                                    >
                                                        <ListPlus className="mr-1 h-4 w-4" /> Tambah Detil
                                                    </Button>
                                                    <Button
                                                        size="sm"
                                                        variant="outline"
                                                        onClick={() => {
                                                            setDistribusiPaketId(paket.id);
                                                            setDistribusiPaketNama(paket.nama);
                                                            resetDistribusiForm();
                                                            setDistribusiOpen(true);
                                                        }}
                                                        disabled={!paket.aktif}
                                                    >
                                                        <Layers className="mr-1 h-4 w-4" /> Tambah Distribusi
                                                    </Button>
                                                </div>
                                            </div>

                                            <div className="grid gap-4 p-4 lg:grid-cols-3">
                                                {/* Detil paket */}
                                                <div className="space-y-2 lg:col-span-2">
                                                    <div className="flex items-center justify-between">
                                                        <p className="text-sm font-medium">Detil Paket</p>
                                                        <p className="text-sm font-semibold">
                                                            Total Terhitung:{" "}
                                                            {formatRupiah(paket.total !== null ? Number(paket.total) : totalTerhitung(paket))}
                                                        </p>
                                                    </div>
                                                    {paket.detils.length > 0 ? (
                                                        <Table>
                                                            <TableHeader>
                                                                <TableRow>
                                                                    <TableHead>Jenis</TableHead>
                                                                    <TableHead>Item</TableHead>
                                                                    <TableHead className="text-right">Qty</TableHead>
                                                                    <TableHead className="text-right">Harga</TableHead>
                                                                    <TableHead className="text-right">Subtotal</TableHead>
                                                                </TableRow>
                                                            </TableHeader>
                                                            <TableBody>
                                                                {paket.detils.map((detil) => (
                                                                    <TableRow key={detil.id}>
                                                                        <TableCell>{jenisDetilLabel(detil.jenis)}</TableCell>
                                                                        <TableCell>
                                                                            {detil.jenis === "tindakan"
                                                                                ? (detil.tindakan?.nama ?? detil.label)
                                                                                : detil.label}
                                                                        </TableCell>
                                                                        <TableCell className="text-right">{detil.qty}</TableCell>
                                                                        <TableCell className="text-right">
                                                                            {formatRupiah(Number(detil.harga))}
                                                                        </TableCell>
                                                                        <TableCell className="text-right">
                                                                            {formatRupiah(Number(detil.qty) * Number(detil.harga))}
                                                                        </TableCell>
                                                                    </TableRow>
                                                                ))}
                                                            </TableBody>
                                                        </Table>
                                                    ) : (
                                                        <div className="rounded-md border border-dashed p-4 text-center text-sm text-muted-foreground">
                                                            Belum ada detil paket.
                                                        </div>
                                                    )}
                                                </div>

                                                {/* Distribusi tarif */}
                                                <div className="space-y-2">
                                                    <div className="flex items-center justify-between">
                                                        <p className="text-sm font-medium">Distribusi Tarif</p>
                                                        {distribusiSeimbang ? (
                                                            <span className="flex items-center gap-1 text-sm font-medium text-green-600">
                                                                <CheckCircle2 className="h-4 w-4" /> {persenTotal}%
                                                            </span>
                                                        ) : (
                                                            <span className={`text-sm font-medium ${persenTotal > 100 ? "text-red-600" : "text-muted-foreground"}`}>
                                                                {persenTotal}%
                                                            </span>
                                                        )}
                                                    </div>
                                                    {paket.distribusis.length > 0 ? (
                                                        <div className="space-y-2">
                                                            {paket.distribusis.map((distribusi) => (
                                                                <div key={distribusi.id} className="space-y-1 rounded-md border p-2">
                                                                    <div className="flex items-center justify-between text-sm">
                                                                        <span className="font-medium">{distribusi.jenis}</span>
                                                                        <span className="text-muted-foreground">
                                                                            {distribusi.persen}%
                                                                        </span>
                                                                    </div>
                                                                    <div className="h-2 w-full overflow-hidden rounded-full bg-muted">
                                                                        <div
                                                                            className={`h-full rounded-full ${distribusiSeimbang ? "bg-green-600" : "bg-gray-400"}`}
                                                                            style={{ width: `${Math.min(Number(distribusi.persen), 100)}%` }}
                                                                        />
                                                                    </div>
                                                                </div>
                                                            ))}
                                                            {distribusiSeimbang && (
                                                                <p className="rounded-md bg-green-600/10 p-2 text-sm font-medium text-green-600">
                                                                    Distribusi seimbang (total 100%).
                                                                </p>
                                                            )}
                                                        </div>
                                                    ) : (
                                                        <div className="rounded-md border border-dashed p-4 text-center text-sm text-muted-foreground">
                                                            Belum ada distribusi.
                                                        </div>
                                                    )}
                                                </div>
                                            </div>
                                        </div>
                                    );
                                })}
                            </div>
                        ) : (
                            <div className="rounded-md border border-dashed p-8 text-center text-sm text-muted-foreground">
                                Tidak ada data.
                            </div>
                        )}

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
                                                route("datamaster.medis.paket.index"),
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
                                                route("datamaster.medis.paket.index"),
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

            {/* Modal Tambah Paket */}
            <Dialog open={paketOpen} onOpenChange={setPaketOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Tambah Paket</DialogTitle>
                    </DialogHeader>
                    <form onSubmit={handlePaketSubmit} className="space-y-4">
                        <div className="space-y-2">
                            <Label>Nama Paket *</Label>
                            <Input placeholder="Nama paket" value={nama} onChange={(e) => setNama(e.target.value)} required />
                        </div>
                        <div className="space-y-2">
                            <Label>Deskripsi</Label>
                            <Textarea
                                placeholder="Deskripsi paket"
                                value={deskripsi}
                                onChange={(e) => setDeskripsi(e.target.value)}
                                rows={3}
                                className="resize-none w-full break-words"
                            />
                        </div>
                        <DialogFooter>
                            <Button type="button" variant="outline" disabled={savingPaket} onClick={() => setPaketOpen(false)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={savingPaket}>
                                {savingPaket ? "Menyimpan..." : "Simpan"}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Modal Tambah Detil */}
            <Dialog open={detilOpen} onOpenChange={setDetilOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Tambah Detil {detilPaketNama}</DialogTitle>
                    </DialogHeader>
                    <form onSubmit={handleDetilSubmit} className="space-y-4">
                        {/* Jenis detil */}
                        <div className="space-y-2">
                            <Label>Jenis *</Label>
                            <Select value={detilJenis} onValueChange={setDetilJenis}>
                                <SelectTrigger className="w-full">
                                    <SelectValue placeholder="Pilih Jenis" />
                                </SelectTrigger>
                                <SelectContent>
                                    {jenisDetilOptions.map((option) => (
                                        <SelectItem key={option.value} value={option.value}>
                                            {option.label}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>

                        {/* Tindakan (hanya bila jenis = tindakan) */}
                        {detilJenis === "tindakan" && (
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
                        )}

                        {/* Label */}
                        <div className="space-y-2">
                            <Label>Label *</Label>
                            <Input
                                placeholder={detilJenis === "tindakan" ? "Label detil (opsional)" : "Label item ini dalam paket"}
                                value={detilLabel}
                                onChange={(e) => setDetilLabel(e.target.value)}
                                required={detilJenis !== "tindakan"}
                            />
                        </div>

                        {/* Qty */}
                        <div className="space-y-2">
                            <Label>Qty *</Label>
                            <Input
                                type="number"
                                min={0}
                                value={detilQty}
                                onChange={(e) => setDetilQty(e.target.value)}
                                required
                            />
                        </div>

                        {/* Harga */}
                        <div className="space-y-2">
                            <Label>Harga *</Label>
                            <Input
                                type="number"
                                min={0}
                                placeholder="Masukkan nominal Rp"
                                value={detilHarga}
                                onChange={(e) => setDetilHarga(e.target.value)}
                                required
                            />
                        </div>

                        <DialogFooter>
                            <Button type="button" variant="outline" disabled={savingDetil} onClick={() => setDetilOpen(false)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={savingDetil}>
                                {savingDetil ? "Menyimpan..." : "Simpan"}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Modal Tambah Distribusi */}
            <Dialog open={distribusiOpen} onOpenChange={setDistribusiOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Tambah Distribusi {distribusiPaketNama}</DialogTitle>
                    </DialogHeader>
                    <form onSubmit={handleDistribusiSubmit} className="space-y-4">
                        {/* Jenis distribusi */}
                        <div className="space-y-2">
                            <Label>Jenis *</Label>
                            <Input
                                placeholder="Sasaran distribusi (contoh: dokter, perawat, klinik)"
                                value={distribusiJenis}
                                onChange={(e) => setDistribusiJenis(e.target.value)}
                                required
                            />
                        </div>

                        {/* Persen */}
                        <div className="space-y-2">
                            <Label>Persen (%) *</Label>
                            <Input
                                type="number"
                                min={0}
                                max={100}
                                placeholder="0 - 100"
                                value={persen}
                                onChange={(e) => setPersen(e.target.value)}
                                required
                            />
                        </div>

                        <DialogFooter>
                            <Button type="button" variant="outline" disabled={savingDistribusi} onClick={() => setDistribusiOpen(false)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={savingDistribusi}>
                                {savingDistribusi ? "Menyimpan..." : "Simpan"}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </AppLayout>
    );
}
