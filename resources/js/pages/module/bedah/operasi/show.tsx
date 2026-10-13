import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Dialog, DialogContent, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { Head, router, usePage } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import { AlertTriangle, ArrowLeft, CheckCircle2, Scissors, Timer, XCircle } from 'lucide-react';
import { useState } from 'react';

interface Operasi {
    id: number;
    nama_operasi: string;
    jenis_operasi: string | null;
    golongan_operasi: string | null;
    tanggal_mulai: string;
    tanggal_selesai: string | null;
    durasi_menit: number | null;
    laporan_operasi: string | null;
    komplikasi: string | null;
    menggunakan_implan: boolean;
    jenis_implan: string | null;
    nama_implan: string | null;
    no_seri_implan: string | null;
    status: string;
    pasien: { nama: string; no_rm: string } | null;
}

interface PageProps {
    operasi: Operasi;
    permissions: { mulai: boolean; mulaiSelesai: boolean };
    flash?: { success?: string; error?: string };
}

const STATUS: Record<string, { label: string; varian: 'default' | 'secondary' | 'destructive' | 'outline' }> = {
    dijadwalkan: { label: 'Dijadwalkan', varian: 'secondary' },
    dalam_proses: { label: 'Dalam Proses', varian: 'default' },
    selesai: { label: 'Selesai', varian: 'outline' },
    batal: { label: 'Batal', varian: 'destructive' },
};

function Show() {
    const { operasi, flash } = usePage().props as unknown as PageProps;

    const [waktuSelesai, setWaktuSelesai] = useState(new Date().toISOString().slice(0, 16));
    const [laporan, setLaporan] = useState(operasi.laporan_operasi ?? '');
    const [komplikasi, setKomplikasi] = useState(operasi.komplikasi ?? '');
    const [dialogBatal, setDialogBatal] = useState(false);
    const [alasanBatal, setAlasanBatal] = useState('');

    const statusInfo = STATUS[operasi.status] ?? { label: operasi.status, varian: 'outline' as const };

    const mulai = () => router.post(`/bedah/operasi/${operasi.id}/mulai`, {}, { preserveScroll: true });

    const selesaikan = () =>
        router.post(
            `/bedah/operasi/${operasi.id}/selesaikan`,
            {
                waktu_selesai: waktuSelesai,
                laporan_operasi: laporan,
                komplikasi,
                menggunakan_implan: operasi.menggunakan_implan ? 1 : 0,
                jenis_implan: operasi.jenis_implan,
                nama_implan: operasi.nama_implan,
                no_seri_implan: operasi.no_seri_implan,
            },
            { preserveScroll: true },
        );

    const batalkan = () =>
        router.post(
            `/bedah/operasi/${operasi.id}/batalkan`,
            { alasan: alasanBatal },
            {
                preserveScroll: true,
                onSuccess: () => setDialogBatal(false),
            },
        );

    return (
        <>
            <Head title={`Operasi #${operasi.id}`} />

            <div className="space-y-4">
                <Button variant="ghost" asChild>
                    <a href="/bedah/operasi">
                        <ArrowLeft className="mr-2 h-4 w-4" />
                        Kembali
                    </a>
                </Button>

                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h1 className="flex items-center gap-2 text-2xl font-semibold">
                            <Scissors className="h-6 w-6" />
                            Operasi #{operasi.id}
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            {operasi.pasien?.nama} ({operasi.pasien?.no_rm}) · {operasi.nama_operasi}
                        </p>
                    </div>
                    <Badge variant={statusInfo.varian}>{statusInfo.label}</Badge>
                </div>

                {flash?.success && <p className="text-sm text-emerald-700">{flash.success}</p>}
                {flash?.error && <p className="text-sm text-destructive">{flash.error}</p>}

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">Ringkasan</CardTitle>
                    </CardHeader>
                    <CardContent className="grid gap-4 pt-6 text-sm sm:grid-cols-3">
                        <div>
                            <p className="text-muted-foreground">Mulai</p>
                            <p>{operasi.tanggal_mulai}</p>
                        </div>
                        <div>
                            <p className="text-muted-foreground">Selesai</p>
                            <p>{operasi.tanggal_selesai ?? '-'}</p>
                        </div>
                        <div>
                            <p className="text-muted-foreground">Durasi</p>
                            <p className="font-mono">
                                {operasi.durasi_menit !== null ? (
                                    <>
                                        <Timer className="mr-1 inline h-3 w-3" />
                                        {operasi.durasi_menit} menit
                                    </>
                                ) : (
                                    '-'
                                )}
                            </p>
                        </div>
                    </CardContent>
                </Card>

                {operasi.menggunakan_implan && (
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">Implan</CardTitle>
                        </CardHeader>
                        <CardContent className="pt-6 text-sm">
                            <p>
                                <span className="text-muted-foreground">Jenis:</span> {operasi.jenis_implan ?? '-'}
                            </p>
                            <p>
                                <span className="text-muted-foreground">Nama:</span> {operasi.nama_implan ?? '-'}
                            </p>
                            <p>
                                <span className="text-muted-foreground">Nomor seri:</span>{' '}
                                <span className="font-mono">{operasi.no_seri_implan ?? '-'}</span>
                            </p>
                        </CardContent>
                    </Card>
                )}

                {operasi.status === 'dalam_proses' && (
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">Selesaikan Operasi</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-3 pt-6">
                            <div>
                                <Label htmlFor="waktu-selesai">Waktu Selesai</Label>
                                <Input
                                    id="waktu-selesai"
                                    type="datetime-local"
                                    value={waktuSelesai}
                                    onChange={(e) => setWaktuSelesai(e.target.value)}
                                    className="mt-1"
                                />
                            </div>
                            <div>
                                <Label htmlFor="laporan">Laporan Operasi</Label>
                                <Textarea
                                    id="laporan"
                                    value={laporan}
                                    onChange={(e) => setLaporan(e.target.value)}
                                    rows={4}
                                    className="mt-1"
                                    placeholder="Teknik, temuan intraoperatif, dan penutup."
                                />
                            </div>
                            <div>
                                <Label htmlFor="komplikasi">Komplikasi</Label>
                                <Textarea
                                    id="komplikasi"
                                    value={komplikasi}
                                    onChange={(e) => setKomplikasi(e.target.value)}
                                    rows={2}
                                    className="mt-1"
                                />
                            </div>

                            <Button onClick={selesaikan} disabled={laporan.trim() === ''}>
                                <CheckCircle2 className="mr-2 h-4 w-4" />
                                Selesaikan
                            </Button>
                        </CardContent>
                    </Card>
                )}

                {operasi.status === 'selesai' && operasi.laporan_operasi && (
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">Laporan Operasi</CardTitle>
                        </CardHeader>
                        <CardContent className="pt-6 text-sm whitespace-pre-wrap">{operasi.laporan_operasi}</CardContent>
                    </Card>
                )}

                <div className="flex flex-wrap gap-2">
                    {operasi.status === 'dijadwalkan' && (
                        <Button onClick={mulai}>
                            <CheckCircle2 className="mr-2 h-4 w-4" /> Mulai Operasi
                        </Button>
                    )}

                    {(operasi.status === 'dijadwalkan' || operasi.status === 'dalam_proses') && (
                        <Button variant="destructive" onClick={() => setDialogBatal(true)}>
                            <XCircle className="mr-2 h-4 w-4" /> Batalkan
                        </Button>
                    )}
                </div>

                <Dialog open={dialogBatal} onOpenChange={setDialogBatal}>
                    <DialogContent className="sm:max-w-md">
                        <DialogHeader>
                            <DialogTitle>
                                <AlertTriangle className="h-4 w-4" /> Batalkan operasi?
                            </DialogTitle>
                        </DialogHeader>

                        <div>
                            <Label htmlFor="alasan-batal">Alasan pembatalan</Label>
                            <Textarea
                                id="alasan-batal"
                                value={alasanBatal}
                                onChange={(e) => setAlasanBatal(e.target.value)}
                                rows={3}
                                className="mt-1"
                                placeholder="Pasien batal datang, kondisi berubah, atau jadwal bertabrakan."
                            />
                            {alasanBatal.length > 0 && alasanBatal.trim().length < 5 && (
                                <p className="mt-1 text-sm text-destructive">Minimal 5 karakter.</p>
                            )}
                        </div>

                        <DialogFooter>
                            <Button variant="outline" onClick={() => setDialogBatal(false)}>
                                Kembali
                            </Button>
                            <Button variant="destructive" onClick={batalkan} disabled={alasanBatal.trim().length < 5}>
                                Batalkan Operasi
                            </Button>
                        </DialogFooter>
                    </DialogContent>
                </Dialog>
            </div>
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