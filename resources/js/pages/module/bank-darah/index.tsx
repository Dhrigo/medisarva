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
  golongan: string;
  rhesus: string;
  komponen: string;
  jumlah_kantong: number;
  kedaluwarsa: string | null;
}

interface PageProps {
  daftar: {
    data: Baris[];
    links?: { url: string | null; label: string; active: boolean }[];
  };
  filters?: { q?: string };
  flash?: { success?: string; error?: string };
}

const breadcrumbs: BreadcrumbItem[] = [{ title: "Bank Darah", href: "/bank-darah" }];

const selectCls =
  "flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm";

const kosong = { golongan: "A", rhesus: "+", komponen: "WB", jumlah_kantong: 0, kedaluwarsa: "" };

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
    router.get("/bank-darah", { q }, { preserveState: true });
  };

  const bukaTambah = () => {
    setEditId(null);
    setForm(kosong);
    setOpen(true);
  };

  const bukaEdit = (r: Baris) => {
    setEditId(r.id);
    setForm({
      golongan: r.golongan,
      rhesus: r.rhesus,
      komponen: r.komponen,
      jumlah_kantong: r.jumlah_kantong,
      kedaluwarsa: r.kedaluwarsa ?? "",
    });
    setOpen(true);
  };

  const simpan = (e: React.FormEvent) => {
    e.preventDefault();
    const payload = { ...form, kedaluwarsa: form.kedaluwarsa || null };
    if (editId) {
      router.put(`/bank-darah/${editId}`, payload, { preserveScroll: true, onSuccess: () => setOpen(false) });
    } else {
      router.post("/bank-darah", payload, { preserveScroll: true, onSuccess: () => setOpen(false) });
    }
  };

  const jalankanHapus = () => {
    if (!hapus) return;
    router.delete(`/bank-darah/${hapus.id}`, { preserveScroll: true });
    setHapus(null);
  };

  return (
    <AppLayout breadcrumbs={breadcrumbs}>
      <Head title="Bank Darah" />
      <div className="p-6">
        <Card>
          <CardHeader className="flex flex-row items-center justify-between">
            <CardTitle>Stok Bank Darah</CardTitle>
            <div className="flex items-center gap-2">
              <form onSubmit={cari} className="relative">
                <Search className="absolute left-2 top-2.5 h-4 w-4 text-gray-400" />
                <Input placeholder="Cari golongan/komponen..." value={q} onChange={(e) => setQ(e.target.value)} className="w-56 pl-8" />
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
                  <TableHead>Golongan</TableHead>
                  <TableHead>Rhesus</TableHead>
                  <TableHead>Komponen</TableHead>
                  <TableHead className="text-right">Kantong</TableHead>
                  <TableHead>Kedaluwarsa</TableHead>
                  <TableHead className="w-32 text-right">Aksi</TableHead>
                </TableRow>
              </TableHeader>
              <TableBody>
                {baris.length ? baris.map((r) => (
                  <TableRow key={r.id}>
                    <TableCell>{r.golongan}</TableCell>
                    <TableCell>{r.rhesus}</TableCell>
                    <TableCell>{r.komponen}</TableCell>
                    <TableCell className="text-right">{r.jumlah_kantong}</TableCell>
                    <TableCell>{r.kedaluwarsa ?? "-"}</TableCell>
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
                    <TableCell colSpan={6} className="text-center">Tidak ada data.</TableCell>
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
            <DialogTitle>{editId ? "Edit Stok" : "Tambah Stok"}</DialogTitle>
          </DialogHeader>
          <form onSubmit={simpan} className="space-y-4">
            <div className="grid grid-cols-2 gap-4">
              <select className={selectCls} value={form.golongan} onChange={(e) => setForm({ ...form, golongan: e.target.value })} required>
                {["A", "B", "AB", "O"].map((g) => <option key={g} value={g}>{g}</option>)}
              </select>
              <select className={selectCls} value={form.rhesus} onChange={(e) => setForm({ ...form, rhesus: e.target.value })} required>
                {["+", "-"].map((r) => <option key={r} value={r}>{r}</option>)}
              </select>
            </div>
            <Input placeholder="Komponen (WB/PRC/TC/FFP)" value={form.komponen} onChange={(e) => setForm({ ...form, komponen: e.target.value })} required maxLength={40} />
            <div className="grid grid-cols-2 gap-4">
              <Input type="number" min={0} placeholder="Jumlah kantong" value={form.jumlah_kantong} onChange={(e) => setForm({ ...form, jumlah_kantong: Number(e.target.value) })} />
              <Input type="date" value={form.kedaluwarsa} onChange={(e) => setForm({ ...form, kedaluwarsa: e.target.value })} />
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
          <p>Yakin ingin menghapus stok <span className="font-semibold">{hapus?.golongan}{hapus?.rhesus} {hapus?.komponen}</span>?</p>
          <DialogFooter>
            <Button type="button" variant="outline" onClick={() => setHapus(null)}>Batal</Button>
            <Button type="button" variant="destructive" onClick={jalankanHapus}>Hapus</Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>
    </AppLayout>
  );
}
