import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import { Head, Link, router, usePage } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import { AlertTriangle, ArrowLeft, CheckCircle2, Pill, ShieldAlert, XCircle } from 'lucide-react';
import { useEffect, useState } from 'react';
import { toast } from 'sonner';

interface Temuan {
    jenis: string;
    kode: string;
    label: string;
    pesan: string;
    context: Record<string, unknown>;
    bypassable: boolean;
}

interface AuditBaris {
    jenis: string;
    kode_barang: string;
    nama_barang: string;
    alasan: string;
    petugas: string | null;
    pada: string | null;
}

interface Resep {
    id: number;
    tanggal: string;
    formularium: number;
    status: string;
    pasien: { nama: string; no_rm: string } | null;
    items: Array<{ id: number; kode_barang: string; qty: number }>;
}

interface PageProps {
    resep: Resep;
    temuan: Temuan[];
    auditBypass: AuditBaris[];
    permissions: { verify: boolean; bypass: boolean; batal: boolean };
    sudahMempotongStok: boolean;
    flash?: { success?: string; error?: string };
}

const STATUS: Record<string, { label: string; varian: 'default' | 'secondary' | 'destructive' | 'outline' }> = {
    draf: { label: 'Draf', varian: 'secondary' },
    diverifikasi: { label: 'Diverifikasi', varian: 'default' },
    dibatalkan: { label: 'Dibatalkan', varian: 'destructive' },
};

function Show() {
    const { resep, temuan, auditBypass, permissions, sudahMempotongStok, flash } = usePage().props as unknown as PageProps;

    useEffect(() => {
        if (flash?.success) toast.success(flash.success);
        if (flash?.error) toast.error(flash.error);
    }, [flash]);

    const [dialogBypass, setDialogBypass] = useState(false);
    const [dialogBatal, setDialogBatal] = useState(false);
    const [catatanBatal, setCatatanBatal] = useState('');
    const [dipilih, setDipilih] = useState<number[]>([]);
    const [alasan, setAlasan] = useState('');
    const [memproses, setMemproses] = useState(false);

    const memblokir = temuan.filter((t) => !t.bypassable && belumDilewati(t));
    const bolehDilewati = temuan.filter((t) => t.bypassable && belumDilewati(t));
    const sudahDilewati = new Set(auditBypass.map((b) => b.jenis));

    function belumDilewati(t: Temuan): boolean {
        return !sudahDilewati.has(t.jenis);
    }

    const status = STATUS[resep.status] ?? { label: resep.status, varian: 'outline' as const };

    const verifikasi = (temuanBypass: number[] = [], alasanBypass: string | null = null) => {
        setMemproses(true);
        router.post(
            `/apotek/resep/${resep.id}/verifikasi`,
            {
                temuan_bypass: temuanBypass,
                alasan_bypass: alasanBypass,
            },
            {
                onFinish: () => setMemproses(false),
            },
        );
    };

    const bukaDialogBypass = () => {
        setDipilih(bolehDilewati.map((_, index) => index));
        setAlasan('');
        setDialogBypass(true);
    };

    const kirimBypass = () => {
        router.post(
            `/apotek/resep/${resep.id}/verifikasi`,
            {
                temuan_bypass: bolehDilewati
                    .map((t, index) => (dipilih.includes(index) ? index : undefined))
                    .filter((n): n is number => n !== undefined),
                alasan_bypass: alasan,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setDialogBypass(false);
                    setAlasan('');
                },
                onFinish: () => setMemproses(false),
            },
        );
    };

    const batalkan = (catatan: string) => {
        router.post(
            `/apotek/resep/${resep.id}/batal`,
            { catatan },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setDialogBatal(false);
                    setCatatanBatal('');
                },
            },
        );
    };

    return (
        <>
            <Head title={`Resep ${resep.id}`} />

            <div className="space-y-4">
                <Button variant="ghost" asChild>
                    <Link href="/apotek/resep">
                        <ArrowLeft className="mr-2 h-4 w-4" />
                        Kembali
                    </Link>
                </Button>

                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h1 className="flex items-center gap-2 text-2xl font-semibold">
                            <Pill className="h-6 w-6" />
                            Resep #{resep.id}
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            {resep.pasien?.nama} ({resep.pasien?.no_rm}) · Formularium {resep.formularium}
                        </p>
                    </div>
                    <Badge variant={status.varian}>{status.label}</Badge>
                </div>

                <Card>
                    <CardContent className="pt-6">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Barang</TableHead>
                                    <TableHead>Jumlah</TableHead>
                                    <TableHead>Satuan</TableHead>
                                    <TableHead>Asal Resep</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {resep.items.map((item) => (
                                    <TableRow key={item.id}>
                                        <TableCell>{item.kode_barang}</TableCell>
                                        <TableCell className="font-mono">{item.qty}</TableCell>
                                        <TableCell>-</TableCell>
                                        <TableCell>-</TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>

                {memblokir.length > 0 && (
                    <Card className="border-red-300 bg-red-50">
                        <CardContent className="space-y-2 pt-6">
                            <div className="flex items-center gap-2 font-semibold text-red-800">
                                <ShieldAlert className="h-5 w-5" />
                                Tidak dapat diverifikasi ({memblokir.length} aturan)
                            </div>
                            <ul className="space-y-1 text-sm text-red-800">
                                {memblokir.map((temuan) => (
                                    <li key={temuan.kode}>
                                        <span className="font-medium">{temuan.label}</span> — {temuan.pesan}
                                    </li>
                                ))}
                            </ul>
                            <p className="text-sm text-red-700">Aturan ini tidak dapat dilewati. Perbaiki data resep atau stok terlebih dahulu.</p>
                        </CardContent>
                    </Card>
                )}

                {bolehDilewati.length > 0 && (
                    <Card className="border-amber-300 bg-amber-50">
                        <CardContent className="space-y-2 pt-6">
                            <div className="flex items-center gap-2 font-semibold text-amber-900">
                                <AlertTriangle className="h-5 w-5" />
                                Dapat dilewati dengan alasan ({bolehDilewati.length} aturan)
                            </div>
                            <ul className="space-y-1 text-sm text-amber-900">
                                {bolehDilewati.map((temuan) => (
                                    <li key={temuan.kode}>
                                        {temuan.label} — {temuan.pesan}
                                    </li>
                                ))}
                            </ul>
                        </CardContent>
                    </Card>
                )}

                {auditBypass.length > 0 && (
                    <Card>
                        <CardContent className="space-y-2 pt-6">
                            <p className="font-semibold">Riwayat bypass</p>
                            <ul className="space-y-2 text-sm">
                                {auditBypass.map((baris, index) => (
                                    <li key={index} className="rounded-md border p-2">
                                        <p className="font-medium">
                                            {baris.nama_barang || baris.kode_barang} — {baris.jenis}
                                        </p>
                                        <p className="text-muted-foreground">{baris.alasan}</p>
                                        <p className="text-xs text-muted-foreground">
                                            oleh {baris.petugas ?? 'tidak diketahui'} pada {baris.pada ?? '-'}
                                        </p>
                                    </li>
                                ))}
                            </ul>
                        </CardContent>
                    </Card>
                )}

                {resep.status !== 'dibatalkan' && permissions.batal && (
                    <Button variant="destructive" onClick={() => setDialogBatal(true)}>
                        <XCircle className="mr-2 h-4 w-4" />
                        Batalkan Resep
                    </Button>
                )}

                <Dialog open={dialogBatal} onOpenChange={setDialogBatal}>
                    <DialogContent className="sm:max-w-md">
                        <DialogHeader>
                            <DialogTitle>Batalkan resep ini?</DialogTitle>
                            <DialogDescription>
                                {sudahMempotongStok
                                    ? 'Obat sudah diserahkan, sehingga stok akan dikembalikan. Tindakan ini tercatat pada ledger.'
                                    : 'Resep belum menghabiskan stok, jadi tidak ada kembalikan.'}
                            </DialogDescription>
                        </DialogHeader>

                        <div>
                            <Label htmlFor="catatan-batal">Keterangan pembatalan</Label>
                            <Textarea
                                id="catatan-batal"
                                value={catatanBatal}
                                onChange={(e) => setCatatanBatal(e.target.value)}
                                rows={3}
                                placeholder="Alasan pembatalan, misalnya pasien pulang atau diagnosa berubah."
                                className="mt-1"
                            />
                            {catatanBatal.length > 0 && catatanBatal.trim().length < 5 && (
                                <p className="mt-1 text-sm text-destructive">Minimal 5 karakter.</p>
                            )}
                        </div>

                        <DialogFooter>
                            <Button variant="outline" onClick={() => setDialogBatal(false)}>
                                Kembali
                            </Button>
                            <Button variant="destructive" onClick={() => batalkan(catatanBatal)} disabled={catatanBatal.trim().length < 5}>
                                Batalkan
                            </Button>
                        </DialogFooter>
                    </DialogContent>
                </Dialog>

                {resep.status === 'draf' && (
                    <div className="flex flex-wrap gap-2">
                        <Button onClick={() => verifikasi()} disabled={memblokir.length > 0 || memproses}>
                            <CheckCircle2 className="mr-2 h-4 w-4" />
                            Verifikasi
                        </Button>

                        {permissions.bypass && bolehDilewati.length > 0 && (
                            <Button variant="outline" onClick={bukaDialogBypass} disabled={memblokir.length > 0 || memproses}>
                                <AlertTriangle className="mr-2 h-4 w-4" />
                                Verifikasi dengan Bypass
                            </Button>
                        )}
                    </div>
                )}
            </div>

            <Dialog open={dialogBypass} onOpenChange={setDialogBypass}>
                <DialogContent className="sm:max-w-lg">
                    <DialogHeader>
                        <DialogTitle>Lewati aturan keselamatan</DialogTitle>
                        <DialogDescription>Setiap aturan yang dilewati wajib disertai alasan dan tercatat atas nama Anda.</DialogDescription>
                    </DialogHeader>

                    <div className="space-y-3">
                        <div className="space-y-2">
                            {bolehDilewati.map((temuan, index) => (
                                <label key={temuan.kode} className="flex items-start gap-2 text-sm">
                                    <input
                                        type="checkbox"
                                        className="mt-1"
                                        checked={dipilih.includes(index)}
                                        onChange={(e) => setDipilih((s) => (e.target.checked ? [...s, index] : s.filter((n) => n !== index)))}
                                    />
                                    <span>
                                        <span className="font-medium">{temuan.label}</span>
                                        <span className="block text-muted-foreground">{temuan.pesan}</span>
                                    </span>
                                </label>
                            ))}
                        </div>

                        <div>
                            <Label htmlFor="alasan">Alasan bypass</Label>
                            <Textarea
                                id="alasan"
                                value={alasan}
                                onChange={(e) => setAlasan(e.target.value)}
                                rows={3}
                                placeholder="Jelaskan mengapa aturan ini perlu dilanggar."
                                className="mt-1"
                            />
                            {alasan.length > 0 && alasan.trim().length < 10 && (
                                <p className="mt-1 text-sm text-destructive">Alasan minimal 10 karakter agar dapat ditelaah.</p>
                            )}
                        </div>
                    </div>

                    <DialogFooter>
                        <Button variant="outline" onClick={() => setDialogBypass(false)}>
                            Batal
                        </Button>
                        <Button onClick={kirimBypass} disabled={dipilih.length === 0 || alasan.trim().length < 10 || memproses}>
                            Verifikasi dengan Bypass
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}


export default function BungkusShow(props: Record<string, unknown>): React.JSX.Element {
    const isi = Show();
    return (
            <AppLayout>
                <div className="flex h-full min-0 flex-1 flex-col gap-4 p-4">
                    {isi}
                </div>
            </AppLayout>
        );
}