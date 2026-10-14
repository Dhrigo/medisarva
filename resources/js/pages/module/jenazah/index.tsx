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
import { Plus, Pencil, Trash2, Search, LogOut } from "lucide-react";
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
  nama: string;
  no_rm: string | null;
  tanggal_masuk: string;
  status: string;
  penanggung_jawab: string | null;
}

interface PageProps {
  daftar: {
    data: Baris[];
    links?: { url: string | null; label: string; active: boolean }[];
  };
  filters?: { q?: string };
  flash?: { success?: string; error?: string };
}

const breadcrumbs: BreadcrumbItem[] = [{ title: "Kamar Jenazah", href: "/jenazah" }];

const selectCls =
  "flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm";

const kosong = { nama: "", no_rm: "", tanggal_masuk: "", status: "dititip", penanggung_jawab: "" };

export default function Index() {
  const { daftar, filters, flash } = usePage().props as unknown as PageProps;
  const baris = daftar?.data ?? [];

  const [q, setQ] = useState(filters?.q ?? "");
  const [open, setOpen] = useState(false);
  const [editId, setEditId] = useState<number | null>(null);
  const [form, setForm] = useState(kosong);
  const [hapus, setHapus] = useState<Baris | null>(null);
  const [keluar, setKeluar] = useState<Baris | null>(null);
  const [statusKeluar, setStatusKeluar] = useState("diambil");

  useEffect(() => {
    if (flash?.success) toast.success(flash.success);
    if (flash?.error) toast.error(flash.error);
  }, [flash]);

  const cari = (e: React.FormEvent) => {
    e.preventDefault();
    router.get("/jenazah", { q }, { preserveState: true });
  };

  const bukaTambah = () => {
    setEditId(null);
    setForm(kosong);
    setOpen(true);
  };

  const bukaEdit = (r: Baris) => {
    setEditId(r.id);
    setForm({
      nama: r.nama,
      no_rm: r.no_rm ?? "",
      tanggal_masuk: r.tanggal_masuk ? r.tanggal_masuk.slice(0, 16) : "",
      status: r.status,
      penanggung_jawab: r.penanggung_jawab ?? "",
    });
    setOpen(true);
  };

  const simpan = (e: React.FormEvent) => {
    e.preventDefault();
    const payload = {
      nama: form.nama,
      no_rm: form.no_rm || null,
      tanggal_masuk: form.tanggal_masuk,
      status: form.status,
      penanggung_jawab: form.penanggung_jawab || null,
    };
    if (editId) {
      router.put(`/jenazah/${editId}`, payload, { preserveScroll: true, onSuccess: () => setOpen(false) });
    } else {
      router.post("/jenazah", payload, { preserveScroll: true, onSuccess: () => setOpen(false) });
    }
  };

  const jalankanHapus = () => {
    if (!hapus) return;
    router.delete(`/jenazah/${hapus.id}`, { preserveScroll: true });
    setHapus(null);
  };

  const jalankanKeluar = () => {
    if (!keluar) return;
    router.post(`/jenazah/${keluar.id}/keluar`, { status: statusKeluar }, {
      preserveScroll: true,
      onSuccess: () => setKeluar(null),
    });
  };

  return (
    <AppLayout breadcrumbs={breadcrumbs}>
      <Head title="Kamar Jenazah" />
      <div className="p-6">
        <Card>
          <CardHeader className="flex flex-row items-center justify-between">
            <CardTitle>Penitipan Jenazah</CardTitle>
            <div className="flex items-center gap-2">
              <form onSubmit={cari} className="relative">
                <Search className="absolute left-2 top-2.5 h-4 w-4 text-gray-400" />
                <Input placeholder="Cari nama/No. RM..." value={q} onChange={(e) => setQ(e.target.value)} className="w-52 pl-8" />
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
                  <TableHead>Nama</TableHead>
                  <TableHead>No. RM</TableHead>
                  <TableHead>Masuk</TableHead>
                  <TableHead>Status</TableHead>
                  <TableHead>Penanggung Jawab</TableHead>
                  <TableHead className="w-40 text-right">Aksi</TableHead>
                </TableRow>
              </TableHeader>
              <TableBody>
                {baris.length ? baris.map((r) => (
                  <TableRow key={r.id}>
                    <TableCell>{r.nama}</TableCell>
                    <TableCell>{r.no_rm ?? "-"}</TableCell>
                    <TableCell>{r.tanggal_masuk}</TableCell>
                    <TableCell>{r.status}</TableCell>
                    <TableCell>{r.penanggung_jawab ?? "-"}</TableCell>
                    <TableCell className="space-x-2 text-right">
                      {r.status === "dititip" && (
                        <Button size="sm" variant="secondary" onClick={() => { setKeluar(r); setStatusKeluar("diambil"); }}>
                          <LogOut className="h-4 w-4" />
                        </Button>
                      )}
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
            <DialogTitle>{editId ? "Edit Penitipan" : "Tambah Penitipan"}</DialogTitle>
          </DialogHeader>
          <form onSubmit={simpan} className="space-y-4">
            <Input placeholder="Nama" value={form.nama} onChange={(e) => setForm({ ...form, nama: e.target.value })} required maxLength={150} />
            <div className="grid grid-cols-2 gap-4">
              <Input placeholder="No. RM (opsional)" value={form.no_rm} onChange={(e) => setForm({ ...form, no_rm: e.target.value })} maxLength={20} />
              <Input type="datetime-local" value={form.tanggal_masuk} onChange={(e) => setForm({ ...form, tanggal_masuk: e.target.value })} required />
            </div>
            <div className="grid grid-cols-2 gap-4">
              <select className={selectCls} value={form.status} onChange={(e) => setForm({ ...form, status: e.target.value })} required>
                {["dititip", "diambil", "dimakamkan"].map((s) => <option key={s} value={s}>{s}</option>)}
              </select>
              <Input placeholder="Penanggung jawab" value={form.penanggung_jawab} onChange={(e) => setForm({ ...form, penanggung_jawab: e.target.value })} maxLength={150} />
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
          <p>Yakin ingin menghapus data <span className="font-semibold">{hapus?.nama}</span>?</p>
          <DialogFooter>
            <Button type="button" variant="outline" onClick={() => setHapus(null)}>Batal</Button>
            <Button type="button" variant="destructive" onClick={jalankanHapus}>Hapus</Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>

      <Dialog open={!!keluar} onOpenChange={() => setKeluar(null)}>
        <DialogContent>
          <DialogHeader><DialogTitle>Keluarkan Jenazah</DialogTitle></DialogHeader>
          <p>Catat <span className="font-semibold">{keluar?.nama}</span> sebagai:</p>
          <select className={selectCls} value={statusKeluar} onChange={(e) => setStatusKeluar(e.target.value)}>
            <option value="diambil">diambil</option>
            <option value="dimakamkan">dimakamkan</option>
          </select>
          <DialogFooter>
            <Button type="button" variant="outline" onClick={() => setKeluar(null)}>Batal</Button>
            <Button type="button" onClick={jalankanKeluar}>Keluarkan</Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>
    </AppLayout>
  );
}
