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
import { ChevronLeft, ChevronRight, Plus, Trash2 } from "lucide-react";
import AppLayout from "@/layouts/app-layout";
import {
  Dialog,
  DialogContent,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from "@/components/ui/dialog";
import { Input } from "@/components/ui/input";
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select";
import { toast } from "sonner";
import { type BreadcrumbItem } from "@/types";

interface Frekuensi {
  id: number;
  nama: string;
  tipe: string;
  interval_jam: number | null;
  kategori: { id: number; nama: string } | null;
  kategori_id: number | null;
}

interface Kategori {
  id: number;
  nama: string;
}

interface PaginatedData<T> {
  data: T[];
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
  from: number;
  to: number;
}

interface PageProps {
  daftar: PaginatedData<Frekuensi>;
  kategoris: Kategori[];
  flash?: {
    success?: string;
    error?: string;
  };
}

const TANPA_KATEGORI = "__none__";

const tipeLabels: Record<string, string> = {
  harian: "Harian",
  sepekan: "Sepekan",
  intermiten: "Intermiten",
  kondisional: "Kondisional",
};

const breadcrumbs: BreadcrumbItem[] = [
  { title: "Data Master", href: "" },
  { title: "Medis", href: "" },
  { title: "Frekuensi", href: "" },
];

export default function Index() {
  const { daftar, kategoris, flash, errors } = usePage().props as unknown as PageProps & {
    errors?: Record<string, string>;
  };

  useEffect(() => {
    if (flash?.success) {
      toast.success(flash.success);
    }
    if (flash?.error) {
      toast.error(flash.error);
    }
    if (errors) {
      const first = Object.values(errors)[0];
      if (first) {
        toast.error(first);
      }
    }
  }, [flash, errors]);

  // State modal Tambah
  const [open, setOpen] = useState(false);
  const [saving, setSaving] = useState(false);
  const [nama, setNama] = useState("");
  const [tipe, setTipe] = useState("");
  const [intervalJam, setIntervalJam] = useState("");
  const [kategoriId, setKategoriId] = useState(TANPA_KATEGORI);

  // State form kategori
  const [kategoriNama, setKategoriNama] = useState("");
  const [kategoriSaving, setKategoriSaving] = useState(false);

  // Modal Hapus
  const [deleteOpen, setDeleteOpen] = useState(false);
  const [deleteId, setDeleteId] = useState<number | null>(null);
  const [deleteNama, setDeleteNama] = useState("");
  const [deleteSaving, setDeleteSaving] = useState(false);

  // Modal Hapus Kategori
  const [kategoriDeleteOpen, setKategoriDeleteOpen] = useState(false);
  const [kategoriDeleteId, setKategoriDeleteId] = useState<number | null>(null);
  const [kategoriDeleteNama, setKategoriDeleteNama] = useState("");
  const [kategoriDeleteSaving, setKategoriDeleteSaving] = useState(false);

  const handleOpenAdd = () => {
    setNama("");
    setTipe("");
    setIntervalJam("");
    setKategoriId(TANPA_KATEGORI);
    setOpen(true);
  };

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();

    router.post(
      route("datamaster.medis.frekuensi.store"),
      {
        nama,
        tipe,
        interval_jam: intervalJam === "" ? null : Number(intervalJam),
        kategori_id: kategoriId === TANPA_KATEGORI ? null : Number(kategoriId),
      },
      {
        preserveScroll: true,
        onStart: () => setSaving(true),
        onSuccess: () => {
          setOpen(false);
          setNama("");
          setTipe("");
          setIntervalJam("");
          setKategoriId(TANPA_KATEGORI);
        },
        onError: () => {
          // modal tetap terbuka
        },
        onFinish: () => setSaving(false),
      },
    );
  };

  const handleKategoriSubmit = (e: React.FormEvent) => {
    e.preventDefault();

    router.post(
      route("datamaster.medis.frekuensi-kategori.store"),
      { nama: kategoriNama },
      {
        preserveScroll: true,
        onStart: () => setKategoriSaving(true),
        onSuccess: () => setKategoriNama(""),
        onError: () => {
          // form tetap terisi
        },
        onFinish: () => setKategoriSaving(false),
      },
    );
  };

  const handleOpenDelete = (frekuensi: Frekuensi) => {
    setDeleteId(frekuensi.id);
    setDeleteNama(frekuensi.nama);
    setDeleteOpen(true);
  };

  const handleDelete = () => {
    if (!deleteId) return;
    router.delete(route("datamaster.medis.frekuensi.destroy", deleteId), {
      preserveScroll: true,
      onStart: () => setDeleteSaving(true),
      onFinish: () => {
        setDeleteSaving(false);
        setDeleteOpen(false);
        setDeleteId(null);
      },
    });
  };

  const handleOpenKategoriDelete = (kategori: Kategori) => {
    setKategoriDeleteId(kategori.id);
    setKategoriDeleteNama(kategori.nama);
    setKategoriDeleteOpen(true);
  };

  const handleKategoriDelete = () => {
    if (!kategoriDeleteId) return;
    router.delete(route("datamaster.medis.frekuensi-kategori.destroy", kategoriDeleteId), {
      preserveScroll: true,
      onStart: () => setKategoriDeleteSaving(true),
      onFinish: () => {
        setKategoriDeleteSaving(false);
        setKategoriDeleteOpen(false);
        setKategoriDeleteId(null);
      },
    });
  };

  const gantiHalaman = (page: number) => {
    router.get(
      route("datamaster.medis.frekuensi.index"),
      { page },
      { preserveState: true, preserveScroll: true },
    );
  };

  return (
    <AppLayout breadcrumbs={breadcrumbs}>
      <Head title="Data Frekuensi" />
      <div className="p-6 space-y-6">
        <Card>
          <CardHeader className="flex flex-row items-center justify-between">
            <CardTitle>Frekuensi Aturan Resep</CardTitle>
            <div className="flex items-center gap-2">
              <Button onClick={handleOpenAdd}>
                <Plus className="w-4 h-4 mr-2" /> Tambah
              </Button>
            </div>
          </CardHeader>

          <CardContent>
            <Table>
              <TableHeader>
                <TableRow>
                  <TableHead className="w-16">#</TableHead>
                  <TableHead>Nama</TableHead>
                  <TableHead>Tipe</TableHead>
                  <TableHead>Interval Jam</TableHead>
                  <TableHead>Kategori</TableHead>
                  <TableHead className="w-40 text-right">Aksi</TableHead>
                </TableRow>
              </TableHeader>
              <TableBody>
                {daftar.data.length > 0 ? (
                  daftar.data.map((item, index) => (
                    <TableRow key={item.id}>
                      <TableCell>{daftar.from + index}</TableCell>
                      <TableCell>{item.nama}</TableCell>
                      <TableCell>{tipeLabels[item.tipe] ?? item.tipe}</TableCell>
                      <TableCell>
                        {item.interval_jam === null ? "-" : `${item.interval_jam} jam`}
                      </TableCell>
                      <TableCell>{item.kategori?.nama ?? "-"}</TableCell>
                      <TableCell className="text-right space-x-2">
                        <Button
                          size="sm"
                          variant="destructive"
                          onClick={() => handleOpenDelete(item)}
                        >
                          <Trash2 className="w-4 h-4" />
                        </Button>
                      </TableCell>
                    </TableRow>
                  ))
                ) : (
                  <TableRow>
                    <TableCell colSpan={6} className="text-center">
                      Tidak ada data.
                    </TableCell>
                  </TableRow>
                )}
              </TableBody>
            </Table>

            {daftar.last_page > 1 && (
              <div className="flex items-center justify-between mt-4">
                <div className="text-sm text-muted-foreground">
                  Menampilkan {daftar.from} sampai {daftar.to} dari {daftar.total} data
                </div>
                <div className="flex items-center gap-2">
                  <Button
                    variant="outline"
                    size="sm"
                    onClick={() => gantiHalaman(daftar.current_page - 1)}
                    disabled={daftar.current_page === 1}
                  >
                    <ChevronLeft className="w-4 h-4" /> Sebelumnya
                  </Button>
                  <div className="text-sm">
                    Halaman {daftar.current_page} dari {daftar.last_page}
                  </div>
                  <Button
                    variant="outline"
                    size="sm"
                    onClick={() => gantiHalaman(daftar.current_page + 1)}
                    disabled={daftar.current_page === daftar.last_page}
                  >
                    Selanjutnya <ChevronRight className="w-4 h-4" />
                  </Button>
                </div>
              </div>
            )}
          </CardContent>
        </Card>

        <Card>
          <CardHeader>
            <CardTitle>Kategori Frekuensi</CardTitle>
          </CardHeader>
          <CardContent>
            <form onSubmit={handleKategoriSubmit} className="flex items-center gap-2 mb-4">
              <Input
                placeholder="Nama kategori"
                value={kategoriNama}
                onChange={(e) => setKategoriNama(e.target.value)}
                required
                className="max-w-xs"
              />
              <Button type="submit" disabled={kategoriSaving}>
                <Plus className="w-4 h-4 mr-2" /> {kategoriSaving ? "Menyimpan..." : "Tambah"}
              </Button>
            </form>

            <Table>
              <TableHeader>
                <TableRow>
                  <TableHead className="w-16">#</TableHead>
                  <TableHead>Nama</TableHead>
                  <TableHead className="w-40 text-right">Aksi</TableHead>
                </TableRow>
              </TableHeader>
              <TableBody>
                {kategoris.length > 0 ? (
                  kategoris.map((kategori, index) => (
                    <TableRow key={kategori.id}>
                      <TableCell>{index + 1}</TableCell>
                      <TableCell>{kategori.nama}</TableCell>
                      <TableCell className="text-right space-x-2">
                        <Button
                          size="sm"
                          variant="destructive"
                          onClick={() => handleOpenKategoriDelete(kategori)}
                        >
                          <Trash2 className="w-4 h-4" />
                        </Button>
                      </TableCell>
                    </TableRow>
                  ))
                ) : (
                  <TableRow>
                    <TableCell colSpan={3} className="text-center">
                      Tidak ada data.
                    </TableCell>
                  </TableRow>
                )}
              </TableBody>
            </Table>
          </CardContent>
        </Card>
      </div>

      {/* Modal Tambah */}
      <Dialog open={open} onOpenChange={setOpen}>
        <DialogContent>
          <DialogHeader>
            <DialogTitle>Tambah Frekuensi</DialogTitle>
          </DialogHeader>
          <form onSubmit={handleSubmit} className="space-y-4">
            <Input
              placeholder="Nama frekuensi (contoh: 3x1/hari)"
              value={nama}
              onChange={(e) => setNama(e.target.value)}
              required
            />
            <Select value={tipe} onValueChange={setTipe} required>
              <SelectTrigger className="w-full">
                <SelectValue placeholder="Pilih tipe" />
              </SelectTrigger>
              <SelectContent>
                <SelectItem value="harian">Harian</SelectItem>
                <SelectItem value="sepekan">Sepekan</SelectItem>
                <SelectItem value="intermiten">Intermiten</SelectItem>
                <SelectItem value="kondisional">Kondisional</SelectItem>
              </SelectContent>
            </Select>
            <Input
              type="number"
              min={1}
              placeholder="Interval jam (opsional)"
              value={intervalJam}
              onChange={(e) => setIntervalJam(e.target.value)}
            />
            <Select value={kategoriId} onValueChange={setKategoriId}>
              <SelectTrigger className="w-full">
                <SelectValue placeholder="Pilih kategori" />
              </SelectTrigger>
              <SelectContent>
                <SelectItem value={TANPA_KATEGORI}>Tanpa Kategori</SelectItem>
                {kategoris.map((kategori) => (
                  <SelectItem key={kategori.id} value={String(kategori.id)}>
                    {kategori.nama}
                  </SelectItem>
                ))}
              </SelectContent>
            </Select>
            <DialogFooter>
              <Button type="button" variant="outline" onClick={() => setOpen(false)}>
                Batal
              </Button>
              <Button type="submit" disabled={saving}>
                {saving ? "Menyimpan..." : "Simpan"}
              </Button>
            </DialogFooter>
          </form>
        </DialogContent>
      </Dialog>

      {/* Modal Konfirmasi Hapus Frekuensi */}
      <Dialog open={deleteOpen} onOpenChange={setDeleteOpen}>
        <DialogContent>
          <DialogHeader>
            <DialogTitle>Konfirmasi Hapus</DialogTitle>
          </DialogHeader>
          <p>
            Apakah Anda yakin ingin menghapus frekuensi{" "}
            <span className="font-semibold">{deleteNama}</span>?
          </p>
          <DialogFooter>
            <Button type="button" variant="outline" onClick={() => setDeleteOpen(false)}>
              Batal
            </Button>
            <Button type="button" variant="destructive" onClick={handleDelete} disabled={deleteSaving}>
              {deleteSaving ? "Menghapus..." : "Hapus"}
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>

      {/* Modal Konfirmasi Hapus Kategori */}
      <Dialog open={kategoriDeleteOpen} onOpenChange={setKategoriDeleteOpen}>
        <DialogContent>
          <DialogHeader>
            <DialogTitle>Konfirmasi Hapus</DialogTitle>
          </DialogHeader>
          <p>
            Apakah Anda yakin ingin menghapus kategori{" "}
            <span className="font-semibold">{kategoriDeleteNama}</span>?
          </p>
          <DialogFooter>
            <Button
              type="button"
              variant="outline"
              onClick={() => setKategoriDeleteOpen(false)}
            >
              Batal
            </Button>
            <Button
              type="button"
              variant="destructive"
              onClick={handleKategoriDelete}
              disabled={kategoriDeleteSaving}
            >
              {kategoriDeleteSaving ? "Menghapus..." : "Hapus"}
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>
    </AppLayout>
  );
}
