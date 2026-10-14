import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import { ArrowLeft, Check, ChevronsUpDown, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import { Command, CommandEmpty, CommandGroup, CommandInput, CommandItem, CommandList } from '@/components/ui/command';
import { Popover, PopoverContent, PopoverTrigger } from '@/components/ui/popover';
import { cn } from '@/lib/utils';

interface ItemBaru {
    nama_pemeriksaan: string;
    ruang_id: string;
}

interface PendaftaranPilih {
    id: number;
    nomor_register: string;
    pasien_id?: number | null;
    dokter_id?: number | null;
    pasien?: { id: number; nama: string; no_rm: string } | null;
    dokter?: { id: number; nama: string } | null;
}

interface DokterPilih {
    id: number;
    nama: string;
}

interface PageProps {
    pendaftarans?: PendaftaranPilih[];
    dokters?: DokterPilih[];
}

function Create() {
    const props = usePage().props as unknown as PageProps;
    const daftarPendaftaran = props.pendaftarans ?? [];
    const daftarDokter = props.dokters ?? [];

    const { data, setData, post, processing, errors } = useForm({
        pendaftaran_id: '',
        pasien_id: '',
        dokter_id: '',
        modality: 'RX',
        prioritas: 'rutin',
        tanggal: new Date().toISOString().slice(0, 16),
        hamil: '' as '' | '1' | '0',
        berat_badan_kg: '',
        catatan: '',
        items: [{ nama_pemeriksaan: '', ruang_id: '' }] as ItemBaru[],
    });

    const [bukaPicker, setBukaPicker] = useState(false);
    const terpilih = daftarPendaftaran.find((p) => String(p.id) === String(data.pendaftaran_id));

    const pilihPendaftaran = (id: string) => {
        const p = daftarPendaftaran.find((x) => String(x.id) === id);
        setData('pendaftaran_id', id);
        setData('pasien_id', p?.pasien?.id != null ? String(p.pasien.id) : p?.pasien_id != null ? String(p.pasien_id) : '');
        setData('dokter_id', p?.dokter?.id != null ? String(p.dokter.id) : p?.dokter_id != null ? String(p.dokter_id) : '');
        setBukaPicker(false);
    };

    const tambahItem = () => {
        setData('items', [...data.items, { nama_pemeriksaan: '', ruang_id: '' }]);
    };

    const ubahItem = (index: number, kolom: keyof ItemBaru, nilai: string) => {
        setData(
            'items',
            data.items.map((item, i) => (i === index ? { ...item, [kolom]: nilai } : item)),
        );
    };

    const hapusItem = (index: number) => {
        setData(
            'items',
            data.items.filter((_, i) => i !== index),
        );
    };

    const kirim = (e: React.FormEvent) => {
        e.preventDefault();
        post('/pelayanan-penunjang/radiologi');
    };

    return (
        <>
            <Head title="Order Radiologi Baru" />

            <form onSubmit={kirim} className="space-y-4">
                <Button type="button" variant="ghost" asChild>
                    <Link href="/pelayanan-penunjang/radiologi">
                        <ArrowLeft className="mr-2 h-4 w-4" />
                        Kembali
                    </Link>
                </Button>

                <div>
                    <h1 className="text-2xl font-semibold">Order Radiologi Baru</h1>
                    <p className="text-sm text-muted-foreground">
                        Order disimpan sebagai draf. Status kehamilan wajib dipilih sebelum verifikasi.
                    </p>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">Data Order</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-4 pt-6">
                        <div className="grid gap-4 sm:grid-cols-3">
                            <div>
                                <Label>Pendaftaran</Label>
                                <Popover open={bukaPicker} onOpenChange={setBukaPicker}>
                                    <PopoverTrigger asChild>
                                        <Button type="button" variant="outline" role="combobox" className="mt-1 w-full justify-between font-normal">
                                            {terpilih
                                                ? `${terpilih.nomor_register} — ${terpilih.pasien?.nama ?? ''}`
                                                : 'Pilih pendaftaran...'}
                                            <ChevronsUpDown className="ml-2 h-4 w-4 shrink-0 opacity-50" />
                                        </Button>
                                    </PopoverTrigger>
                                    <PopoverContent className="w-[320px] p-0" align="start">
                                        <Command>
                                            <CommandInput placeholder="Cari no. register / nama / RM..." />
                                            <CommandList>
                                                <CommandEmpty>Tidak ada pendaftaran ditemukan.</CommandEmpty>
                                                <CommandGroup>
                                                    {daftarPendaftaran.map((p) => (
                                                        <CommandItem
                                                            key={p.id}
                                                            value={`${p.nomor_register} ${p.pasien?.nama ?? ''} ${p.pasien?.no_rm ?? ''}`}
                                                            onSelect={() => pilihPendaftaran(String(p.id))}
                                                        >
                                                            <Check
                                                                className={cn(
                                                                    'mr-2 h-4 w-4',
                                                                    String(data.pendaftaran_id) === String(p.id) ? 'opacity-100' : 'opacity-0',
                                                                )}
                                                            />
                                                            {p.nomor_register} — {p.pasien?.nama ?? '-'}
                                                            {p.pasien?.no_rm ? ` (${p.pasien.no_rm})` : ''}
                                                        </CommandItem>
                                                    ))}
                                                </CommandGroup>
                                            </CommandList>
                                        </Command>
                                    </PopoverContent>
                                </Popover>
                                {errors.pendaftaran_id && (
                                    <p className="mt-1 text-sm text-destructive">{errors.pendaftaran_id}</p>
                                )}
                            </div>
                            <div>
                                <Label>Pasien <span className="font-normal text-muted-foreground">(otomatis)</span></Label>
                                <Input
                                    value={terpilih?.pasien ? `${terpilih.pasien.nama} (${terpilih.pasien.no_rm})` : ''}
                                    readOnly
                                    placeholder="Pilih pendaftaran dulu"
                                    className="mt-1 bg-muted"
                                />
                                {errors.pasien_id && (
                                    <p className="mt-1 text-sm text-destructive">{errors.pasien_id}</p>
                                )}
                            </div>
                            <div>
                                <Label>Dokter <span className="font-normal text-muted-foreground">(otomatis, bisa diubah)</span></Label>
                                <Select
                                    value={data.dokter_id !== '' ? String(data.dokter_id) : 'tanpa'}
                                    onValueChange={(v) => setData('dokter_id', v === 'tanpa' ? '' : v)}
                                >
                                    <SelectTrigger className="mt-1">
                                        <SelectValue placeholder="Pilih dokter" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="tanpa">Tanpa dokter</SelectItem>
                                        {daftarDokter.map((d) => (
                                            <SelectItem key={d.id} value={String(d.id)}>
                                                {d.nama}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>

                        <div className="grid gap-4 sm:grid-cols-3">
                            <div>
                                <Label>Prioritas</Label>
                                <Select value={data.prioritas} onValueChange={(v) => setData('prioritas', v)}>
                                    <SelectTrigger className="mt-1">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="rutin">Rutin (24 jam)</SelectItem>
                                        <SelectItem value="segera">Segera (4 jam)</SelectItem>
                                        <SelectItem value="darurat">Darurat (1 jam)</SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                            <div>
                                <Label htmlFor="modality">Modality</Label>
                                <Input
                                    id="modality"
                                    value={data.modality}
                                    onChange={(e) => setData('modality', e.target.value)}
                                    className="mt-1"
                                />
                            </div>
                            <div>
                                <Label htmlFor="berat_badan_kg">Berat Badan (kg)</Label>
                                <Input
                                    id="berat_badan_kg"
                                    type="number"
                                    value={data.berat_badan_kg}
                                    onChange={(e) => setData('berat_badan_kg', e.target.value)}
                                    className="mt-1"
                                />
                            </div>
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <Label htmlFor="tanggal">Tanggal</Label>
                                <Input
                                    id="tanggal"
                                    type="datetime-local"
                                    value={data.tanggal}
                                    onChange={(e) => setData('tanggal', e.target.value)}
                                    className="mt-1"
                                />
                            </div>

                            <div>
                                <Label>Status kehamilan pasien</Label>
                                <div className="mt-2 space-y-2">
                                    <label className="flex items-center gap-2 text-sm">
                                        <input
                                            type="radio"
                                            name="hamil"
                                            checked={data.hamil === '0'}
                                            onChange={() => setData('hamil', '0')}
                                        />
                                        Tidak hamil
                                    </label>
                                    <label className="flex items-center gap-2 text-sm">
                                        <input
                                            type="radio"
                                            name="hamil"
                                            checked={data.hamil === '1'}
                                            onChange={() => setData('hamil', '1')}
                                        />
                                        Hamil
                                    </label>
                                </div>
                                {errors.hamil && <p className="mt-1 text-sm text-destructive">{errors.hamil}</p>}
                                <p className="mt-1 text-xs text-muted-foreground">
                                    Wajib dipilih: menentukan pemaparan radiasi.
                                </p>
                            </div>
                        </div>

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
                            {data.items.length > 1 && (
                                <Button type="button" variant="ghost" size="sm" onClick={() => hapusItem(index)}>
                                    <Trash2 className="h-4 w-4" />
                                </Button>
                            )}
                        </CardHeader>
                        <CardContent className="grid gap-4 pt-6 sm:grid-cols-2">
                            <div>
                                <Label>Nama Pemeriksaan</Label>
                                <Input
                                    value={item.nama_pemeriksaan}
                                    onChange={(e) => ubahItem(index, 'nama_pemeriksaan', e.target.value)}
                                    className="mt-1"
                                />
                                {errors[`items.${index}.nama_pemeriksaan`] && (
                                    <p className="mt-1 text-sm text-destructive">
                                        {errors[`items.${index}.nama_pemeriksaan`]}
                                    </p>
                                )}
                            </div>
                            <div>
                                <Label>Ruang</Label>
                                <Input
                                    value={item.ruang_id}
                                    onChange={(e) => ubahItem(index, 'ruang_id', e.target.value)}
                                    className="mt-1"
                                />
                            </div>
                        </CardContent>
                    </Card>
                ))}

                <Button type="button" variant="outline" onClick={tambahItem}>
                    <Plus className="mr-2 h-4 w-4" />
                    Tambah Pemeriksaan
                </Button>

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