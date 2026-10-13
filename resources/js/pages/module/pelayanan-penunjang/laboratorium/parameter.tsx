import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Head, Link, usePage } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import { ArrowLeft, FlaskConical } from 'lucide-react';

interface Rentang {
    id: number;
    jenis_kelamin: string | null;
    usia_min_bulan: number | null;
    usia_max_bulan: number | null;
    nilai_min: string | null;
    nilai_max: string | null;
    nilai_min_kritis: string | null;
    nilai_max_kritis: string | null;
    catatan: string | null;
    aktif: boolean;
}

interface Parameter {
    id: number;
    kode: string;
    nama: string;
    satuan: string | null;
    loinc: string | null;
    metode: string | null;
    numerik: boolean;
    aktif: boolean;
    rentangs: Rentang[];
}

interface PageProps {
    parameters: Parameter[];
}

function rentangUsia(min: number | null, maks: number | null): string {
    if (min === null && maks === null) return 'Semua usia';
    if (min === null) return `<= ${maks} bulan`;
    if (maks === null) return `>= ${min} bulan`;
    return `${min}–${maks} bulan`;
}

function genderLabel(jk: string | null): string {
    if (jk === 'L') return 'Laki-laki';
    if (jk === 'P') return 'Perempuan';
    return 'Semua';
}

function Parameter() {
    const { parameters } = usePage().props as unknown as PageProps;

    return (
        <>
            <Head title="Master Parameter Laboratorium" />

            <div className="space-y-4">
                <Link
                    href="/pelayanan-penunjang/laboratorium"
                    className="inline-flex items-center text-sm text-muted-foreground hover:text-foreground"
                >
                    <ArrowLeft className="mr-2 h-4 w-4" />
                    Kembali
                </Link>

                <div>
                    <h1 className="flex items-center gap-2 text-2xl font-semibold">
                        <FlaskConical className="h-6 w-6" />
                        Master Parameter Laboratorium
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Parameter dan rentang rujukan yang dipakai untuk menentukan status abnormal hasil
                    </p>
                </div>

                {parameters.length === 0 && (
                    <Card>
                        <CardContent className="pt-6 text-sm text-muted-foreground">
                            Belum ada parameter. Master parameter beserta rentang rujukan perlu diisi dari
                            pedoman laboratorium sebelum modul dapat dipakai.
                        </CardContent>
                    </Card>
                )}

                {parameters.map((parameter) => (
                    <Card key={parameter.id}>
                        <CardHeader>
                            <CardTitle className="text-base">
                                {parameter.nama}
                                {parameter.satuan && (
                                    <span className="ml-2 text-sm font-normal text-muted-foreground">
                                        ({parameter.satuan})
                                    </span>
                                )}
                            </CardTitle>
                            <div className="flex flex-wrap gap-2 text-xs text-muted-foreground">
                                <span className="font-mono">{parameter.kode}</span>
                                {parameter.loinc && <span>LOINC {parameter.loinc}</span>}
                                {parameter.metode && <span>Metode {parameter.metode}</span>}
                                {!parameter.numerik && <Badge variant="outline">Non-numerik</Badge>}
                            </div>
                        </CardHeader>
                        <CardContent>
                            {parameter.rentangs.length === 0 ? (
                                <p className="text-sm text-destructive">
                                    Belum ada rentang rujukan. Hasil parameter ini tidak dapat dinilai.
                                </p>
                            ) : (
                                <Table>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead>Jenis Kelamin</TableHead>
                                            <TableHead>Rentang Usia</TableHead>
                                            <TableHead>Nilai Normal</TableHead>
                                            <TableHead>Ambang Kritis</TableHead>
                                            <TableHead>Catatan</TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {parameter.rentangs.map((rentang) => (
                                            <TableRow key={rentang.id}>
                                                <TableCell>{genderLabel(rentang.jenis_kelamin)}</TableCell>
                                                <TableCell>
                                                    {rentangUsia(rentang.usia_min_bulan, rentang.usia_max_bulan)}
                                                </TableCell>
                                                <TableCell className="font-mono text-sm">
                                                    {rentang.nilai_min ?? '-'} – {rentang.nilai_max ?? '-'}
                                                </TableCell>
                                                <TableCell className="font-mono text-sm text-red-600">
                                                    {rentang.nilai_min_kritis ?? '-'} / {rentang.nilai_max_kritis ?? '-'}
                                                </TableCell>
                                                <TableCell className="text-sm text-muted-foreground">
                                                    {rentang.catatan ?? '-'}
                                                </TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                </Table>
                            )}
                        </CardContent>
                    </Card>
                ))}
            </div>
        </>
    );
}


export default function BungkusParameter(props: Record<string, unknown>): React.JSX.Element {
    const isi = Parameter();
    return (
            <AppLayout>
                <div className="flex h-full min-0 flex-1 flex-col gap-4 p-4">
                    {isi}
                </div>
            </AppLayout>
        );
}