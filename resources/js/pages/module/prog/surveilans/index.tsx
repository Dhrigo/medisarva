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
import { Plus, ChevronLeft, ChevronRight, TriangleAlert, BellRing } from "lucide-react";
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
import { toast } from "sonner";
import { type BreadcrumbItem } from "@/types";
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select";

interface StpPenyakit {
    id: number;
    kode: string;
    nama: string;
    kategori: string;
    klb_ambang: number;
}

interface StpLaporan {
    id: number;
    penyakit_id: number;
    tahun: number;
    minggu_ke: number;
    suspek: number;
    konfirmasi: number;
    klb: boolean;
    penyakit?: StpPenyakit;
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
    penyakits: StpPenyakit[];
    laporan: PaginatedData<StpLaporan>;
    alerts: StpLaporan[];
    filter: { tahun: number; minggu: number };
    flash?: {
        success?: string;
        error?: string;
    };
}

const kategoriOptions = ["zoonosis", "vektor", "pernafasan", "PD3I", "pencernaan"];

const breadcrumbs: BreadcrumbItem[] = [
    { title: "Program", href: "" },
    { title: "Surveilans STP", href: "" },
];

export default function Index() {
    const { penyakits, laporan, alerts, filter, flash, errors } = usePage().props as unknown as PageProps & { errors?: any };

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

    const [tahunFilter, setTahunFilter] = useState(String(filter.tahun));
    const [mingguFilter, setMingguFilter] = useState(String(filter.minggu));

    // ===== Modal Tambah Penyakit =====
    const [penyakitOpen, setPenyakitOpen] = useState(false);
    const [savingPenyakit, setSavingPenyakit] = useState(false);
    const [kode, setKode] = useState("");
    const [nama, setNama] = useState("");
    const [kategori, setKategori] = useState("PD3I");
    const [klbAmbang, setKlbAmbang] = useState("1");

    // ===== Modal Lapor Mingguan =====
    const [laporOpen, setLaporOpen] = useState(false);
    const [savingLapor, setSavingLapor] = useState(false);
    const [penyakitId, setPenyakitId] = useState("");
    const [tahun, setTahun] = useState(String(new Date().getFullYear()));
    const [mingguKe, setMingguKe] = useState("");
    const [suspek, setSuspek] = useState("0");
    const [konfirmasi, setKonfirmasi] = useState("0");

    const resetPenyakitForm = () => {
        setKode("");
        setNama("");
        setKategori("PD3I");
        setKlbAmbang("1");
    };

    const resetLaporForm = () => {
        setPenyakitId("");
        setTahun(String(new Date().getFullYear()));
        setMingguKe("");
        setSuspek("0");
        setKonfirmasi("0");
    };

    const terapkanFilterAlert = () => {
        router.get(
            route("prog.surveilans.alert"),
            { tahun: tahunFilter, minggu: mingguFilter },
            { preserveState: true, preserveScroll: true },
        );
    };

    const handlePenyakitSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        setSavingPenyakit(true);
        router.post(
            route("prog.surveilans.penyakit"),
            {
                kode,
                nama,
                kategori,
                klb_ambang: klbAmbang,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setPenyakitOpen(false);
                    resetPenyakitForm();
                },
                onFinish: () => setSavingPenyakit(false),
            },
        );
    };

    const handleLaporSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        setSavingLapor(true);
        router.post(
            route("prog.surveilans.lapor"),
            {
                penyakit_id: penyakitId,
                tahun,
                minggu_ke: mingguKe,
                suspek,
                konfirmasi,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setLaporOpen(false);
                    resetLaporForm();
                },
                onFinish: () => setSavingLapor(false),
            },
        );
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Surveilans STP" />
            <div className="space-y-6 p-6">
                {/* Daftar Alert KLB */}
                <Card className={alerts.length > 0 ? "border-red-500" : ""}>
                    <CardHeader className="flex flex-row flex-wrap items-center justify-between gap-2">
                        <CardTitle className="flex items-center gap-2">
                            <BellRing className="h-5 w-5" /> Alert KLB — Minggu {filter.minggu}/{filter.tahun}
                            {alerts.length > 0 ? (
                                <Badge variant="destructive">{alerts.length} KLB</Badge>
                            ) : (
                                <Badge variant="outline">Nihil</Badge>
                            )}
                        </CardTitle>
                        <div className="flex items-center gap-2">
                            <Input
                                type="number"
                                className="w-24"
                                placeholder="Tahun"
                                value={tahunFilter}
                                onChange={(e) => setTahunFilter(e.target.value)}
                            />
                            <Input
                                type="number"
                                min={1}
                                max={53}
                                className="w-24"
                                placeholder="Minggu"
                                value={mingguFilter}
                                onChange={(e) => setMingguFilter(e.target.value)}
                            />
                            <Button size="sm" variant="outline" onClick={terapkanFilterAlert}>
                                Lihat Alert
                            </Button>
                        </div>
                    </CardHeader>
                    <CardContent>
                        {alerts.length > 0 ? (
                            <div className="space-y-2">
                                {alerts.map((alert) => (
                                    <div key={alert.id} className="flex items-center justify-between rounded-md border border-red-200 bg-red-50 p-2 text-sm">
                                        <span className="font-medium">
                                            {alert.penyakit?.nama ?? `Penyakit #${alert.penyakit_id}`}
                                        </span>
                                        <span className="flex items-center gap-2">
                                            <span className="text-muted-foreground">
                                                {alert.konfirmasi} konfirmasi / minggu {alert.minggu_ke}
                                            </span>
                                            <Badge variant="destructive">
                                                <TriangleAlert className="mr-1 h-3 w-3" /> KLB
                                            </Badge>
                                        </span>
                                    </div>
                                ))}
                            </div>
                        ) : (
                            <div className="rounded-md border border-dashed p-4 text-center text-sm text-muted-foreground">
                                Tidak ada KLB pada minggu ini.
                            </div>
                        )}
                    </CardContent>
                </Card>

                {/* Master Penyakit */}
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between">
                        <CardTitle>Master Penyakit STP</CardTitle>
                        <Button
                            onClick={() => {
                                resetPenyakitForm();
                                setPenyakitOpen(true);
                            }}
                        >
                            <Plus className="mr-2 h-4 w-4" /> Tambah Penyakit
                        </Button>
                    </CardHeader>
                    <CardContent>
                        {penyakits.length > 0 ? (
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Kode</TableHead>
                                        <TableHead>Nama</TableHead>
                                        <TableHead>Kategori</TableHead>
                                        <TableHead className="text-right">Ambang KLB</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {penyakits.map((penyakit) => (
                                        <TableRow key={penyakit.id}>
                                            <TableCell className="font-medium">{penyakit.kode}</TableCell>
                                            <TableCell>{penyakit.nama}</TableCell>
                                            <TableCell>
                                                <Badge variant="outline">{penyakit.kategori}</Badge>
                                            </TableCell>
                                            <TableCell className="text-right">{penyakit.klb_ambang}</TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        ) : (
                            <div className="rounded-md border border-dashed p-8 text-center text-sm text-muted-foreground">
                                Belum ada master penyakit.
                            </div>
                        )}
                    </CardContent>
                </Card>

                {/* Laporan Mingguan */}
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between">
                        <CardTitle>Laporan Mingguan</CardTitle>
                        <Button
                            variant="outline"
                            onClick={() => {
                                resetLaporForm();
                                setLaporOpen(true);
                            }}
                        >
                            <Plus className="mr-2 h-4 w-4" /> Lapor Mingguan
                        </Button>
                    </CardHeader>
                    <CardContent>
                        {laporan.data.length > 0 ? (
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Penyakit</TableHead>
                                        <TableHead>Tahun</TableHead>
                                        <TableHead>Minggu</TableHead>
                                        <TableHead className="text-right">Suspek</TableHead>
                                        <TableHead className="text-right">Konfirmasi</TableHead>
                                        <TableHead className="text-right">Status</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {laporan.data.map((baris) => (
                                        <TableRow key={baris.id}>
                                            <TableCell className="font-medium">
                                                {baris.penyakit?.nama ?? `#${baris.penyakit_id}`}
                                            </TableCell>
                                            <TableCell>{baris.tahun}</TableCell>
                                            <TableCell>{baris.minggu_ke}</TableCell>
                                            <TableCell className="text-right">{baris.suspek}</TableCell>
                                            <TableCell className="text-right">{baris.konfirmasi}</TableCell>
                                            <TableCell className="text-right">
                                                {baris.klb ? (
                                                    <Badge variant="destructive">
                                                        <TriangleAlert className="mr-1 h-3 w-3" /> KLB
                                                    </Badge>
                                                ) : (
                                                    <Badge variant="secondary">Terkendali</Badge>
                                                )}
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        ) : (
                            <div className="rounded-md border border-dashed p-8 text-center text-sm text-muted-foreground">
                                Belum ada laporan mingguan.
                            </div>
                        )}

                        {laporan.last_page > 1 && (
                            <div className="mt-4 flex items-center justify-between">
                                <div className="text-sm text-muted-foreground">
                                    Menampilkan {laporan.from} sampai {laporan.to} dari {laporan.total} data
                                </div>
                                <div className="flex items-center gap-2">
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        onClick={() =>
                                            router.get(
                                                route("prog.surveilans.index"),
                                                { page: laporan.current_page - 1 },
                                                { preserveState: true, preserveScroll: true },
                                            )
                                        }
                                        disabled={laporan.current_page === 1}
                                    >
                                        <ChevronLeft className="h-4 w-4" /> Sebelumnya
                                    </Button>
                                    <div className="text-sm">
                                        Halaman {laporan.current_page} dari {laporan.last_page}
                                    </div>
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        onClick={() =>
                                            router.get(
                                                route("prog.surveilans.index"),
                                                { page: laporan.current_page + 1 },
                                                { preserveState: true, preserveScroll: true },
                                            )
                                        }
                                        disabled={laporan.current_page === laporan.last_page}
                                    >
                                        Selanjutnya <ChevronRight className="h-4 w-4" />
                                    </Button>
                                </div>
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>

            {/* Modal Tambah Penyakit */}
            <Dialog open={penyakitOpen} onOpenChange={setPenyakitOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Tambah Penyakit</DialogTitle>
                    </DialogHeader>
                    <form onSubmit={handlePenyakitSubmit} className="space-y-4">
                        <div className="space-y-2">
                            <Label>Kode *</Label>
                            <Input placeholder="cth: PERTUSIS" value={kode} onChange={(e) => setKode(e.target.value)} required />
                        </div>
                        <div className="space-y-2">
                            <Label>Nama Penyakit *</Label>
                            <Input placeholder="cth: Pertusis" value={nama} onChange={(e) => setNama(e.target.value)} required />
                        </div>
                        <div className="space-y-2">
                            <Label>Kategori *</Label>
                            <Select value={kategori} onValueChange={setKategori}>
                                <SelectTrigger className="w-full">
                                    <SelectValue placeholder="Pilih kategori" />
                                </SelectTrigger>
                                <SelectContent>
                                    {kategoriOptions.map((option) => (
                                        <SelectItem key={option} value={option}>
                                            {option}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>
                        <div className="space-y-2">
                            <Label>Ambang KLB (konfirmasi)</Label>
                            <Input type="number" min={1} value={klbAmbang} onChange={(e) => setKlbAmbang(e.target.value)} />
                        </div>
                        <DialogFooter>
                            <Button type="button" variant="outline" disabled={savingPenyakit} onClick={() => setPenyakitOpen(false)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={savingPenyakit}>
                                {savingPenyakit ? "Menyimpan..." : "Simpan"}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Modal Lapor Mingguan */}
            <Dialog open={laporOpen} onOpenChange={setLaporOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Lapor Mingguan</DialogTitle>
                    </DialogHeader>
                    <form onSubmit={handleLaporSubmit} className="space-y-4">
                        <div className="space-y-2">
                            <Label>Penyakit *</Label>
                            <Select value={penyakitId} onValueChange={setPenyakitId}>
                                <SelectTrigger className="w-full">
                                    <SelectValue placeholder="Pilih penyakit" />
                                </SelectTrigger>
                                <SelectContent>
                                    {penyakits.map((penyakit) => (
                                        <SelectItem key={penyakit.id} value={String(penyakit.id)}>
                                            {penyakit.kode} — {penyakit.nama}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>
                        <div className="grid grid-cols-2 gap-4">
                            <div className="space-y-2">
                                <Label>Tahun *</Label>
                                <Input type="number" min={2000} max={2100} value={tahun} onChange={(e) => setTahun(e.target.value)} required />
                            </div>
                            <div className="space-y-2">
                                <Label>Minggu Ke (1-53) *</Label>
                                <Input type="number" min={1} max={53} value={mingguKe} onChange={(e) => setMingguKe(e.target.value)} required />
                            </div>
                        </div>
                        <div className="grid grid-cols-2 gap-4">
                            <div className="space-y-2">
                                <Label>Suspek</Label>
                                <Input type="number" min={0} value={suspek} onChange={(e) => setSuspek(e.target.value)} />
                            </div>
                            <div className="space-y-2">
                                <Label>Konfirmasi</Label>
                                <Input type="number" min={0} value={konfirmasi} onChange={(e) => setKonfirmasi(e.target.value)} />
                            </div>
                        </div>
                        <DialogFooter>
                            <Button type="button" variant="outline" disabled={savingLapor} onClick={() => setLaporOpen(false)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={savingLapor}>
                                {savingLapor ? "Menyimpan..." : "Simpan"}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </AppLayout>
    );
}
