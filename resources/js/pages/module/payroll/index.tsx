import { useEffect, useMemo, useState } from 'react';
import { Head, router, usePage } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Badge } from '@/components/ui/badge';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Payroll', href: '/sdm/payroll' },
    { title: 'Daftar Absensi', href: '/sdm/payroll' },
];

interface DaftarGaji {
    id: number;
    user?: { name?: string } | null;
    periode?: { periode?: string } | null;
    jabatan?: { nama?: string } | null;
    jumlah?: number;
    tunjangan?: number;
    potongan?: number;
    pph21?: number;
    jumlah_bersih?: number;
    status_ptkp?: string;
    [key: string]: unknown;
}

type PageProps = {
    daftar?: {
        data: DaftarGaji[];
        last_page?: number;
        total?: number;
        links?: { url: string | null; label: string; active: boolean }[];
    };
    periodes?: { id: number; periode: string }[];
    jabatans?: { id: number; nama: string }[];
    pegawais?: { id: number; name: string }[];
    flash?: { success?: string; error?: string };
} & Record<string, unknown>;

export default function Page() {
    const props = usePage<PageProps>().props;
    const daftar = props.daftar ?? { data: [], links: [] };
    const periodes = props.periodes ?? [];
    const jabatans = props.jabatans ?? [];
    const pegawais = props.pegawais ?? [];
    const flash = props.flash;

    const [bukaForm, setBukaForm] = useState(false);
    const [periodeId, setPeriodeId] = useState<string>(String(periodes[periodes.length - 1]?.id ?? ''));
    const [userNama, setUserNama] = useState('');
    const [jumlah, setJumlah] = useState('0');
    const [tunjangan, setTunjangan] = useState('0');
    const [potongan, setPotongan] = useState('0');
    const [jabatanId, setJabatanId] = useState<string>('');
    const [statusPtkp, setStatusPtkp] = useState<string>('TK/0');
    const [iuranPensiun, setIuranPensiun] = useState('0');
    const [npwp, setNpwp] = useState(true);
    const [sedang, setSedang] = useState(false);
    const [rekonsiliasiUser, setRekonsiliasiUser] = useState<string>('');
    const [rekonsiliasiTahun, setRekonsiliasiTahun] = useState<string>(String(new Date().getFullYear()));

    const simpan = () => {
        setSedang(true);
        router.post('/sdm/payroll', {
            periode_id: periodeId,
            user_nama: userNama,
            jumlah: Number(jumlah) || 0,
            tunjangan: Number(tunjangan) || 0,
            potongan: Number(potongan) || 0,
            jabatan_id: jabatanId || null,
            status_ptkp: statusPtkp,
            iuran_pensiun: Number(iuranPensiun) || 0,
            npwp,
        }, {
            onFinish: () => {
                setSedang(false);
                router.visit('/sdm/payroll', { preserveState: true });
            },
        });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Payroll & Absensi" />
            <div className="flex h-full min-0 flex-1 flex-col gap-4 p-4">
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
                        <CardTitle>Rekonsiliasi PPh 21 Tahunan</CardTitle>
                        <CardDescription>
                            PPh setahun (progresif) dikurangi total TER yang sudah dipotong — positif berarti kurang bayar Desember.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="flex flex-wrap items-end gap-2">
                        <div className="flex flex-col gap-1">
                            <Label htmlFor="rekonsiliasi-user">Pegawai</Label>
                            <select
                                id="rekonsiliasi-user"
                                value={rekonsiliasiUser}
                                onChange={(e) => setRekonsiliasiUser(e.target.value)}
                                className="h-9 rounded-md border border-input bg-background px-2 text-sm"
                            >
                                <option value="">Pilih pegawai</option>
                                {pegawais.map((p) => (
                                    <option key={p.id} value={p.id}>{p.name}</option>
                                ))}
                            </select>
                        </div>
                        <div className="flex flex-col gap-1">
                            <Label htmlFor="rekonsiliasi-tahun">Tahun</Label>
                            <Input
                                id="rekonsiliasi-tahun"
                                value={rekonsiliasiTahun}
                                onChange={(e) => setRekonsiliasiTahun(e.target.value)}
                                className="w-28"
                            />
                        </div>
                        <Button
                            disabled={!rekonsiliasiUser}
                            onClick={() => router.post('/sdm/payroll/rekonsiliasi', {
                                user_id: Number(rekonsiliasiUser),
                                tahun: Number(rekonsiliasiTahun),
                            }, { preserveState: true })}
                        >
                            Hitung
                        </Button>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Payroll Gaji</CardTitle>
                        <CardDescription>
                            Daftar penggajian per periode; akses dari posker `Manajemen/Sdm`.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Pegawai</TableHead>
                                    <TableHead>Periode</TableHead>
                                    <TableHead>Jabatan</TableHead>
                                    <TableHead className="text-right">Jumlah</TableHead>
                                    <TableHead className="text-right">Tunjangan</TableHead>
                                    <TableHead className="text-right">Potongan</TableHead>
                                    <TableHead className="text-right">PPh 21</TableHead>
                                    <TableHead className="text-right">Total</TableHead>
                                    <TableHead className="text-right">Bersih</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {daftar.data.length ? (
                                    daftar.data.map((d) => (
                                        <TableRow key={d.id}>
                                            <TableCell>{d.user?.name ?? '-'}</TableCell>
                                            <TableCell>{d.periode?.periode ?? '-'}</TableCell>
                                            <TableCell>{d.jabatan?.nama ?? '-'}</TableCell>
                                            <TableCell className="text-right">{Number(d.jumlah).toLocaleString('id-ID')}</TableCell>
                                            <TableCell className="text-right">{Number(d.tunjangan).toLocaleString('id-ID')}</TableCell>
                                            <TableCell className="text-right">{Number(d.potongan).toLocaleString('id-ID')}</TableCell>
                                            <TableCell className="text-right">{Number(d.pph21 ?? 0).toLocaleString('id-ID')}</TableCell>
                                            <TableCell className="text-right font-semibold">
                                                {(Number(d.jumlah) + Number(d.tunjangan) - Number(d.potongan)).toLocaleString('id-ID')}
                                            </TableCell>
                                            <TableCell className="text-right font-semibold">
                                                {Number(d.jumlah_bersih ?? 0).toLocaleString('id-ID')}
                                            </TableCell>
                                        </TableRow>
                                    ))
                                ) : (
                                    <TableRow>
                                        <TableCell colSpan={8} className="text-center text-muted-foreground">
                                            Belum ada penggajian pada periode terpilih.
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
            </div>
        </AppLayout>
    );
}
