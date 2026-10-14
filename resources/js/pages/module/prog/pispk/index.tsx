"use client";

import { useState, useEffect } from "react";
import { usePage, router, Head } from "@inertiajs/react";
import { Button } from "@/components/ui/button";
import { Badge } from "@/components/ui/badge";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Plus, ChevronLeft, ChevronRight, Calculator } from "lucide-react";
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
import { Checkbox } from "@/components/ui/checkbox";
import { toast } from "sonner";
import { type BreadcrumbItem } from "@/types";
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select";

interface PisPkIndikator {
    id: number;
    keluarga_id: number;
    kode: string;
    nilai: boolean;
    berlaku: boolean;
}

interface PisPkKeluarga {
    id: number;
    no_kk: string;
    alamat: string | null;
    jml_anggota: number;
    indikators: PisPkIndikator[];
    iks: number;
    kategori: string;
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
    daftar: PaginatedData<PisPkKeluarga>;
    kodeIndikator: string[];
    flash?: {
        success?: string;
        error?: string;
    };
}

const breadcrumbs: BreadcrumbItem[] = [
    { title: "Program", href: "" },
    { title: "PIS-PK", href: "" },
];

const kategoriBadge = (kategori: string) => {
    if (kategori === "sehat") return "default";
    if (kategori === "pra") return "outline";
    return "destructive";
};

const kategoriLabel = (kategori: string) => {
    if (kategori === "sehat") return "Sehat";
    if (kategori === "pra") return "Pra Sehat";
    return "Tidak Sehat";
};

export default function Index() {
    const { daftar, kodeIndikator, flash, errors } = usePage().props as unknown as PageProps & { errors?: any };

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

    // ===== Modal Keluarga =====
    const [keluargaOpen, setKeluargaOpen] = useState(false);
    const [savingKeluarga, setSavingKeluarga] = useState(false);
    const [noKk, setNoKk] = useState("");
    const [alamat, setAlamat] = useState("");
    const [jmlAnggota, setJmlAnggota] = useState("0");

    // ===== Modal Indikator =====
    const [indikatorOpen, setIndikatorOpen] = useState(false);
    const [savingIndikator, setSavingIndikator] = useState(false);
    const [indikatorKeluargaId, setIndikatorKeluargaId] = useState("");
    const [indikatorNoKk, setIndikatorNoKk] = useState("");
    const [kode, setKode] = useState("IKS01");
    const [nilai, setNilai] = useState(true);

    const [menghitungId, setMenghitungId] = useState<number | null>(null);

    const resetKeluargaForm = () => {
        setNoKk("");
        setAlamat("");
        setJmlAnggota("0");
    };

    const resetIndikatorForm = () => {
        setKode("IKS01");
        setNilai(true);
    };

    const handleKeluargaSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        setSavingKeluarga(true);
        router.post(
            route("prog.pispk.keluarga"),
            {
                no_kk: noKk,
                alamat: alamat || null,
                jml_anggota: jmlAnggota,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setKeluargaOpen(false);
                    resetKeluargaForm();
                },
                onFinish: () => setSavingKeluarga(false),
            },
        );
    };

    const handleIndikatorSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        if (!indikatorKeluargaId) return;
        setSavingIndikator(true);
        router.post(
            route("prog.pispk.indikator"),
            {
                keluarga_id: indikatorKeluargaId,
                kode,
                nilai,
                berlaku: true,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setIndikatorOpen(false);
                    resetIndikatorForm();
                },
                onFinish: () => setSavingIndikator(false),
            },
        );
    };

    const handleHitung = (keluarga: PisPkKeluarga) => {
        setMenghitungId(keluarga.id);
        router.post(
            route("prog.pispk.hitung"),
            { keluarga_id: keluarga.id },
            {
                preserveScroll: true,
                onFinish: () => setMenghitungId(null),
            },
        );
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="PIS-PK - Program Indonesia Sehat" />
            <div className="p-6">
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between">
                        <CardTitle>PIS-PK — Keluarga &amp; IKS</CardTitle>
                        <Button
                            onClick={() => {
                                resetKeluargaForm();
                                setKeluargaOpen(true);
                            }}
                        >
                            <Plus className="mr-2 h-4 w-4" /> Tambah Keluarga
                        </Button>
                    </CardHeader>
                    <CardContent>
                        {daftar.data.length > 0 ? (
                            <div className="space-y-4">
                                {daftar.data.map((keluarga) => (
                                    <div key={keluarga.id} className="rounded-lg border">
                                        <div className="flex flex-col gap-2 border-b p-4 sm:flex-row sm:items-start sm:justify-between">
                                            <div className="space-y-1">
                                                <div className="flex items-center gap-2">
                                                    <p className="font-semibold">KK {keluarga.no_kk}</p>
                                                    <Badge variant={kategoriBadge(keluarga.kategori)}>
                                                        IKS {keluarga.iks}% — {kategoriLabel(keluarga.kategori)}
                                                    </Badge>
                                                </div>
                                                {keluarga.alamat && (
                                                    <p className="text-sm text-muted-foreground">{keluarga.alamat}</p>
                                                )}
                                                <p className="text-sm text-muted-foreground">
                                                    {keluarga.jml_anggota} anggota · {keluarga.indikators.length} indikator tercatat
                                                </p>
                                            </div>
                                            <div className="flex flex-wrap items-center gap-2">
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() => {
                                                        setIndikatorKeluargaId(String(keluarga.id));
                                                        setIndikatorNoKk(keluarga.no_kk);
                                                        resetIndikatorForm();
                                                        setIndikatorOpen(true);
                                                    }}
                                                >
                                                    <Plus className="mr-1 h-4 w-4" /> Indikator
                                                </Button>
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    disabled={menghitungId === keluarga.id}
                                                    onClick={() => handleHitung(keluarga)}
                                                >
                                                    <Calculator className="mr-1 h-4 w-4" />
                                                    {menghitungId === keluarga.id ? "Menghitung..." : "Hitung IKS"}
                                                </Button>
                                            </div>
                                        </div>
                                        <div className="flex flex-wrap gap-2 p-4">
                                            {kodeIndikator.map((kodeTetap) => {
                                                const terisi = keluarga.indikators.find((i) => i.kode === kodeTetap);
                                                return (
                                                    <Badge
                                                        key={kodeTetap}
                                                        variant={terisi?.nilai ? "default" : "secondary"}
                                                        title={terisi ? (terisi.nilai ? "Sehat" : "Tidak sehat") : "Belum diisi"}
                                                    >
                                                        {kodeTetap}
                                                        {terisi ? (terisi.nilai ? " ✓" : " ✗") : " ···"}
                                                    </Badge>
                                                );
                                            })}
                                        </div>
                                    </div>
                                ))}
                            </div>
                        ) : (
                            <div className="rounded-md border border-dashed p-8 text-center text-sm text-muted-foreground">
                                Belum ada keluarga PIS-PK.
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
                                                route("prog.pispk.index"),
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
                                                route("prog.pispk.index"),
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

            {/* Modal Tambah Keluarga */}
            <Dialog open={keluargaOpen} onOpenChange={setKeluargaOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Tambah Keluarga</DialogTitle>
                    </DialogHeader>
                    <form onSubmit={handleKeluargaSubmit} className="space-y-4">
                        <div className="space-y-2">
                            <Label>No. KK *</Label>
                            <Input placeholder="Nomor kartu keluarga" value={noKk} onChange={(e) => setNoKk(e.target.value)} required />
                        </div>
                        <div className="space-y-2">
                            <Label>Alamat</Label>
                            <Textarea placeholder="Alamat keluarga" value={alamat} onChange={(e) => setAlamat(e.target.value)} rows={2} />
                        </div>
                        <div className="space-y-2">
                            <Label>Jumlah Anggota</Label>
                            <Input type="number" min={0} value={jmlAnggota} onChange={(e) => setJmlAnggota(e.target.value)} />
                        </div>
                        <DialogFooter>
                            <Button type="button" variant="outline" disabled={savingKeluarga} onClick={() => setKeluargaOpen(false)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={savingKeluarga}>
                                {savingKeluarga ? "Menyimpan..." : "Simpan"}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Modal Isi Indikator */}
            <Dialog open={indikatorOpen} onOpenChange={setIndikatorOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Indikator IKS — KK {indikatorNoKk}</DialogTitle>
                    </DialogHeader>
                    <form onSubmit={handleIndikatorSubmit} className="space-y-4">
                        <div className="space-y-2">
                            <Label>Kode Indikator *</Label>
                            <Select value={kode} onValueChange={setKode}>
                                <SelectTrigger className="w-full">
                                    <SelectValue placeholder="Pilih kode" />
                                </SelectTrigger>
                                <SelectContent>
                                    {kodeIndikator.map((kodeTetap) => (
                                        <SelectItem key={kodeTetap} value={kodeTetap}>
                                            {kodeTetap}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>
                        <div className="flex items-center gap-2">
                            <Checkbox id="nilai-sehat" checked={nilai} onCheckedChange={(v) => setNilai(v === true)} />
                            <Label htmlFor="nilai-sehat">Sehat (centang = sehat, kosong = tidak sehat)</Label>
                        </div>
                        <DialogFooter>
                            <Button type="button" variant="outline" disabled={savingIndikator} onClick={() => setIndikatorOpen(false)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={savingIndikator}>
                                {savingIndikator ? "Menyimpan..." : "Simpan"}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </AppLayout>
    );
}
