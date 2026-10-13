import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { AlertTriangle, ArrowLeft, Plus, Trash2 } from 'lucide-react';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import { useState } from 'react';

interface Pendaftaran {
    id: number;
    nomor_register: string;
    tanggal_kujungan: string;
    pasien?: { nama: string; no_rm: string } | null;
}

interface LabParameter {
    id: number;
    kode: string;
    nama: string;
    satuan: string | null;
    numerik: boolean;
}

interface PageProps {
    pendaftarans: Pendaftaran[];
    parameters: LabParameter[];
}

interface ItemBaru {
    nama: string;
    bidang: string;
    sub_bidang: string;
    parameter_ids: number[];
}

function Create() {
    const { pendaftarans, parameters } = usePage().props as unknown as PageProps;

    const { data, setData, post, processing, errors } = useForm({
        pendaftaran_id: '',
        cito: false,
        icd10: '',
        catatan: '',
        items: [] as ItemBaru[],
    });

    const [itemAktif, setItemAktif] = useState(0);

    const tambahItem = () => {
        setData('items', [...data.items, { nama: '', bidang: '', sub_bidang: '', parameter_ids: [] }]);
        setItemAktif(data.items.length);
    };

    const hapusItem = (index: number) => {
        setData('items', data.items.filter((_, i) => i !== index));
        setItemAktif(0);
    };

    const ubahItem = (index: number, kolom: keyof ItemBaru, nilai: string) => {
        const baru = data.items.map((item, i) => (i === index ? { ...item, [kolom]: nilai } : item));
        setData('items', baru);
    };

    const ubahParameter = (index: number, parameterId: number, centang: boolean) => {
        const item = data.items[index];
        const daftar = centang
            ? [...item.parameter_ids, parameterId]
            : item.parameter_ids.filter((id) => id !== parameterId);

        setData(
            'items',
            data.items.map((baris, i) => (i === index ? { ...baris, parameter_ids: daftar } : baris)),
        );
    };

    const kirim = (e: React.FormEvent) => {
        e.preventDefault();
        post('/pelayanan-penunjang/laboratorium');
    };

    return (
        <>
            <Head title="Order Laboratorium Baru" />

            <form onSubmit={kirim} className="space-y-4">
                <Button type="button" variant="ghost" asChild>
                    <Link href="/pelayanan-penunjang/laboratorium">
                        <ArrowLeft className="mr-2 h-4 w-4" />
                        Kembali
                    </Link>
                </Button>

                <div>
                    <h1 className="text-2xl font-semibold">Order Laboratorium Baru</h1>
                    <p className="text-sm text-muted-foreground">
                        Susun permintaan pemeriksaan untuk pasien terdaftar
                    </p>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">Data Order</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-4 pt-6">
                        <div className="grid gap-4 md:grid-cols-2">
                            <div>
                                <Label htmlFor="pendaftaran_id">Pendaftaran</Label>
                                <Select
                                    value={data.pendaftaran_id}
                                    onValueChange={(nilai) => setData('pendaftaran_id', nilai)}
                                >
                                    <SelectTrigger id="pendaftaran_id" className="mt-1">
                                        <SelectValue placeholder="Pilih pendaftaran" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {pendaftarans.map((p) => (
                                            <SelectItem key={p.id} value={String(p.id)}>
                                                {p.nomor_register} — {p.pasien?.nama} ({p.tanggal_kujungan})
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                {errors.pendaftaran_id && (
                                    <p className="mt-1 text-sm text-destructive">{errors.pendaftaran_id}</p>
                                )}
                            </div>

                            <div>
                                <Label htmlFor="icd10">Kode ICD-10</Label>
                                <Input
                                    id="icd10"
                                    value={data.icd10}
                                    onChange={(e) => setData('icd10', e.target.value)}
                                    placeholder="Contoh: E11.9"
                                    className="mt-1"
                                />
                            </div>
                        </div>

                        <label className="flex items-center gap-2">
                            <Checkbox
                                checked={data.cito}
                                onCheckedChange={(centang) => setData('cito', centang === true)}
                            />
                            <span className="flex items-center gap-1 text-sm">
                                <AlertTriangle className="h-4 w-4 text-red-600" />
                                CITO — pemeriksaan harus diproses segera
                            </span>
                        </label>

                        <div>
                            <Label htmlFor="catatan">Catatan</Label>
                            <Textarea
                                id="catatan"
                                value={data.catatan}
                                onChange={(e) => setData('catatan', e.target.value)}
                                rows={2}
                                className="mt-1"
                            />
                        </div>
                    </CardContent>
                </Card>

                {data.items.map((item, index) => (
                    <Card key={index}>
                        <CardHeader className="flex flex-row items-center justify-between">
                            <CardTitle className="text-base">Pemeriksaan {index + 1}</CardTitle>
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                onClick={() => hapusItem(index)}
                            >
                                <Trash2 className="h-4 w-4" />
                            </Button>
                        </CardHeader>
                        <CardContent className="space-y-4 pt-6">
                            <div className="grid gap-4 md:grid-cols-3">
                                <div>
                                    <Label>Nama pemeriksaan</Label>
                                    <Input
                                        value={item.nama}
                                        onChange={(e) => ubahItem(index, 'nama', e.target.value)}
                                        placeholder="Contoh: Darah Lengkap"
                                        className="mt-1"
                                    />
                                </div>
                                <div>
                                    <Label>Bidang</Label>
                                    <Input
                                        value={item.bidang}
                                        onChange={(e) => ubahItem(index, 'bidang', e.target.value)}
                                        placeholder="Hematologi"
                                        className="mt-1"
                                    />
                                </div>
                                <div>
                                    <Label>Sub bidang</Label>
                                    <Input
                                        value={item.sub_bidang}
                                        onChange={(e) => ubahItem(index, 'sub_bidang', e.target.value)}
                                        className="mt-1"
                                    />
                                </div>
                            </div>

                            <div>
                                <Label>Parameter yang diminta</Label>
                                <div className="mt-2 grid max-h-56 gap-2 overflow-y-auto rounded-md border p-3 md:grid-cols-2">
                                    {parameters.length === 0 && (
                                        <p className="text-sm text-muted-foreground">
                                            Belum ada master parameter. Master laboratorium perlu diisi terlebih dahulu.
                                        </p>
                                    )}
                                    {parameters.map((parameter) => (
                                        <label key={parameter.id} className="flex items-start gap-2 text-sm">
                                            <Checkbox
                                                checked={item.parameter_ids.includes(parameter.id)}
                                                onCheckedChange={(centang) =>
                                                    ubahParameter(index, parameter.id, centang === true)
                                                }
                                            />
                                            <span>
                                                {parameter.nama}
                                                {parameter.satuan && (
                                                    <span className="text-muted-foreground">
                                                        {' '}
                                                        ({parameter.satuan})
                                                    </span>
                                                )}
                                            </span>
                                        </label>
                                    ))}
                                </div>
                            </div>
                        </CardContent>
                    </Card>
                ))}

                <Button type="button" variant="outline" onClick={tambahItem}>
                    <Plus className="mr-2 h-4 w-4" />
                    Tambah Pemeriksaan
                </Button>

                {errors.items && <p className="text-sm text-destructive">{errors.items}</p>}

                <div className="flex justify-end">
                    <Button type="submit" disabled={processing}>
                        {processing ? 'Menyimpan...' : 'Simpan Order'}
                    </Button>
                </div>
            </form>
        </>
    );
}


export default function BungkusCreate(props: Record<string, unknown>): React.JSX.Element {
    const isi = Create();
    return (
            <AppLayout>
                <div className="flex h-full min-0 flex-1 flex-col gap-4 p-4">
                    {isi}
                </div>
            </AppLayout>
        );
}