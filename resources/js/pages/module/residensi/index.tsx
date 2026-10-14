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
import { Plus, BadgeCheck } from "lucide-react";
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

interface Logbook {
  id: number;
  kegiatan: string;
  diverifikasi: boolean;
}

interface Jadwal {
  id: number;
  residen_id: number;
  pembimbing_id: number | null;
  unit: string;
  tanggal: string;
  status: string;
  logbooks: Logbook[];
}

interface PageProps {
  jadwals: { data: Jadwal[] };
  flash?: { success?: string; error?: string };
}

const breadcrumbs: BreadcrumbItem[] = [{ title: "Residensi", href: "/residensi" }];

export default function Index() {
  const { jadwals, flash } = usePage().props as unknown as PageProps;
  const baris = jadwals?.data ?? [];

  const [open, setOpen] = useState(false);
  const [form, setForm] = useState({ residen_id: "", pembimbing_id: "", unit: "", tanggal: "" });

  useEffect(() => {
    if (flash?.success) toast.success(flash.success);
    if (flash?.error) toast.error(flash.error);
  }, [flash]);

  const simpan = (e: React.FormEvent) => {
    e.preventDefault();
    router.post("/residensi", { ...form, residen_id: Number(form.residen_id), pembimbing_id: form.pembimbing_id ? Number(form.pembimbing_id) : null }, {
      preserveScroll: true,
      onSuccess: () => {
        setOpen(false);
        setForm({ residen_id: "", pembimbing_id: "", unit: "", tanggal: "" });
      },
    });
  };

  const verifikasi = (id: number) => {
    router.post(`/residensi/logbook/${id}/verifikasi`, {}, { preserveScroll: true });
  };

  return (
    <AppLayout breadcrumbs={breadcrumbs}>
      <Head title="Residensi" />
      <div className="p-6">
        <Card>
          <CardHeader className="flex flex-row items-center justify-between">
            <CardTitle>Jadwal Residensi</CardTitle>
            <Button onClick={() => setOpen(true)}>
              <Plus className="mr-2 h-4 w-4" /> Tambah Jadwal
            </Button>
          </CardHeader>
          <CardContent>
            {baris.length > 0 ? (
              <Table>
                <TableHeader>
                  <TableRow>
                    <TableHead>Residen</TableHead>
                    <TableHead>Unit</TableHead>
                    <TableHead>Tanggal</TableHead>
                    <TableHead>Status</TableHead>
                    <TableHead>Logbook</TableHead>
                  </TableRow>
                </TableHeader>
                <TableBody>
                  {baris.map((j) => (
                    <TableRow key={j.id}>
                      <TableCell>{j.residen_id}</TableCell>
                      <TableCell>{j.unit}</TableCell>
                      <TableCell>{String(j.tanggal).slice(0, 10)}</TableCell>
                      <TableCell>{j.status}</TableCell>
                      <TableCell>
                        {j.logbooks.length > 0 ? (
                          <div className="space-y-1">
                            {j.logbooks.map((l) => (
                              <div key={l.id} className="flex items-center gap-2 text-sm">
                                <span className="flex-1">{l.kegiatan}</span>
                                {l.diverifikasi ? (
                                  <span className="text-green-600">Terverifikasi</span>
                                ) : (
                                  <Button size="sm" variant="outline" onClick={() => verifikasi(l.id)}>
                                    <BadgeCheck className="mr-1 h-4 w-4" /> Verifikasi
                                  </Button>
                                )}
                              </div>
                            ))}
                          </div>
                        ) : (
                          <span className="text-sm text-muted-foreground">Belum ada logbook.</span>
                        )}
                      </TableCell>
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
            <DialogTitle>Tambah Jadwal</DialogTitle>
          </DialogHeader>
          <form onSubmit={simpan} className="space-y-4">
            <div className="space-y-2">
              <Label>ID Residen *</Label>
              <Input type="number" value={form.residen_id} onChange={(e) => setForm({ ...form, residen_id: e.target.value })} required />
            </div>
            <div className="space-y-2">
              <Label>ID Pembimbing</Label>
              <Input type="number" value={form.pembimbing_id} onChange={(e) => setForm({ ...form, pembimbing_id: e.target.value })} />
            </div>
            <div className="space-y-2">
              <Label>Unit *</Label>
              <Input value={form.unit} onChange={(e) => setForm({ ...form, unit: e.target.value })} required />
            </div>
            <div className="space-y-2">
              <Label>Tanggal *</Label>
              <Input type="date" value={form.tanggal} onChange={(e) => setForm({ ...form, tanggal: e.target.value })} required />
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
