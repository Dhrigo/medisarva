"use client";

import { useEffect, useMemo, useState } from "react";
import { Head, router, usePage } from "@inertiajs/react";
import { toast } from "sonner";
import { Plus, Search, UserMinus, Users } from "lucide-react";

import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from "@/components/ui/dialog";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from "@/components/ui/select";
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from "@/components/ui/table";
import AppLayout from "@/layouts/app-layout";
import { type BreadcrumbItem } from "@/types";

interface Spesialis {
    id: number;
    nama: string;
    kode: string;
}

interface Subspesialis {
    id: number;
    nama: string;
    kode: string;
    kode_rujukan: string;
    id_spesialis: number;
    spesialis?: Spesialis | null;
    dokters_count?: number;
}

interface DokterOption {
    id: number;
    nama: string;
}

interface PageProps {
    daftar?: { data: Subspesialis[] };
    subspesialis?: Subspesialis[];
    spesialis?: Spesialis[];
    dokters?: DokterOption[];
    flash?: { success?: string; error?: string };
}

const breadcrumbs: BreadcrumbItem[] = [
    { title: "Data Master", href: "" },
    { title: "Medis", href: "" },
    { title: "Subspesialis", href: "" },
];

const PASANG_URL = "/datamaster/medis/subspesialis-mapping/pasang";
const LEPAS_URL = "/datamaster/medis/subspesialis-mapping/lepas";

export default function Index() {
    const { daftar, subspesialis, dokters, flash } =
        usePage().props as unknown as PageProps;

    const [search, setSearch] = useState("");
    const [pasangOpen, setPasangOpen] = useState(false);
    const [lepasOpen, setLepasOpen] = useState(false);
    const [target, setTarget] = useState<Subspesialis | null>(null);
    const [dokterId, setDokterId] = useState("");
    const [utama, setUtama] = useState(false);
    const [memproses, setMemproses] = useState(false);

    const baris: Subspesialis[] = useMemo(
        () => daftar?.data ?? subspesialis ?? [],
        [daftar, subspesialis],
    );

    const tersaring = baris.filter(
        (a) =>
            a.nama.toLowerCase().includes(search.toLowerCase()) ||
            a.kode.toLowerCase().includes(search.toLowerCase()),
    );

    useEffect(() => {
        if (flash?.success) toast.success(flash.success);
        if (flash?.error) toast.error(flash.error);
    }, [flash]);

    const bukaPasang = (row: Subspesialis) => {
        setTarget(row);
        setDokterId("");
        setUtama(false);
        setPasangOpen(true);
    };

    const bukaLepas = (row: Subspesialis) => {
        setTarget(row);
        setDokterId("");
        setLepasOpen(true);
    };

    const kirimPasang = (e: React.FormEvent) => {
        e.preventDefault();
        if (!target || !dokterId) return;
        setMemproses(true);
        router.post(
            PASANG_URL,
            {
                dokter_id: Number(dokterId),
                subspesialis_id: target.id,
                utama,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setPasangOpen(false);
                    setTarget(null);
                },
                onFinish: () => setMemproses(false),
            },
        );
    };

    const kirimLepas = (e: React.FormEvent) => {
        e.preventDefault();
        if (!target || !dokterId) return;
        setMemproses(true);
        router.delete(LEPAS_URL, {
            data: {
                dokter_id: Number(dokterId),
                subspesialis_id: target.id,
            },
            preserveScroll: true,
            onSuccess: () => {
                setLepasOpen(false);
                setTarget(null);
            },
            onFinish: () => setMemproses(false),
        });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Subspesialis" />
            <Card>
                <CardHeader className="flex flex-row items-center justify-between gap-2">
                    <CardTitle className="flex items-center gap-2">
                        <Users className="h-5 w-5" />
                        Pemetaan Dokter - Subspesialis
                    </CardTitle>
                    <div className="relative w-64">
                        <Search className="absolute top-2.5 left-2.5 h-4 w-4 text-muted-foreground" />
                        <Input
                            className="pl-8"
                            placeholder="Cari nama / kode..."
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                        />
                    </div>
                </CardHeader>
                <CardContent>
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Nama</TableHead>
                                <TableHead>Kode</TableHead>
                                <TableHead>Kode Rujukan</TableHead>
                                <TableHead>Spesialis</TableHead>
                                <TableHead className="text-right">Dokter</TableHead>
                                <TableHead className="text-right">Aksi</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {tersaring.map((row) => (
                                <TableRow key={row.id}>
                                    <TableCell className="font-medium">{row.nama}</TableCell>
                                    <TableCell>{row.kode}</TableCell>
                                    <TableCell>{row.kode_rujukan}</TableCell>
                                    <TableCell>{row.spesialis?.nama ?? "-"}</TableCell>
                                    <TableCell className="text-right">
                                        {row.dokters_count ?? "-"}
                                    </TableCell>
                                    <TableCell className="text-right">
                                        <div className="flex justify-end gap-2">
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                onClick={() => bukaPasang(row)}
                                            >
                                                <Plus className="mr-1 h-4 w-4" />
                                                Pasang
                                            </Button>
                                            <Button
                                                size="sm"
                                                variant="ghost"
                                                onClick={() => bukaLepas(row)}
                                            >
                                                <UserMinus className="mr-1 h-4 w-4" />
                                                Lepas
                                            </Button>
                                        </div>
                                    </TableCell>
                                </TableRow>
                            ))}
                            {tersaring.length === 0 && (
                                <TableRow>
                                    <TableCell colSpan={6} className="text-center text-muted-foreground">
                                        Tidak ada data subspesialis.
                                    </TableCell>
                                </TableRow>
                            )}
                        </TableBody>
                    </Table>
                </CardContent>
            </Card>

            <Dialog open={pasangOpen} onOpenChange={setPasangOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>
                            Pasang dokter ke {target?.nama ?? ""}
                        </DialogTitle>
                    </DialogHeader>
                    <form onSubmit={kirimPasang} className="space-y-4">
                        <div className="space-y-2">
                            <Label>Dokter</Label>
                            <Select value={dokterId} onValueChange={setDokterId}>
                                <SelectTrigger>
                                    <SelectValue placeholder="Pilih dokter" />
                                </SelectTrigger>
                                <SelectContent>
                                    {(dokters ?? []).map((d) => (
                                        <SelectItem key={d.id} value={String(d.id)}>
                                            {d.nama}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>
                        <label className="flex items-center gap-2 text-sm">
                            <input
                                type="checkbox"
                                checked={utama}
                                onChange={(e) => setUtama(e.target.checked)}
                            />
                            Jadikan subspesialis utama dokter ini
                        </label>
                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setPasangOpen(false)}
                            >
                                Batal
                            </Button>
                            <Button type="submit" disabled={memproses || !dokterId}>
                                {memproses ? "Menyimpan..." : "Pasang"}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <Dialog open={lepasOpen} onOpenChange={setLepasOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>
                            Lepas dokter dari {target?.nama ?? ""}
                        </DialogTitle>
                    </DialogHeader>
                    <form onSubmit={kirimLepas} className="space-y-4">
                        <div className="space-y-2">
                            <Label>Dokter</Label>
                            <Select value={dokterId} onValueChange={setDokterId}>
                                <SelectTrigger>
                                    <SelectValue placeholder="Pilih dokter" />
                                </SelectTrigger>
                                <SelectContent>
                                    {(dokters ?? []).map((d) => (
                                        <SelectItem key={d.id} value={String(d.id)}>
                                            {d.nama}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>
                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setLepasOpen(false)}
                            >
                                Batal
                            </Button>
                            <Button
                                type="submit"
                                variant="destructive"
                                disabled={memproses || !dokterId}
                            >
                                {memproses ? "Melepas..." : "Lepas"}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </AppLayout>
    );
}
