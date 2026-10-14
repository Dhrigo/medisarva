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
import { Textarea } from "@/components/ui/textarea";
import { toast } from "sonner";
import { type BreadcrumbItem } from "@/types";
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select";

interface Pemeriksaan {
    id: number;
    jenis: string;
    lokasi: string;
    tanggal: string;
    hasil: string;
    tindak_lanjut: string | null;
    petugas: string | null;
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
    daftar: PaginatedData<Pemeriksaan>;
    flash?: {
        success?: string;
        error?: string;
    };
}

const jenisOptions = [
    { value: "air", label: "Air" },
    { value: "jamban", label: "Jamban" },
    { value: "limbah", label: "Limbah" },
    { value: "vektor", label: "Vektor" },
];

const hasilOptions = [
    { value: "baik", label: "Baik" },
    { value: "cukup", label: "Cukup" },
    { value: "kurang", label: "Kurang" },
];

const hasilVariant = (hasil: string): "default" | "secondary" | "destructive" => {
    if (hasil === "baik") return "default";
    if (hasil === "cukup") return "secondary";
    return "destructive";
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: "Program", href: "" },
    { title: "Kesehatan Lingkungan", href: "" },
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

    const [catatOpen, setCatatOpen] = useState(false);
    const [saving, setSaving] = useState(false);
    const [jenis, setJenis] = useState("air");
    const [lokasi, setLokasi] = useState("");
    const [tanggal, setTanggal] = useState("");
    const [hasil, setHasil] = useState("baik");
    const [tindakLanjut, setTindakLanjut] = useState("");
    const [petugas, setPetugas] = useState("");

    const resetForm = () => {
        setJenis("air");
        setLokasi("");
        setTanggal("");
        setHasil("baik");
        setTindakLanjut("");
        setPetugas("");
    };

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        setSaving(true);
        router.post(
            route("prog.kesling.store"),
            {
                jenis,
                lokasi,
                tanggal,
                hasil,
                tindak_lanjut: tindakLanjut || null,
                petugas: petugas || null,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setCatatOpen(false);
                    resetForm();
                },
                onFinish: () => setSaving(false),
            },
        );
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Kesling - Kesehatan Lingkungan" />
            <div className="p-6">
                <Card>
                    <CardHeader className="flex flex-row flex-wrap items-center justify-between gap-2">
                        <CardTitle>Kesehatan Lingkungan</CardTitle>
                        <Button
                            onClick={() => {
                                resetForm();
                                setCatatOpen(true);
                            }}
                        >
                            <Plus className="mr-2 h-4 w-4" /> Catat Pemeriksaan
                        </Button>
                    </CardHeader>

                    <CardContent>
                        {daftar.data.length > 0 ? (
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Jenis</TableHead>
                                        <TableHead>Lokasi</TableHead>
                                        <TableHead>Tanggal</TableHead>
                                        <TableHead>Hasil</TableHead>
                                        <TableHead>Tindak Lanjut</TableHead>
                                        <TableHead>Petugas</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {daftar.data.map((periksa) => (
                                        <TableRow key={periksa.id}>
                                            <TableCell className="font-medium">{periksa.jenis}</TableCell>
                                            <TableCell>{periksa.lokasi}</TableCell>
                                            <TableCell>{periksa.tanggal}</TableCell>
                                            <TableCell>
                                                <Badge variant={hasilVariant(periksa.hasil)}>{periksa.hasil}</Badge>
                                            </TableCell>
                                            <TableCell>{periksa.tindak_lanjut ?? "-"}</TableCell>
                                            <TableCell>{periksa.petugas ?? "-"}</TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        ) : (
                            <div className="rounded-md border border-dashed p-8 text-center text-sm text-muted-foreground">
                                Belum ada pemeriksaan kesling.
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
                                                route("prog.kesling.index"),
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
                                                route("prog.kesling.index"),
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

            <Dialog open={catatOpen} onOpenChange={setCatatOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Catat Pemeriksaan Kesling</DialogTitle>
                    </DialogHeader>
                    <form onSubmit={handleSubmit} className="space-y-4">
                        <div className="grid grid-cols-2 gap-4">
                            <div className="space-y-2">
                                <Label>Jenis *</Label>
                                <Select value={jenis} onValueChange={setJenis}>
                                    <SelectTrigger className="w-full">
                                        <SelectValue placeholder="Pilih jenis" />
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
                            <div className="space-y-2">
                                <Label>Hasil *</Label>
                                <Select value={hasil} onValueChange={setHasil}>
                                    <SelectTrigger className="w-full">
                                        <SelectValue placeholder="Pilih hasil" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {hasilOptions.map((option) => (
                                            <SelectItem key={option.value} value={option.value}>
                                                {option.label}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>
                        <div className="space-y-2">
                            <Label>Lokasi *</Label>
                            <Input
                                placeholder="Lokasi pemeriksaan"
                                value={lokasi}
                                onChange={(e) => setLokasi(e.target.value)}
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
                            <Label>Tindak Lanjut</Label>
                            <Textarea
                                placeholder="Rencana tindak lanjut"
                                value={tindakLanjut}
                                onChange={(e) => setTindakLanjut(e.target.value)}
                                rows={3}
                                className="w-full resize-none break-words"
                            />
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
                            <Button type="button" variant="outline" disabled={saving} onClick={() => setCatatOpen(false)}>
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
