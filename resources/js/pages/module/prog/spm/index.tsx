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
import { Plus, ChevronLeft, ChevronRight } from "lucide-react";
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

interface SpmCapaian {
    id: number;
    indikator: string;
    target: number;
    capaian: number;
    periode: string;
    persen?: number;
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
    daftar: PaginatedData<SpmCapaian>;
    ringkasan: SpmCapaian[];
    periode: string;
    flash?: {
        success?: string;
        error?: string;
    };
}

const breadcrumbs: BreadcrumbItem[] = [
    { title: "Program", href: "" },
    { title: "SPM", href: "" },
];

const persenBadge = (persen: number) => {
    if (persen >= 100) return "default";
    if (persen >= 50) return "outline";
    return "destructive";
};

export default function Index() {
    const { daftar, ringkasan, periode, flash, errors } = usePage().props as unknown as PageProps & { errors?: any };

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

    const [periodeFilter, setPeriodeFilter] = useState(periode);

    // ===== Modal Susun Capaian =====
    const [susunOpen, setSusunOpen] = useState(false);
    const [saving, setSaving] = useState(false);
    const [indikator, setIndikator] = useState("");
    const [target, setTarget] = useState("100");
    const [capaian, setCapaian] = useState("");
    const [periodeInput, setPeriodeInput] = useState(periode);

    const resetForm = () => {
        setIndikator("");
        setTarget("100");
        setCapaian("");
        setPeriodeInput(periode);
    };

    const terapkanPeriode = () => {
        router.get(route("prog.spm.index"), { periode: periodeFilter }, { preserveState: true, preserveScroll: true });
    };

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        setSaving(true);
        router.post(
            route("prog.spm.store"),
            {
                indikator,
                target,
                capaian,
                periode: periodeInput,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setSusunOpen(false);
                    resetForm();
                },
                onFinish: () => setSaving(false),
            },
        );
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="SPM - Standar Pelayanan Minimal" />
            <div className="space-y-6 p-6">
                <Card>
                    <CardHeader className="flex flex-row flex-wrap items-center justify-between gap-2">
                        <CardTitle>
                            Capaian SPM — {periode}
                            <span className="ml-2 text-sm font-normal text-muted-foreground">
                                {ringkasan.length} indikator
                            </span>
                        </CardTitle>
                        <div className="flex flex-wrap items-center gap-2">
                            <Input
                                type="month"
                                className="w-[170px]"
                                value={periodeFilter}
                                onChange={(e) => setPeriodeFilter(e.target.value)}
                            />
                            <Button size="sm" variant="outline" onClick={terapkanPeriode}>
                                Tampilkan
                            </Button>
                            <Button
                                onClick={() => {
                                    resetForm();
                                    setSusunOpen(true);
                                }}
                            >
                                <Plus className="mr-2 h-4 w-4" /> Susun Capaian
                            </Button>
                        </div>
                    </CardHeader>
                    <CardContent>
                        {daftar.data.length > 0 ? (
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Indikator</TableHead>
                                        <TableHead>Periode</TableHead>
                                        <TableHead className="text-right">Target</TableHead>
                                        <TableHead className="text-right">Capaian</TableHead>
                                        <TableHead className="text-right">Persen</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {daftar.data.map((baris) => {
                                        const persen =
                                            baris.persen ??
                                            (Number(baris.target) > 0
                                                ? Math.round((Number(baris.capaian) / Number(baris.target)) * 1000) / 10
                                                : 0);
                                        return (
                                            <TableRow key={baris.id}>
                                                <TableCell className="font-medium">{baris.indikator}</TableCell>
                                                <TableCell>{baris.periode}</TableCell>
                                                <TableCell className="text-right">{baris.target}</TableCell>
                                                <TableCell className="text-right">{baris.capaian}</TableCell>
                                                <TableCell className="text-right">
                                                    <Badge variant={persenBadge(persen)}>{persen}%</Badge>
                                                </TableCell>
                                            </TableRow>
                                        );
                                    })}
                                </TableBody>
                            </Table>
                        ) : (
                            <div className="rounded-md border border-dashed p-8 text-center text-sm text-muted-foreground">
                                Belum ada capaian SPM pada periode ini.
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
                                                route("prog.spm.index"),
                                                { page: daftar.current_page - 1, periode },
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
                                                route("prog.spm.index"),
                                                { page: daftar.current_page + 1, periode },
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

            {/* Modal Susun Capaian */}
            <Dialog open={susunOpen} onOpenChange={setSusunOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Susun Capaian SPM</DialogTitle>
                    </DialogHeader>
                    <form onSubmit={handleSubmit} className="space-y-4">
                        <div className="space-y-2">
                            <Label>Indikator *</Label>
                            <Input
                                placeholder="cth: Kunjungan ibu hamil K4"
                                value={indikator}
                                onChange={(e) => setIndikator(e.target.value)}
                                required
                            />
                        </div>
                        <div className="grid grid-cols-2 gap-4">
                            <div className="space-y-2">
                                <Label>Target *</Label>
                                <Input type="number" step="0.01" min={0} value={target} onChange={(e) => setTarget(e.target.value)} required />
                            </div>
                            <div className="space-y-2">
                                <Label>Capaian *</Label>
                                <Input type="number" step="0.01" min={0} value={capaian} onChange={(e) => setCapaian(e.target.value)} required />
                            </div>
                        </div>
                        <div className="space-y-2">
                            <Label>Periode (YYYY-MM) *</Label>
                            <Input type="month" value={periodeInput} onChange={(e) => setPeriodeInput(e.target.value)} required />
                        </div>
                        <DialogFooter>
                            <Button type="button" variant="outline" disabled={saving} onClick={() => setSusunOpen(false)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={saving}>
                                {saving ? "Menyimpan..." : "Simpan"}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </AppLayout>
    );
}
