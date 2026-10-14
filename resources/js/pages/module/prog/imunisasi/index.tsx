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
import { Plus, ChevronLeft, ChevronRight, Syringe, CalendarPlus } from "lucide-react";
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

interface Jadwal {
    id: number;
    vaksin: string;
    dosis_ke: number;
    usia_bulan_min: number;
    combo_grup: string | null;
    keterangan: string | null;
}

interface Riwayat {
    id: number;
    pasien_id: number;
    jadwal_id: number | null;
    vaksin: string;
    dosis_ke: number;
    tanggal: string;
    usia_bulan: number | null;
    merk: string | null;
    no_batch: string | null;
    tempat: string | null;
    petugas: string | null;
    reaksi: string | null;
    jadwal: { vaksin: string; dosis_ke: number } | null;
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
    riwayat: PaginatedData<Riwayat>;
    jadwals: Jadwal[];
    flash?: {
        success?: string;
        error?: string;
    };
}

const breadcrumbs: BreadcrumbItem[] = [
    { title: "Prog", href: "" },
    { title: "Imunisasi", href: "" },
];

export default function Index() {
    const { riwayat, jadwals, flash, errors } = usePage().props as unknown as PageProps & { errors?: any };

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
    const [savingCatat, setSavingCatat] = useState(false);
    const [pasienId, setPasienId] = useState("");
    const [jadwalId, setJadwalId] = useState("");
    const [vaksin, setVaksin] = useState("");
    const [dosisKe, setDosisKe] = useState("1");
    const [tanggal, setTanggal] = useState("");
    const [usiaBulan, setUsiaBulan] = useState("");
    const [merk, setMerk] = useState("");
    const [noBatch, setNoBatch] = useState("");
    const [tempat, setTempat] = useState("");
    const [petugas, setPetugas] = useState("");
    const [reaksi, setReaksi] = useState("");

    const [jadwalOpen, setJadwalOpen] = useState(false);
    const [savingJadwal, setSavingJadwal] = useState(false);
    const [jVaksin, setJVaksin] = useState("");
    const [jDosisKe, setJDosisKe] = useState("1");
    const [jUsiaMin, setJUsiaMin] = useState("");
    const [jCombo, setJCombo] = useState("");
    const [jKeterangan, setJKeterangan] = useState("");

    const resetCatatForm = () => {
        setPasienId("");
        setJadwalId("");
        setVaksin("");
        setDosisKe("1");
        setTanggal("");
        setUsiaBulan("");
        setMerk("");
        setNoBatch("");
        setTempat("");
        setPetugas("");
        setReaksi("");
    };

    const resetJadwalForm = () => {
        setJVaksin("");
        setJDosisKe("1");
        setJUsiaMin("");
        setJCombo("");
        setJKeterangan("");
    };

    const handleJadwalSelect = (value: string) => {
        setJadwalId(value);
        const terpilih = jadwals.find((j) => String(j.id) === value);
        if (terpilih) {
            setVaksin(terpilih.vaksin);
            setDosisKe(String(terpilih.dosis_ke));
        }
    };

    const handleCatatSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        setSavingCatat(true);
        router.post(
            route("prog.imunisasi.store"),
            {
                pasien_id: pasienId ? Number(pasienId) : null,
                jadwal_id: jadwalId ? Number(jadwalId) : null,
                vaksin,
                dosis_ke: dosisKe ? Number(dosisKe) : 1,
                tanggal,
                usia_bulan: usiaBulan === "" ? null : Number(usiaBulan),
                merk: merk || null,
                no_batch: noBatch || null,
                tempat: tempat || null,
                petugas: petugas || null,
                reaksi: reaksi || null,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setCatatOpen(false);
                    resetCatatForm();
                },
                onFinish: () => setSavingCatat(false),
            },
        );
    };

    const handleJadwalSubmit = (e: React.FormEvent) => {
        e.preventDefault();
        setSavingJadwal(true);
        router.post(
            route("prog.imunisasi.jadwal"),
            {
                vaksin: jVaksin,
                dosis_ke: jDosisKe ? Number(jDosisKe) : 1,
                usia_bulan_min: jUsiaMin ? Number(jUsiaMin) : 0,
                combo_grup: jCombo || null,
                keterangan: jKeterangan || null,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setJadwalOpen(false);
                    resetJadwalForm();
                },
                onFinish: () => setSavingJadwal(false),
            },
        );
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Imunisasi" />
            <div className="space-y-6 p-6">
                <Card>
                    <CardHeader className="flex flex-row items-center justify-between">
                        <CardTitle className="flex items-center gap-2">
                            <Syringe className="h-5 w-5" /> Riwayat Imunisasi
                        </CardTitle>
                        <Button
                            onClick={() => {
                                resetCatatForm();
                                setCatatOpen(true);
                            }}
                        >
                            <Plus className="mr-2 h-4 w-4" /> Catat Pemberian
                        </Button>
                    </CardHeader>
                    <CardContent>
                        {riwayat.data.length > 0 ? (
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Pasien</TableHead>
                                        <TableHead>Vaksin</TableHead>
                                        <TableHead>Dosis</TableHead>
                                        <TableHead>Tanggal</TableHead>
                                        <TableHead>Merk / Batch</TableHead>
                                        <TableHead>Tempat</TableHead>
                                        <TableHead>Petugas</TableHead>
                                        <TableHead>Reaksi</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {riwayat.data.map((baris) => (
                                        <TableRow key={baris.id}>
                                            <TableCell>{baris.pasien_id}</TableCell>
                                            <TableCell>
                                                <Badge variant="outline">
                                                    {baris.vaksin} #{baris.dosis_ke}
                                                </Badge>
                                            </TableCell>
                                            <TableCell>{baris.dosis_ke}</TableCell>
                                            <TableCell>{baris.tanggal}</TableCell>
                                            <TableCell>
                                                {[baris.merk, baris.no_batch].filter(Boolean).join(" / ") || "-"}
                                            </TableCell>
                                            <TableCell>{baris.tempat ?? "-"}</TableCell>
                                            <TableCell>{baris.petugas ?? "-"}</TableCell>
                                            <TableCell className="max-w-48 truncate">{baris.reaksi ?? "-"}</TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        ) : (
                            <div className="rounded-md border border-dashed p-8 text-center text-sm text-muted-foreground">
                                Belum ada riwayat imunisasi.
                            </div>
                        )}

                        {riwayat.last_page > 1 && (
                            <div className="mt-4 flex items-center justify-between">
                                <div className="text-sm text-muted-foreground">
                                    Menampilkan {riwayat.from} sampai {riwayat.to} dari {riwayat.total} data
                                </div>
                                <div className="flex items-center gap-2">
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        onClick={() =>
                                            router.get(
                                                route("prog.imunisasi.index"),
                                                { page: riwayat.current_page - 1 },
                                                { preserveState: true, preserveScroll: true },
                                            )
                                        }
                                        disabled={riwayat.current_page === 1}
                                    >
                                        <ChevronLeft className="h-4 w-4" /> Sebelumnya
                                    </Button>
                                    <div className="text-sm">
                                        Halaman {riwayat.current_page} dari {riwayat.last_page}
                                    </div>
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        onClick={() =>
                                            router.get(
                                                route("prog.imunisasi.index"),
                                                { page: riwayat.current_page + 1 },
                                                { preserveState: true, preserveScroll: true },
                                            )
                                        }
                                        disabled={riwayat.current_page === riwayat.last_page}
                                    >
                                        Selanjutnya <ChevronRight className="h-4 w-4" />
                                    </Button>
                                </div>
                            </div>
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader className="flex flex-row items-center justify-between">
                        <CardTitle className="flex items-center gap-2">
                            <CalendarPlus className="h-5 w-5" /> Jadwal Master (IDAI 2024)
                        </CardTitle>
                        <Button
                            variant="outline"
                            onClick={() => {
                                resetJadwalForm();
                                setJadwalOpen(true);
                            }}
                        >
                            <Plus className="mr-2 h-4 w-4" /> Tambah Jadwal
                        </Button>
                    </CardHeader>
                    <CardContent>
                        {jadwals.length > 0 ? (
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Vaksin</TableHead>
                                        <TableHead>Dosis</TableHead>
                                        <TableHead>Usia Min (bln)</TableHead>
                                        <TableHead>Combo</TableHead>
                                        <TableHead>Keterangan</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {jadwals.map((jadwal) => (
                                        <TableRow key={jadwal.id}>
                                            <TableCell className="font-medium">{jadwal.vaksin}</TableCell>
                                            <TableCell>{jadwal.dosis_ke}</TableCell>
                                            <TableCell>{jadwal.usia_bulan_min}</TableCell>
                                            <TableCell>{jadwal.combo_grup ?? "-"}</TableCell>
                                            <TableCell>{jadwal.keterangan ?? "-"}</TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        ) : (
                            <div className="rounded-md border border-dashed p-8 text-center text-sm text-muted-foreground">
                                Belum ada jadwal imunisasi.
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>

            <Dialog open={catatOpen} onOpenChange={setCatatOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Catat Pemberian Imunisasi</DialogTitle>
                    </DialogHeader>
                    <form onSubmit={handleCatatSubmit} className="space-y-4">
                        <div className="grid grid-cols-2 gap-4">
                            <div className="space-y-2">
                                <Label>Pasien ID *</Label>
                                <Input
                                    type="number"
                                    min={1}
                                    value={pasienId}
                                    onChange={(e) => setPasienId(e.target.value)}
                                    required
                                />
                            </div>
                            <div className="space-y-2">
                                <Label>Tanggal *</Label>
                                <Input type="date" value={tanggal} onChange={(e) => setTanggal(e.target.value)} required />
                            </div>
                        </div>
                        <div className="space-y-2">
                            <Label>Jadwal</Label>
                            <Select value={jadwalId} onValueChange={handleJadwalSelect}>
                                <SelectTrigger className="w-full">
                                    <SelectValue placeholder="Pilih jadwal (opsional)" />
                                </SelectTrigger>
                                <SelectContent>
                                    {jadwals.map((jadwal) => (
                                        <SelectItem key={jadwal.id} value={String(jadwal.id)}>
                                            {jadwal.vaksin} #{jadwal.dosis_ke} — min {jadwal.usia_bulan_min} bln
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>
                        <div className="grid grid-cols-2 gap-4">
                            <div className="space-y-2">
                                <Label>Vaksin *</Label>
                                <Input value={vaksin} onChange={(e) => setVaksin(e.target.value)} required maxLength={40} />
                            </div>
                            <div className="space-y-2">
                                <Label>Dosis Ke *</Label>
                                <Input
                                    type="number"
                                    min={0}
                                    value={dosisKe}
                                    onChange={(e) => setDosisKe(e.target.value)}
                                    required
                                />
                            </div>
                        </div>
                        <div className="grid grid-cols-2 gap-4">
                            <div className="space-y-2">
                                <Label>Usia (bulan)</Label>
                                <Input
                                    type="number"
                                    min={0}
                                    value={usiaBulan}
                                    onChange={(e) => setUsiaBulan(e.target.value)}
                                />
                            </div>
                            <div className="space-y-2">
                                <Label>Merk</Label>
                                <Input value={merk} onChange={(e) => setMerk(e.target.value)} maxLength={100} />
                            </div>
                        </div>
                        <div className="grid grid-cols-2 gap-4">
                            <div className="space-y-2">
                                <Label>No. Batch</Label>
                                <Input value={noBatch} onChange={(e) => setNoBatch(e.target.value)} maxLength={50} />
                            </div>
                            <div className="space-y-2">
                                <Label>Tempat</Label>
                                <Input value={tempat} onChange={(e) => setTempat(e.target.value)} maxLength={100} />
                            </div>
                        </div>
                        <div className="space-y-2">
                            <Label>Petugas</Label>
                            <Input value={petugas} onChange={(e) => setPetugas(e.target.value)} maxLength={100} />
                        </div>
                        <div className="space-y-2">
                            <Label>Catatan Reaksi</Label>
                            <Textarea
                                value={reaksi}
                                onChange={(e) => setReaksi(e.target.value)}
                                rows={3}
                                className="w-full resize-none break-words"
                            />
                        </div>
                        <DialogFooter>
                            <Button type="button" variant="outline" disabled={savingCatat} onClick={() => setCatatOpen(false)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={savingCatat}>
                                {savingCatat ? "Menyimpan..." : "Simpan"}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <Dialog open={jadwalOpen} onOpenChange={setJadwalOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Tambah Jadwal Imunisasi</DialogTitle>
                    </DialogHeader>
                    <form onSubmit={handleJadwalSubmit} className="space-y-4">
                        <div className="grid grid-cols-2 gap-4">
                            <div className="space-y-2">
                                <Label>Vaksin *</Label>
                                <Input value={jVaksin} onChange={(e) => setJVaksin(e.target.value)} required maxLength={40} />
                            </div>
                            <div className="space-y-2">
                                <Label>Dosis Ke *</Label>
                                <Input
                                    type="number"
                                    min={0}
                                    value={jDosisKe}
                                    onChange={(e) => setJDosisKe(e.target.value)}
                                    required
                                />
                            </div>
                        </div>
                        <div className="grid grid-cols-2 gap-4">
                            <div className="space-y-2">
                                <Label>Usia Min (bulan) *</Label>
                                <Input
                                    type="number"
                                    min={0}
                                    value={jUsiaMin}
                                    onChange={(e) => setJUsiaMin(e.target.value)}
                                    required
                                />
                            </div>
                            <div className="space-y-2">
                                <Label>Combo Grup</Label>
                                <Input value={jCombo} onChange={(e) => setJCombo(e.target.value)} maxLength={40} />
                            </div>
                        </div>
                        <div className="space-y-2">
                            <Label>Keterangan</Label>
                            <Textarea
                                value={jKeterangan}
                                onChange={(e) => setJKeterangan(e.target.value)}
                                rows={2}
                                maxLength={255}
                                className="w-full resize-none"
                            />
                        </div>
                        <DialogFooter>
                            <Button type="button" variant="outline" disabled={savingJadwal} onClick={() => setJadwalOpen(false)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={savingJadwal}>
                                {savingJadwal ? "Menyimpan..." : "Simpan"}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </AppLayout>
    );
}
