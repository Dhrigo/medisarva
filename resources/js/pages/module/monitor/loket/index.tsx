import AppLayout from '@/layouts/app-layout';
import { useState, useEffect } from 'react';
import { Head, router, usePage } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Dialog, DialogContent, DialogHeader, DialogTitle, DialogFooter } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Switch } from '@/components/ui/switch';
import { Checkbox } from '@/components/ui/checkbox';
import { Plus, Edit, Trash2 } from 'lucide-react';
import { toast } from 'sonner';

interface Poli {
    id: number;
    nama: string;
}

interface Dokter {
    id: number;
    nama: string;
}

interface MonitorLoket {
    id: number;
    nama: string;
    kategori: 'pendaftaran' | 'perawat' | 'dokter';
    poli_id: number | null; // Deprecated but might still exist in DB logic
    dokter_id: number | null;
    is_active: boolean;
    urutan: number;
    poli?: Poli; // Deprecated
    polis?: Poli[]; // New multi relation
    dokter?: Dokter;
}

interface PageProps {
    lokets: MonitorLoket[];
    polis: Poli[];
    dokters: Dokter[];
    flash?: {
        success?: string;
        error?: string;
    };
}

const KATEGORI_CONFIG = {
    pendaftaran: {
        label: 'Pendaftaran',
        color: 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200',
        description: 'Loket ini menampilkan antrian pendaftaran baru. Dapat dikhususkan untuk poli tertentu.'
    },
    perawat: {
        label: 'Perawat',
        color: 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200',
        description: 'Loket ini menampilkan antrian pemeriksaan vital sign/perawat. Dapat dikhususkan untuk poli tertentu.'
    },
    dokter: {
        label: 'Dokter/Bidan',
        color: 'bg-purple-100 text-purple-800 dark:bg-purple-900 dark:text-purple-200',
        description: 'Loket ini menampilkan antrian pemeriksaan dokter. Menampilkan semua pasien untuk dokter ini (Lintas Poli).'
    },
};

export default function LoketIndex() {
    const { lokets, polis, dokters, flash, errors } = usePage().props as unknown as PageProps & { errors?: any };
    
    // Controlled Tab Tabs
    const [activeTab, setActiveTab] = useState<'pendaftaran' | 'perawat' | 'dokter'>('pendaftaran');

    // Modal state
    const [open, setOpen] = useState(false);
    const [editId, setEditId] = useState<number | null>(null);
    const [formData, setFormData] = useState({
        nama: '',
        kategori: 'pendaftaran' as 'pendaftaran' | 'perawat' | 'dokter',
        poli_ids: [] as number[],
        dokter_id: null as number | null,
        urutan: 0,
        is_active: true,
    });

    // Delete modal
    const [deleteOpen, setDeleteOpen] = useState(false);
    const [deleteId, setDeleteId] = useState<number | null>(null);
    const [deleteNama, setDeleteNama] = useState('');

    // Toast notifications
    useEffect(() => {
        if (flash?.success) {
            toast.success(flash.success);
        }
        if (flash?.error) {
            toast.error(flash.error);
        }
    }, [flash]);

    // Group lokets by kategori
    const groupedLokets = lokets.reduce((acc, loket) => {
        if (!acc[loket.kategori]) {
            acc[loket.kategori] = [];
        }
        acc[loket.kategori].push(loket);
        return acc;
    }, {} as Record<string, MonitorLoket[]>);

    const handleOpenCreate = () => {
        setEditId(null);
        setFormData({
            nama: '',
            kategori: 'pendaftaran',
            poli_ids: [],
            dokter_id: null,
            urutan: 0,
            is_active: true,
        });
        setOpen(true);
    };

    const handleOpenEdit = (loket: MonitorLoket) => {
        setEditId(loket.id);

        // Map existing polis to IDs
        const existingPoliIds = loket.polis ? loket.polis.map(p => p.id) : [];
        // Fallback to single poli_id if polis empty (migration support)
        if (existingPoliIds.length === 0 && loket.poli_id) {
            existingPoliIds.push(loket.poli_id);
        }

        setFormData({
            nama: loket.nama,
            kategori: loket.kategori,
            poli_ids: existingPoliIds,
            dokter_id: loket.dokter_id,
            urutan: loket.urutan,
            is_active: loket.is_active,
        });
        setOpen(true);
    };

    const handleSubmit = (e: React.FormEvent) => {
        e.preventDefault();

        if (editId) {
            router.put(route('loket.update', editId), formData, {
                preserveScroll: true,
                onSuccess: () => {
                    setOpen(false);
                },
            });
        } else {
            router.post(route('loket.store'), formData, {
                preserveScroll: true,
                onSuccess: () => {
                    setOpen(false);
                },
            });
        }
    };

    const handleOpenDelete = (loket: MonitorLoket) => {
        setDeleteId(loket.id);
        setDeleteNama(loket.nama);
        setDeleteOpen(true);
    };

    const handleDelete = () => {
        if (!deleteId) return;
        router.delete(route('loket.destroy', deleteId), {
            preserveScroll: true,
            onSuccess: () => {
                setDeleteOpen(false);
                setDeleteId(null);
            },
        });
    };

    const handlePoliToggle = (poliId: number) => {
        setFormData(prev => {
            const currentIds = prev.poli_ids;
            if (currentIds.includes(poliId)) {
                return { ...prev, poli_ids: currentIds.filter(id => id !== poliId) };
            } else {
                return { ...prev, poli_ids: [...currentIds, poliId] };
            }
        });
    };

    const renderLoketCards = (kategoriLokets: MonitorLoket[], kategori: keyof typeof KATEGORI_CONFIG) => {
        const config = KATEGORI_CONFIG[kategori];

        if (kategoriLokets.length === 0) {
            return (
                <Card>
                    <CardContent className="p-8 text-center text-gray-500 dark:text-gray-400">
                        <p>Belum ada loket untuk kategori ini.</p>
                        <p className="text-sm mt-2">Klik tombol "Tambah Loket Baru" untuk membuat loket.</p>
                    </CardContent>
                </Card>
            );
        }

        return (
            <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                {kategoriLokets.map((loket) => (
                    <Card key={loket.id}>
                        <CardHeader className="flex flex-row items-center justify-between pb-2">
                            <CardTitle className="text-xl font-bold">
                                Loket {loket.nama}
                            </CardTitle>
                            <Badge className={config.color}>
                                {config.label}
                            </Badge>
                        </CardHeader>
                        <CardContent>
                            <div className="space-y-2 mb-4">
                                {(loket.polis && loket.polis.length > 0) ? (
                                    <div className="text-sm text-gray-600 dark:text-gray-400">
                                        <span className="font-medium">Poli:</span>
                                        <div className="flex flex-wrap gap-1 mt-1">
                                            {loket.polis.map(p => (
                                                <Badge key={p.id} variant="outline" className="text-xs">
                                                    {p.nama}
                                                </Badge>
                                            ))}
                                        </div>
                                    </div>
                                ) : loket.poli && (
                                    <p className="text-sm text-gray-600 dark:text-gray-400">
                                        <span className="font-medium">Poli:</span> {loket.poli.nama}
                                    </p>
                                )}

                                {loket.dokter && (
                                    <p className="text-sm text-gray-600 dark:text-gray-400">
                                        <span className="font-medium">Dokter:</span> {loket.dokter.nama}
                                    </p>
                                )}
                                <p className="text-sm text-gray-600 dark:text-gray-400">
                                    <span className="font-medium">Urutan:</span> {loket.urutan}
                                </p>
                                <div>
                                    <Badge variant={loket.is_active ? 'default' : 'secondary'}>
                                        {loket.is_active ? 'Aktif' : 'Non-aktif'}
                                    </Badge>
                                </div>
                            </div>

                            <div className="flex gap-2">
                                <Button variant="outline" size="sm" className="flex-1" onClick={() => handleOpenEdit(loket)}>
                                    <Edit className="h-4 w-4 mr-1" />
                                    Edit
                                </Button>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    onClick={() => handleOpenDelete(loket)}
                                    className="text-red-600 hover:text-red-700 dark:text-red-400"
                                >
                                    <Trash2 className="h-4 w-4" />
                                </Button>
                            </div>
                        </CardContent>
                    </Card>
                ))}
            </div>
        );
    };

    return (
        <AppLayout>
            <Head title="Pengaturan Loket Monitor" />

            <div className="p-6 space-y-6">
                {/* Header */}
                <div className="flex justify-between items-center">
                    <div>
                        <h1 className="text-2xl font-bold text-gray-900 dark:text-white">
                            Pengaturan Loket Monitor
                        </h1>
                        <p className="text-gray-600 dark:text-gray-400 mt-1">
                            {KATEGORI_CONFIG[activeTab].description}
                        </p>
                    </div>
                    <Button onClick={handleOpenCreate}>
                        <Plus className="h-4 w-4 mr-2" />
                        Tambah Loket Baru
                    </Button>
                </div>

                {/* Tabs for each category */}
                <Tabs value={activeTab} onValueChange={(v) => setActiveTab(v as any)} className="w-full">
                    <TabsList className="grid w-full grid-cols-3">
                        <TabsTrigger value="pendaftaran">Pendaftaran</TabsTrigger>
                        <TabsTrigger value="perawat">Perawat</TabsTrigger>
                        <TabsTrigger value="dokter">Dokter/Bidan</TabsTrigger>
                    </TabsList>

                    <TabsContent value="pendaftaran" className="space-y-4 mt-6">
                        {renderLoketCards(groupedLokets['pendaftaran'] || [], 'pendaftaran')}
                    </TabsContent>

                    <TabsContent value="perawat" className="space-y-4 mt-6">
                        {renderLoketCards(groupedLokets['perawat'] || [], 'perawat')}
                    </TabsContent>

                    <TabsContent value="dokter" className="space-y-4 mt-6">
                        {renderLoketCards(groupedLokets['dokter'] || [], 'dokter')}
                    </TabsContent>
                </Tabs>
            </div>

            {/* Modal Tambah/Edit */}
            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent className="w-[70vw] !max-w-5xl rounded-lg max-h-[90vh] overflow-y-auto">
                    <DialogHeader>
                        <DialogTitle>{editId ? 'Edit Loket' : 'Tambah Loket Baru'}</DialogTitle>
                    </DialogHeader>
                    <form onSubmit={handleSubmit} className="space-y-4">
                        {/* Nama */}
                        <div>
                            <Label htmlFor="nama">Kode Loket *</Label>
                            <Input
                                id="nama"
                                value={formData.nama}
                                onChange={(e) => setFormData({ ...formData, nama: e.target.value })}
                                placeholder="A, B, C, atau Loket 1"
                                required
                            />
                            <p className="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                Pendaftaran: A, B, C. Perawat/Dokter: Loket 1, Loket 2, dll.
                            </p>
                        </div>

                        {/* Kategori */}
                        <div>
                            <Label htmlFor="kategori">Kategori *</Label>
                            <Select
                                value={formData.kategori}
                                onValueChange={(value) => setFormData({
                                    ...formData,
                                    kategori: value as any,
                                    poli_ids: [],
                                    dokter_id: null
                                })}
                            >
                                <SelectTrigger>
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="pendaftaran">Pendaftaran</SelectItem>
                                    <SelectItem value="perawat">Perawat</SelectItem>
                                    <SelectItem value="dokter">Dokter/Bidan</SelectItem>
                                </SelectContent>
                            </Select>
                            <p className="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                {formData.kategori === 'pendaftaran' && "Pilih poli jika ingin loket ini KHUSUS melayani pendaftaran poli tersebut. Kosongkan jika melayani semua."}
                                {formData.kategori === 'perawat' && "Pilih poli jika ingin loket ini KHUSUS melayani pemeriksaan perawat poli tersebut."}
                                {formData.kategori === 'dokter' && "Pilih Dokter yang bertugas. Loket akan menampilkan semua pasien dokter tersebut dari poli manapun."}
                            </p>
                        </div>

                        {/* Poli (Multiselect logic) */}
                        {formData.kategori === 'pendaftaran' && (
                            <div>
                                <Label className="mb-2 block">Poli (Bisa pilih lebih dari satu)</Label>
                                <div className="border rounded-md p-4 max-h-60 overflow-y-auto grid grid-cols-2 lg:grid-cols-3 gap-2">
                                    {polis.map((poli) => (
                                        <div key={poli.id} className="flex items-center space-x-2">
                                            <Checkbox
                                                id={`poli-${poli.id}`}
                                                checked={formData.poli_ids.includes(poli.id)}
                                                onCheckedChange={() => handlePoliToggle(poli.id)}
                                            />
                                            <Label
                                                htmlFor={`poli-${poli.id}`}
                                                className="cursor-pointer text-sm font-normal"
                                            >
                                                {poli.nama}
                                            </Label>
                                        </div>
                                    ))}
                                </div>
                                <p className="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                    Antrian dari poli yang dipilih akan muncul di loket ini.
                                </p>
                            </div>
                        )}

                        {/* Dokter (only for dokter category) */}
                        {formData.kategori === 'dokter' && (
                            <div>
                                <Label htmlFor="dokter_id">Dokter/Ruangan *</Label>
                                <Select
                                    value={formData.dokter_id?.toString() || 'none'}
                                    onValueChange={(value) => setFormData({ ...formData, dokter_id: value === 'none' ? null : parseInt(value) })}
                                >
                                    <SelectTrigger>
                                        <SelectValue placeholder="Pilih dokter" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="none">-- Tidak ada dokter --</SelectItem>
                                        {dokters.map((dokter) => (
                                            <SelectItem key={dokter.id} value={dokter.id.toString()}>
                                                {dokter.nama}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                <p className="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                    Menampilkan semua pasien untuk dokter ini (Lintas Poli).
                                </p>
                            </div>
                        )}

                        {/* Urutan */}
                        <div>
                            <Label htmlFor="urutan">Urutan Tampil *</Label>
                            <Input
                                id="urutan"
                                type="number"
                                min="0"
                                value={formData.urutan}
                                onChange={(e) => setFormData({ ...formData, urutan: parseInt(e.target.value) })}
                                required
                            />
                        </div>

                        {/* Status */}
                        <div className="flex items-center space-x-2">
                            <Switch
                                id="is_active"
                                checked={formData.is_active}
                                onCheckedChange={(checked) => setFormData({ ...formData, is_active: checked })}
                            />
                            <Label htmlFor="is_active">Aktif</Label>
                        </div>

                        <DialogFooter>
                            <Button type="button" variant="outline" onClick={() => setOpen(false)}>
                                Batal
                            </Button>
                            <Button type="submit">Simpan</Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            {/* Modal Konfirmasi Hapus */}
            <Dialog open={deleteOpen} onOpenChange={setDeleteOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Konfirmasi Hapus</DialogTitle>
                    </DialogHeader>
                    <p className="text-gray-700 dark:text-gray-300">
                        Apakah Anda yakin ingin menonaktifkan loket{' '}
                        <span className="font-semibold">{deleteNama}</span>?
                    </p>
                    <DialogFooter>
                        <Button type="button" variant="outline" onClick={() => setDeleteOpen(false)}>
                            Batal
                        </Button>
                        <Button type="button" variant="destructive" onClick={handleDelete}>
                            Hapus
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </AppLayout>
    );
}
