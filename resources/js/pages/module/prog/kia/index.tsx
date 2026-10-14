"use client";

import { useState, useEffect } from "react";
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
import { Plus, ChevronLeft, ChevronRight, Stethoscope } from "lucide-react";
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
import { toast } from "sonner";
import { type BreadcrumbItem } from "@/types";
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select";

interface KiaRegister {
    id: number;
    pasien_id: number;
    nama_ibu: string;
    hpht: string | null;
    hpl: string | null;
    status: string;
    risiko: string;
    kunjungans_count: number;
}

interface PaginatedData<T> {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
}

interface PageProps {
    daftar: PaginatedData<KiaRegister>;
    filter: { status?: string };
    flash?: {
        success?: string;
        error?: string;
    };
}

const statusOptions = [
    { value: "hamil", label: "Hamil" },
    { value: "nifas", label: "Nifas" },
    { value: "selesai", label: "Selesai" },
];

const jenisOptions = ["ANC", "PNC", "bayi", "balita"];

const breadcrumbs: BreadcrumbItem[] = [
    { title: "Program", href: "" },
    { title: "KIA", href: "" },
];

export default function Index() {
    const { daftar, filter, flash, errors } = usePage().props as unknown as PageProps & { errors?: any };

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

    const [statusFilter, setStatusFilter] = useState(filter.status ?? "");

    // ===== Modal Daftar Ibu =====
    const [ibuOpen, setIbuOpen] = useState(false);
    const [savingIbu, setSavingIbu] = useState(false);
    const [pasienId, setPasienId] = useState("");
    const [namaIbu, setNamaIbu] = useState("");
    const [hpht, setHpht] = useState("");
    const [hpl, setHpl] = useState("");
    const [status, setStatus] = useState("hamil");
    const [risiko, setRisiko] = useState("rendah");

    // ===== Modal Catat Kunjungan =====
    const [kunjunganOpen, setKunjunganOpen] = useState(false);
    const [savingKunjungan, setSavingKunjungan] = useState(false);
    const [kunjunganRegisterId, setKunjunganRegisterId] = useState<number | null>(null);
    const [kunjunganNama, setKunjunganNama] = useState("");
    const [tanggal, setTanggal] = useState("");
    const [jenis, setJenis] = useState("ANC");
    const [bb, setBb] = useState("");
    const [tb, setTb] = useState("");
    const [tensi, setTensi] = useState("");
    const [djj, setDjj] = useState("");
    const [keluhan, setKeluhan] = useState("");
    const [tindakan, setTindakan] = useState("");

    const resetIbuForm = () => {
        setPasienId("");
        setNamaIbu("");
        setHpht("");
        setHpl("");
        setStatus("hamil");
        setRisiko("rendah");
    };

    const resetKunjunganForm = () => {
        setTanggal("");
        setJenis("ANC");
        setBb("");
        setTb("");
        setTensi("");
        setDjj("");
        setKeluhan("");
        setTindakan("");
    };

    const terapkanFilter = (nilai: string) => {
        setStatusFilter(nilai);
        router.get(
            route("prog.kia.index"),
            nilai ? { status: nilai } : {},
            { preserveState: true, preserveScroll: true },
        );
    };

    const handleIbuSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        setSavingIbu(true);
        router.post(
            route("prog.kia.store"),
            {
                pasien_id: pasienId,
                nama_ibu: namaIbu,
                hpht: hpht || null,
                hpl: hpl || null,
                status,
                risiko,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setIbuOpen(false);
                    resetIbuForm();
                },
                onFinish: () => setSavingIbu(false),
            },
        );
    };

    const handleKunjunganSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        if (!kunjunganRegisterId) return;
        setSavingKunjungan(true);
        router.post(
            route("prog.kia.kunjungan", kunjunganRegisterId),
            {
                tanggal,
                jenis,
                bb: bb || null,
                tb: tb || null,
                tensi: tensi || null,
                djj: djj || null,
                keluhan: keluhan || null,
                tindakan: tindakan || null,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setKunjunganOpen(false);
                    resetKunjunganForm();
                },
                onFinish: () => setSavingKunjungan(false),
            },
        );
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="KIA - Kesehatan Ibu Anak" />
            <div className="p-6">
                <Card>
                    <CardHeader className="flex flex-row flex-wrap items-center justify-between gap-2">
                        <CardTitle>KIA — Kesehatan Ibu &amp; Anak</CardTitle>
                        <div className="flex flex-wrap items-center gap-2">
                            <Select value={statusFilter || "semua"} onValueChange={(v) => terapkanFilter(v === "semua" ? "" : v)}>
                                <SelectTrigger className="w-[160px]">
                                    <SelectValue placeholder="Filter status" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="semua">Semua status</SelectItem>
                                    {statusOptions.map((option) => (
                                        <SelectItem key={option.value} value={option.value}>
                                            {option.label}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            <Button
                                onClick={() => {
                                    resetIbuForm();
                                    setIbuOpen(true);
                                }}
                            >
                                <Plus className="mr-2 h-4 w-4" /> Daftar Ibu
                            </Button>
                        </div>
                    </CardHeader>

                    <CardContent>
                        {daftar.data.length > 0 ? (
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Nama Ibu</TableHead>
                                        <TableHead>HPHT</TableHead>
                                        <TableHead>HPL</TableHead>
                                        <TableHead>Status</TableHead>
                                        <TableHead>Risiko</TableHead>
                                        <TableHead className="text-right">Kunjungan</TableHead>
                                        <TableHead className="text-right">Aksi</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {daftar.data.map((ibu) => (
                                        <TableRow key={ibu.id}>
                                            <TableCell className="font-medium">{ibu.nama_ibu}</TableCell>
                                            <TableCell>{ibu.hpht ?? "-"}</TableCell>
                                            <TableCell>{ibu.hpl ?? "-"}</TableCell>
                                            <TableCell>
                                                <Badge variant={ibu.status === "selesai" ? "secondary" : "default"}>
                                                    {ibu.status}
                                                </Badge>
                                            </TableCell>
                                            <TableCell>
                                                <Badge variant={ibu.risiko === "tinggi" ? "destructive" : "outline"}>
                                                    {ibu.risiko}
                                                </Badge>
                                            </TableCell>
                                            <TableCell className="text-right">{ibu.kunjungans_count}</TableCell>
                                            <TableCell className="text-right">
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    disabled={ibu.status === "selesai"}
                                                    onClick={() => {
                                                        setKunjunganRegisterId(ibu.id);
                                                        setKunjunganNama(ibu.nama_ibu);
                                                        resetKunjunganForm();
                                                        setKunjunganOpen(true);
                                                    }}
                                                >
                                                    <Stethoscope className="mr-1 h-4 w-4" /> Kunjungan
                                                </Button>
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        ) : (
                            <div className="rounded-md border border-dashed p-8 text-center text-sm text-muted-foreground">
                                Belum ada register ibu.
                            </div>
                        )}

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
                                                route("prog.kia.index"),
                                                { page: daftar.current_page - 1, status: statusFilter || undefined },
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
                                                route("prog.kia.index"),
                                                { page: daftar.current_page + 1, status: statusFilter || undefined },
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

            {/* Modal Daftar Ibu */}
            <Dialog open={ibuOpen} onOpenChange={setIbuOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Daftar Ibu KIA</DialogTitle>
                    </DialogHeader>
                    <form onSubmit={handleIbuSubmit} className="space-y-4">
                        <div className="space-y-2">
                            <Label>ID Pasien *</Label>
                            <Input
                                type="number"
                                min={1}
                                placeholder="ID pasien"
                                value={pasienId}
                                onChange={(e) => setPasienId(e.target.value)}
                                required
                            />
                        </div>
                        <div className="space-y-2">
                            <Label>Nama Ibu *</Label>
                            <Input
                                placeholder="Nama ibu"
                                value={namaIbu}
                                onChange={(e) => setNamaIbu(e.target.value)}
                                required
                            />
                        </div>
                        <div className="grid grid-cols-2 gap-4">
                            <div className="space-y-2">
                                <Label>HPHT</Label>
                                <Input type="date" value={hpht} onChange={(e) => setHpht(e.target.value)} />
                            </div>
                            <div className="space-y-2">
                                <Label>HPL</Label>
                                <Input type="date" value={hpl} onChange={(e) => setHpl(e.target.value)} />
                            </div>
                        </div>
                        <div className="grid grid-cols-2 gap-4">
                            <div className="space-y-2">
                                <Label>Status</Label>
                                <Select value={status} onValueChange={setStatus}>
                                    <SelectTrigger className="w-full">
                                        <SelectValue placeholder="Pilih status" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {statusOptions.map((option) => (
                                            <SelectItem key={option.value} value={option.value}>
                                                {option.label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                            <div className="space-y-2">
                                <Label>Risiko</Label>
                                <Select value={risiko} onValueChange={setRisiko}>
                                    <SelectTrigger className="w-full">
                                        <SelectValue placeholder="Pilih risiko" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="rendah">Rendah</SelectItem>
                                        <SelectItem value="tinggi">Tinggi</SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>
                        <DialogFooter>
                            <Button type="button" variant="outline" disabled={savingIbu} onClick={() => setIbuOpen(false)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={savingIbu}>
                                {savingIbu ? "Menyimpan..." : "Simpan"}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Modal Catat Kunjungan */}
            <Dialog open={kunjunganOpen} onOpenChange={setKunjunganOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Catat Kunjungan — {kunjunganNama}</DialogTitle>
                    </DialogHeader>
                    <form onSubmit={handleKunjunganSubmit} className="space-y-4">
                        <div className="grid grid-cols-2 gap-4">
                            <div className="space-y-2">
                                <Label>Tanggal *</Label>
                                <Input type="date" value={tanggal} onChange={(e) => setTanggal(e.target.value)} required />
                            </div>
                            <div className="space-y-2">
                                <Label>Jenis *</Label>
                                <Select value={jenis} onValueChange={setJenis}>
                                    <SelectTrigger className="w-full">
                                        <SelectValue placeholder="Pilih jenis" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {jenisOptions.map((option) => (
                                            <SelectItem key={option} value={option}>
                                                {option}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>
                        <div className="grid grid-cols-3 gap-4">
                            <div className="space-y-2">
                                <Label>BB (kg)</Label>
                                <Input type="number" step="0.1" value={bb} onChange={(e) => setBb(e.target.value)} />
                            </div>
                            <div className="space-y-2">
                                <Label>TB (cm)</Label>
                                <Input type="number" step="0.1" value={tb} onChange={(e) => setTb(e.target.value)} />
                            </div>
                            <div className="space-y-2">
                                <Label>Tensi</Label>
                                <Input placeholder="120/80" value={tensi} onChange={(e) => setTensi(e.target.value)} />
                            </div>
                        </div>
                        <div className="space-y-2">
                            <Label>DJJ</Label>
                            <Input type="number" value={djj} onChange={(e) => setDjj(e.target.value)} />
                        </div>
                        <div className="space-y-2">
                            <Label>Keluhan</Label>
                            <Textarea value={keluhan} onChange={(e) => setKeluhan(e.target.value)} rows={2} />
                        </div>
                        <div className="space-y-2">
                            <Label>Tindakan</Label>
                            <Input value={tindakan} onChange={(e) => setTindakan(e.target.value)} />
                        </div>
                        <DialogFooter>
                            <Button type="button" variant="outline" disabled={savingKunjungan} onClick={() => setKunjunganOpen(false)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={savingKunjungan}>
                                {savingKunjungan ? "Menyimpan..." : "Simpan"}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </AppLayout>
    );
}
