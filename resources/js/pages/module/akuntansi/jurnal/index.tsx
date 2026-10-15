import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, router, usePage } from '@inertiajs/react';
import { useState } from 'react';

type PageProps = {
    daftar?: {
        data: {
            id: number;
            nomor: string;
            tanggal: string;
            keterangan: string | null;
            total_debit: number;
            total_kredit: number;
            diposting?: boolean;
        }[];
        links?: { url: string | null; label: string; active: boolean }[];
    };
    coas?: { id: number; kode: string; nama: string; jenis: string }[];
    flash?: { success?: string; error?: string };
} & Record<string, unknown>;

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Akuntansi', href: '/akuntansi/jurnal' },
    { title: 'Jurnal Umum', href: '/akuntansi/jurnal' },
];

interface Baris {
    coa_id: string;
    debit: string;
    kredit: string;
}

export default function Page() {
    const { daftar, coas, flash } = usePage<PageProps>().props;
    const baris = daftar?.data ?? [];

    const [bukaForm, setBukaForm] = useState(false);
    const [nomor, setNomor] = useState('');
    const [tanggal, setTanggal] = useState(new Date().toISOString().slice(0, 10));
    const [keterangan, setKeterangan] = useState('');
    const [details, setDetails] = useState<Baris[]>([
        { coa_id: '', debit: '', kredit: '' },
        { coa_id: '', debit: '', kredit: '' },
    ]);

    const ubahBaris = (i: number, kunci: keyof Baris, nilai: string) => setDetails((d) => d.map((b, j) => (j === i ? { ...b, [kunci]: nilai } : b)));

    const totalDebit = details.reduce((s, b) => s + (Number(b.debit) || 0), 0);
    const totalKredit = details.reduce((s, b) => s + (Number(b.kredit) || 0), 0);
    const seimbang = totalDebit > 0 && totalDebit === totalKredit;

    const simpan = () => {
        if (!nomor.trim() || !seimbang) return;
        router.post(
            '/akuntansi/jurnal',
            {
                nomor: nomor.trim(),
                tanggal,
                keterangan: keterangan.trim() || null,
                details: details.map((b) => ({
                    coa_id: Number(b.coa_id),
                    debit: Number(b.debit) || 0,
                    kredit: Number(b.kredit) || 0,
                })),
            },
            {
                onSuccess: () => {
                    setBukaForm(false);
                    setNomor('');
                    setKeterangan('');
                    setDetails([
                        { coa_id: '', debit: '', kredit: '' },
                        { coa_id: '', debit: '', kredit: '' },
                    ]);
                },
            },
        );
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Jurnal Umum" />
            <div className="min-0 flex h-full flex-1 flex-col gap-4 p-4">
                {flash?.success && (
                    <Card className="border-emerald-500/30 bg-emerald-500/10">
                        <CardContent className="p-3 text-sm text-emerald-600 dark:text-emerald-400">{flash.success}</CardContent>
                    </Card>
                )}
                {flash?.error && (
                    <Card className="border-red-500/30 bg-red-500/10">
                        <CardContent className="p-3 text-sm text-red-600 dark:text-red-400">{flash.error}</CardContent>
                    </Card>
                )}
                <Card>
                    <CardHeader>
                        <CardTitle>Jurnal Umum (COA)</CardTitle>
                        <CardDescription>
                            Akuntansi klinik sederhana: jurnal debit/kredit harus seimbang, lalu diposting. Banyak {coas?.length ?? 0} akun COA
                            terdaftar.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <div className="mb-3">
                            <Button size="sm" variant="outline" onClick={() => setBukaForm(!bukaForm)}>
                                {bukaForm ? 'Tutup Form' : 'Tambah Jurnal'}
                            </Button>
                        </div>
                        {bukaForm && (
                            <div className="mb-4 rounded-md border p-3">
                                <div className="mb-2 flex flex-wrap items-end gap-2">
                                    <div className="flex flex-col gap-1">
                                        <Label htmlFor="jurnal-nomor">Nomor</Label>
                                        <Input id="jurnal-nomor" value={nomor} onChange={(e) => setNomor(e.target.value)} className="w-40" />
                                    </div>
                                    <div className="flex flex-col gap-1">
                                        <Label htmlFor="jurnal-tanggal">Tanggal</Label>
                                        <Input id="jurnal-tanggal" type="date" value={tanggal} onChange={(e) => setTanggal(e.target.value)} />
                                    </div>
                                    <div className="flex flex-col gap-1">
                                        <Label htmlFor="jurnal-keterangan">Keterangan</Label>
                                        <Input
                                            id="jurnal-keterangan"
                                            value={keterangan}
                                            onChange={(e) => setKeterangan(e.target.value)}
                                            className="w-64"
                                        />
                                    </div>
                                </div>
                                <Table>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead>Akun COA</TableHead>
                                            <TableHead className="text-right">Debit</TableHead>
                                            <TableHead className="text-right">Kredit</TableHead>
                                            <TableHead />
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {details.map((b, i) => (
                                            <TableRow key={i}>
                                                <TableCell>
                                                    <select
                                                        value={b.coa_id}
                                                        onChange={(e) => ubahBaris(i, 'coa_id', e.target.value)}
                                                        className="h-9 rounded-md border border-input bg-background px-2 text-sm"
                                                    >
                                                        <option value="">Pilih akun</option>
                                                        {(coas ?? []).map((c) => (
                                                            <option key={c.id} value={c.id}>
                                                                {c.kode} — {c.nama}
                                                            </option>
                                                        ))}
                                                    </select>
                                                </TableCell>
                                                <TableCell className="text-right">
                                                    <Input
                                                        value={b.debit}
                                                        onChange={(e) => ubahBaris(i, 'debit', e.target.value)}
                                                        className="w-32 text-right"
                                                    />
                                                </TableCell>
                                                <TableCell className="text-right">
                                                    <Input
                                                        value={b.kredit}
                                                        onChange={(e) => ubahBaris(i, 'kredit', e.target.value)}
                                                        className="w-32 text-right"
                                                    />
                                                </TableCell>
                                                <TableCell>
                                                    <Button
                                                        size="sm"
                                                        variant="outline"
                                                        disabled={details.length <= 2}
                                                        onClick={() => setDetails((d) => d.filter((_, j) => j !== i))}
                                                    >
                                                        Hapus
                                                    </Button>
                                                </TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                </Table>
                                <div className="mt-2 flex items-center gap-2">
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        onClick={() => setDetails((d) => [...d, { coa_id: '', debit: '', kredit: '' }])}
                                    >
                                        Tambah Baris
                                    </Button>
                                    <span className="text-sm text-muted-foreground">
                                        Debit {totalDebit.toLocaleString('id-ID')} — Kredit {totalKredit.toLocaleString('id-ID')}
                                        {seimbang ? ' (seimbang)' : ' (belum seimbang)'}
                                    </span>
                                    <Button disabled={!seimbang || !nomor.trim()} onClick={simpan}>
                                        Simpan Jurnal
                                    </Button>
                                </div>
                            </div>
                        )}
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Nomor</TableHead>
                                    <TableHead>Tanggal</TableHead>
                                    <TableHead>Keterangan</TableHead>
                                    <TableHead className="text-right">Total debit</TableHead>
                                    <TableHead className="text-right">Total kredit</TableHead>
                                    <TableHead className="text-center">Status</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {baris.length ? (
                                    baris.map((j) => (
                                        <TableRow key={j.id}>
                                            <TableCell>{j.nomor}</TableCell>
                                            <TableCell>{j.tanggal}</TableCell>
                                            <TableCell>{j.keterangan ?? '-'}</TableCell>
                                            <TableCell className="text-right">{Number(j.total_debit).toLocaleString('id-ID')}</TableCell>
                                            <TableCell className="text-right">{Number(j.total_kredit).toLocaleString('id-ID')}</TableCell>
                                            <TableCell className="text-center">{j.diposting ? 'Diposting' : 'Draf'}</TableCell>
                                        </TableRow>
                                    ))
                                ) : (
                                    <TableRow>
                                        <TableCell colSpan={6} className="text-center text-muted-foreground">
                                            Belum ada jurnal.
                                        </TableCell>
                                    </TableRow>
                                )}
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}
