import { useEffect, useState } from 'react';
import { Head, router, usePage } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';

interface LogJejak {
    id: number;
    sistem: string;
    endpoint: string | null;
    metode: string;
    kode_http: number | null;
    durasi_ms: number | null;
    ip_asal: string | null;
    created_at: string | null;
    request?: Record<string, unknown> | null;
    response?: Record<string, unknown> | null;
}

interface Daftar {
    data: LogJejak[];
    current_page?: number;
    last_page?: number;
    total?: number;
    links?: { url: string | null; label: string; active: boolean }[];
    from?: number | null;
    to?: number | null;
}

interface Filter {
    sistem: string;
    status: string;
    cari: string;
}

interface KesehatanSistem {
    status: string;
    kode_http: number | null;
    latency_ms: number | null;
    pesan: string | null;
    diperiksa_pada: string | null;
}

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Integrasi', href: '/integrasi/jejak-bridging' },
    { title: 'Jejak Bridging', href: '/integrasi/jejak-bridging' },
];

const labelSistem: Record<string, string> = {
    satusehat: 'Satu Sehat',
    kemkes: 'Kemenkes SIRS',
    bpjs: 'BPJS',
    idrg: 'iDRG',
    lis: 'LIS',
};

const kodHttpBadge = (kode: number | null) => {
    if (kode === null) return <Badge variant="outline" className="border-amber-500/30 bg-amber-500/10 text-amber-600 dark:text-amber-400">tanpa balas</Badge>;
    const ok = kode >= 200 && kode < 300;
    return (
        <Badge
            variant="outline"
            className={ok
                ? 'border-emerald-500/30 bg-emerald-500/10 text-emerald-600 dark:text-emerald-400'
                : 'border-red-500/30 bg-red-500/10 text-red-600 dark:text-red-400'}
        >
            {kode}
        </Badge>
    );
};

const badgeKesehatan = (status: string) => {
    if (status === 'terhubung')
        return <Badge variant="outline" className="border-emerald-500/30 bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">Terhubung</Badge>;
    if (status === 'terputus')
        return <Badge variant="outline" className="border-red-500/30 bg-red-500/10 text-red-600 dark:text-red-400">Terputus</Badge>;
    return <Badge variant="outline" className="border-amber-500/30 bg-amber-500/10 text-amber-600 dark:text-amber-400">Belum dikonfigurasi</Badge>;
};

export default function Jejak() {
    const { daftar, filter, kesehatan } = usePage<{ daftar: Daftar; filter: Filter; kesehatan: Record<string, KesehatanSistem> }>().props;
    const [cari, setCari] = useState(filter.cari);
    const [sistem, setSistem] = useState(filter.sistem);
    const [status, setStatus] = useState(filter.status);
    const [buka, setBuka] = useState<LogJejak | null>(null);

    useEffect(() => setCari(filter.cari), [filter.cari]);

    const terapkan = (s: string, st: string, c: string) => {
        router.get('/integrasi/jejak-bridging', { sistem: s, status: st, cari: c }, { preserveState: true });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Jejak Bridging" />
            <div className="flex h-full min-0 flex-1 flex-col gap-4 p-4">
                <Card>
                    <CardHeader>
                        <CardTitle>Kesehatan Bridging (Watcher)</CardTitle>
                        <CardDescription>
                            Hasil pemeriksaan konektivitas terakhir per sistem (diperiksa per jam oleh scheduler).
                            {Object.keys(kesehatan ?? {}).length === 0 && ' Belum ada pemeriksaan — jalankan php artisan bridging:cek-kesehatan.'}
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="flex flex-wrap gap-2">
                        {Object.entries(kesehatan ?? {}).map(([nama, info]) => (
                            <div key={nama} className="flex items-center gap-2 rounded-md border px-3 py-1.5" title={`${info.pesan ?? ''}${info.latency_ms !== null ? ` (${info.latency_ms} ms)` : ''}${info.diperiksa_pada ? ` · ${info.diperiksa_pada}` : ''}`}>
                                <span className="text-sm font-medium">{labelSistem[nama] ?? nama}</span>
                                {badgeKesehatan(info.status)}
                                {info.kode_http !== null && <span className="text-xs text-muted-foreground">{info.kode_http}</span>}
                            </div>
                        ))}
                    </CardContent>
                </Card>
                <Card>
                    <CardHeader>
                        <CardTitle>Jejak Bridging (Audit Sendiri)</CardTitle>
                        <CardDescription>
                            Semua panggilan keluar ke BPJS, Satu Sehat, Kemenkes, iDRG, dan LIS tercatat di sini — bukti
                            request dan respons asli untuk sengketa klaim.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="flex flex-wrap items-end gap-3">
                        {[
                            {
                                value: sistem,
                                set: setSistem,
                                placeholder: 'Semua sistem',
                                opsi: [
                                    ['satusehat', 'Satu Sehat'],
                                    ['kemkes', 'Kemenkes SIRS'],
                                    ['bpjs', 'BPJS'],
                                    ['idrg', 'iDRG'],
                                    ['lis', 'LIS'],
                                ],
                            },
                            {
                                value: status,
                                set: setStatus,
                                placeholder: 'Semua status',
                                opsi: [
                                    ['sukses', 'Sukses (2xx)'],
                                    ['gelat', 'Gagal / tanpa balas'],
                                ],
                            },
                        ].map((x) => (
                            <Select key={x.placeholder} value={x.value === '' ? 'semua' : x.value} onValueChange={(v) => x.set(v === 'semua' ? '' : v)}>
                                <SelectTrigger className="w-[180px]">
                                    <SelectValue placeholder={x.placeholder} />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="semua">Semua</SelectItem>
                                    {x.opsi.map(([v, l]) => (
                                        <SelectItem key={v} value={v}>
                                            {l}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        ))}
                        <Input
                            className="w-[240px]"
                            value={cari}
                            placeholder="Cari endpoint …"
                            onChange={(e) => setCari(e.target.value)}
                            onKeyDown={(e) => e.key === 'Enter' && terapkan(sistem, status, cari)}
                        />
                        <Button onClick={() => terapkan(sistem, status, cari)}>Filter</Button>
                        <Button
                            variant="outline"
                            onClick={() => {
                                setCari('');
                                setSistem('');
                                setStatus('');
                                terapkan('', '', '');
                            }}
                        >
                            Reset
                        </Button>
                    </CardContent>
                </Card>

                <Card>
                    <CardContent>
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead className="w-4">Sistem</TableHead>
                                    <TableHead>Waktu</TableHead>
                                    <TableHead>Endpoint</TableHead>
                                    <TableHead className="text-center">Kode</TableHead>
                                    <TableHead className="text-center">Durasi</TableHead>
                                    <TableHead className="text-center">Aksi</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {daftar.data.length ? (
                                    daftar.data.map((k) => (
                                        <TableRow key={k.id}>
                                            <TableCell className="font-medium">{labelSistem[k.sistem] ?? k.sistem}</TableCell>
                                            <TableCell className="whitespace-nowrap">{k.created_at}</TableCell>
                                            <TableCell className="max-w-[320px] truncate">{k.endpoint}</TableCell>
                                            <TableCell className="text-center">{kodHttpBadge(k.kode_http)}</TableCell>
                                            <TableCell className="text-center">{k.durasi_ms ? `${k.durasi_ms} ms` : '-'}</TableCell>
                                            <TableCell className="text-center">
                                                <Button variant="outline" size="sm" onClick={() => setBuka(k)}>
                                                    Detail
                                                </Button>
                                            </TableCell>
                                        </TableRow>
                                    ))
                                ) : (
                                    <TableRow>
                                        <TableCell colSpan={6} className="text-center text-muted-foreground">
                                            Belum ada jejak pada filter ini.
                                        </TableCell>
                                    </TableRow>
                                )}
                            </TableBody>
                        </Table>
                        {daftar.links && (
                            <div className="mt-3 flex flex-wrap gap-1">
                                {daftar.links.map((l, i) => (
                                    <Button
                                        key={i}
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

                <Dialog open={!!buka} onOpenChange={(o) => !o && setBuka(null)}>
                    {buka && (
                        <DialogContent className="max-h-[85vh] max-w-3xl overflow-y-auto">
                            <DialogHeader>
                                <DialogTitle>
                                    {labelSistem[buka.sistem] ?? buka.sistem} — {buka.metode} {buka.endpoint}
                                </DialogTitle>
                            </DialogHeader>
                            {[
                                { judul: 'Request', isi: buka.request },
                                { judul: 'Response', isi: buka.response },
                            ].map(({ judul, isi }) => (
                                <div key={judul} className="space-y-1">
                                    <p className="text-sm font-semibold">{judul}</p>
                                    <pre className="max-h-[45vh] overflow-auto rounded bg-muted/50 p-3 text-xs dark:bg-muted/30">
                                        {JSON.stringify(isi, null, 2)}
                                    </pre>
                                </div>
                            ))}
                        </DialogContent>
                    )}
                </Dialog>
            </div>
        </AppLayout>
    );
}
