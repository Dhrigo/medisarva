import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogFooter, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Textarea } from '@/components/ui/textarea';
import { router } from '@inertiajs/react';
import { AlertTriangle, CheckCircle2, Loader2, ShieldAlert } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';

interface Temuan {
    jenis: string;
    kode: string;
    label: string;
    pesan: string;
    context: Record<string, unknown>;
    bypassable: boolean;
}

interface Props {
    pendaftaranId: number;
    nomorRegister: string | null;
    sudahFinal: boolean;
    dapatFinal: boolean;
    dapatBatalFinal: boolean;
}

/**
 * Gerbang finalisasi kunjungan.
 *
 * Meniru SIMGOS: kunjungan ditolak difinalkan bila salah satu dari enam validasi
 * obat dilanggar. Temuan yang boleh dilewati tetap memblokir sampai petugas
 * melewatinya beserta alasannya, karena aturan yang boleh dilewati pun tidak
 * layak terdorong tanpa sengaja.
 */
export function DialogFinalisasiKunjungan({ pendaftaranId, nomorRegister, sudahFinal, dapatFinal, dapatBatalFinal }: Props) {
    const [terbuka, setTerbuka] = useState(false);
    const [memuat, setMemuat] = useState(false);
    const [memproses, setMemproses] = useState(false);
    const [temuan, setTemuan] = useState<Temuan[]>([]);
    const [terpilih, setTerpilih] = useState<number[]>([]);
    const [alasan, setAlasan] = useState('');
    const [modeBatal, setModeBatal] = useState(false);
    const [alasanBatal, setAlasanBatal] = useState('');

    const periksa = async (): Promise<Temuan[]> => {
        const respons = await fetch(`/api/pendaftaran/${pendaftaranId}/periksa-final`, {
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });

        const data = await respons.json();

        return (data?.temuan ?? []) as Temuan[];
    };

    const buka = async () => {
        setTerbuka(true);
        setModeBatal(false);
        setTemuan([]);
        setTerpilih([]);
        setAlasan('');

        if (sudahFinal) {
            setModeBatal(true);
            return;
        }

        setMemuat(true);

        try {
            setTemuan(await periksa());
        } catch {
            toast.error('Gagal memeriksa kunjungan.');
            setTerbuka(false);
        } finally {
            setMemuat(false);
        }
    };

    const temuanMemblokir = temuan.filter((t) => !t.bypassable);
    const temuanDapatDilewati = temuan.filter((t) => t.bypassable);

    const finalkan = () => {
        if (temuanMemblokir.length > 0) return;

        const pakaiBypass = terpilih.length > 0;

        if (pakaiBypass && alasan.trim().length < 10) {
            toast.error('Alasan bypass minimal 10 karakter agar dapat ditelaah.');
            return;
        }

        setMemproses(true);

        router.post(
            `/api/pendaftaran/${pendaftaranId}/final`,
            {
                temuan_bypass: pakaiBypass ? terpilih : [],
                alasan_bypass: pakaiBypass ? alasan : null,
            },
            {
                preserveScroll: true,
                onFinish: () => setMemproses(false),
                onSuccess: () => {
                    toast.success('Kunjungan difinalkan.');
                    setTerbuka(false);
                    router.reload({ only: ['pendaftarans'] });
                },
            },
        );
    };

    const batalFinalkan = () => {
        if (alasanBatal.trim().length < 5) {
            toast.error('Alasan minimal 5 karakter.');
            return;
        }

        setMemproses(true);

        router.post(
            `/api/pendaftaran/${pendaftaranId}/batal-final`,
            { alasan: alasanBatal },
            {
                preserveScroll: true,
                onFinish: () => setMemproses(false),
                onSuccess: () => {
                    toast.success('Finalisasi dibatalkan dan stok dikembalikan.');
                    setTerbuka(false);
                    router.reload({ only: ['pendaftarans'] });
                },
            },
        );
    };

    return (
        <>
            {dapatFinal && !sudahFinal && (
                <Button size="sm" onClick={buka}>
                    <CheckCircle2 className="mr-1 h-4 w-4" />
                    Finalkan
                </Button>
            )}

            {dapatBatalFinal && sudahFinal && (
                <Button size="sm" variant="outline" onClick={buka}>
                    <AlertTriangle className="mr-1 h-4 w-4" />
                    Batalkan Final
                </Button>
            )}

            <Dialog open={terbuka} onOpenChange={setTerbuka}>
                <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-lg">
                    {modeBatal ? (
                        <>
                            <DialogHeader>
                                <DialogTitle>Batalkan finalisasi?</DialogTitle>
                                <DialogDescription>
                                    Kunjungan {nomorRegister ?? `#${pendaftaranId}`}. Stok obat yang dipotong saat finalisasi akan dikembalikan.
                                </DialogDescription>
                            </DialogHeader>

                            <div>
                                <label className="mb-1 block text-sm font-medium">Alasan pembatalan</label>
                                <Textarea
                                    value={alasanBatal}
                                    onChange={(e) => setAlasanBatal(e.target.value)}
                                    rows={3}
                                    placeholder="Misalnya ada pemeriksaan yang belum dicatat."
                                />
                            </div>

                            <DialogFooter>
                                <Button variant="outline" onClick={() => setTerbuka(false)}>
                                    Kembali
                                </Button>
                                <Button variant="destructive" onClick={batalFinalkan} disabled={memproses}>
                                    {memproses ? <Loader2 className="h-4 w-4 animate-spin" /> : 'Batalkan Final'}
                                </Button>
                            </DialogFooter>
                        </>
                    ) : (
                        <>
                            <DialogHeader>
                                <DialogTitle>Finalisasi kunjungan</DialogTitle>
                                <DialogDescription>
                                    Kunjungan {nomorRegister ?? `#${pendaftaranId}`}. Seluruh aturan keselamatan obat diperiksa sebelum episode
                                    ditutup.
                                </DialogDescription>
                            </DialogHeader>

                            {memuat ? (
                                <div className="flex items-center justify-center py-8">
                                    <Loader2 className="h-6 w-6 animate-spin" />
                                </div>
                            ) : (
                                <div className="space-y-3">
                                    {temuan.length === 0 ? (
                                        <div className="flex items-center gap-2 rounded-md bg-emerald-50 p-3 text-sm text-emerald-800">
                                            <CheckCircle2 className="h-5 w-5" />
                                            Tidak ada pelanggaran aturan keselamatan.
                                        </div>
                                    ) : (
                                        <>
                                            {temuanMemblokir.length > 0 && (
                                                <div className="space-y-2 rounded-md bg-red-50 p-3">
                                                    <p className="flex items-center gap-2 text-sm font-semibold text-red-800">
                                                        <ShieldAlert className="h-4 w-4" />
                                                        Tidak dapat dilewati ({temuanMemblokir.length})
                                                    </p>
                                                    <ul className="space-y-1 text-sm text-red-800">
                                                        {temuanMemblokir.map((t) => (
                                                            <li key={t.kode}>
                                                                <span className="font-medium">{t.label}</span>
                                                                {' — '}
                                                                {t.pesan}
                                                            </li>
                                                        ))}
                                                    </ul>
                                                </div>
                                            )}

                                            {temuanDapatDilewati.length > 0 && (
                                                <div className="space-y-2 rounded-md bg-amber-50 p-3">
                                                    <p className="flex items-center gap-2 text-sm font-semibold text-amber-900">
                                                        <AlertTriangle className="h-4 w-4" />
                                                        Dapat dilewati dengan alasan ({temuanDapatDilewati.length})
                                                    </p>
                                                    <ul className="space-y-1 text-sm text-amber-900">
                                                        {temuanDapatDilewati.map((t, index) => (
                                                            <li key={t.kode} className="flex items-start gap-2">
                                                                <input
                                                                    type="checkbox"
                                                                    className="mt-1"
                                                                    checked={terpilih.includes(index)}
                                                                    onChange={(e) =>
                                                                        setTerpilih((s) =>
                                                                            e.target.checked ? [...s, index] : s.filter((n) => n !== index),
                                                                        )
                                                                    }
                                                                />
                                                                <span>
                                                                    <span className="font-medium">{t.label}</span>
                                                                    {' — '}
                                                                    {t.pesan}
                                                                </span>
                                                            </li>
                                                        ))}
                                                    </ul>

                                                    {terpilih.length > 0 && (
                                                        <div>
                                                            <label className="mb-1 block text-sm font-medium">Alasan bypass</label>
                                                            <Textarea
                                                                value={alasan}
                                                                onChange={(e) => setAlasan(e.target.value)}
                                                                rows={3}
                                                                placeholder="Jelaskan mengapa aturan ini perlu dilewati."
                                                            />
                                                        </div>
                                                    )}
                                                </div>
                                            )}
                                        </>
                                    )}
                                </div>
                            )}

                            <DialogFooter>
                                <Button variant="outline" onClick={() => setTerbuka(false)}>
                                    Kembali
                                </Button>

                                {temuanDapatDilewati.length > 0 ? (
                                    <Button
                                        onClick={finalkan}
                                        disabled={memproses || temuanMemblokir.length > 0 || terpilih.length === 0 || alasan.trim().length < 10}
                                    >
                                        {memproses ? <Loader2 className="h-4 w-4 animate-spin" /> : 'Finalkan dengan Bypass'}
                                    </Button>
                                ) : (
                                    <Button onClick={finalkan} disabled={memproses || temuanMemblokir.length > 0}>
                                        {memproses ? <Loader2 className="h-4 w-4 animate-spin" /> : 'Finalkan'}
                                    </Button>
                                )}
                            </DialogFooter>
                        </>
                    )}
                </DialogContent>
            </Dialog>
        </>
    );
}
