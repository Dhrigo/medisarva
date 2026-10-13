import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { Checkbox } from '@/components/ui/checkbox';
import { Head, router, usePage } from '@inertiajs/react';
import { useState } from 'react';

/**
 * Halaman persiapan operasi — perbaikan analisis node-30.7:
 * durasi dihitung server, implan wajib nomor seri, status state-machine.
 */
interface Pendaftaran {
    id: number;
    nomor_register: string;
    pasien?: { nama: string; no_rm: string } | null;
}

interface Dokter {
    id: number;
    nama: string;
    kode: string | null;
}

interface PageProps {
    pendaftarans: Pendaftaran[];
    dokters: Dokter[];
    flash?: { success?: string; error?: string };
}

export default function Create() {
    const { pendaftarans, dokters, flash } = usePage().props as unknown as PageProps;

    const [form, setForm] = useState({
        pendaftaran_id: '',
        operator: '',
        asisten_operator: '',
        operator_anastesi: '',
        jenis_operasi: '',
        golongan_operasi: '',
        nama_operasi: '',
        tanggal_mulai: '',
        laporan_operasi: '',
        menggunakan_implan: false,
        jenis_implan: '',
        nama_implan: '',
        no_seri_implan: '',
    });

    const kirim = () => {
        router.post('/bedah/operasi', form);
    };

    return (
        <div className="space-y-4 p-4">
            <Head title="Jadwalkan Operasi" />

            {flash?.success && <div className="rounded-md border border-green-200 bg-green-50 p-2 text-sm">{flash.success}</div>}
            {flash?.error && <div className="rounded-md border border-red-200 bg-red-50 p-2 text-sm">{flash.error}</div>}

            <Card>
                <CardHeader>
                    <CardTitle>Buat operasi</CardTitle>
                </CardHeader>
                <CardContent className="grid grid-cols-2 gap-3 md:grid-cols-3">
                    <Label className="col-span-2 md:col-span-1">
                        Kunjungan final
                        <Select value={form.pendaftaran_id} onValueChange={(v) => setForm({ ...form, pendaftaran_id: v })}>
                            <SelectTrigger><SelectValue placeholder="Pilih kunjungan" /></SelectTrigger>
                            <SelectContent>
                                {pendaftarans.map((p) => (
                                    <SelectItem key={p.id} value={String(p.id)}>
                                        {p.nomor_register} — {p.pasien?.nama}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </Label>

                    <Label>
                        Operator (dokter)
                        <Select value={form.operator} onValueChange={(v) => setForm({ ...form, operator: v })}>
                            <SelectTrigger><SelectValue placeholder="Pilih dokter" /></SelectTrigger>
                            <SelectContent>
                                {dokters.map((d) => (
                                    <SelectItem key={d.id} value={String(d.id)}>{d.nama}</SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </Label>

                    <Label>
                        Asisten operasi
                        <Select value={form.asisten_operator} onValueChange={(v) => setForm({ ...form, asisten_operator: v })}>
                            <SelectTrigger><SelectValue placeholder="Pilih dokter" /></SelectTrigger>
                            <SelectContent>
                                {dokters.map((d) => (
                                    <SelectItem key={d.id} value={String(d.id)}>{d.nama}</SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </Label>

                    <Label>
                        Operator anastesi
                        <Select value={form.operator_anastesi} onValueChange={(v) => setForm({ ...form, operator_anastesi: v })}>
                            <SelectTrigger><SelectValue placeholder="Pilih dokter" /></SelectTrigger>
                            <SelectContent>
                                {dokters.map((d) => (
                                    <SelectItem key={d.id} value={String(d.id)}>{d.nama}</SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </Label>

                    <Label>
                        Jenis operasi
                        <Input placeholder="mis. Laparotomi eksplorasi" value={form.jenis_operasi} onChange={(e) => setForm({ ...form, jenis_operasi: e.target.value })} />
                    </Label>

                    <Label>
                        Golongan operasi
                        <Select value={form.golongan_operasi} onValueChange={(v) => setForm({ ...form, golongan_operasi: v })}>
                            <SelectTrigger><SelectValue placeholder="Pilih golongan" /></SelectTrigger>
                            <SelectContent>
                                <SelectItem value="elective">Elective</SelectItem>
                                <SelectItem value="emergency">Emergency</SelectItem>
                                <SelectItem value="cito">Cito</SelectItem>
                            </SelectContent>
                        </Select>
                    </Label>

                    <Label>
                        Nama operasi
                        <Input required placeholder="mis. Appendektomi" value={form.nama_operasi} onChange={(e) => setForm({ ...form, nama_operasi: e.target.value })} />
                    </Label>

                    <Label>
                        Tanggal & jam mulai
                        <Input type="datetime-local" value={form.tanggal_mulai} onChange={(e) => setForm({ ...form, tanggal_mulai: e.target.value })} />
                    </Label>

                    <Label className="col-span-2 md:col-span-3">
                        Laporan operasi (opsional)
                        <Textarea rows={4} value={form.laporan_operasi} onChange={(e) => setForm({ ...form, laporan_operasi: e.target.value })} />
                    </Label>

                    <div className="col-span-2 md:col-span-3 flex items-center gap-2">
                        <Checkbox id="imp" checked={form.menggunakan_implan} onCheckedChange={(v) => setForm({ ...form, menggunakan_implan: Boolean(v) })} />
                        <Label htmlFor="imp" className="cursor-pointer">Memakai implan (wajib nomor seri)</Label>
                    </div>

                    {form.menggunakan_implan && (
                        <>
                            <Label>
                                Jenis implan
                                <Input value={form.jenis_implan} onChange={(e) => setForm({ ...form, jenis_implan: e.target.value })} />
                            </Label>
                            <Label>
                                Nama implan
                                <Input value={form.nama_implan} onChange={(e) => setForm({ ...form, nama_implan: e.target.value })} />
                            </Label>
                            <Label>
                                Nomor seri implant
                                <Input value={form.no_seri_implan} onChange={(e) => setForm({ ...form, no_seri_implan: e.target.value })} />
                            </Label>
                        </>
                    )}

                    <div className="col-span-2 md:col-span-3">
                        <Button onClick={kirim} disabled={!form.pendaftaran_id || !form.nama_operasi || !form.tanggal_mulai}>
                            Diperencanaan
                        </Button>
                    </div>
                </CardContent>
            </Card>

            <Badge variant="outline" className="text-muted-foreground">
                Dimulakan pada LayananOperasi — durasi akan dihitung server.
            </Badge>
        </div>
    );
}
