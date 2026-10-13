import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { Head, Link, router, usePage } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import { useEffect, useState } from 'react';
import { toast } from 'sonner';
import { AlertTriangle, ArrowLeft, CheckCircle2, ScanLine, XCircle } from 'lucide-react';

interface Item {
    id: number;
    nama_pemeriksaan: string;
    ruang_id: string | null;
}

interface Hasil {
    id: number;
    temuan: string | null;
    kesan: string | null;
    abnormal: boolean;
    study_instance_uid: string | null;
    dibaca_oleh: number | null;
    dibaca_pada: string | null;
}

interface Order {
    id: number;
    tanggal: string;
    modality: string | null;
    prioritas: string;
    status: string;
    target_baca: string | null;
    hamil: boolean | null;
    berat_badan_kg: number | null;
    catatan: string | null;
    pasien: { nama: string; no_rm: string; tanggal_lahir: string | null; jenis_kelamin: string | null } | null;
    dokter: { nama: string } | null;
    items: Item[];
    hasils: Hasil[];
}

interface PageProps {
    order: Order;
    permissions: { verifikasi: boolean; baca: boolean; batal: boolean };
    flash?: { success?: string; error?: string };
}

const STATUS: Record<string, { label: string; varian: 'default' | 'secondary' | 'destructive' | 'outline' }> = {
    draf: { label: 'Draf', varian: 'secondary' },
    diverifikasi: { label: 'Menunggu Dibaca', varian: 'default' },
    selesai_dibaca: { label: 'Selesai', varian: 'outline' },
    dibatalkan: { label: 'Dibatalkan', varian: 'destructive' },
};

const PRIORITAS: Record<string, { label: string; jam: number }> = {
    rutin: { label: 'Rutin', jam: 24 },
    segera: { label: 'Segera', jam: 4 },
    darurat: { label: 'Darurat', jam: 1 },
};

function Show() {
    const { order, permissions, flash } = usePage().props as unknown as PageProps;

    const [dialogBatal, setDialogBatal] = useState(false);
    const [catatanBatal, setCatatanBatal] = useState('');
    const [temuan, setTemuan] = useState('');
    const [kesan, setKesan] = useState('');
    const [abnormal, setAbnormal] = useState(false);
    const [studyUid, setStudyUid] = useState('');
    const [memproses, setMemproses] = useState(false);

    useEffect(() => {
        if (flash?.success) toast.success(flash.success);
        if (flash?.error) toast.error(flash.error);
    }, [flash]);

    const status = STATUS[order.status] ?? { label: order.status, varian: 'outline' as const };
    const prioritas = PRIORITAS[order.prioritas] ?? { label: order.prioritas, jam: 0 };
    const hasil = order.hasils[0] ?? null;

    const terlambat =
        order.status === 'diverifikasi' &&
        order.target_baca !== null &&
        new Date(order.target_baca).getTime() < Date.now();

    const verifikasi = () => {
        setMemproses(true);
        router.post(
            `/pelayanan-penunjang/radiologi/${order.id}/verifikasi`,
            {},
            { preserveScroll: true, onFinish: () => setMemproses(false) },
        );
    };

    const baca = () => {
        setMemproses(true);

        router.post(
            `/pelayanan-penunjang/radiologi/${order.id}/baca`,
            { temuan, kesan, abnormal, study_instance_uid: studyUid },
            { preserveScroll: true, onFinish: () => setMemproses(false) },
        );
    };

    const batalkan = () => {
        setMemproses(true);

        router.post(
            `/pelayanan-penunjang/radiologi/${order.id}/batal`,
            { catatan: catatanBatal },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setDialogBatal(false);
                    setCatatanBatal('');
                },
                onFinish: () => setMemproses(false),
            },
        );
    };

    return (
        <>
            <Head title={`Order Radiologi #${order.id}`} />

            <div className="space-y-4">
                <Button variant="ghost" asChild>
                    <Link href="/pelayanan-penunjang/radiologi">
                        <ArrowLeft className="mr-2 h-4 w-4" />
                        Kembali
                    </Link>
                </Button>

                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h1 className="flex items-center gap-2 text-2xl font-semibold">
                            <ScanLine className="h-6 w-6" />
                            Order #{order.id}
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            {order.pasien?.nama} ({order.pasien?.no_rm}) · {order.modality ?? 'Modality tidak diisi'}
                        </p>
                    </div>
                    <Badge variant={status.varian}>{status.label}</Badge>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">Ringkasan</CardTitle>
                    </CardHeader>
                    <CardContent className="grid gap-4 pt-6 text-sm sm:grid-cols-3">
                        <div>
                            <p className="text-muted-foreground">Prioritas</p>
                            <p className={order.prioritas === 'darurat' ? 'font-semibold text-red-700' : ''}>
                                {prioritas.label} (baca dalam {prioritas.jam} jam)
                            </p>
                        </div>
                        <div>
                            <p className="text-muted-foreground">Status kehamilan</p>
                            <p className={order.hamil === true ? 'font-semibold text-amber-700' : ''}>
                                {order.hamil === null ? 'Belum diketahui' : order.hamil ? 'Hamil' : 'Tidak hamil'}
                            </p>
                        </div>
                        <div>
                            <p className="text-muted-foreground">Target baca</p>
                            <p>{order.target_baca ?? 'Belum ditetapkan'}</p>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">Pemeriksaan</CardTitle>
                    </CardHeader>
                    <CardContent className="pt-6">
                        <ul className="space-y-1 text-sm">
                            {order.items.map((item) => (
                                <li key={item.id}>
                                    {item.nama_pemeriksaan}
                                    {item.ruang_id && (
                                        <span className="text-muted-foreground"> · {item.ruang_id}</span>
                                    )}
                                </li>
                            ))}
                        </ul>
                    </CardContent>
                </Card>

                {terlambat && (
                    <Card className="border-red-300 bg-red-50">
                        <CardContent className="flex items-center gap-2 pt-6 text-sm text-red-800">
                            <AlertTriangle className="h-5 w-5" />
                            Order melewati batas baca sesuai prioritasnya.
                        </CardContent>
                    </Card>
                )}

                {order.status === 'draf' && (
                    <Card className="border-amber-300 bg-amber-50">
                        <CardContent className="space-y-2 pt-6 text-sm text-amber-900">
                            <p className="font-semibold">Sebelum verifikasi</p>
                            <p>
                                Verifikasi akan menolak order bila status kehamilan belum diketahui, dan menetapkan
                                target baca sesuai prioritas.
                            </p>
                        </CardContent>
                    </Card>
                )}

                {hasil !== null && (
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">Hasil Bacaan</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-3 pt-6 text-sm">
                            <div>
                                <p className="font-semibold">Temuan</p>
                                <p className="whitespace-pre-wrap text-muted-foreground">{hasil.temuan}</p>
                            </div>
                            <div>
                                <p className="font-semibold">Kesan</p>
                                <p className="whitespace-pre-wrap text-muted-foreground">{hasil.kesan}</p>
                            </div>
                            <div className="flex flex-wrap gap-3">
                                {hasil.abnormal ? (
                                    <Badge variant="destructive">Dinilai abnormal oleh radiolog</Badge>
                                ) : (
                                    <Badge variant="outline">Tidak abnormal</Badge>
                                )}
                                {hasil.study_instance_uid && (
                                    <span className="font-mono text-xs text-muted-foreground">
                                        DICOM {hasil.study_instance_uid}
                                    </span>
                                )}
                            </div>
                        </CardContent>
                    </Card>
                )}

                {order.status === 'diverifikasi' && permissions.baca && (
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">Tulis Bacaan</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-3 pt-6">
                            <div>
                                <Label htmlFor="temuan">Temuan</Label>
                                <Textarea
                                    id="temuan"
                                    value={temuan}
                                    onChange={(e) => setTemuan(e.target.value)}
                                    rows={4}
                                    className="mt-1"
                                    placeholder="Gambaran temuan pada pencitraan."
                                />
                            </div>
                            <div>
                                <Label htmlFor="kesan">Kesan</Label>
                                <Textarea
                                    id="kesan"
                                    value={kesan}
                                    onChange={(e) => setKesan(e.target.value)}
                                    rows={3}
                                    className="mt-1"
                                    placeholder="Kesan, misalnya fraktur tertutup."
                                />
                            </div>
                            <div>
                                <Label htmlFor="study-uid">Study Instance UID DICOM</Label>
                                <Input
                                    id="study-uid"
                                    value={studyUid}
                                    onChange={(e) => setStudyUid(e.target.value)}
                                    className="mt-1"
                                />
                            </div>

                            <label className="flex items-center gap-2 text-sm">
                                <input
                                    type="checkbox"
                                    checked={abnormal}
                                    onChange={(e) => setAbnormal(e.target.checked)}
                                />
                                Hasil dinilai abnormal
                            </label>

                            <Button
                                onClick={baca}
                                disabled={memproses || temuan.trim() === '' || kesan.trim() === ''}
                            >
                                <CheckCircle2 className="mr-2 h-4 w-4" />
                                Simpan dan Tutup Order
                            </Button>
                        </CardContent>
                    </Card>
                )}

                <div className="flex flex-wrap gap-2">
                    {order.status === 'draf' && permissions.verifikasi && (
                        <Button onClick={verifikasi} disabled={memproses}>
                            <CheckCircle2 className="mr-2 h-4 w-4" />
                            Verifikasi Order
                        </Button>
                    )}

                    {order.status !== 'dibatalkan' && order.status !== 'selesai_dibaca' && permissions.batal && (
                        <Button variant="destructive" onClick={() => setDialogBatal(true)}>
                            <XCircle className="mr-2 h-4 w-4" />
                            Batalkan Order
                        </Button>
                    )}
                </div>
            </div>

            <Dialog open={dialogBatal} onOpenChange={setDialogBatal}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>Batalkan order ini?</DialogTitle>
                        <DialogDescription>
                            Order yang sudah selesai dibaca tidak dapat dibatalkan karena hasilnya sudah menjadi
                            bagian rekam medik.
                        </DialogDescription>
                    </DialogHeader>

                    <div>
                        <Label htmlFor="catatan-batal">Keterangan pembatalan</Label>
                        <Textarea
                            id="catatan-batal"
                            value={catatanBatal}
                            onChange={(e) => setCatatanBatal(e.target.value)}
                            rows={3}
                            className="mt-1"
                            placeholder="Alasan, misalnya pasien menolak pemaparan."
                        />
                        {catatanBatal.length > 0 && catatanBatal.trim().length < 5 && (
                            <p className="mt-1 text-sm text-destructive">Minimal 5 karakter.</p>
                        )}
                    </div>

                    <DialogFooter>
                        <Button variant="outline" onClick={() => setDialogBatal(false)}>
                            Kembali
                        </Button>
                        <Button
                            variant="destructive"
                            onClick={batalkan}
                            disabled={catatanBatal.trim().length < 5 || memproses}
                        >
                            Batalkan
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