import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, router, usePage } from '@inertiajs/react';
import { useState } from 'react';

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
    absensiHariIni?: { id: number; jam_masuk?: string | null; jam_keluar?: string | null; status?: string } | null;
    cutis?: { id: number; user_id: number; mulai: string; selesai: string; jenis: string; status: string; user?: { name?: string } | null }[];
    flash?: { success?: string; error?: string };
} & Record<string, unknown>;

export default function Page() {
    const props = usePage<PageProps>().props;
    const daftar = props.daftar ?? { data: [], links: [] };
    const periodes = props.periodes ?? [];
    const jabatans = props.jabatans ?? [];
    const pegawais = props.pegawais ?? [];
    const absensiHariIni = props.absensiHariIni ?? null;
    const cutis = props.cutis ?? [];
    const flash = props.flash;

    const [bukaForm, setBukaForm] = useState(false);
    const [periodeId, setPeriodeId] = useState<string>(String(periodes[periodes.length - 1]?.id ?? ''));
    const [userId, setUserId] = useState<string>('');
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
    const [cutiUser, setCutiUser] = useState<string>('');
    const [cutiMulai, setCutiMulai] = useState('');
    const [cutiSelesai, setCutiSelesai] = useState('');
    const [cutiJenis, setCutiJenis] = useState('tahunan');

    const simpan = () => {
        if (!periodeId || !userId) return;
        setSedang(true);
        router.post(
            '/sdm/payroll',
            {
                periode_id: Number(periodeId),
                user_id: Number(userId),
                jumlah: Number(jumlah) || 0,
                tunjangan: Number(tunjangan) || 0,
                potongan: Number(potongan) || 0,
                jabatan_id: jabatanId || null,
                status_ptkp: statusPtkp,
                iuran_pensiun: Number(iuranPensiun) || 0,
                npwp,
            },
            {
                onFinish: () => {
                    setSedang(false);
                    router.visit('/sdm/payroll', { preserveState: true });
                },
            },
        );
    };

    const absen = (jenis: 'masuk' | 'keluar') =>
        router.post(
            '/sdm/payroll/absensi',
            { jenis },
            {
                preserveState: true,
                onFinish: () => router.visit('/sdm/payroll', { preserveState: true }),
            },
        );

    const ajukanCuti = () => {
        if (!cutiUser || !cutiMulai || !cutiSelesai) return;
        router.post(
            '/sdm/payroll/cuti',
            {
                user_id: Number(cutiUser),
                mulai: cutiMulai,
                selesai: cutiSelesai,
                jenis: cutiJenis,
            },
            {
                preserveState: true,
                onFinish: () => router.visit('/sdm/payroll', { preserveState: true }),
            },
        );
    };

    const verifikasiCuti = (id: number, status: 'disetujui' | 'ditolak') =>
        router.post(
            `/sdm/payroll/cuti/${id}/verifikasi`,
            { status },
            {
                preserveState: true,
                onFinish: () => router.visit('/sdm/payroll', { preserveState: true }),
            },
        );

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Payroll & Absensi" />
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
                        <CardTitle>Absensi Hari Ini</CardTitle>
                        <CardDescription>
                            {absensiHariIni
                                ? `Masuk ${absensiHariIni.jam_masuk ?? '-'} — Keluar ${absensiHariIni.jam_keluar ?? '-'} (${absensiHariIni.status})`
                                : 'Belum absen hari ini.'}
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="flex gap-2">
                        <Button size="sm" variant="outline" onClick={() => absen('masuk')}>
                            Absen Masuk
                        </Button>
                        <Button size="sm" variant="outline" onClick={() => absen('keluar')}>
                            Absen Keluar
                        </Button>
                    </CardContent>
                </Card>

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
                                    <option key={p.id} value={p.id}>
                                        {p.name}
                                    </option>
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
                            onClick={() =>
                                router.post(
                                    '/sdm/payroll/rekonsiliasi',
                                    {
                                        user_id: Number(rekonsiliasiUser),
                                        tahun: Number(rekonsiliasiTahun),
                                    },
                                    { preserveState: true },
                                )
                            }
                        >
                            Hitung
                        </Button>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Payroll Gaji</CardTitle>
                        <CardDescription>Daftar penggajian per periode; akses dari posker `Manajemen/Sdm`.</CardDescription>
                    </CardHeader>
                    <CardContent>
                        <div className="mb-3">
                            <Button size="sm" variant="outline" onClick={() => setBukaForm(!bukaForm)}>
                                {bukaForm ? 'Tutup Form' : 'Tambah Penggajian'}
                            </Button>
                        </div>
                        {bukaForm && (
                            <div className="mb-4 flex flex-wrap items-end gap-2 rounded-md border p-3">
                                <div className="flex flex-col gap-1">
                                    <Label htmlFor="gaji-periode">Periode</Label>
                                    <select
                                        id="gaji-periode"
                                        value={periodeId}
                                        onChange={(e) => setPeriodeId(e.target.value)}
                                        className="h-9 rounded-md border border-input bg-background px-2 text-sm"
                                    >
                                        <option value="">Pilih periode</option>
                                        {periodes.map((p) => (
                                            <option key={p.id} value={p.id}>
                                                {p.periode}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <div className="flex flex-col gap-1">
                                    <Label htmlFor="gaji-user">Pegawai</Label>
                                    <select
                                        id="gaji-user"
                                        value={userId}
                                        onChange={(e) => setUserId(e.target.value)}
                                        className="h-9 rounded-md border border-input bg-background px-2 text-sm"
                                    >
                                        <option value="">Pilih pegawai</option>
                                        {pegawais.map((p) => (
                                            <option key={p.id} value={p.id}>
                                                {p.name}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <div className="flex flex-col gap-1">
                                    <Label htmlFor="gaji-jabatan">Jabatan</Label>
                                    <select
                                        id="gaji-jabatan"
                                        value={jabatanId}
                                        onChange={(e) => setJabatanId(e.target.value)}
                                        className="h-9 rounded-md border border-input bg-background px-2 text-sm"
                                    >
                                        <option value="">Tanpa jabatan</option>
                                        {jabatans.map((j) => (
                                            <option key={j.id} value={j.id}>
                                                {j.nama}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <div className="flex flex-col gap-1">
                                    <Label htmlFor="gaji-jumlah">Jumlah</Label>
                                    <Input id="gaji-jumlah" value={jumlah} onChange={(e) => setJumlah(e.target.value)} className="w-32" />
                                </div>
                                <div className="flex flex-col gap-1">
                                    <Label htmlFor="gaji-tunjangan">Tunjangan</Label>
                                    <Input id="gaji-tunjangan" value={tunjangan} onChange={(e) => setTunjangan(e.target.value)} className="w-32" />
                                </div>
                                <div className="flex flex-col gap-1">
                                    <Label htmlFor="gaji-potongan">Potongan</Label>
                                    <Input id="gaji-potongan" value={potongan} onChange={(e) => setPotongan(e.target.value)} className="w-32" />
                                </div>
                                <div className="flex flex-col gap-1">
                                    <Label htmlFor="gaji-ptkp">PTKP</Label>
                                    <select
                                        id="gaji-ptkp"
                                        value={statusPtkp}
                                        onChange={(e) => setStatusPtkp(e.target.value)}
                                        className="h-9 rounded-md border border-input bg-background px-2 text-sm"
                                    >
                                        {['TK/0', 'TK/1', 'TK/2', 'TK/3', 'K/0', 'K/1', 'K/2', 'K/3'].map((s) => (
                                            <option key={s} value={s}>
                                                {s}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <div className="flex flex-col gap-1">
                                    <Label htmlFor="gaji-iuran">Iuran pensiun</Label>
                                    <Input id="gaji-iuran" value={iuranPensiun} onChange={(e) => setIuranPensiun(e.target.value)} className="w-32" />
                                </div>
                                <label className="flex items-center gap-1 text-sm">
                                    <input type="checkbox" checked={npwp} onChange={(e) => setNpwp(e.target.checked)} />
                                    NPWP
                                </label>
                                <Button disabled={sedang || !periodeId || !userId} onClick={simpan}>
                                    {sedang ? 'Menyimpan...' : 'Simpan'}
                                </Button>
                            </div>
                        )}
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
                <Card>
                    <CardHeader>
                        <CardTitle>Cuti Pegawai</CardTitle>
                        <CardDescription>Pengajuan baru berstatus menunggu hingga diverifikasi.</CardDescription>
                    </CardHeader>
                    <CardContent>
                        <div className="mb-4 flex flex-wrap items-end gap-2">
                            <div className="flex flex-col gap-1">
                                <Label htmlFor="cuti-user">Pegawai</Label>
                                <select
                                    id="cuti-user"
                                    value={cutiUser}
                                    onChange={(e) => setCutiUser(e.target.value)}
                                    className="h-9 rounded-md border border-input bg-background px-2 text-sm"
                                >
                                    <option value="">Pilih pegawai</option>
                                    {pegawais.map((p) => (
                                        <option key={p.id} value={p.id}>
                                            {p.name}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div className="flex flex-col gap-1">
                                <Label htmlFor="cuti-mulai">Mulai</Label>
                                <Input id="cuti-mulai" type="date" value={cutiMulai} onChange={(e) => setCutiMulai(e.target.value)} />
                            </div>
                            <div className="flex flex-col gap-1">
                                <Label htmlFor="cuti-selesai">Selesai</Label>
                                <Input id="cuti-selesai" type="date" value={cutiSelesai} onChange={(e) => setCutiSelesai(e.target.value)} />
                            </div>
                            <div className="flex flex-col gap-1">
                                <Label htmlFor="cuti-jenis">Jenis</Label>
                                <Input id="cuti-jenis" value={cutiJenis} onChange={(e) => setCutiJenis(e.target.value)} className="w-36" />
                            </div>
                            <Button onClick={ajukanCuti}>Ajukan</Button>
                        </div>
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Pegawai</TableHead>
                                    <TableHead>Mulai</TableHead>
                                    <TableHead>Selesai</TableHead>
                                    <TableHead>Jenis</TableHead>
                                    <TableHead className="text-center">Status</TableHead>
                                    <TableHead className="text-right">Aksi</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {cutis.length ? (
                                    cutis.map((c) => (
                                        <TableRow key={c.id}>
                                            <TableCell>{c.user?.name ?? '-'}</TableCell>
                                            <TableCell>{c.mulai}</TableCell>
                                            <TableCell>{c.selesai}</TableCell>
                                            <TableCell>{c.jenis}</TableCell>
                                            <TableCell className="text-center">
                                                <Badge variant="outline">{c.status}</Badge>
                                            </TableCell>
                                            <TableCell className="flex justify-end gap-1">
                                                {c.status === 'menunggu' && (
                                                    <>
                                                        <Button size="sm" variant="outline" onClick={() => verifikasiCuti(c.id, 'disetujui')}>
                                                            Setujui
                                                        </Button>
                                                        <Button size="sm" variant="outline" onClick={() => verifikasiCuti(c.id, 'ditolak')}>
                                                            Tolak
                                                        </Button>
                                                    </>
                                                )}
                                            </TableCell>
                                        </TableRow>
                                    ))
                                ) : (
                                    <TableRow>
                                        <TableCell colSpan={6} className="text-center text-muted-foreground">
                                            Belum ada pengajuan cuti.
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
