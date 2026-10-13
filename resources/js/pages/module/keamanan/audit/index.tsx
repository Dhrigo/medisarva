import { useEffect, useMemo, useState } from 'react';
import { Head, router, usePage } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Checkbox } from '@/components/ui/checkbox';
import { Textarea } from '@/components/ui/textarea';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';

interface ItemAudit {
    id: number;
    pertanyaan: string;
    urutan: number;
    aktif: boolean;
}

interface PaketAudit {
    id: number;
    nama: string;
    kode: string;
    deskripsi?: string | null;
    items: ItemAudit[];
}

interface HasilAudit {
    id: number;
    bundle: string | null;
    kode: string | null;
    tanggal: string;
    lokasi: string | null;
    nomor_register: string | null;
    skor_persen: number;
    catatan: string | null;
}

interface DaftarHasil {
    data: HasilAudit[];
    last_page?: number;
    total?: number;
    links?: { url: string | null; label: string; active: boolean }[];
}

type PageProps = {
    daftar: PaketAudit[];
    hasils: DaftarHasil;
    filter: { bundle_id: number };
    flash?: { success?: string; error?: string };
} & Record<string, unknown>;

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Keselamatan', href: '/keamanan/audit-bundle' },
    { title: 'Audit Bundle', href: '/keamanan/audit-bundle' },
];

export default function EnvAudit() {
    const props = usePage<PageProps>().props;
    const { daftar, hasils, filter, flash } = props;

    const [paketi, setPaketi] = useState<number>(daftar[0]?.id ?? 0);
    const paket = useMemo((): PaketAudit | null => daftar.find((p) => p.id === paketi) ?? null, [daftar, paketi]);
    const [tanggal, setTanggal] = useState<string>(new Date().toISOString().slice(0, 10));
    const [lokasi, setLokasi] = useState<string>('');
    const [nomorRegister, setNomorRegister] = useState<string>('');
    const [catatan, setCatatan] = useState<string>('');
    const [jawaban, setJawaban] = useState<Record<number, { ya: boolean; tidakApikabel: boolean }>>({});
    const [sedang, setSedang] = useState<boolean>(false);

    useEffect(() => {
        setJawaban({});
    }, [paketi]);

    const itemTandai = (id: number, nilai: boolean, jenis: 'ya' | 'tidakApikabel') => {
        setJawaban((prev) => ({
            ...prev,
            [id]: { ...{ ya: false, tidakApikabel: false }, ...prev[id], [jenis]: nilai },
        }));
    };

    const kirim = () => {
        if (!paket) return;
        const payload = paket.items.map((i, idx) => ({
            item_id: i.id,
            ya: !!jawaban[i.id]?.ya,
            tidak_aplikabel: !!jawaban[i.id]?.tidakApikabel,
        }));
        // Satu pasangan baris kosong boleh: kosong semua makanya server menghitung 0.
        setSedang(true);
        router.post('/keamanan/audit-bundle', {
            audit_bundle_id: paket.id,
            tanggal,
            lokasi: lokasi || null,
            nomor_register: nomorRegister || null,
            catatan: catatan || null,
            jawaban: payload,
        }, {
            onFinish: () => {
                setSedang(false);
                router.visit('/keamanan/audit-bundle', { preserveState: true });
            },
        });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Audit Bundle Keselamatan" />
            <div className="flex h-full min-0 flex-1 flex-col gap-4 p-4">
                {flash?.success && (
                    <Card className="border-emerald-500/30 bg-emerald-500/10">
                        <CardContent className="p-3 text-sm text-emerald-600 dark:text-emerald-400">{flash.success}</CardContent>
                    </Card>
                )}

                <Card>
                    <CardHeader>
                        <CardTitle>Audit Bundle Keselamatan Pasien</CardTitle>
                        <CardDescription>
                            12 paket audit Kemenkes (IADP, IDO, ISK, PLABSI, VAP, Cuci Tangan Medis, dst.).
                            Skor dihitung server — pertanyaan yang tidak praktikabel tidak mengurangi skor.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="flex flex-col gap-4">
                        <div className="grid gap-3 sm:grid-cols-4">
                            <div>
                                <Label>Paket Audit</Label>
                                <Select value={String(paketi)} onValueChange={(v) => setPaketi(Number(v))}>
                                    <SelectTrigger className="mt-1">
                                        <SelectValue placeholder="Pilih paket" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {daftar.map((p) => (
                                            <SelectItem key={p.id} value={String(p.id)}>
                                                {p.kode} — {p.nama}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                            <div>
                                <Label>Tanggal</Label>
                                <Input type="date" value={tanggal} onChange={(e) => setTanggal(e.target.value)} className="mt-1" />
                            </div>
                            <div>
                                <Label>Lokasi (bangsal/poli)</Label>
                                <Input value={lokasi} onChange={(e) => setLokasi(e.target.value)} className="mt-1" placeholder="opsional" />
                            </div>
                            <div>
                                <Label>Nomor register</Label>
                                <Input value={nomorRegister} onChange={(e) => setNomorRegister(e.target.value)} className="mt-1" placeholder="opsional" />
                            </div>
                        </div>

                        {paket?.items.length ? (
                            <div className="rounded-md border p-3">
                                <div className="grid gap-2">
                                    {(paket?.items ?? []).map((it) => (
                                        <div key={it.id} className="flex items-start justify-between gap-3">
                                            <span className="text-sm">
                                                {it.urutan}. {it.pertanyaan}
                                            </span>
                                            <div className="flex items-center gap-4">
                                                <label className="flex items-center gap-1 text-xs">
                                                    <Checkbox
                                                        checked={!!jawaban[it.id]?.ya}
                                                        onCheckedChange={(c) => itemTandai(it.id, c === true, 'ya')}
                                                    /> Ya
                                                </label>
                                                <label className="flex items-center gap-1 text-xs">
                                                    <Checkbox
                                                        checked={!!jawaban[it.id]?.tidakApikabel}
                                                        onCheckedChange={(c) => itemTandai(it.id, c === true, 'tidakApikabel')}
                                                    /> T/A
                                                </label>
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            </div>
                        ) : (
                            <p className="text-sm text-muted-foreground">Pilih paket audit yang aktif.</p>
                        )}

                        <div>
                            <Label>Catatan</Label>
                            <Textarea rows={2} value={catatan} onChange={(e) => setCatatan(e.target.value)} className="mt-1" />
                        </div>

                        <Button onClick={kirim} disabled={sedang || !paket}>
                            {sedang ? 'Menyimpan…' : 'Simpan Audit'}
                        </Button>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Hasil Terakhir</CardTitle>
                        <CardDescription>
                            {filter.bundle_id ? 'Hasil tiap paket' : 'Semua paket'} · {hasils.total ?? 0} audit
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Tanggal</TableHead>
                                    <TableHead>Paket</TableHead>
                                    <TableHead>Lokasi</TableHead>
                                    <TableHead className="text-center">Skor</TableHead>
                                    <TableHead>Catatan</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {hasils.data.length ? (
                                    hasils.data.map((h) => (
                                        <TableRow key={h.id}>
                                            <TableCell>{h.tanggal}</TableCell>
                                            <TableCell>
                                                {h.bundle}
                                                {h.kode && <span className="ml-1 text-muted-foreground">({h.kode})</span>}
                                            </TableCell>
                                            <TableCell>{h.lokasi ?? '-'}</TableCell>
                                            <TableCell className="text-center">
                                                <Badge
                                                    variant="outline"
                                                    className={
                                                        h.skor_persen >= 80
                                                            ? 'border-emerald-500/30 bg-emerald-500/10 text-emerald-600 dark:text-emerald-400'
                                                            : h.skor_persen >= 50
                                                              ? 'border-amber-500/30 bg-amber-500/10 text-amber-600 dark:text-amber-400'
                                                              : 'border-red-500/30 bg-red-500/10 text-red-600 dark:text-red-400'
                                                    }
                                                >
                                                    {h.skor_persen}%
                                                </Badge>
                                            </TableCell>
                                            <TableCell className="max-w-xs truncate">{h.catatan ?? '-'}</TableCell>
                                        </TableRow>
                                    ))
                                ) : (
                                    <TableRow>
                                        <TableCell colSpan={5} className="text-center text-muted-foreground">
                                            Belum ada audit pada filter ini.
                                        </TableCell>
                                    </TableRow>
                                )}
                            </TableBody>
                        </Table>
                        {hasils.links && (
                            <div className="mt-3 flex flex-wrap gap-1">
                                {hasils.links.map((l, idx) => (
                                    <Button
                                        key={idx}
                                        size="sm"
                                        variant={l.active ? 'default' : 'outline'}
                                        disabled={!l.url}
                                        onClick={() => l.url && router.visit(l.url, { preserveState: true })}
                                        dangerouslySetInnerHTML={{ __html: l.label }}
                                    />
                                ))}
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}
