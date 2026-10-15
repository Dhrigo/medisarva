import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { usePage } from '@inertiajs/react';
import { format } from 'date-fns';
import { id } from 'date-fns/locale';
import { FileText, Stethoscope, UserCheck, Users } from 'lucide-react';
import { useState } from 'react';

interface CpptEntry {
    id: number | string;
    nomor_register: string;
    tanggal_waktu: string;
    profesi: 'perawat' | 'dokter' | 'apoteker' | 'ahli_gizi' | 'fisioterapis';
    aksi?: 'tambah' | 'edit' | string | null;
    nama_dokter?: string | null;
    nama_perawat?: string | null;
    nama_klinik?: string | null;
    catatan_tambahan?: string;
    soap_details: Array<{
        id?: number | string;
        tipe_soap: 'subjective' | 'objective' | 'assessment' | 'plan';
        content: string;
    }>;
}

interface CpptTimelineProps {
    nomor_register: string;
    entries: CpptEntry[];
    loading?: boolean;
}

export default function CpptTimeline({ nomor_register, entries, loading = false }: CpptTimelineProps) {
    const { props } = usePage<any>();
    const localClinicName: string | undefined = props?.web_setting?.nama;
    const currentUserName: string | undefined = props?.auth?.user?.name;
    const getProfesiBadge = (profesi: string) => {
        const colors = {
            perawat: 'bg-blue-100 text-blue-800 border-blue-200',
            dokter: 'bg-green-100 text-green-800 border-green-200',
            apoteker: 'bg-purple-100 text-purple-800 border-purple-200',
            ahli_gizi: 'bg-orange-100 text-orange-800 border-orange-200',
            fisioterapis: 'bg-pink-100 text-pink-800 border-pink-200',
        };

        const labels = {
            perawat: 'Perawat',
            dokter: 'Dokter',
            apoteker: 'Apoteker',
            ahli_gizi: 'Ahli Gizi',
            fisioterapis: 'Fisioterapis',
        };

        return (
            <Badge variant="outline" className={colors[profesi as keyof typeof colors] || 'bg-gray-100 text-gray-800'}>
                {labels[profesi as keyof typeof labels] || profesi}
            </Badge>
        );
    };

    const getAksiBadge = (aksi?: string | null) => {
        if (!aksi || aksi === 'tambah') return null;
        const label = aksi === 'tambah' ? 'Tambah' : aksi === 'edit' ? 'Edit' : aksi;
        const cls =
            aksi === 'tambah'
                ? 'bg-emerald-100 text-emerald-800 border-emerald-200'
                : aksi === 'edit'
                  ? 'bg-amber-100 text-amber-800 border-amber-200'
                  : 'bg-gray-100 text-gray-800';
        return (
            <Badge variant="outline" className={cls}>
                {label}
            </Badge>
        );
    };

    const getSoapTypeLabel = (type: string) => {
        const labels = {
            subjective: 'Subjective (Subjektif)',
            objective: 'Objective (Objektif)',
            assessment: 'Assessment (Asesmen)',
            plan: 'Plan (Rencana)',
        };
        return labels[type as keyof typeof labels] || type;
    };

    const getSoapTypeIcon = (type: string) => {
        switch (type) {
            case 'subjective':
                return '👤';
            case 'objective':
                return '🔍';
            case 'assessment':
                return '📋';
            case 'plan':
                return '📝';
            default:
                return '📄';
        }
    };

    const getProfesiIcon = (profesi: string) => {
        switch (profesi) {
            case 'perawat':
                return <UserCheck className="h-4 w-4" />;
            case 'dokter':
                return <Stethoscope className="h-4 w-4" />;
            case 'apoteker':
                return <FileText className="h-4 w-4" />;
            case 'ahli_gizi':
                return <Users className="h-4 w-4" />;
            case 'fisioterapis':
                return <Users className="h-4 w-4" />;
            default:
                return <FileText className="h-4 w-4" />;
        }
    };

    // Group entries by date
    const groupedEntries = entries.reduce(
        (acc, entry) => {
            const date = format(new Date(entry.tanggal_waktu), 'yyyy-MM-dd');
            if (!acc[date]) {
                acc[date] = [];
            }
            acc[date].push(entry);
            return acc;
        },
        {} as Record<string, CpptEntry[]>,
    );

    const sortedDates = Object.keys(groupedEntries).sort((a, b) => new Date(b).getTime() - new Date(a).getTime());
    // Must declare hooks before any early returns
    const [openByDate, setOpenByDate] = useState<Record<string, boolean>>({});

    const getPayloadFromEntry = (entry: any): any | undefined => {
        // Try entry.data
        let payload: any = (entry as any)?.data;
        if (typeof payload === 'string') {
            try {
                payload = JSON.parse(payload);
            } catch {
                payload = undefined;
            }
        }
        if (payload && typeof payload === 'object') return payload;

        // Try entry.history
        let history: any = (entry as any)?.history;
        if (typeof history === 'string') {
            try {
                history = JSON.parse(history);
            } catch {
                history = undefined;
            }
        }
        if (history && typeof history === 'object') {
            let data: any = history.data;
            if (typeof data === 'string') {
                try {
                    data = JSON.parse(data);
                } catch {
                    data = undefined;
                }
            }
            if (data && typeof data === 'object') return data;
        }
        // Try other common fields
        const alt = (entry as any)?.history_json || (entry as any)?.meta || (entry as any)?.extra;
        if (alt) {
            try {
                const d = typeof alt === 'string' ? JSON.parse(alt) : alt;
                if (d && typeof d === 'object') {
                    const data = d.data || d;
                    if (data && (data.assessment || data.plan_detail)) return data;
                }
            } catch {}
        }
        // Deep scan: try parse any string field that looks like JSON and has assessment/plan_detail
        for (const key of Object.keys(entry || {})) {
            const val = (entry as any)[key];
            if (typeof val === 'string' && val.includes('{') && (val.includes('assessment') || val.includes('plan_detail'))) {
                try {
                    const obj = JSON.parse(val);
                    const data = obj?.data || obj;
                    if (data && (data.assessment || data.plan_detail)) return data;
                } catch {}
            }
        }
        return undefined;
    };

    if (loading) {
        return (
            <div className="py-8 text-center text-muted-foreground">
                <div className="mx-auto mb-4 h-8 w-8 animate-spin rounded-full border-b-2 border-primary"></div>
                <p>Memuat timeline CPPT...</p>
            </div>
        );
    }

    if (entries.length === 0) {
        return (
            <div className="py-8 text-center text-muted-foreground">
                <FileText className="mx-auto mb-4 h-12 w-12 opacity-50" />
                <p>Tidak ada data CPPT untuk pasien ini</p>
                <p className="text-sm">Data akan muncul setelah pemeriksaan SO Perawat atau SOAP Dokter dilakukan</p>
            </div>
        );
    }

    const toggleDate = (date: string) => {
        setOpenByDate((prev) => ({
            ...prev,
            [date]: prev[date] === false ? true : false,
        }));
    };

    return (
        <div className="space-y-4">
            {sortedDates.map((date) => (
                <Card key={date}>
                    <CardHeader className="flex flex-row items-center justify-between pb-3">
                        <CardTitle className="flex items-center gap-2 text-sm">
                            <FileText className="h-5 w-5" />
                            {format(new Date(date), 'EEEE, dd MMMM yyyy', { locale: id })}
                        </CardTitle>
                        <Button type="button" variant="ghost" size="sm" onClick={() => toggleDate(date)}>
                            {openByDate[date] !== false ? '▼' : '▶'}
                        </Button>
                    </CardHeader>
                    {openByDate[date] !== false && (
                        <CardContent className="space-y-4">
                            {groupedEntries[date].map((entry) => (
                                <Card key={entry.id} className="border-l-4 border-l-blue-500">
                                    <CardHeader className="pb-3">
                                        <div className="flex items-center justify-between">
                                            <div className="flex items-center gap-3">
                                                {getProfesiIcon(entry.profesi)}
                                                <div>
                                                    <div className="flex items-center gap-2">
                                                        {getProfesiBadge(entry.profesi)}
                                                        {getAksiBadge((entry as any).aksi)}
                                                        <span className="text-sm text-muted-foreground">
                                                            {format(new Date(entry.tanggal_waktu), 'HH:mm', { locale: id })}
                                                        </span>
                                                    </div>
                                                    <div className="text-xs text-muted-foreground">
                                                        {entry.profesi === 'perawat'
                                                            ? (entry as any).perawat_name || (entry as any).nama_perawat || '-'
                                                            : (entry as any).nama_dokter || '-'}
                                                        {(() => {
                                                            const klinik = (entry as any).nama_klinik as string | undefined;
                                                            const sameAsLocal = klinik && localClinicName && klinik.trim() === localClinicName.trim();
                                                            if (!klinik || sameAsLocal) return '';
                                                            const hasLeft =
                                                                entry.profesi === 'perawat'
                                                                    ? !!((entry as any).perawat_name || (entry as any).nama_perawat)
                                                                    : !!(entry as any).nama_dokter;
                                                            return `${hasLeft ? ' • ' : ''}${klinik}`;
                                                        })()}
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </CardHeader>
                                    <CardContent className="pt-0">
                                        {/* SOAP Details (sembunyikan jika entry adalah Permintaan) */}
                                        {(() => {
                                            const payload: any = getPayloadFromEntry(entry);
                                            const isPermintaan = !!(payload && payload.jenis_permintaan);
                                            // Deteksi rujukan dari entry.history.type
                                            let isRujukan = false;
                                            try {
                                                let hist: any = (entry as any)?.history;
                                                if (typeof hist === 'string') {
                                                    hist = JSON.parse(hist);
                                                }
                                                isRujukan = typeof hist?.type === 'string' && hist.type.startsWith('rujukan_');
                                            } catch {}
                                            if (isPermintaan || isRujukan) return null;
                                            const order = ['subjective', 'objective', 'assessment', 'plan'] as const;
                                            return (
                                                <div className="mb-4 space-y-3">
                                                    <h4 className="text-sm font-medium text-muted-foreground">SOAP Details:</h4>
                                                    {order.map((type, idx) => {
                                                        if (payload && (type === 'assessment' || type === 'plan')) {
                                                            return null;
                                                        }
                                                        const found = entry.soap_details.find((d) => d.tipe_soap === type);
                                                        const key = (found?.id ?? `${entry.id}-${type}-${idx}`) as any;

                                                        if (payload && type === 'subjective') {
                                                            const keluhanList = payload?.tableData?.keluhanList || [];
                                                            const anamnesaHtml: string = String(payload?.anamnesa || '').trim();
                                                            return (
                                                                <div key={key} className="rounded-lg bg-muted/30 p-3">
                                                                    <div className="mb-2 flex items-center gap-2">
                                                                        <span className="text-lg">{getSoapTypeIcon(type)}</span>
                                                                        <span className="text-sm font-medium">{getSoapTypeLabel(type)}</span>
                                                                    </div>
                                                                    {Array.isArray(keluhanList) && keluhanList.length > 0 ? (
                                                                        <div className="text-sm">
                                                                            <div className="mt-1 overflow-x-auto">
                                                                                <table className="w-full text-sm">
                                                                                    <thead>
                                                                                        <tr className="text-left">
                                                                                            <th className="py-1 pr-3">Keluhan</th>
                                                                                            <th className="py-1 pr-3">Durasi</th>
                                                                                        </tr>
                                                                                    </thead>
                                                                                    <tbody>
                                                                                        {keluhanList.map((k: any, i: number) => (
                                                                                            <tr key={`kel-${i}`} className="border-t">
                                                                                                <td className="py-1 pr-3">{k.keluhan}</td>
                                                                                                <td className="py-1 pr-3">{k.durasi}</td>
                                                                                            </tr>
                                                                                        ))}
                                                                                    </tbody>
                                                                                </table>
                                                                            </div>
                                                                        </div>
                                                                    ) : null}
                                                                    {anamnesaHtml ? (
                                                                        <div className="mt-2 text-sm overflow-x-auto">
                                                                            <table className="w-full text-sm">
                                                                                <tbody>
                                                                                    <tr className="text-left align-top">
                                                                                        <th className="py-1 pr-3">Anamnesa</th>
                                                                                        <td className="py-1 px-2 text-muted-foreground">:</td>
                                                                                        <td className="py-1">
                                                                                            <div className="max-w-none" dangerouslySetInnerHTML={{ __html: anamnesaHtml }} />
                                                                                        </td>
                                                                                    </tr>
                                                                                </tbody>
                                                                            </table>
                                                                        </div>
                                                                    ) : null}
                                                                    {!keluhanList?.length && !anamnesaHtml ? (
                                                                        <p className="text-sm whitespace-pre-wrap">-</p>
                                                                    ) : null}
                                                                </div>
                                                            );
                                                        }

                                                        if (payload && type === 'objective') {
                                                            const p = payload || {};
                                                            // HTT bisa berada di tableData.httItems (perawat) atau di payload.htt (dokter)
                                                            let httItems: any[] = Array.isArray(p?.tableData?.httItems) ? p.tableData.httItems : [];
                                                            if ((!httItems || httItems.length === 0) && p?.htt) {
                                                                try {
                                                                    const raw = p.htt;
                                                                    if (typeof raw === 'string') {
                                                                        const s = raw.trim();
                                                                        if (s.startsWith('[')) {
                                                                            const arr = JSON.parse(s);
                                                                            if (Array.isArray(arr)) httItems = arr;
                                                                        } else if (s.includes('<')) {
                                                                            // Old HTML format -> parse paragraphs
                                                                            const parser = new DOMParser();
                                                                            const doc = parser.parseFromString(s, 'text/html');
                                                                            const paragraphs = Array.from(doc.querySelectorAll('p'));
                                                                            httItems = paragraphs.map((p) => ({
                                                                                pemeriksaan: 'Pemeriksaan',
                                                                                subPemeriksaan: '-',
                                                                                detail: (p.textContent || '').trim(),
                                                                            })).filter((x) => x.detail);
                                                                        } else if (s.includes('{')) {
                                                                            const obj = JSON.parse(s);
                                                                            if (Array.isArray(obj)) httItems = obj;
                                                                        }
                                                                    } else if (Array.isArray(raw)) {
                                                                        httItems = raw;
                                                                    }
                                                                } catch {}
                                                            }
                                                            const summary = `Tensi: ${p.tensi || '-'}, Suhu: ${p.suhu || '-'}°C, Nadi: ${p.nadi || '-'} /menit, RR: ${p.rr || '-'} /menit, SpO2: ${p.spo2 || '-'}%, Berat: ${p.berat || '-'} kg, Tinggi: ${p.tinggi || '-'} cm, BMI: ${p.nilai_bmi || '-'}, Alergi: ${p.alergi || '-'}`;
                                                            return (
                                                                <div key={key} className="rounded-lg bg-muted/30 p-3">
                                                                    <div className="mb-2 flex items-center gap-2">
                                                                        <span className="text-lg">{getSoapTypeIcon(type)}</span>
                                                                        <span className="text-sm font-medium">{getSoapTypeLabel(type)}</span>
                                                                    </div>
                                                                     {/* Title: Vital Signs */}
                                                                    <div className="font-semibold pb-1 mb-2 flex items-center gap-2">
                                                                        <span className="text-base leading-none">•</span>
                                                                        <span>Vital Signs :</span>
                                                                    </div>
                                                                    <div className="text-sm overflow-x-auto">
                                                                        <table className="w-full text-sm">
                                                                            <tbody>
                                                                                <tr className="text-left"><th className="py-1 pr-3">Tensi</th><td className="py-1 px-2 text-muted-foreground">:</td><td className="py-1">{p.tensi || '-'}</td></tr>
                                                                                <tr className="text-left"><th className="py-1 pr-3">Suhu (°C)</th><td className="py-1 px-2 text-muted-foreground">:</td><td className="py-1">{p.suhu || '-'}</td></tr>
                                                                                <tr className="text-left"><th className="py-1 pr-3">Nadi (/menit)</th><td className="py-1 px-2 text-muted-foreground">:</td><td className="py-1">{p.nadi || '-'}</td></tr>
                                                                                <tr className="text-left"><th className="py-1 pr-3">RR (/menit)</th><td className="py-1 px-2 text-muted-foreground">:</td><td className="py-1">{p.rr || '-'}</td></tr>
                                                                                <tr className="text-left"><th className="py-1 pr-3">SpO2 (%)</th><td className="py-1 px-2 text-muted-foreground">:</td><td className="py-1">{p.spo2 || '-'}</td></tr>
                                                                                <tr className="text-left"><th className="py-1 pr-3">Berat (kg)</th><td className="py-1 px-2 text-muted-foreground">:</td><td className="py-1">{p.berat || '-'}</td></tr>
                                                                                <tr className="text-left"><th className="py-1 pr-3">Tinggi (cm)</th><td className="py-1 px-2 text-muted-foreground">:</td><td className="py-1">{p.tinggi || '-'}</td></tr>
                                                                                <tr className="text-left"><th className="py-1 pr-3">BMI</th><td className="py-1 px-2 text-muted-foreground">:</td><td className="py-1">{p.nilai_bmi || '-'}</td></tr>
                                                                                <tr className="text-left"><th className="py-1 pr-3">Alergi</th><td className="py-1 px-2 text-muted-foreground">:</td><td className="py-1">{p.alergi || '-'}</td></tr>
                                                                            </tbody>
                                                                        </table>
                                                                    </div>
                                                                    <div className="border-b my-2"></div>
                                                                    {Array.isArray(httItems) && httItems.length > 0 ? (
                                                                        <div className="mt-2 text-sm">
                                                                            <div className="font-semibold pb-1 mb-2 flex items-center gap-2">
                                                                                <span className="text-base leading-none">•</span>
                                                                                <span>HTT</span>
                                                                            </div>
                                                                            <div className="mt-1 overflow-x-auto">
                                                                                <table className="w-full text-sm">
                                                                                    <thead>
                                                                                        <tr className="text-left">
                                                                                            <th className="py-1 pr-3">Pemeriksaan</th>
                                                                                            <th className="py-1 pr-3">Sub Pemeriksaan</th>
                                                                                            <th className="py-1 pr-3">Detail</th>
                                                                                        </tr>
                                                                                    </thead>
                                                                                    <tbody>
                                                                                        {httItems.map((h: any, i: number) => (
                                                                                            <tr key={`htt-${i}`} className="border-t">
                                                                                                <td className="py-1 pr-3">{h.pemeriksaan || ''}</td>
                                                                                                <td className="py-1 pr-3">{h.subPemeriksaan || ''}</td>
                                                                                                <td className="py-1 pr-3">{h.detail || ''}</td>
                                                                                            </tr>
                                                                                        ))}
                                                                                    </tbody>
                                                                                </table>
                                                                            </div>
                                                                        </div>
                                                                    ) : null}
                                                                    {/* Odontogram */}
                                                                    {(() => {
                                                                        try {
                                                                            let toothElements: any[] = [];
                                                                            const teRaw: any = (p as any)?.tooth_elements;
                                                                            if (teRaw) {
                                                                                try {
                                                                                    const parsed = typeof teRaw === 'string' ? JSON.parse(teRaw) : teRaw;
                                                                                    if (Array.isArray(parsed)) toothElements = parsed;
                                                                                } catch {}
                                                                            }
                                                                            const splitList = (v: any) => String(v || '')
                                                                                .split(',')
                                                                                .map((s) => s.trim())
                                                                                .filter(Boolean);
                                                                            const decayed = splitList((p as any)?.Decayed);
                                                                            const missing = splitList((p as any)?.Missing);
                                                                            const filled = splitList((p as any)?.Filled);

                                                                            if ((toothElements?.length || 0) === 0 && decayed.length === 0 && missing.length === 0 && filled.length === 0) {
                                                                                return null;
                                                                            }

                                                                            return (
                                                                                <div className="mt-3 text-sm">
                                                                                    <div className="font-semibold pb-1 mb-2 flex items-center gap-2">
                                                                                        <span className="text-base leading-none">•</span>
                                                                                        <span>Odontogram :</span>
                                                                                    </div>
                                                                                    {toothElements.length > 0 ? (
                                                                                        <div className="mt-1 overflow-x-auto">
                                                                                            <table className="w-full text-sm">
                                                                                                <thead>
                                                                                                    <tr className="text-left">
                                                                                                        <th className="py-1 pr-3">No. Gigi</th>
                                                                                                        <th className="py-1 pr-3">Kode Diagnosa</th>
                                                                                                        <th className="py-1 pr-3">Nama Diagnosa</th>
                                                                                                        <th className="py-1 pr-3">Kode Prosedur</th>
                                                                                                        <th className="py-1 pr-3">Nama Prosedur</th>
                                                                                                    </tr>
                                                                                                </thead>
                                                                                                <tbody>
                                                                                                    {toothElements.map((el: any, i: number) => (
                                                                                                        <tr key={`te-${i}`} className="border-t">
                                                                                                            <td className="py-1 pr-3 font-medium">{el.toothNumber || el.tooth_number || '-'}</td>
                                                                                                            <td className="py-1 pr-3 font-mono">{el.diagnosis || el.diagnosis_code || '-'}</td>
                                                                                                            <td className="py-1 pr-3">{el.diagnosisName || el.diagnosis_name || ''}</td>
                                                                                                            <td className="py-1 pr-3 font-mono">{el.procedure || el.procedure_code || '-'}</td>
                                                                                                            <td className="py-1 pr-3">{el.procedureName || el.procedure_name || ''}</td>
                                                                                                        </tr>
                                                                                                    ))}
                                                                                                </tbody>
                                                                                            </table>
                                                                                        </div>
                                                                                    ) : null}
                                                                                    {toothElements.length === 0 ? (
                                                                                        <div className="mt-1 grid gap-2 sm:grid-cols-3">
                                                                                            <div><span className="font-medium">Decayed:</span> {decayed.length ? decayed.join(', ') : '-'}</div>
                                                                                            <div><span className="font-medium">Missing:</span> {missing.length ? missing.join(', ') : '-'}</div>
                                                                                            <div><span className="font-medium">Filled:</span> {filled.length ? filled.join(', ') : '-'}</div>
                                                                                        </div>
                                                                                    ) : null}
                                                                                </div>
                                                                            );
                                                                        } catch { return null; }
                                                                    })()}
                                                                </div>
                                                            );
                                                        }

                                                        const content = found?.content ?? '-';
                                                        return (
                                                            <div key={key} className="rounded-lg bg-muted/30 p-3">
                                                                <div className="mb-2 flex items-center gap-2">
                                                                    <span className="text-lg">{getSoapTypeIcon(type)}</span>
                                                                    <span className="text-sm font-medium">{getSoapTypeLabel(type)}</span>
                                                                </div>
                                                                <p className="text-sm whitespace-pre-wrap">{content}</p>
                                                            </div>
                                                        );
                                                    })}
                                                </div>
                                            );
                                        })()}

                                        {/* Assessment & Plan (from patient history payload if present) */}
                                        {(() => {
                                            const payload: any = getPayloadFromEntry(entry);
                                            if (!payload) return null;
                                            const assessment = payload.assessment;
                                            const planDetail = payload.plan_detail;

                                            return (
                                                <div className="space-y-4">
                                                    {assessment ? (
                                                        <div className="rounded-lg bg-muted/30 p-3">
                                                            <h4 className="mb-2 text-sm font-medium text-muted-foreground">Assessment</h4>
                                                            {/* ICD10 */}
                                                            {Array.isArray(assessment.diagnosis_icd10) && assessment.diagnosis_icd10.length > 0 && (
                                                                <div className="mb-3">
                                                                    <div className="mb-1 text-sm font-semibold flex items-center gap-2">
                                                                        <span className="text-base leading-none">•</span>
                                                                        <span>Diagnosa (ICD-10)</span>
                                                                    </div>
                                                                    <div className="overflow-x-auto">
                                                                        <table className="w-full text-sm">
                                                                            <thead>
                                                                                <tr className="text-left">
                                                                                    <th className="py-1 pr-3">Kode</th>
                                                                                    <th className="py-1 pr-3">Nama</th>
                                                                                    <th className="py-1 pr-3">Prioritas</th>
                                                                                </tr>
                                                                            </thead>
                                                                            <tbody>
                                                                                {assessment.diagnosis_icd10.map((d: any, idx: number) => (
                                                                                    <tr key={`icd10-${idx}`} className="border-t">
                                                                                        <td className="py-1 pr-3 font-mono">{d.code}</td>
                                                                                        <td className="py-1 pr-3">{d.name}</td>
                                                                                        <td className="py-1 pr-3">{d.priority || '-'}</td>
                                                                                    </tr>
                                                                                ))}
                                                                            </tbody>
                                                                        </table>
                                                                    </div>
                                                                </div>
                                                            )}
                                                            {/* ICD9 */}
                                                            {Array.isArray(assessment.diagnosis_icd9) && assessment.diagnosis_icd9.length > 0 && (
                                                                <div className="mb-3">
                                                                    <div className="mb-1 text-sm font-medium">Tindakan (ICD-9)</div>
                                                                    <div className="overflow-x-auto">
                                                                        <table className="w-full text-sm">
                                                                            <thead>
                                                                                <tr className="text-left">
                                                                                    <th className="py-1 pr-3">Kode</th>
                                                                                    <th className="py-1 pr-3">Nama</th>
                                                                                </tr>
                                                                            </thead>
                                                                            <tbody>
                                                                                {assessment.diagnosis_icd9.map((d: any, idx: number) => (
                                                                                    <tr key={`icd9-${idx}`} className="border-t">
                                                                                        <td className="py-1 pr-3 font-mono">{d.code}</td>
                                                                                        <td className="py-1 pr-3">{d.name}</td>
                                                                                    </tr>
                                                                                ))}
                                                                            </tbody>
                                                                        </table>
                                                                    </div>
                                                                </div>
                                                            )}
                                                            {/* Tindakan */}
                                                            {Array.isArray(assessment.tindakan) && assessment.tindakan.length > 0 && (
                                                                <div className="mb-3">
                                                                    <div className="mb-1 text-sm font-medium">Tindakan</div>
                                                                    <div className="overflow-x-auto">
                                                                        <table className="w-full text-sm">
                                                                            <thead>
                                                                                <tr className="text-left">
                                                                                    <th className="py-1 pr-3">Nama</th>
                                                                                    <th className="py-1 pr-3">Pelaksana</th>
                                                                                    <th className="py-1 pr-3">Harga</th>
                                                                                </tr>
                                                                            </thead>
                                                                            <tbody>
                                                                                {assessment.tindakan.map((t: any, idx: number) => (
                                                                                    <tr key={`tind-${idx}`} className="border-t">
                                                                                        <td className="py-1 pr-3">{t.nama || t.name || JSON.stringify(t)}</td>
                                                                                        <td className="py-1 pr-3">{t.pelaksana || t.operator || '-'}</td>
                                                                                        <td className="py-1 pr-3">{(t.harga ?? t.tarif ?? t.harga_total ?? '-') as any}</td>
                                                                                    </tr>
                                                                                ))}
                                                                            </tbody>
                                                                        </table>
                                                                    </div>
                                                                </div>
                                                            )}
                                                            {/* Resep */}
                                                            {Array.isArray(assessment.resep_obat) && assessment.resep_obat.length > 0 && (
                                                                <div>
                                                                    <div className="mb-1 text-sm font-medium">Resep Obat</div>
                                                                    <div className="overflow-x-auto">
                                                                        <table className="w-full text-sm">
                                                                            <thead>
                                                                                <tr className="text-left">
                                                                                    <th className="py-1 pr-3">Penanda</th>
                                                                                    <th className="py-1 pr-3">Nama Obat</th>
                                                                                    <th className="py-1 pr-3">Instruksi</th>
                                                                                    <th className="py-1 pr-3">Signa</th>
                                                                                    <th className="py-1 pr-3">Satuan</th>
                                                                                    <th className="py-1 pr-3">Penggunaan</th>
                                                                                </tr>
                                                                            </thead>
                                                                            <tbody>
                                                                                {assessment.resep_obat.map((r: any, idx: number) => (
                                                                                    <tr key={`rx-${idx}`} className="border-t">
                                                                                        <td className="py-1 pr-3">{r.penanda || '-'}</td>
                                                                                        <td className="py-1 pr-3">{r.nama_obat || '-'}</td>
                                                                                        <td className="py-1 pr-3 whitespace-pre-wrap">{r.instruksi || '-'}</td>
                                                                                        <td className="py-1 pr-3">{r.signa || '-'}</td>
                                                                                        <td className="py-1 pr-3">{r.satuan_gudang || '-'}</td>
                                                                                        <td className="py-1 pr-3">{r.penggunaan || '-'}</td>
                                                                                    </tr>
                                                                                ))}
                                                                            </tbody>
                                                                        </table>
                                                                    </div>
                                                                </div>
                                                            )}
                                                        </div>
                                                    ) : null}

                                                    {planDetail ? (
                                                        <div className="rounded-lg bg-muted/30 p-3">
                                                            <h4 className="mb-2 text-sm font-medium text-muted-foreground">Plan</h4>
                                                            <div className="overflow-x-auto">
                                                                <table className="w-full text-sm">
                                                                    <tbody>
                                                                        {planDetail.expertise ? (
                                                                            <tr className="text-left align-top">
                                                                                <th className="py-1 pr-3">Expertise / Konsultasi</th>
                                                                                <td className="py-1">
                                                                                    <div className="max-w-none" dangerouslySetInnerHTML={{ __html: planDetail.expertise }} />
                                                                                </td>
                                                                            </tr>
                                                                        ) : null}
                                                                        {planDetail.evaluasi ? (
                                                                            <tr className="text-left align-top">
                                                                                <th className="py-1 pr-3">Evaluasi</th>
                                                                                <td className="py-1">
                                                                                    <div className="max-w-none" dangerouslySetInnerHTML={{ __html: planDetail.evaluasi }} />
                                                                                </td>
                                                                            </tr>
                                                                        ) : null}
                                                                        {planDetail.rencana ? (
                                                                            <tr className="text-left align-top">
                                                                                <th className="py-1 pr-3">Rencana Tindakan/Terapi</th>
                                                                                <td className="py-1">
                                                                                    <div className="max-w-none" dangerouslySetInnerHTML={{ __html: planDetail.rencana }} />
                                                                                </td>
                                                                            </tr>
                                                                        ) : null}
                                                                    </tbody>
                                                                </table>
                                                            </div>
                                                        </div>
                                                    ) : null}
                                                </div>
                                            );
                                        })()}

                                        {/* Permintaan (radiologi/laboratorium/surat*) dari history */}
                                        {(() => {
                                            const payload: any = getPayloadFromEntry(entry);
                                            if (!payload || !payload.jenis_permintaan) return null;
                                            const jenis = String(payload.jenis_permintaan);
                                            const detail = payload.detail_permintaan || {};
                                            const nr = (entry as any).nomor_register || payload.nomor_register;

                                            const handleCetak = () => {
                                                try {
                                                    const encodedNorawat = btoa(String(nr || ''));
                                                    const detailQuery = encodeURIComponent(JSON.stringify(detail));
                                                    const url = `/pelayanan/permintaan/cetak/${encodedNorawat}?jenis=${encodeURIComponent(jenis)}&judul=${encodeURIComponent(
                                                        payload.judul || '',
                                                    )}&keterangan=${encodeURIComponent(payload.keterangan || '')}&detail=${detailQuery}`;
                                                    window.open(url, '_blank');
                                                } catch {}
                                            };

                                            return (
                                                <div className="rounded-lg bg-muted/30 p-3">
                                                    <div className="mb-2 flex items-center justify-between">
                                                        <h4 className="text-sm font-medium text-muted-foreground">Permintaan</h4>
                                                        <Badge variant="outline" className="bg-gray-50 text-gray-800">
                                                            {jenis.replace(/_/g, ' ').toUpperCase()}
                                                        </Badge>
                                                    </div>
                                                    <div className="text-sm">
                                                        {(() => {
                                                            // Ringkas isi sesuai jenis jika tersedia
                                                            // Header ringkas: Jenis Permintaan & Tanggal Periksa (diformat)
                                                            const jenisLabel = String(jenis)
                                                                .split('_')
                                                                .map((w) => (w ? w[0].toUpperCase() + w.slice(1) : ''))
                                                                .join(' ');
                                                            const dateRaw = detail.tgl_periksa || detail.tanggal_periksa || '';
                                                            let tanggalLabel = '-';
                                                            if (dateRaw) {
                                                                try {
                                                                    const d = new Date(String(dateRaw));
                                                                    tanggalLabel = format(d, 'EEEE, dd MMMM yyyy', { locale: id });
                                                                } catch {}
                                                            }

                                                            const header = (
                                                                <div className="mb-2 space-y-1">
                                                                    <div>
                                                                        <span className="font-medium">Jenis Permintaan</span> : {jenisLabel}
                                                                    </div>
                                                                    <div>
                                                                        <span className="font-medium">Tanggal Periksa</span> : {tanggalLabel}
                                                                    </div>
                                                                </div>
                                                            );

                                                            if (jenis === 'radiologi' && Array.isArray(detail.items)) {
                                                                return (
                                                                    <div>
                                                                        {header}
                                                                        <ul className="list-disc pl-5">
                                                                            {detail.items.map((it: any, idx: number) => (
                                                                                <li key={`rad-${idx}`}>{`${it.pemeriksaan || ''} ${it.jenis_posisi ? '(' + it.jenis_posisi + ')' : ''} ${it.posisi ? it.posisi : ''} ${it.metode ? '-' + it.metode : ''}`}</li>
                                                                            ))}
                                                                        </ul>
                                                                    </div>
                                                                );
                                                            }
                                                            if (jenis === 'laboratorium' && Array.isArray(detail.items)) {
                                                                return (
                                                                    <div>
                                                                        {header}
                                                                        <ul className="list-disc pl-5">
                                                                            {detail.items.map((name: any, idx: number) => (
                                                                                <li key={`lab-${idx}`}>{String(name)}</li>
                                                                            ))}
                                                                        </ul>
                                                                    </div>
                                                                );
                                                            }
                                                            if (jenis === 'surat_sakit') {
                                                                return (
                                                                    <div>
                                                                        {header}
                                                                        <div>Diagnosa: {detail.diagnosis_utama || '-'}</div>
                                                                        <div>Lama istirahat: {detail.lama_istirahat || '-'}</div>
                                                                        <div>Mulai: {detail.terhitung_mulai || '-'}</div>
                                                                    </div>
                                                                );
                                                            }
                                                            if (jenis === 'surat_sehat') {
                                                                return <div>{header}</div>;
                                                            }
                                                            if (jenis === 'surat_kematian') {
                                                                return (
                                                                    <div>
                                                                        {header}
                                                                        <div>Waktu meninggal: {detail.tanggal_meninggal || '-'} {detail.jam_meninggal || ''}</div>
                                                                    </div>
                                                                );
                                                            }
                                                            if (jenis === 'skdp') {
                                                                return (
                                                                    <div>
                                                                        {header}
                                                                        <div>Kode Surat: {detail.kode_surat || '-'}</div>
                                                                        <div>Pada: {detail.pada || '-'}</div>
                                                                    </div>
                                                                );
                                                            }
                                                            return null;
                                                        })()}
                                                    </div>
                                                    <div className="mt-3">
                                                        <Button type="button" size="sm" onClick={handleCetak}>
                                                            Lihat / Cetak
                                                        </Button>
                                                    </div>
                                                </div>
                                            );
                                        })()}

                                        {/* Rujukan dari history */}
                                        {(() => {
                                            // Ambil payload rujukan langsung dari history (rujukan_tambah/edit disimpan flat)
                                            let history: any = (entry as any)?.history;
                                            if (!history) return null;
                                            if (typeof history === 'string') {
                                                try { history = JSON.parse(history); } catch { history = undefined; }
                                            }
                                            if (!history || typeof history !== 'object') return null;
                                            const isRujukan = typeof history.type === 'string' && history.type.startsWith('rujukan_');
                                            if (!isRujukan) return null;

                                            const nr = (entry as any).nomor_register || history.nomor_register;
                                            const jenisOpt = String(history.opsi_rujukan || '').toLowerCase();
                                            const jenisLabel = jenisOpt === 'spesialis' ? 'Biasa' : 'Khusus';
                                            const tujuan = history.tujuan_rujukan_spesialis || history.tujuan_rujukan || '-';
                                            const subsp = history.sub_spesialis || history.subspesialis_khusus || '';
                                            const showSub = subsp && isNaN(Number(subsp)); // sembunyikan jika angka
                                            const tanggalRaw = history.tanggal_rujukan_khusus || history.tanggal_rujukan || '';
                                            let tanggalLabel = '-';
                                            if (tanggalRaw) {
                                                try { tanggalLabel = format(new Date(String(tanggalRaw)), 'EEEE, dd MMMM yyyy', { locale: id }); } catch {}
                                            }

                                            const handleCetak = () => {
                                                try {
                                                    const encodedNorawat = btoa(String(nr || ''));
                                                    const url = `/pelayanan/rujukan/cetak/${encodedNorawat}`;
                                                    window.open(url, '_blank');
                                                } catch {}
                                            };

                                            return (
                                                <div className="rounded-lg bg-muted/30 p-3">
                                                    <div className="mb-2 flex items-center justify-between">
                                                        <h4 className="text-sm font-medium text-muted-foreground">Rujukan</h4>
                                                        <Badge variant="outline" className="bg-gray-50 text-gray-800">{jenisLabel.toUpperCase()}</Badge>
                                                    </div>
                                                    <div className="text-sm space-y-1">
                                                        <div><span className="font-medium">Jenis</span> : {jenisLabel}</div>
                                                        <div><span className="font-medium">Tujuan</span> : {tujuan || '-'}</div>
                                                        {showSub ? (
                                                            <div><span className="font-medium">Subspesialis</span> : {String(subsp)}</div>
                                                        ) : null}
                                                        <div><span className="font-medium">Tanggal</span> : {tanggalLabel}</div>
                                                    </div>
                                                    <div className="mt-3">
                                                        <Button type="button" size="sm" onClick={handleCetak}>Lihat / Cetak</Button>
                                                    </div>
                                                </div>
                                            );
                                        })()}
                                    </CardContent>
                                </Card>
                            ))}
                        </CardContent>
                    )}
                </Card>
            ))}
        </div>
    );
}
