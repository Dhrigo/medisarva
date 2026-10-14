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
  nama_paket: string;
  jenis: string | null;
  status: string;
  tanggal_status: string | null;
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

const breadcrumbs: BreadcrumbItem[] = [{ title: "CSSD", href: "/cssd" }];

const selectCls =
  "flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm";

const STATUS = ["kotor", "cuci", "steril", "distribusi", "rusak"];

const kosong = { nama_paket: "", jenis: "", status: "kotor", tanggal_status: "", catatan: "" };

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
    router.get("/cssd", { q }, { preserveState: true });
  };

  const bukaTambah = () => {
    setEditId(null);
    setForm(kosong);
    setOpen(true);
  };

  const bukaEdit = (r: Baris) => {
    setEditId(r.id);
    setForm({
      nama_paket: r.nama_paket,
      jenis: r.jenis ?? "",
      status: r.status,
      tanggal_status: r.tanggal_status ?? "",
      catatan: r.catatan ?? "",
    });
    setOpen(true);
  };

  const simpan = (e: React.FormEvent) => {
    e.preventDefault();
    const payload = {
      nama_paket: form.nama_paket,
      jenis: form.jenis || null,
      status: form.status,
      tanggal_status: form.tanggal_status || null,
      catatan: form.catatan || null,
    };
    if (editId) {
      router.put(`/cssd/${editId}`, payload, { preserveScroll: true, onSuccess: () => setOpen(false) });
    } else {
      router.post("/cssd", payload, { preserveScroll: true, onSuccess: () => setOpen(false) });
    }
  };

  const jalankanHapus = () => {
    if (!hapus) return;
    router.delete(`/cssd/${hapus.id}`, { preserveScroll: true });
    setHapus(null);
  };

  return (
    <AppLayout breadcrumbs={breadcrumbs}>
      <Head title="CSSD" />
      <div className="p-6">
        <Card>
          <CardHeader className="flex flex-row items-center justify-between">
            <CardTitle>Paket Steril CSSD</CardTitle>
            <div className="flex items-center gap-2">
              <form onSubmit={cari} className="relative">
                <Search className="absolute left-2 top-2.5 h-4 w-4 text-gray-400" />
                <Input placeholder="Cari paket..." value={q} onChange={(e) => setQ(e.target.value)} className="w-48 pl-8" />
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
                  <TableHead>Paket</TableHead>
                  <TableHead>Jenis</TableHead>
                  <TableHead>Status</TableHead>
                  <TableHead>Tgl. Status</TableHead>
                  <TableHead className="w-32 text-right">Aksi</TableHead>
                </TableRow>
              </TableHeader>
              <TableBody>
                {baris.length ? baris.map((r) => (
                  <TableRow key={r.id}>
                    <TableCell>{r.nama_paket}</TableCell>
                    <TableCell>{r.jenis ?? "-"}</TableCell>
                    <TableCell>{r.status}</TableCell>
                    <TableCell>{r.tanggal_status ?? "-"}</TableCell>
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
            <DialogTitle>{editId ? "Edit Paket" : "Tambah Paket"}</DialogTitle>
          </DialogHeader>
          <form onSubmit={simpan} className="space-y-4">
            <Input placeholder="Nama paket" value={form.nama_paket} onChange={(e) => setForm({ ...form, nama_paket: e.target.value })} required maxLength={120} />
            <Input placeholder="Jenis (opsional)" value={form.jenis} onChange={(e) => setForm({ ...form, jenis: e.target.value })} maxLength={40} />
            <div className="grid grid-cols-2 gap-4">
              <select className={selectCls} value={form.status} onChange={(e) => setForm({ ...form, status: e.target.value })} required>
                {STATUS.map((s) => <option key={s} value={s}>{s}</option>)}
              </select>
              <Input type="date" value={form.tanggal_status} onChange={(e) => setForm({ ...form, tanggal_status: e.target.value })} />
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
          <p>Yakin ingin menghapus paket <span className="font-semibold">{hapus?.nama_paket}</span>?</p>
          <DialogFooter>
            <Button type="button" variant="outline" onClick={() => setHapus(null)}>Batal</Button>
            <Button type="button" variant="destructive" onClick={jalankanHapus}>Hapus</Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>
    </AppLayout>
  );
}
