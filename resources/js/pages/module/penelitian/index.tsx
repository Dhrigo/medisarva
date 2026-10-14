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
import { Plus } from "lucide-react";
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
import { Textarea } from "@/components/ui/textarea";
import { toast } from "sonner";
import { type BreadcrumbItem } from "@/types";

interface Penelitian {
  id: number;
  judul: string;
  ketua_id: number | null;
  status: string;
  tanggal_mulai: string | null;
  tanggal_selesai: string | null;
}

interface PageProps {
  penelitians: { data: Penelitian[] };
  flash?: { success?: string; error?: string };
}

const breadcrumbs: BreadcrumbItem[] = [{ title: "Penelitian", href: "/penelitian" }];

export default function Index() {
  const { penelitians, flash } = usePage().props as unknown as PageProps;
  const baris = penelitians?.data ?? [];

  const [open, setOpen] = useState(false);
  const [judul, setJudul] = useState("");
  const [catatan, setCatatan] = useState("");
  const [statusId, setStatusId] = useState<number | null>(null);
  const [statusBaru, setStatusBaru] = useState("berjalan");
  const [tanggalSelesai, setTanggalSelesai] = useState("");

  useEffect(() => {
    if (flash?.success) toast.success(flash.success);
    if (flash?.error) toast.error(flash.error);
  }, [flash]);

  const simpan = (e: React.FormEvent) => {
    e.preventDefault();
    router.post("/penelitian", { judul, catatan }, {
      preserveScroll: true,
      onSuccess: () => {
        setOpen(false);
        setJudul("");
        setCatatan("");
      },
    });
  };

  const ubahStatus = (id: number) => {
    router.post(`/penelitian/${id}/status`, { status: statusBaru, tanggal_selesai: tanggalSelesai || null }, { preserveScroll: true });
    setStatusId(null);
  };

  return (
    <AppLayout breadcrumbs={breadcrumbs}>
      <Head title="Penelitian" />
      <div className="p-6">
        <Card>
          <CardHeader className="flex flex-row items-center justify-between">
            <CardTitle>Penelitian</CardTitle>
            <Button onClick={() => setOpen(true)}>
              <Plus className="mr-2 h-4 w-4" /> Tambah Penelitian
            </Button>
          </CardHeader>
          <CardContent>
            {baris.length > 0 ? (
              <Table>
                <TableHeader>
                  <TableRow>
                    <TableHead>Judul</TableHead>
                    <TableHead>Status</TableHead>
                    <TableHead>Tgl Selesai</TableHead>
                    <TableHead>Aksi</TableHead>
                  </TableRow>
                </TableHeader>
                <TableBody>
                  {baris.map((p) => (
                    <TableRow key={p.id}>
                      <TableCell>{p.judul}</TableCell>
                      <TableCell>{p.status}</TableCell>
                      <TableCell>{p.tanggal_selesai ? String(p.tanggal_selesai).slice(0, 10) : "-"}</TableCell>
                      <TableCell>
                        {statusId === p.id ? (
                          <div className="flex items-center gap-2">
                            <Input value={statusBaru} onChange={(e) => setStatusBaru(e.target.value)} className="w-28" />
                            <Input type="date" value={tanggalSelesai} onChange={(e) => setTanggalSelesai(e.target.value)} className="w-40" />
                            <Button size="sm" onClick={() => ubahStatus(p.id)}>Kirim</Button>
                          </div>
                        ) : (
                          <Button size="sm" variant="outline" onClick={() => { setStatusId(p.id); setStatusBaru("berjalan"); setTanggalSelesai(""); }}>
                            Ubah Status
                          </Button>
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
            <DialogTitle>Tambah Penelitian</DialogTitle>
          </DialogHeader>
          <form onSubmit={simpan} className="space-y-4">
            <div className="space-y-2">
              <Label>Judul *</Label>
              <Input value={judul} onChange={(e) => setJudul(e.target.value)} required />
            </div>
            <div className="space-y-2">
              <Label>Catatan</Label>
              <Textarea value={catatan} onChange={(e) => setCatatan(e.target.value)} rows={3} />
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
