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
import { Plus, ChevronLeft, ChevronRight, Scale } from "lucide-react";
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

interface Penimbangan {
    id: number;
    pasien_id: number;
    tanggal: string;
    umur_bulan: number;
    jk: string;
    bb: number;
    tb: number | null;
    status_bb_u: string | null;
    status_tb_u: string | null;
    status_bb_tb: string | null;
    petugas: string | null;
}

interface Acuan {
    id: number;
    bulan: number;
    bb_median_l: number;
    bb_median_p: number;
    tb_median_l: number;
    tb_median_p: number;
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
    daftar: PaginatedData<Penimbangan>;
    acuans: Acuan[];
    flash?: {
        success?: string;
        error?: string;
    };
}

const statusVariant = (status: string | null): "default" | "secondary" | "destructive" | "outline" => {
    if (status === "normal") return "default";
    if (status === "kurang") return "secondary";
    if (status === "buruk") return "destructive";
    return "outline";
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: "Program", href: "" },
    { title: "Gizi Masyarakat", href: "" },
];

export default function Index() {
    const { daftar, acuans, flash, errors } = usePage().props as unknown as PageProps & { errors?: any };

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

    // ===== Modal Timbang =====
    const [timbangOpen, setTimbangOpen] = useState(false);
    const [savingTimbang, setSavingTimbang] = useState(false);
    const [pasienId, setPasienId] = useState("");
    const [tanggal, setTanggal] = useState("");
    const [umurBulan, setUmurBulan] = useState("");
    const [jk, setJk] = useState("L");
    const [bb, setBb] = useState("");
    const [tb, setTb] = useState("");
    const [petugas, setPetugas] = useState("");

    // ===== Modal Acuan =====
    const [acuanOpen, setAcuanOpen] = useState(false);
    const [savingAcuan, setSavingAcuan] = useState(false);
    const [bulan, setBulan] = useState("");
    const [bbMedianL, setBbMedianL] = useState("");
    const [bbMedianP, setBbMedianP] = useState("");
    const [tbMedianL, setTbMedianL] = useState("");
    const [tbMedianP, setTbMedianP] = useState("");

    const resetTimbangForm = () => {
        setPasienId("");
        setTanggal("");
        setUmurBulan("");
        setJk("L");
        setBb("");
        setTb("");
        setPetugas("");
    };

    const resetAcuanForm = () => {
        setBulan("");
        setBbMedianL("");
        setBbMedianP("");
        setTbMedianL("");
        setTbMedianP("");
    };

    const handleTimbangSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        setSavingTimbang(true);
        router.post(
            route("prog.gizi.store"),
            {
                pasien_id: pasienId,
                tanggal,
                umur_bulan: umurBulan,
                jk,
                bb,
                tb: tb || null,
                petugas: petugas || null,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setTimbangOpen(false);
                    resetTimbangForm();
                },
                onFinish: () => setSavingTimbang(false),
            },
        );
    };

    const handleAcuanSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        setSavingAcuan(true);
        router.post(
            route("prog.gizi.acuan"),
            {
                bulan,
                bb_median_l: bbMedianL,
                bb_median_p: bbMedianP,
                tb_median_l: tbMedianL,
                tb_median_p: tbMedianP,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setAcuanOpen(false);
                    resetAcuanForm();
                },
                onFinish: () => setSavingAcuan(false),
            },
        );
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Gizi Masyarakat - Penimbangan Balita" />
            <div className="space-y-4 p-6">
                <Card>
                    <CardHeader className="flex flex-row flex-wrap items-center justify-between gap-2">
                        <CardTitle>Penimbangan Balita</CardTitle>
                        <Button
                            onClick={() => {
                                resetTimbangForm();
                                setTimbangOpen(true);
                            }}
                        >
                            <Plus className="mr-2 h-4 w-4" /> Timbang
                        </Button>
                    </CardHeader>

                    <CardContent>
                        {daftar.data.length > 0 ? (
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Pasien</TableHead>
                                        <TableHead>Tanggal</TableHead>
                                        <TableHead className="text-right">Umur (bln)</TableHead>
                                        <TableHead>JK</TableHead>
                                        <TableHead className="text-right">BB (kg)</TableHead>
                                        <TableHead className="text-right">TB (cm)</TableHead>
                                        <TableHead>BB/U</TableHead>
                                        <TableHead>TB/U</TableHead>
                                        <TableHead>BB/TB</TableHead>
                                        <TableHead>Petugas</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {daftar.data.map((timbang) => (
                                        <TableRow key={timbang.id}>
                                            <TableCell className="font-medium">{timbang.pasien_id}</TableCell>
                                            <TableCell>{timbang.tanggal}</TableCell>
                                            <TableCell className="text-right">{timbang.umur_bulan}</TableCell>
                                            <TableCell>{timbang.jk}</TableCell>
                                            <TableCell className="text-right">{Number(timbang.bb)}</TableCell>
                                            <TableCell className="text-right">
                                                {timbang.tb !== null ? Number(timbang.tb) : "-"}
                                            </TableCell>
                                            <TableCell>
                                                <Badge variant={statusVariant(timbang.status_bb_u)}>
                                                    {timbang.status_bb_u ?? "-"}
                                                </Badge>
                                            </TableCell>
                                            <TableCell>
                                                <Badge variant={statusVariant(timbang.status_tb_u)}>
                                                    {timbang.status_tb_u ?? "-"}
                                                </Badge>
                                            </TableCell>
                                            <TableCell>
                                                <Badge variant={statusVariant(timbang.status_bb_tb)}>
                                                    {timbang.status_bb_tb ?? "-"}
                                                </Badge>
                                            </TableCell>
                                            <TableCell>{timbang.petugas ?? "-"}</TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        ) : (
                            <div className="rounded-md border border-dashed p-8 text-center text-sm text-muted-foreground">
                                Belum ada penimbangan.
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
                                                route("prog.gizi.index"),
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
                                                route("prog.gizi.index"),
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

                <Card>
                    <CardHeader className="flex flex-row flex-wrap items-center justify-between gap-2">
                        <CardTitle>Acuan Tumbuh Median</CardTitle>
                        <Button
                            variant="outline"
                            onClick={() => {
                                resetAcuanForm();
                                setAcuanOpen(true);
                            }}
                        >
                            <Scale className="mr-2 h-4 w-4" /> Kelola Acuan
                        </Button>
                    </CardHeader>

                    <CardContent>
                        {acuans.length > 0 ? (
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead className="text-right">Bulan</TableHead>
                                        <TableHead className="text-right">BB Median L</TableHead>
                                        <TableHead className="text-right">BB Median P</TableHead>
                                        <TableHead className="text-right">TB Median L</TableHead>
                                        <TableHead className="text-right">TB Median P</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {acuans.map((acuan) => (
                                        <TableRow key={acuan.id}>
                                            <TableCell className="text-right font-medium">{acuan.bulan}</TableCell>
                                            <TableCell className="text-right">{Number(acuan.bb_median_l)}</TableCell>
                                            <TableCell className="text-right">{Number(acuan.bb_median_p)}</TableCell>
                                            <TableCell className="text-right">{Number(acuan.tb_median_l)}</TableCell>
                                            <TableCell className="text-right">{Number(acuan.tb_median_p)}</TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        ) : (
                            <div className="rounded-md border border-dashed p-8 text-center text-sm text-muted-foreground">
                                Belum ada acuan. Tambahkan acuan sebelum mencatat penimbangan.
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>

            {/* Modal Timbang */}
            <Dialog open={timbangOpen} onOpenChange={setTimbangOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Timbang Balita</DialogTitle>
                    </DialogHeader>
                    <form onSubmit={handleTimbangSubmit} className="space-y-4">
                        <div className="grid grid-cols-2 gap-4">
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
                                <Label>Tanggal *</Label>
                                <Input
                                    type="date"
                                    value={tanggal}
                                    onChange={(e) => setTanggal(e.target.value)}
                                    required
                                />
                            </div>
                            <div className="space-y-2">
                                <Label>Umur (bulan) *</Label>
                                <Input
                                    type="number"
                                    min={0}
                                    max={60}
                                    placeholder="0 - 60"
                                    value={umurBulan}
                                    onChange={(e) => setUmurBulan(e.target.value)}
                                    required
                                />
                            </div>
                            <div className="space-y-2">
                                <Label>Jenis Kelamin *</Label>
                                <Select value={jk} onValueChange={setJk}>
                                    <SelectTrigger className="w-full">
                                        <SelectValue placeholder="Pilih JK" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="L">Laki-laki</SelectItem>
                                        <SelectItem value="P">Perempuan</SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                            <div className="space-y-2">
                                <Label>BB (kg) *</Label>
                                <Input
                                    type="number"
                                    min={0}
                                    step="0.1"
                                    placeholder="Berat badan"
                                    value={bb}
                                    onChange={(e) => setBb(e.target.value)}
                                    required
                                />
                            </div>
                            <div className="space-y-2">
                                <Label>TB (cm)</Label>
                                <Input
                                    type="number"
                                    min={0}
                                    step="0.1"
                                    placeholder="Tinggi badan (opsional)"
                                    value={tb}
                                    onChange={(e) => setTb(e.target.value)}
                                />
                            </div>
                        </div>
                        <div className="space-y-2">
                            <Label>Petugas</Label>
                            <Input
                                placeholder="Nama petugas"
                                value={petugas}
                                onChange={(e) => setPetugas(e.target.value)}
                            />
                        </div>
                        <DialogFooter>
                            <Button type="button" variant="outline" disabled={savingTimbang} onClick={() => setTimbangOpen(false)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={savingTimbang}>
                                {savingTimbang ? "Menyimpan..." : "Simpan"}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Modal Acuan */}
            <Dialog open={acuanOpen} onOpenChange={setAcuanOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Kelola Acuan</DialogTitle>
                    </DialogHeader>
                    <form onSubmit={handleAcuanSubmit} className="space-y-4">
                        <div className="space-y-2">
                            <Label>Bulan Usia *</Label>
                            <Input
                                type="number"
                                min={0}
                                max={60}
                                placeholder="0 - 60"
                                value={bulan}
                                onChange={(e) => setBulan(e.target.value)}
                                required
                            />
                        </div>
                        <div className="grid grid-cols-2 gap-4">
                            <div className="space-y-2">
                                <Label>BB Median L (kg) *</Label>
                                <Input
                                    type="number"
                                    min={0}
                                    step="0.1"
                                    value={bbMedianL}
                                    onChange={(e) => setBbMedianL(e.target.value)}
                                    required
                                />
                            </div>
                            <div className="space-y-2">
                                <Label>BB Median P (kg) *</Label>
                                <Input
                                    type="number"
                                    min={0}
                                    step="0.1"
                                    value={bbMedianP}
                                    onChange={(e) => setBbMedianP(e.target.value)}
                                    required
                                />
                            </div>
                            <div className="space-y-2">
                                <Label>TB Median L (cm) *</Label>
                                <Input
                                    type="number"
                                    min={0}
                                    step="0.1"
                                    value={tbMedianL}
                                    onChange={(e) => setTbMedianL(e.target.value)}
                                    required
                                />
                            </div>
                            <div className="space-y-2">
                                <Label>TB Median P (cm) *</Label>
                                <Input
                                    type="number"
                                    min={0}
                                    step="0.1"
                                    value={tbMedianP}
                                    onChange={(e) => setTbMedianP(e.target.value)}
                                    required
                                />
                            </div>
                        </div>
                        <DialogFooter>
                            <Button type="button" variant="outline" disabled={savingAcuan} onClick={() => setAcuanOpen(false)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={savingAcuan}>
                                {savingAcuan ? "Menyimpan..." : "Simpan"}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </AppLayout>
    );
}
