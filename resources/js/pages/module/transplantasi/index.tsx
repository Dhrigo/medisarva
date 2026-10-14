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
import { Plus, Shuffle } from "lucide-react";
import AppLayout from "@/layouts/app-layout";
import {
  Dialog,
  DialogContent,
  DialogHeader,
  DialogTitle,
  DialogFooter,
} from "@/components/ui/dialog";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { toast } from "sonner";
import { type BreadcrumbItem } from "@/types";

interface Antrean {
  id: number;
  pasien_id: number;
  organ: string;
  gol_darah: string | null;
  tanggal_daftar: string;
  status: string;
  prioritas: number;
}

interface PageProps {
  antreans: { data: Antrean[] };
  flash?: { success?: string; error?: string };
}

const breadcrumbs: BreadcrumbItem[] = [{ title: "Transplantasi", href: "/transplantasi" }];

export default function Index() {
  const { antreans, flash } = usePage().props as unknown as PageProps;
  const baris = antreans?.data ?? [];

  const [open, setOpen] = useState(false);
  const [form, setForm] = useState({ pasien_id: "", organ: "ginjal", gol_darah: "", tanggal_daftar: "", prioritas: "0" });
  const [cocok, setCocok] = useState({ organ: "ginjal", gol_darah: "" });

  useEffect(() => {
    if (flash?.success) toast.success(flash.success);
    if (flash?.error) toast.error(flash.error);
  }, [flash]);

  const simpan = (e: React.FormEvent) => {
    e.preventDefault();
    router.post("/transplantasi", { ...form, pasien_id: Number(form.pasien_id), prioritas: Number(form.prioritas), gol_darah: form.gol_darah || null }, {
      preserveScroll: true,
      onSuccess: () => {
        setOpen(false);
        setForm({ pasien_id: "", organ: "ginjal", gol_darah: "", tanggal_daftar: "", prioritas: "0" });
      },
    });
  };

  const jalankanCocokkan = (e: React.FormEvent) => {
    e.preventDefault();
    router.post("/transplantasi/cocokkan", { organ: cocok.organ, gol_darah: cocok.gol_darah || null }, { preserveScroll: true });
  };

  return (
    <AppLayout breadcrumbs={breadcrumbs}>
      <Head title="Transplantasi" />
      <div className="p-6">
        <Card>
          <CardHeader className="flex flex-row items-center justify-between">
            <CardTitle>Antrean Transplantasi</CardTitle>
            <Button onClick={() => setOpen(true)}>
              <Plus className="mr-2 h-4 w-4" /> Tambah Antrean
            </Button>
          </CardHeader>
          <CardContent className="space-y-4">
            <form onSubmit={jalankanCocokkan} className="flex flex-wrap items-end gap-2 rounded-md border p-3">
              <div className="space-y-1">
                <Label>Organ</Label>
                <Input value={cocok.organ} onChange={(e) => setCocok({ ...cocok, organ: e.target.value })} className="w-40" />
              </div>
              <div className="space-y-1">
                <Label>Gol. Darah</Label>
                <Input value={cocok.gol_darah} onChange={(e) => setCocok({ ...cocok, gol_darah: e.target.value })} className="w-28" />
              </div>
              <Button type="submit">
                <Shuffle className="mr-2 h-4 w-4" /> Cocokkan
              </Button>
            </form>

            {baris.length > 0 ? (
              <Table>
                <TableHeader>
                  <TableRow>
                    <TableHead>Pasien</TableHead>
                    <TableHead>Organ</TableHead>
                    <TableHead>Gol. Darah</TableHead>
                    <TableHead>Tgl Daftar</TableHead>
                    <TableHead>Prioritas</TableHead>
                    <TableHead>Status</TableHead>
                  </TableRow>
                </TableHeader>
                <TableBody>
                  {baris.map((a) => (
                    <TableRow key={a.id}>
                      <TableCell>{a.pasien_id}</TableCell>
                      <TableCell>{a.organ}</TableCell>
                      <TableCell>{a.gol_darah ?? "-"}</TableCell>
                      <TableCell>{String(a.tanggal_daftar).slice(0, 10)}</TableCell>
                      <TableCell>{a.prioritas}</TableCell>
                      <TableCell>{a.status}</TableCell>
                    </TableRow>
                  ))}
                </TableBody>
              </Table>
            ) : (
              <div className="rounded-md border border-dashed p-8 text-center text-sm text-muted-foreground">
                Tidak ada data.
              </div>
            )}
          </CardContent>
        </Card>
      </div>

      <Dialog open={open} onOpenChange={setOpen}>
        <DialogContent>
          <DialogHeader>
            <DialogTitle>Tambah Antrean</DialogTitle>
          </DialogHeader>
          <form onSubmit={simpan} className="space-y-4">
            <div className="space-y-2">
              <Label>ID Pasien *</Label>
              <Input type="number" value={form.pasien_id} onChange={(e) => setForm({ ...form, pasien_id: e.target.value })} required />
            </div>
            <div className="space-y-2">
              <Label>Organ *</Label>
              <Input value={form.organ} onChange={(e) => setForm({ ...form, organ: e.target.value })} required />
            </div>
            <div className="space-y-2">
              <Label>Gol. Darah</Label>
              <Input value={form.gol_darah} onChange={(e) => setForm({ ...form, gol_darah: e.target.value })} />
            </div>
            <div className="space-y-2">
              <Label>Tanggal Daftar *</Label>
              <Input type="date" value={form.tanggal_daftar} onChange={(e) => setForm({ ...form, tanggal_daftar: e.target.value })} required />
            </div>
            <div className="space-y-2">
              <Label>Prioritas</Label>
              <Input type="number" value={form.prioritas} onChange={(e) => setForm({ ...form, prioritas: e.target.value })} />
            </div>
            <DialogFooter>
              <Button type="button" variant="outline" onClick={() => setOpen(false)}>Batal</Button>
              <Button type="submit">Simpan</Button>
            </DialogFooter>
          </form>
        </DialogContent>
      </Dialog>
    </AppLayout>
  );
}
