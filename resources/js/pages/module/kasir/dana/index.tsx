import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import AppLayout from '@/layouts/app-layout';
import { Head, router, usePage } from '@inertiajs/react';
import { useState } from 'react';

interface Piutang {
    id: number;
    nomor: string;
    total: string;
    terbayar: string;
    status: string;
    pasien?: { nama: string; no_rm: string } | null;
}

interface Deposit {
    id: number;
    nomor: string;
    jenis: string;
    nominal: string;
    saldo: string;
    referensi: string | null;
    pasien?: { nama: string; no_rm: string } | null;
}

interface Va {
    id: number;
    nomor: string;
    nominal: string;
    status: string;
    akun: string;
    bank: string | null;
    tagihan?: { nomor: string } | null;
}

interface PageProps {
    piutangs: { data: Piutang[] };
    deposits: { data: Deposit[] };
    va: { data: Va[] };
    pasiens: { id: number; nama: string; no_rm: string }[];
    pendaftarans: { id: number; nomor_register: string; pasien?: { nama: string; no_rm: string } | null }[];
    tagihansTerkunci?: { id: number; nomor: string; total: number }[];
    flash?: { success?: string; error?: string };
}

function Index() {
    const { piutangs, deposits, va, pasiens, tagihansTerkunci, flash } = usePage().props as unknown as PageProps;

    const [piutang, setPiutang] = useState({ pasien_id: '', total: '', keterangan: '' });
    const [angsur, setAngsur] = useState<Record<number, string>>({});
    const [depositForm, setDepositForm] = useState({ pasien_id: '', nominal: '', referensi: '' });
    const [depositJenis, setDepositJenis] = useState<'setor' | 'tarik'>('setor');
    const [vaForm, setVaForm] = useState({ pembayaran_tagihan_id: '', akun: '', bank: '', berakhir_pada: '' });

    const uang = (n: string | number) => new Intl.NumberFormat('id-ID').format(Number(n));

    const kirimPiutang = () => router.post('/dana/piutang', piutang, { preserveScroll: true });
    const kirimAngsur = (id: number) => router.post(`/dana/piutang/${id}/angsur`, { nominal: angsur[id] }, { preserveScroll: true });
    const kirimDeposit = () => {
        const url = depositJenis === 'setor' ? '/dana/deposit/setor' : '/dana/deposit/tarik';

        router.post(url, depositForm, { preserveScroll: true });
    };
    const tandaiTerbayar = (id: number) => router.post(`/dana/va/${id}/terbayar`, {}, { preserveScroll: true });
    const terbitVa = () => {
        if (!vaForm.pembayaran_tagihan_id || !vaForm.akun.trim()) return;
        router.post(
            '/dana/va/terbit',
            {
                pembayaran_tagihan_id: Number(vaForm.pembayaran_tagihan_id),
                akun: vaForm.akun.trim(),
                bank: vaForm.bank.trim() || null,
                berakhir_pada: vaForm.berakhir_pada || null,
            },
            { preserveScroll: true },
        );
    };

    return (
        <div className="space-y-4 p-4">
            <Head title="Dana Kasir" />

            {flash?.success && <div className="rounded-md border border-green-200 bg-green-50 p-2 text-sm">{flash.success}</div>}
            {flash?.error && <div className="rounded-md border border-red-200 bg-red-50 p-2 text-sm">{flash.error}</div>}

            <div className="grid gap-4 lg:grid-cols-2">
                <Card>
                    <CardHeader>
                        <CardTitle>Piutangkan sisa</CardTitle>
                    </CardHeader>
                    <CardContent className="grid grid-cols-2 gap-3">
                        <Label className="col-span-2">
                            Pasien
                            <Select value={piutang.pasien_id} onValueChange={(v) => setPiutang({ ...piutang, pasien_id: v })}>
                                <SelectTrigger>
                                    <SelectValue placeholder="Pilih pasien" />
                                </SelectTrigger>
                                <SelectContent>
                                    {pasiens.map((p) => (
                                        <SelectItem key={p.id} value={String(p.id)}>
                                            {p.no_rm} — {p.nama}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </Label>
                        <Label>
                            Total
                            <Input type="number" min="1" value={piutang.total} onChange={(e) => setPiutang({ ...piutang, total: e.target.value })} />
                        </Label>
                        <Label>
                            Keterangan
                            <Input value={piutang.keterangan} onChange={(e) => setPiutang({ ...piutang, keterangan: e.target.value })} />
                        </Label>
                        <div className="col-span-2">
                            <Button onClick={kirimPiutang} disabled={piutang.pasien_id === '' || piutang.total === ''}>
                                Buat piutang
                            </Button>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Deposit pasien</CardTitle>
                    </CardHeader>
                    <CardContent className="grid grid-cols-2 gap-3">
                        <Label className="col-span-2">
                            Pasien
                            <Select value={depositForm.pasien_id} onValueChange={(v) => setDepositForm({ ...depositForm, pasien_id: v })}>
                                <SelectTrigger>
                                    <SelectValue placeholder="Pilih pasien" />
                                </SelectTrigger>
                                <SelectContent>
                                    {pasiens.map((p) => (
                                        <SelectItem key={p.id} value={String(p.id)}>
                                            {p.no_rm} — {p.nama}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </Label>
                        <Label>
                            Jenis
                            <Select value={depositJenis} onValueChange={(v) => setDepositJenis(v as 'setor' | 'tarik')}>
                                <SelectTrigger>
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="setor">Setor</SelectItem>
                                    <SelectItem value="tarik">Tarik</SelectItem>
                                </SelectContent>
                            </Select>
                        </Label>
                        <Label>
                            Nominal
                            <Input
                                type="number"
                                min="1"
                                value={depositForm.nominal}
                                onChange={(e) => setDepositForm({ ...depositForm, nominal: e.target.value })}
                            />
                        </Label>
                        <div className="col-span-2">
                            <Button onClick={kirimDeposit} disabled={depositForm.pasien_id === '' || depositForm.nominal === ''}>
                                Catat
                            </Button>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <Card>
                <CardHeader>
                    <CardTitle>Piutang</CardTitle>
                </CardHeader>
                <CardContent>
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Nomor</TableHead>
                                <TableHead>Pasien</TableHead>
                                <TableHead>Sisa</TableHead>
                                <TableHead>Status</TableHead>
                                <TableHead>Angsur</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {piutangs.data.map((p) => {
                                const sisa = Number(p.total) - Number(p.terbayar);

                                return (
                                    <TableRow key={p.id}>
                                        <TableCell className="font-mono">{p.nomor}</TableCell>
                                        <TableCell>{p.pasien?.nama}</TableCell>
                                        <TableCell>{uang(sisa)}</TableCell>
                                        <TableCell>
                                            <Badge variant={p.status === 'terbuka' ? 'default' : 'outline'}>{p.status}</Badge>
                                        </TableCell>
                                        <TableCell>
                                            {p.status === 'terbuka' && (
                                                <div className="flex gap-1">
                                                    <Input
                                                        type="number"
                                                        className="w-28"
                                                        placeholder="Nominal"
                                                        value={angsur[p.id] ?? ''}
                                                        onChange={(e) => setAngsur({ ...angsur, [p.id]: e.target.value })}
                                                    />
                                                    <Button variant="outline" onClick={() => kirimAngsur(p.id)}>
                                                        Cair
                                                    </Button>
                                                </div>
                                            )}
                                        </TableCell>
                                    </TableRow>
                                );
                            })}
                        </TableBody>
                    </Table>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Virtual account</CardTitle>
                </CardHeader>
                <CardContent>
                    <div className="mb-3 flex flex-wrap items-end gap-2">
                        <p className="text-sm text-muted-foreground">
                            VA diterbitkan dari tagihan yang sudah terkunci; minta tagihan dibuat di modul tagihan terlebih dulu.
                        </p>
                    </div>
                    <div className="mb-4 flex flex-wrap items-end gap-2 rounded-md border p-3">
                        <div className="flex flex-col gap-1">
                            <Label htmlFor="va-tagihan">Tagihan terkunci</Label>
                            <select
                                id="va-tagihan"
                                value={vaForm.pembayaran_tagihan_id}
                                onChange={(e) => setVaForm({ ...vaForm, pembayaran_tagihan_id: e.target.value })}
                                className="h-9 rounded-md border border-input bg-background px-2 text-sm"
                            >
                                <option value="">Pilih tagihan</option>
                                {(tagihansTerkunci ?? []).map((t) => (
                                    <option key={t.id} value={t.id}>
                                        {t.nomor} — Rp{uang(t.total)}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <div className="flex flex-col gap-1">
                            <Label htmlFor="va-akun">Akun VA</Label>
                            <Input
                                id="va-akun"
                                value={vaForm.akun}
                                onChange={(e) => setVaForm({ ...vaForm, akun: e.target.value })}
                                placeholder="cth. 8888"
                                className="w-36"
                            />
                        </div>
                        <div className="flex flex-col gap-1">
                            <Label htmlFor="va-bank">Bank</Label>
                            <Input
                                id="va-bank"
                                value={vaForm.bank}
                                onChange={(e) => setVaForm({ ...vaForm, bank: e.target.value })}
                                className="w-36"
                            />
                        </div>
                        <div className="flex flex-col gap-1">
                            <Label htmlFor="va-berakhir">Berlaku s.d.</Label>
                            <Input
                                id="va-berakhir"
                                type="date"
                                value={vaForm.berakhir_pada}
                                onChange={(e) => setVaForm({ ...vaForm, berakhir_pada: e.target.value })}
                            />
                        </div>
                        <Button onClick={terbitVa}>Terbitkan VA</Button>
                    </div>
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Nomor</TableHead>
                                <TableHead>Tagihan</TableHead>
                                <TableHead>Nominal</TableHead>
                                <TableHead>Status</TableHead>
                                <TableHead>Akumulasi</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {va.data.map((v) => (
                                <TableRow key={v.id}>
                                    <TableCell className="font-mono">{v.nomor}</TableCell>
                                    <TableCell>{v.tagihan?.nomor}</TableCell>
                                    <TableCell>{uang(v.nominal)}</TableCell>
                                    <TableCell>
                                        <Badge variant={v.status === 'terbit' ? 'default' : 'outline'}>{v.status}</Badge>
                                    </TableCell>
                                    <TableCell>
                                        {v.status === 'terbit' && (
                                            <Button variant="outline" onClick={() => tandaiTerbayar(v.id)}>
                                                Tandai terbayar
                                            </Button>
                                        )}
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                    {deposits.data.length > 0 && (
                        <div className="mt-4">
                            <p className="mb-2 text-sm font-semibold">Mutasi deposit terakhir</p>
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Nomor</TableHead>
                                        <TableHead>Pasien</TableHead>
                                        <TableHead>Jenis</TableHead>
                                        <TableHead>Nominal</TableHead>
                                        <TableHead>Saldo</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {deposits.data.map((d) => (
                                        <TableRow key={d.id}>
                                            <TableCell className="font-mono">{d.nomor}</TableCell>
                                            <TableCell>{d.pasien?.nama}</TableCell>
                                            <TableCell>
                                                <Badge variant={d.jenis === 'setor' ? 'default' : 'outline'}>{d.jenis}</Badge>
                                            </TableCell>
                                            <TableCell>{uang(d.nominal)}</TableCell>
                                            <TableCell>{uang(d.saldo)}</TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </div>
                    )}
                </CardContent>
            </Card>
        </div>
    );
}

export default function BungkusIndex(props: Record<string, unknown>): React.JSX.Element {
    const isi = Index();
    return (
        <AppLayout>
            <div className="min-0 flex h-full flex-1 flex-col gap-4 p-4">{isi}</div>
        </AppLayout>
    );
}
