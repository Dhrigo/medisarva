"use client";

import { useEffect, useState } from "react";
import { Head, router, usePage } from "@inertiajs/react";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from "@/components/ui/table";
import { Plus, Pencil, Trash2, Search } from "lucide-react";
import AppLayout from "@/layouts/app-layout";
import {
  Dialog,
  DialogContent,
  DialogHeader,
  DialogTitle,
  DialogFooter,
} from "@/components/ui/dialog";
import { Input } from "@/components/ui/input";
import { toast } from "sonner";
import { type BreadcrumbItem } from "@/types";

interface Baris {
  id: number;
  nopol: string;
  supir: string | null;
  status: string;
  tarif_per_km: number;
}

interface PageProps {
  daftar: {
    data: Baris[];
    links?: { url: string | null; label: string; active: boolean }[];
  };
  filters?: { q?: string };
  flash?: { success?: string; error?: string };
}

const breadcrumbs: BreadcrumbItem[] = [{ title: "Ambulance", href: "/ambulance" }];

const selectCls =
  "flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm";

const kosong = { nopol: "", supir: "", status: "siaga", tarif_per_km: 0 };

export default function Index() {
  const { daftar, filters, flash } = usePage().props as unknown as PageProps;
  const baris = daftar?.data ?? [];

  const [q, setQ] = useState(filters?.q ?? "");
  const [open, setOpen] = useState(false);
  const [editId, setEditId] = useState<number | null>(null);
  const [form, setForm] = useState(kosong);
  const [hapus, setHapus] = useState<Baris | null>(null);

  useEffect(() => {
    if (flash?.success) toast.success(flash.success);
    if (flash?.error) toast.error(flash.error);
  }, [flash]);

  const cari = (e: React.FormEvent) => {
    e.preventDefault();
    router.get("/ambulance", { q }, { preserveState: true });
  };

  const bukaTambah = () => {
    setEditId(null);
    setForm(kosong);
    setOpen(true);
  };

  const bukaEdit = (r: Baris) => {
    setEditId(r.id);
    setForm({ nopol: r.nopol, supir: r.supir ?? "", status: r.status, tarif_per_km: Number(r.tarif_per_km) });
    setOpen(true);
  };

  const simpan = (e: React.FormEvent) => {
    e.preventDefault();
    const payload = { ...form, supir: form.supir || null };
    if (editId) {
      router.put(`/ambulance/${editId}`, payload, { preserveScroll: true, onSuccess: () => setOpen(false) });
    } else {
      router.post("/ambulance", payload, { preserveScroll: true, onSuccess: () => setOpen(false) });
    }
  };

  const jalankanHapus = () => {
    if (!hapus) return;
    router.delete(`/ambulance/${hapus.id}`, { preserveScroll: true });
    setHapus(null);
  };

  return (
    <AppLayout breadcrumbs={breadcrumbs}>
      <Head title="Ambulance" />
      <div className="p-6">
        <Card>
          <CardHeader className="flex flex-row items-center justify-between">
            <CardTitle>Armada Ambulance</CardTitle>
            <div className="flex items-center gap-2">
              <form onSubmit={cari} className="relative">
                <Search className="absolute left-2 top-2.5 h-4 w-4 text-gray-400" />
                <Input placeholder="Cari nopol/supir..." value={q} onChange={(e) => setQ(e.target.value)} className="w-52 pl-8" />
              </form>
              <Button onClick={bukaTambah}>
                <Plus className="mr-2 h-4 w-4" /> Tambah
              </Button>
            </div>
          </CardHeader>
          <CardContent>
            <Table>
              <TableHeader>
                <TableRow>
                  <TableHead>Nopol</TableHead>
                  <TableHead>Supir</TableHead>
                  <TableHead>Status</TableHead>
                  <TableHead className="text-right">Tarif/km</TableHead>
                  <TableHead className="w-32 text-right">Aksi</TableHead>
                </TableRow>
              </TableHeader>
              <TableBody>
                {baris.length ? baris.map((r) => (
                  <TableRow key={r.id}>
                    <TableCell>{r.nopol}</TableCell>
                    <TableCell>{r.supir ?? "-"}</TableCell>
                    <TableCell>{r.status}</TableCell>
                    <TableCell className="text-right">{Number(r.tarif_per_km).toLocaleString("id-ID")}</TableCell>
                    <TableCell className="space-x-2 text-right">
                      <Button size="sm" variant="outline" onClick={() => bukaEdit(r)}>
                        <Pencil className="h-4 w-4" />
                      </Button>
                      <Button size="sm" variant="destructive" onClick={() => setHapus(r)}>
                        <Trash2 className="h-4 w-4" />
                      </Button>
                    </TableCell>
                  </TableRow>
                )) : (
                  <TableRow>
                    <TableCell colSpan={5} className="text-center">Tidak ada data.</TableCell>
                  </TableRow>
                )}
              </TableBody>
            </Table>
            {daftar?.links && daftar.links.length > 3 && (
              <div className="mt-4 flex flex-wrap gap-1">
                {daftar.links.map((l, i) => (
                  <Button key={i} size="sm" variant={l.active ? "default" : "outline"} disabled={!l.url}
                    onClick={() => l.url && router.get(l.url, {}, { preserveState: true })}>
                    <span dangerouslySetInnerHTML={{ __html: l.label }} />
                  </Button>
                ))}
              </div>
            )}
          </CardContent>
        </Card>
      </div>

      <Dialog open={open} onOpenChange={setOpen}>
        <DialogContent>
          <DialogHeader>
            <DialogTitle>{editId ? "Edit Armada" : "Tambah Armada"}</DialogTitle>
          </DialogHeader>
          <form onSubmit={simpan} className="space-y-4">
            <Input placeholder="Nomor polisi" value={form.nopol} onChange={(e) => setForm({ ...form, nopol: e.target.value })} required maxLength={15} />
            <Input placeholder="Supir (opsional)" value={form.supir} onChange={(e) => setForm({ ...form, supir: e.target.value })} maxLength={120} />
            <div className="grid grid-cols-2 gap-4">
              <select className={selectCls} value={form.status} onChange={(e) => setForm({ ...form, status: e.target.value })} required>
                {["siaga", "jalan", "bengkel"].map((s) => <option key={s} value={s}>{s}</option>)}
              </select>
              <Input type="number" min={0} step="0.01" placeholder="Tarif per km" value={form.tarif_per_km} onChange={(e) => setForm({ ...form, tarif_per_km: Number(e.target.value) })} />
            </div>
            <DialogFooter>
              <Button type="button" variant="outline" onClick={() => setOpen(false)}>Batal</Button>
              <Button type="submit">Simpan</Button>
            </DialogFooter>
          </form>
        </DialogContent>
      </Dialog>

      <Dialog open={!!hapus} onOpenChange={() => setHapus(null)}>
        <DialogContent>
          <DialogHeader><DialogTitle>Konfirmasi Hapus</DialogTitle></DialogHeader>
          <p>Yakin ingin menghapus armada <span className="font-semibold">{hapus?.nopol}</span>?</p>
          <DialogFooter>
            <Button type="button" variant="outline" onClick={() => setHapus(null)}>Batal</Button>
            <Button type="button" variant="destructive" onClick={jalankanHapus}>Hapus</Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>
    </AppLayout>
  );
}
