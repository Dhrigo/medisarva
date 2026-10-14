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
import { Plus, ChevronLeft, ChevronRight, CalendarClock } from "lucide-react";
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

interface KbPeserta {
    id: number;
    pasien_id: number;
    metode: string;
    tanggal_pasang: string;
    kontrol_berikutnya: string | null;
    status: string;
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
    daftar: PaginatedData<KbPeserta>;
    filter: { status?: string; metode?: string };
    flash?: {
        success?: string;
        error?: string;
    };
}

const metodeOptions = ["IUD", "implant", "suntik", "pil", "kondom", "MOP", "MOW"];

const breadcrumbs: BreadcrumbItem[] = [
    { title: "Program", href: "" },
    { title: "KB", href: "" },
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

    // ===== Modal Daftar Peserta =====
    const [pesertaOpen, setPesertaOpen] = useState(false);
    const [savingPeserta, setSavingPeserta] = useState(false);
    const [pasienId, setPasienId] = useState("");
    const [metode, setMetode] = useState("suntik");
    const [tanggalPasang, setTanggalPasang] = useState("");
    const [kontrolBerikutnya, setKontrolBerikutnya] = useState("");

    // ===== Modal Kontrol Ulang =====
    const [kontrolOpen, setKontrolOpen] = useState(false);
    const [savingKontrol, setSavingKontrol] = useState(false);
    const [kontrolPesertaId, setKontrolPesertaId] = useState<number | null>(null);
    const [kontrolTanggalPasang, setKontrolTanggalPasang] = useState("");
    const [tanggalKontrol, setTanggalKontrol] = useState("");

    const resetPesertaForm = () => {
        setPasienId("");
        setMetode("suntik");
        setTanggalPasang("");
        setKontrolBerikutnya("");
    };

    const handlePesertaSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        setSavingPeserta(true);
        router.post(
            route("prog.kb.store"),
            {
                pasien_id: pasienId,
                metode,
                tanggal_pasang: tanggalPasang,
                kontrol_berikutnya: kontrolBerikutnya || null,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setPesertaOpen(false);
                    resetPesertaForm();
                },
                onFinish: () => setSavingPeserta(false),
            },
        );
    };

    const handleKontrolSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        if (!kontrolPesertaId) return;
        setSavingKontrol(true);
        router.post(
            route("prog.kb.kontrol", kontrolPesertaId),
            { tanggal: tanggalKontrol },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setKontrolOpen(false);
                    setTanggalKontrol("");
                },
                onFinish: () => setSavingKontrol(false),
            },
        );
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="KB - Keluarga Berencana" />
            <div className="p-6">
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between">
                        <CardTitle>KB — Keluarga Berencana</CardTitle>
                        <Button
                            onClick={() => {
                                resetPesertaForm();
                                setPesertaOpen(true);
                            }}
                        >
                            <Plus className="mr-2 h-4 w-4" /> Daftar Peserta
                        </Button>
                    </CardHeader>

                    <CardContent>
                        {daftar.data.length > 0 ? (
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Metode</TableHead>
                                        <TableHead>Tanggal Pasang</TableHead>
                                        <TableHead>Kontrol Berikutnya</TableHead>
                                        <TableHead>Status</TableHead>
                                        <TableHead className="text-right">Aksi</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {daftar.data.map((peserta) => (
                                        <TableRow key={peserta.id}>
                                            <TableCell className="font-medium">{peserta.metode}</TableCell>
                                            <TableCell>{peserta.tanggal_pasang}</TableCell>
                                            <TableCell>{peserta.kontrol_berikutnya ?? "-"}</TableCell>
                                            <TableCell>
                                                <Badge variant={peserta.status === "aktif" ? "default" : "secondary"}>
                                                    {peserta.status}
                                                </Badge>
                                            </TableCell>
                                            <TableCell className="text-right">
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    disabled={peserta.status !== "aktif"}
                                                    onClick={() => {
                                                        setKontrolPesertaId(peserta.id);
                                                        setKontrolTanggalPasang(peserta.tanggal_pasang);
                                                        setTanggalKontrol("");
                                                        setKontrolOpen(true);
                                                    }}
                                                >
                                                    <CalendarClock className="mr-1 h-4 w-4" /> Kontrol
                                                </Button>
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        ) : (
                            <div className="rounded-md border border-dashed p-8 text-center text-sm text-muted-foreground">
                                Belum ada peserta KB.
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
                                                route("prog.kb.index"),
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
                                                route("prog.kb.index"),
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
                        {filter.status && (
                            <p className="mt-2 text-xs text-muted-foreground">Filter status: {filter.status}</p>
                        )}
                        {filter.metode && (
                            <p className="mt-2 text-xs text-muted-foreground">Filter metode: {filter.metode}</p>
                        )}
                    </CardContent>
                </Card>
            </div>

            {/* Modal Daftar Peserta */}
            <Dialog open={pesertaOpen} onOpenChange={setPesertaOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Daftar Peserta KB</DialogTitle>
                    </DialogHeader>
                    <form onSubmit={handlePesertaSubmit} className="space-y-4">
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
                            <Label>Metode *</Label>
                            <Select value={metode} onValueChange={setMetode}>
                                <SelectTrigger className="w-full">
                                    <SelectValue placeholder="Pilih metode" />
                                </SelectTrigger>
                                <SelectContent>
                                    {metodeOptions.map((option) => (
                                        <SelectItem key={option} value={option}>
                                            {option}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>
                        <div className="grid grid-cols-2 gap-4">
                            <div className="space-y-2">
                                <Label>Tanggal Pasang *</Label>
                                <Input
                                    type="date"
                                    value={tanggalPasang}
                                    onChange={(e) => setTanggalPasang(e.target.value)}
                                    required
                                />
                            </div>
                            <div className="space-y-2">
                                <Label>Kontrol Berikutnya</Label>
                                <Input
                                    type="date"
                                    value={kontrolBerikutnya}
                                    onChange={(e) => setKontrolBerikutnya(e.target.value)}
                                />
                            </div>
                        </div>
                        <DialogFooter>
                            <Button type="button" variant="outline" disabled={savingPeserta} onClick={() => setPesertaOpen(false)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={savingPeserta}>
                                {savingPeserta ? "Menyimpan..." : "Simpan"}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Modal Kontrol Ulang */}
            <Dialog open={kontrolOpen} onOpenChange={setKontrolOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Jadwalkan Kontrol Ulang</DialogTitle>
                    </DialogHeader>
                    <form onSubmit={handleKontrolSubmit} className="space-y-4">
                        <p className="text-sm text-muted-foreground">
                            Tanggal pasang: {kontrolTanggalPasang}. Tanggal kontrol harus setelah tanggal pasang.
                        </p>
                        <div className="space-y-2">
                            <Label>Tanggal Kontrol *</Label>
                            <Input
                                type="date"
                                value={tanggalKontrol}
                                onChange={(e) => setTanggalKontrol(e.target.value)}
                                required
                            />
                        </div>
                        <DialogFooter>
                            <Button type="button" variant="outline" disabled={savingKontrol} onClick={() => setKontrolOpen(false)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={savingKontrol}>
                                {savingKontrol ? "Menyimpan..." : "Simpan"}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </AppLayout>
    );
}
