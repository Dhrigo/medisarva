import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Head, Link, router, usePage } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import { AlertTriangle, ArrowLeft, CheckCircle2, FlaskConical } from 'lucide-react';
import { useEffect, useState } from 'react';
import { toast } from 'sonner';

interface LabParameter {
    id: number;
    kode: string;
    nama: string;
    satuan: string | null;
    numerik: boolean;
}

interface LabHasil {
    id: number;
    lab_parameter_id: number;
    nilai: string | null;
    nilai_numerik: string | null;
    satuan: string | null;
    bendera: string;
    catatan: string | null;
    status: string;
    tanggal_hasil: string | null;
    tanggal_verifikasi: string | null;
    parameter: LabParameter;
}

interface LabOrderItem {
    id: number;
    nama: string;
    bidang: string | null;
    sub_bidang: string | null;
    parameter_ids: number[];
    status: string;
    hasil: LabHasil[];
}

interface LabOrder {
    id: number;
    nomor: string;
    tanggal: string;
    cito: boolean;
    status: string;
    catatan: string | null;
    pasien: { nama: string; no_rm: string; tanggal_lahir: string; jenis_kelamin: string | null } | null;
    pendaftaran: { nomor_register: string; tanggal_kujungan: string } | null;
    items: LabOrderItem[];
    parameter_diminta: Record<string, LabParameter[]>;
}

interface PageProps {
    order: LabOrder;
    canInput: boolean;
    canFinal: boolean;
    flash?: { success?: string; error?: string };
}

const BENDEWA_LABEL: Record<string, string> = {
    rendah: 'Rendah',
    normal: 'Normal',
    tinggi: 'Tinggi',
    kritis_rendah: 'Kritis Rendah',
    kritis_tinggi: 'Kritis Tinggi',
};

const BENDEWA_WARNA: Record<string, string> = {
    rendah: 'text-amber-600',
    normal: 'text-emerald-600',
    tinggi: 'text-amber-600',
    kritis_rendah: 'text-red-600 font-semibold',
    kritis_tinggi: 'text-red-600 font-semibold',
};

const STATUS_LABEL: Record<string, string> = {
    belum_ada: 'Belum Ada',
    belum_final: 'Belum Final',
    sudah_final: 'Sudah Final',
    tidak_valid: 'Tidak Valid',
};

function Show() {
    const { order, canInput, canFinal, flash } = usePage().props as unknown as PageProps;

    /**
     * Nilai yang diketik dikunci per pasangan item dan parameter. Satu state
     * global akan menimpa isian saat petugas berpindah parameter.
     */
    const [nilai, setNilai] = useState<Record<string, string>>({});
    const [catatan, setCatatan] = useState<Record<string, string>>({});
    const [menyimpan, setMenyimpan] = useState<string | null>(null);

    useEffect(() => {
        if (flash?.success) toast.success(flash.success);
        if (flash?.error) toast.error(flash.error);
    }, [flash]);

    const simpanHasil = (itemId: number, parameterId: number) => {
        const kunci = `${itemId}:${parameterId}`;

        setMenyimpan(kunci);

        router.post(
            `/pelayanan-penunjang/laboratorium/${order.id}/item/${itemId}/hasil`,
            {
                lab_parameter_id: parameterId,
                nilai: nilai[kunci] ?? '',
                catatan: (catatan[kunci] ?? '') === '' ? null : catatan[kunci],
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setNilai((sebelumnya) => ({ ...sebelumnya, [kunci]: '' }));
                    setCatatan((sebelumnya) => ({ ...sebelumnya, [kunci]: '' }));
                },
                onFinish: () => setMenyimpan(null),
            },
        );
    };

    const finalkan = (hasilId: number) => {
        router.post(
            `/pelayanan-penunjang/laboratorium/${order.id}/hasil/${hasilId}/final`,
            {},
            {
                preserveScroll: true,
            },
        );
    };

    const adaHasilKritis = order.items.some((item) => item.hasil.some((hasil) => hasil.bendera.startsWith('kritis')));

    /**
     * Hasil yang sudah ada, diindeks per item lalu per parameter.
     */
    const hasilPerParameter: Record<number, Record<number, LabHasil>> = {};
    order.items.forEach((item) => {
        hasilPerParameter[item.id] = {};
        item.hasil.forEach((hasil) => {
            hasilPerParameter[item.id][hasil.lab_parameter_id] = hasil;
        });
    });

    return (
        <>
            <Head title={`Order ${order.nomor}`} />

            <div className="space-y-4">
                <Button variant="ghost" asChild>
                    <Link href="/pelayanan-penunjang/laboratorium">
                        <ArrowLeft className="mr-2 h-4 w-4" />
                        Kembali
                    </Link>
                </Button>

                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h1 className="flex items-center gap-2 text-2xl font-semibold">
                            <FlaskConical className="h-6 w-6" />
                            {order.nomor}
                            {order.cito && (
                                <Badge className="bg-red-100 text-red-700">
                                    <AlertTriangle className="mr-1 h-3 w-3" />
                                    CITO
                                </Badge>
                            )}
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            {order.pasien?.nama} · {order.pasien?.no_rm} · {order.pendaftaran?.tanggal_kujungan}
                        </p>
                    </div>
                    <Badge>{STATUS_LABEL[order.status] ?? order.status}</Badge>
                </div>

                {adaHasilKritis && (
                    <div className="flex items-start gap-3 rounded-lg border border-red-300 bg-red-50 p-4 text-red-800">
                        <AlertTriangle className="mt-0.5 h-5 w-5 shrink-0" />
                        <div className="text-sm">
                            <p className="font-semibold">Ditemukan hasil pada ambang kritis.</p>
                            <p className="mt-1">Hasil kritis wajib dikonfirmasi dokter sebelum ditampilkan kepada pasien.</p>
                        </div>
                    </div>
                )}

                {order.items.map((item) => {
                    const parameterDiminta = order.parameter_diminta?.[String(item.id)] ?? [];

                    return (
                        <Card key={item.id}>
                            <CardHeader>
                                <CardTitle className="text-base">{item.nama}</CardTitle>
                                {item.sub_bidang && (
                                    <p className="text-xs text-muted-foreground">{[item.bidang, item.sub_bidang].filter(Boolean).join(' / ')}</p>
                                )}
                            </CardHeader>
                            <CardContent>
                                <Table>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead>Parameter</TableHead>
                                            <TableHead>Nilai</TableHead>
                                            <TableHead>Satuan</TableHead>
                                            <TableHead>Interpretasi</TableHead>
                                            <TableHead>Status</TableHead>
                                            {canFinal && <TableHead className="text-right">Aksi</TableHead>}
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {item.hasil.length === 0 ? (
                                            <TableRow>
                                                <TableCell colSpan={canFinal ? 6 : 5} className="text-center text-muted-foreground">
                                                    Belum ada hasil.
                                                </TableCell>
                                            </TableRow>
                                        ) : (
                                            item.hasil.map((hasil) => (
                                                <TableRow key={hasil.id}>
                                                    <TableCell className="font-medium">{hasil.parameter.nama}</TableCell>
                                                    <TableCell className="font-mono">{hasil.nilai ?? '-'}</TableCell>
                                                    <TableCell className="text-sm text-muted-foreground">{hasil.satuan ?? '-'}</TableCell>
                                                    <TableCell className={BENDEWA_WARNA[hasil.bendera]}>
                                                        {BENDEWA_LABEL[hasil.bendera] ?? hasil.bendera}
                                                    </TableCell>
                                                    <TableCell>
                                                        <Badge variant="outline">{STATUS_LABEL[hasil.status] ?? hasil.status}</Badge>
                                                    </TableCell>
                                                    {canFinal && (
                                                        <TableCell className="text-right">
                                                            {hasil.status !== 'sudah_final' && (
                                                                <Button size="sm" variant="outline" onClick={() => finalkan(hasil.id)}>
                                                                    <CheckCircle2 className="mr-1 h-4 w-4" />
                                                                    Finalkan
                                                                </Button>
                                                            )}
                                                        </TableCell>
                                                    )}
                                                </TableRow>
                                            ))
                                        )}
                                    </TableBody>
                                </Table>

                                {canInput && item.status !== 'selesai' && (
                                    <div className="mt-4 space-y-3 border-t pt-4">
                                        <p className="text-sm font-semibold">Input hasil</p>

                                        {parameterDiminta.length === 0 ? (
                                            <p className="text-sm text-muted-foreground">
                                                Pemeriksaan ini tidak menentukan parameter apa pun, sehingga hasil tidak dapat diinput.
                                            </p>
                                        ) : (
                                            parameterDiminta.map((parameter) => {
                                                const kunci = `${item.id}:${parameter.id}`;
                                                const sudahAda = hasilPerParameter[item.id]?.[parameter.id];

                                                return (
                                                    <div key={parameter.id} className="flex flex-wrap items-end gap-3 rounded-md border p-3">
                                                        <div className="min-w-40 flex-1">
                                                            <Label htmlFor={kunci} className="text-sm">
                                                                {parameter.nama}
                                                                {parameter.satuan && (
                                                                    <span className="text-muted-foreground"> ({parameter.satuan})</span>
                                                                )}
                                                            </Label>
                                                            <Input
                                                                id={kunci}
                                                                value={nilai[kunci] ?? ''}
                                                                onChange={(e) => setNilai((s) => ({ ...s, [kunci]: e.target.value }))}
                                                                placeholder={sudahAda ? (sudahAda.nilai ?? '-') : 'Masukkan nilai'}
                                                                disabled={sudahAda?.status === 'sudah_final'}
                                                                className="mt-1"
                                                            />
                                                        </div>

                                                        <div className="min-w-40 flex-1">
                                                            <Label htmlFor={`${kunci}-catatan`} className="text-sm">
                                                                Catatan
                                                            </Label>
                                                            <Input
                                                                id={`${kunci}-catatan`}
                                                                value={catatan[kunci] ?? ''}
                                                                onChange={(e) => setCatatan((s) => ({ ...s, [kunci]: e.target.value }))}
                                                                disabled={sudahAda?.status === 'sudah_final'}
                                                                className="mt-1"
                                                            />
                                                        </div>

                                                        {sudahAda?.status === 'sudah_final' ? (
                                                            <Badge variant="outline" className="mb-2">
                                                                Sudah final
                                                            </Badge>
                                                        ) : (
                                                            <Button
                                                                onClick={() => simpanHasil(item.id, parameter.id)}
                                                                disabled={menyimpan === kunci || (nilai[kunci] ?? '') === ''}
                                                            >
                                                                {menyimpan === kunci ? 'Menyimpan...' : 'Simpan'}
                                                            </Button>
                                                        )}
                                                    </div>
                                                );
                                            })
                                        )}
                                    </div>
                                )}
                            </CardContent>
                        </Card>
                    );
                })}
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