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
  jenis_linen: string;
  qty_kotor: number;
  qty_bersih: number;
  tanggal: string;
  catatan: string | null;
}

interface PageProps {
  daftar: {
    data: Baris[];
    links?: { url: string | null; label: string; active: boolean }[];
  };
  filters?: { q?: string };
  flash?: { success?: string; error?: string };
}

const breadcrumbs: BreadcrumbItem[] = [{ title: "Laundry", href: "/laundry" }];

const kosong = { jenis_linen: "", qty_kotor: 0, qty_bersih: 0, tanggal: "", catatan: "" };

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
    router.get("/laundry", { q }, { preserveState: true });
  };

  const bukaTambah = () => {
    setEditId(null);
    setForm(kosong);
    setOpen(true);
  };

  const bukaEdit = (r: Baris) => {
    setEditId(r.id);
    setForm({
      jenis_linen: r.jenis_linen,
      qty_kotor: r.qty_kotor,
      qty_bersih: r.qty_bersih,
      tanggal: r.tanggal ? String(r.tanggal).slice(0, 10) : "",
      catatan: r.catatan ?? "",
    });
    setOpen(true);
  };

  const simpan = (e: React.FormEvent) => {
    e.preventDefault();
    const payload = { ...form, catatan: form.catatan || null };
    if (editId) {
      router.put(`/laundry/${editId}`, payload, { preserveScroll: true, onSuccess: () => setOpen(false) });
    } else {
      router.post("/laundry", payload, { preserveScroll: true, onSuccess: () => setOpen(false) });
    }
  };

  const jalankanHapus = () => {
    if (!hapus) return;
    router.delete(`/laundry/${hapus.id}`, { preserveScroll: true });
    setHapus(null);
  };

  return (
    <AppLayout breadcrumbs={breadcrumbs}>
      <Head title="Laundry" />
      <div className="p-6">
        <Card>
          <CardHeader className="flex flex-row items-center justify-between">
            <CardTitle>Arus Linen Laundry</CardTitle>
            <div className="flex items-center gap-2">
              <form onSubmit={cari} className="relative">
                <Search className="absolute left-2 top-2.5 h-4 w-4 text-gray-400" />
                <Input placeholder="Cari linen..." value={q} onChange={(e) => setQ(e.target.value)} className="w-48 pl-8" />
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
                  <TableHead>Jenis Linen</TableHead>
                  <TableHead className="text-right">Kotor</TableHead>
                  <TableHead className="text-right">Bersih</TableHead>
                  <TableHead>Tanggal</TableHead>
                  <TableHead className="w-32 text-right">Aksi</TableHead>
                </TableRow>
              </TableHeader>
              <TableBody>
                {baris.length ? baris.map((r) => (
                  <TableRow key={r.id}>
                    <TableCell>{r.jenis_linen}</TableCell>
                    <TableCell className="text-right">{r.qty_kotor}</TableCell>
                    <TableCell className="text-right">{r.qty_bersih}</TableCell>
                    <TableCell>{String(r.tanggal).slice(0, 10)}</TableCell>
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
            <DialogTitle>{editId ? "Edit Catatan" : "Tambah Catatan"}</DialogTitle>
          </DialogHeader>
          <form onSubmit={simpan} className="space-y-4">
            <Input placeholder="Jenis linen" value={form.jenis_linen} onChange={(e) => setForm({ ...form, jenis_linen: e.target.value })} required maxLength={80} />
            <div className="grid grid-cols-3 gap-4">
              <Input type="number" min={0} placeholder="Kotor" value={form.qty_kotor} onChange={(e) => setForm({ ...form, qty_kotor: Number(e.target.value) })} />
              <Input type="number" min={0} placeholder="Bersih" value={form.qty_bersih} onChange={(e) => setForm({ ...form, qty_bersih: Number(e.target.value) })} />
              <Input type="date" value={form.tanggal} onChange={(e) => setForm({ ...form, tanggal: e.target.value })} required />
            </div>
            <Input placeholder="Catatan (opsional)" value={form.catatan} onChange={(e) => setForm({ ...form, catatan: e.target.value })} />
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
          <p>Yakin ingin menghapus catatan <span className="font-semibold">{hapus?.jenis_linen}</span>?</p>
          <DialogFooter>
            <Button type="button" variant="outline" onClick={() => setHapus(null)}>Batal</Button>
            <Button type="button" variant="destructive" onClick={jalankanHapus}>Hapus</Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>
    </AppLayout>
  );
}
