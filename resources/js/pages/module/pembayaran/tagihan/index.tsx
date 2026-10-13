import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { Head, router, usePage } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';
import { useState } from 'react';

interface Komponen {
    kategori: string;
    total: number;
}

interface Tagihan {
    id: number;
    nomor: string;
    tanggal: string;
    jenis: number;
    pembulatan: number;
    total: number;
    terkunci: boolean;
    komponens: Komponen[];
}

interface PageProps {
    tagihans: { data: Tagihan[]; last_page: number; current_page: number; total: number };
    filters: { terkunci: boolean | null };
    flash?: { success?: string; error?: string };
}

function Index() {
    const { tagihans } = usePage().props as unknown as PageProps;

    return (
        <>
            <Head title="Tagihan" />

            <div className="space-y-4">
                <div>
                    <h1 className="text-2xl font-semibold">Tagihan</h1>
                    <p className="text-sm text-muted-foreground">
                        Kunjungan wajib final sebelum tagihan dibuat. Tagihan terkunci tidak dapat diubah.
                    </p>
                </div>

                {tagihans.data.length === 0 ? (
                    <Card>
                        <CardContent className="pt-6 text-sm text-muted-foreground">Belum ada tagihan.</CardContent>
                    </Card>
                ) : (
                    <Card>
                        <CardContent className="pt-6">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Nomor</TableHead>
                                        <TableHead>Komponen</TableHead>
                                        <TableHead>Total</TableHead>
                                        <TableHead>Status</TableHead>
                                        <TableHead />
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {tagihans.data.map((baris) => (
                                        <TableRow key={baris.id}>
                                            <TableCell className="font-mono">{baris.nomor}</TableCell>
                                            <TableCell>
                                                {baris.komponens.length > 0 ? (
                                                    <span className="text-xs text-muted-foreground">
                                                        {baris.komponens.map((k) => `${k.kategori}: ${k.total}`).join(', ')}
                                                    </span>
                                                ) : (
                                                    '-'
                                                )}
                                            </TableCell>
                                            <TableCell className="font-mono">{baris.total}</TableCell>
                                            <TableCell>
                                                {baris.terkunci ? (
                                                    <Badge variant="default">Terkunci</Badge>
                                                ) : (
                                                    <Badge variant="secondary">Terbuka</Badge>
                                                )}
                                            </TableCell>
                                            <TableCell className="text-right">
                                                {!baris.terkunci && (
                                                    <Button
                                                        size="sm"
                                                        onClick={() =>
                                                            router.post(
                                                                `/pembayaran/tagihan/${baris.id}/kunci`,
                                                                {},
                                                                {
                                                                    preserveScroll: true,
                                                                },
                                                            )
                                                        }
                                                    >
                                                        Kunci
                                                    </Button>
                                                )}
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </CardContent>
                    </Card>
                )}
            </div>
        </>
    );
}

export function DialogKunciTagihan({ tagihan }: { tagihan: Tagihan }) {
    const [kelipatan, setKelipatan] = useState('500');
    return null;
}


export default function BungkusIndex(props: Record<string, unknown>): React.JSX.Element {
    const isi = Index();
    return (
            <AppLayout>
                <div className="flex h-full min-0 flex-1 flex-col gap-4 p-4">
                    {isi}
                </div>
            </AppLayout>
        );
}