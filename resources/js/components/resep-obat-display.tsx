import React from 'react';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { Separator } from '@/components/ui/separator';

interface ObatItem {
    id?: number;
    nama_obat: string;
    jumlah_diberikan: string | number;
    satuan_gudang?: string;
    satuan_signa?: string;
    instruksi?: string;
    signa?: string;
    signa_deskriptif?: string;
    signa_frekuensi_obat?: string;
    signa_frekuensi_hari?: string;
    signa_dosis?: string;
    signa_durasi?: string;
    signa_durasi_satuan?: string;
    penggunaan?: string;
    dtd?: string;
    dtd_satuan?: string;
    dtd_mode?: string;
    racikan_id?: number | null;
    nama_racikan?: string | null;
}

interface ResepObatDisplayProps {
    obats: ObatItem[];
    pasienInfo?: {
        nama?: string;
        no_rm?: string;
        umur?: string;
        alamat?: string;
    };
    dokterInfo?: {
        nama?: string;
        poli?: string;
    };
    tanggal?: string;
    showHeader?: boolean;
}

export const ResepObatDisplay: React.FC<ResepObatDisplayProps> = ({
    obats,
    pasienInfo,
    dokterInfo,
    tanggal,
    showHeader = true,
}) => {
    // Group obat by racikan_id
    const groupedObats = React.useMemo(() => {
        const racikan: { [key: number]: ObatItem[] } = {};
        const nonRacikan: ObatItem[] = [];

        obats.forEach((obat) => {
            if (obat.racikan_id && obat.racikan_id > 0) {
                if (!racikan[obat.racikan_id]) {
                    racikan[obat.racikan_id] = [];
                }
                racikan[obat.racikan_id].push(obat);
            } else {
                nonRacikan.push(obat);
            }
        });

        return { racikan, nonRacikan };
    }, [obats]);

    const buildSignaDisplay = (obat: ObatItem): string => {
        // Priority 1: signa_deskriptif
        if (obat.signa_deskriptif && obat.signa_deskriptif.trim()) {
            return obat.signa_deskriptif;
        }

        // Priority 2: Build from components
        const parts: string[] = [];
        const freq = obat.signa_frekuensi_obat || '';
        const freqHari = obat.signa_frekuensi_hari || '1';
        const dosis = obat.signa_dosis || '';
        const satuan = obat.satuan_signa || obat.satuan_gudang || '';
        const durasi = obat.signa_durasi || '';
        const durasiSatuan = obat.signa_durasi_satuan || '';
        const penggunaan = obat.penggunaan || '';

        if (freq) {
            if (freqHari === '1') {
                parts.push(`${freq} kali sehari`);
            } else {
                parts.push(`${freq} kali per ${freqHari} hari`);
            }
        }
        if (dosis && satuan) {
            parts.push(`${dosis} ${satuan}`);
        }
        if (durasi && durasiSatuan) {
            parts.push(`${durasi} ${durasiSatuan}`);
        }
        if (penggunaan) {
            parts.push(penggunaan);
        }

        if (parts.length > 0) {
            return parts.join(', ');
        }

        // Priority 3: Old signa format
        if (obat.signa && obat.signa.trim()) {
            return obat.signa;
        }

        return '-';
    };

    return (
        <div className="space-y-4">
            {/* Header Info */}
            {showHeader && (pasienInfo || dokterInfo || tanggal) && (
                <Card>
                    <CardHeader className="pb-3">
                        <CardTitle className="text-base">Informasi Resep</CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-2 text-sm">
                        {pasienInfo && (
                            <>
                                <div className="grid grid-cols-3 gap-2">
                                    <span className="text-muted-foreground">Nama Pasien</span>
                                    <span className="col-span-2 font-medium">: {pasienInfo.nama || '-'}</span>
                                </div>
                                <div className="grid grid-cols-3 gap-2">
                                    <span className="text-muted-foreground">No. RM</span>
                                    <span className="col-span-2 font-medium">: {pasienInfo.no_rm || '-'}</span>
                                </div>
                                {pasienInfo.umur && (
                                    <div className="grid grid-cols-3 gap-2">
                                        <span className="text-muted-foreground">Umur</span>
                                        <span className="col-span-2 font-medium">: {pasienInfo.umur}</span>
                                    </div>
                                )}
                            </>
                        )}
                        {dokterInfo && (
                            <>
                                <div className="grid grid-cols-3 gap-2">
                                    <span className="text-muted-foreground">Dokter</span>
                                    <span className="col-span-2 font-medium">: {dokterInfo.nama || '-'}</span>
                                </div>
                                {dokterInfo.poli && (
                                    <div className="grid grid-cols-3 gap-2">
                                        <span className="text-muted-foreground">Poli</span>
                                        <span className="col-span-2 font-medium">: {dokterInfo.poli}</span>
                                    </div>
                                )}
                            </>
                        )}
                        {tanggal && (
                            <div className="grid grid-cols-3 gap-2">
                                <span className="text-muted-foreground">Tanggal</span>
                                <span className="col-span-2 font-medium">: {tanggal}</span>
                            </div>
                        )}
                    </CardContent>
                </Card>
            )}

            {/* Racikan Section */}
            {Object.keys(groupedObats.racikan).length > 0 && (
                <Card>
                    <CardHeader className="pb-3">
                        <CardTitle className="text-base flex items-center gap-2">
                            <Badge variant="secondary">Racikan</Badge>
                            <span className="text-sm font-normal text-muted-foreground">
                                {Object.keys(groupedObats.racikan).length} Racikan
                            </span>
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        {Object.entries(groupedObats.racikan).map(([racikanId, items], idx) => {
                            const firstItem = items[0];
                            const namaRacikan = firstItem.nama_racikan || `Racikan ${idx + 1}`;
                            const dtd = firstItem.dtd || '-';
                            const dtdSatuan = firstItem.dtd_satuan || '';
                            const instruksi = firstItem.instruksi || '';
                            const signa = buildSignaDisplay(firstItem);

                            return (
                                <div key={racikanId} className="border rounded-lg p-4 space-y-3">
                                    <div className="flex items-start justify-between">
                                        <div>
                                            <h4 className="font-semibold text-sm">{namaRacikan}</h4>
                                            <p className="text-xs text-muted-foreground mt-1">
                                                DTD: {dtd} {dtdSatuan}
                                            </p>
                                        </div>
                                        <Badge variant="outline" className="text-xs">
                                            {items.length} item
                                        </Badge>
                                    </div>

                                    {/* Komposisi */}
                                    <div className="space-y-2">
                                        <p className="text-xs font-medium text-muted-foreground">Komposisi:</p>
                                        <div className="space-y-1.5 pl-3">
                                            {items.map((item, itemIdx) => (
                                                <div key={itemIdx} className="flex items-start gap-2 text-sm">
                                                    <span className="text-muted-foreground">•</span>
                                                    <div className="flex-1">
                                                        <span className="font-medium">{item.nama_obat}</span>
                                                        <span className="text-muted-foreground ml-2">
                                                            {item.jumlah_diberikan} {item.satuan_gudang || item.satuan_signa || ''}
                                                        </span>
                                                    </div>
                                                </div>
                                            ))}
                                        </div>
                                    </div>

                                    {/* Instruksi */}
                                    {instruksi && (
                                        <div className="bg-muted/50 rounded p-2">
                                            <p className="text-xs font-medium text-muted-foreground mb-1">Instruksi:</p>
                                            <p className="text-sm">{instruksi}</p>
                                        </div>
                                    )}

                                    {/* Aturan Pakai */}
                                    <div className="bg-blue-50 dark:bg-blue-950/20 rounded p-2">
                                        <p className="text-xs font-medium text-muted-foreground mb-1">Aturan Pakai:</p>
                                        <p className="text-sm font-medium text-blue-900 dark:text-blue-100">{signa}</p>
                                    </div>
                                </div>
                            );
                        })}
                    </CardContent>
                </Card>
            )}

            {/* Non-Racikan Section */}
            {groupedObats.nonRacikan.length > 0 && (
                <Card>
                    <CardHeader className="pb-3">
                        <CardTitle className="text-base flex items-center gap-2">
                            <Badge variant="secondary">Non Racikan</Badge>
                            <span className="text-sm font-normal text-muted-foreground">
                                {groupedObats.nonRacikan.length} Item
                            </span>
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="space-y-3">
                        {groupedObats.nonRacikan.map((obat, idx) => {
                            const signa = buildSignaDisplay(obat);
                            const jumlah = `${obat.jumlah_diberikan} ${obat.satuan_gudang || obat.satuan_signa || ''}`;

                            return (
                                <div key={idx} className="border rounded-lg p-4 space-y-2">
                                    <div className="flex items-start justify-between">
                                        <div className="flex-1">
                                            <h4 className="font-semibold text-sm">{obat.nama_obat}</h4>
                                            <p className="text-xs text-muted-foreground mt-1">
                                                Jumlah: {jumlah}
                                            </p>
                                        </div>
                                    </div>

                                    {/* Instruksi */}
                                    {obat.instruksi && (
                                        <div className="bg-muted/50 rounded p-2">
                                            <p className="text-xs font-medium text-muted-foreground mb-1">Instruksi:</p>
                                            <p className="text-sm">{obat.instruksi}</p>
                                        </div>
                                    )}

                                    {/* Aturan Pakai */}
                                    <div className="bg-blue-50 dark:bg-blue-950/20 rounded p-2">
                                        <p className="text-xs font-medium text-muted-foreground mb-1">Aturan Pakai:</p>
                                        <p className="text-sm font-medium text-blue-900 dark:text-blue-100">{signa}</p>
                                    </div>
                                </div>
                            );
                        })}
                    </CardContent>
                </Card>
            )}

            {/* Empty State */}
            {obats.length === 0 && (
                <Card>
                    <CardContent className="py-8 text-center text-muted-foreground">
                        <p>Tidak ada resep obat</p>
                    </CardContent>
                </Card>
            )}
        </div>
    );
};
