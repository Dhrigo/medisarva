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

interface MetadataRow {
  id: number;
  [key: string]: unknown;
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
  kategori: string;
  daftar: PaginatedData<MetadataRow>;
  fields: Record<string, string>;
  flash?: {
    success?: string;
    error?: string;
  };
}

const TANPA_NILAI = "__none__";

const judulKategori: Record<string, string> = {
  snomed: "SNOMED CT",
  "icd-o-morfologi": "ICD-O Morfologi",
  "icd-o-topografi": "ICD-O Topografi",
  negara: "Negara",
  "tempat-lahir": "Tempat Lahir",
  "jenis-wilayah": "Jenis Wilayah",
  ppn: "PPN",
  rekening: "Rekening",
  ppk: "PPK",
  "depo-farmasi": "Depo Farmasi",
};

const isFieldDate = (key: string) =>
  key.endsWith("sk") || key.includes("tanggal") || key.includes("berlaku");

const isFieldAktif = (key: string) => key.includes("aktif");

export default function Index() {
  const { kategori, daftar, fields, flash, errors } = usePage().props as unknown as PageProps & {
    errors?: Record<string, string>;
  };

  const judul = judulKategori[kategori] ?? kategori.replace(/-/g, " ").replace(/\b\w/g, (c) => c.toUpperCase());
  const fieldEntries = Object.entries(fields);

  const breadcrumbs: BreadcrumbItem[] = [
    { title: "Data Master", href: "" },
    { title: "Metadata", href: "" },
    { title: judul, href: "" },
  ];

  // State modal Tambah
  const [open, setOpen] = useState(false);
  const [saving, setSaving] = useState(false);
  const [values, setValues] = useState<Record<string, string>>({});

  // Modal Hapus
  const [deleteOpen, setDeleteOpen] = useState(false);
  const [deleteId, setDeleteId] = useState<number | null>(null);
  const [deleteLabel, setDeleteLabel] = useState("");
  const [deleteSaving, setDeleteSaving] = useState(false);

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

  const setValue = (key: string, value: string) => {
    setValues((prev) => ({ ...prev, [key]: value }));
  };

  const tampilkanNilai = (row: MetadataRow, key: string) => {
    const nilai = row[key];
    return nilai === null || nilai === undefined || nilai === "" ? "-" : String(nilai);
  };

  const handleOpenAdd = () => {
    const kosong: Record<string, string> = {};
    fieldEntries.forEach(([key]) => {
      kosong[key] = "";
    });
    setValues(kosong);
    setOpen(true);
  };

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();

    const payload: Record<string, string | null> = {};
    fieldEntries.forEach(([key]) => {
      const nilai = values[key] ?? "";
      payload[key] = nilai === TANPA_NILAI || nilai === "" ? null : nilai;
    });

    router.post(
      route("datamaster.medis.metadata.store", { kategori }),
      payload,
      {
        preserveScroll: true,
        onStart: () => setSaving(true),
        onSuccess: () => {
          setOpen(false);
          const kosong: Record<string, string> = {};
          fieldEntries.forEach(([key]) => {
            kosong[key] = "";
          });
          setValues(kosong);
        },
        onError: () => {
          // modal tetap terbuka
        },
        onFinish: () => setSaving(false),
      },
    );
  };

  const handleOpenDelete = (row: MetadataRow) => {
    setDeleteId(row.id);
    setDeleteLabel(fieldEntries.length > 0 ? tampilkanNilai(row, fieldEntries[0][0]) : `#${row.id}`);
    setDeleteOpen(true);
  };

  const handleDelete = () => {
    if (!deleteId) return;
    router.delete(
      route("datamaster.medis.metadata.destroy", { kategori, id: deleteId }),
      {
        preserveScroll: true,
        onStart: () => setDeleteSaving(true),
        onFinish: () => {
          setDeleteSaving(false);
          setDeleteOpen(false);
          setDeleteId(null);
        },
      },
    );
  };

  const gantiHalaman = (page: number) => {
    router.get(
      route("datamaster.medis.metadata.index", { kategori }),
      { page },
      { preserveState: true, preserveScroll: true },
    );
  };

  return (
    <AppLayout breadcrumbs={breadcrumbs}>
      <Head title={`Data ${judul}`} />
      <div className="p-6">
        <Card>
          <CardHeader className="flex flex-row items-center justify-between">
            <CardTitle>{judul}</CardTitle>
            <Button onClick={handleOpenAdd}>
              <Plus className="w-4 h-4 mr-2" /> Tambah
            </Button>
          </CardHeader>

          <CardContent>
            <Table>
              <TableHeader>
                <TableRow>
                  <TableHead className="w-16">#</TableHead>
                  {fieldEntries.map(([key, label]) => (
                    <TableHead key={key}>{label}</TableHead>
                  ))}
                  <TableHead className="w-40 text-right">Aksi</TableHead>
                </TableRow>
              </TableHeader>
              <TableBody>
                {daftar.data.length > 0 ? (
                  daftar.data.map((row, index) => (
                    <TableRow key={row.id}>
                      <TableCell>{daftar.from + index}</TableCell>
                      {fieldEntries.map(([key]) => (
                        <TableCell key={key}>{tampilkanNilai(row, key)}</TableCell>
                      ))}
                      <TableCell className="text-right space-x-2">
                        <Button
                          size="sm"
                          variant="destructive"
                          onClick={() => handleOpenDelete(row)}
                        >
                          <Trash2 className="w-4 h-4" />
                        </Button>
                      </TableCell>
                    </TableRow>
                  ))
                ) : (
                  <TableRow>
                    <TableCell colSpan={fieldEntries.length + 2} className="text-center">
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
      </div>

      {/* Modal Tambah */}
      <Dialog open={open} onOpenChange={setOpen}>
        <DialogContent>
          <DialogHeader>
            <DialogTitle>Tambah {judul}</DialogTitle>
          </DialogHeader>
          <form onSubmit={handleSubmit} className="space-y-4">
            {fieldEntries.map(([key, label]) => {
              const nilai = values[key] ?? "";

              if (isFieldAktif(key)) {
                return (
                  <Select key={key} value={nilai === "" ? TANPA_NILAI : nilai} onValueChange={(v) => setValue(key, v)}>
                    <SelectTrigger className="w-full">
                      <SelectValue placeholder={label} />
                    </SelectTrigger>
                    <SelectContent>
                      <SelectItem value={TANPA_NILAI}>Tanpa Nilai</SelectItem>
                      <SelectItem value="1">Ya</SelectItem>
                      <SelectItem value="0">Tidak</SelectItem>
                    </SelectContent>
                  </Select>
                );
              }

              return (
                <Input
                  key={key}
                  type={isFieldDate(key) ? "date" : "text"}
                  placeholder={label}
                  value={nilai}
                  onChange={(e) => setValue(key, e.target.value)}
                />
              );
            })}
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

      {/* Modal Konfirmasi Hapus */}
      <Dialog open={deleteOpen} onOpenChange={setDeleteOpen}>
        <DialogContent>
          <DialogHeader>
            <DialogTitle>Konfirmasi Hapus</DialogTitle>
          </DialogHeader>
          <p>
            Apakah Anda yakin ingin menghapus data{" "}
            <span className="font-semibold">{deleteLabel}</span>?
          </p>
          <DialogFooter>
            <Button type="button" variant="outline" onClick={() => setDeleteOpen(false)}>
              Batal
            </Button>
            <Button
              type="button"
              variant="destructive"
              onClick={handleDelete}
              disabled={deleteSaving}
            >
              {deleteSaving ? "Menghapus..." : "Hapus"}
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>
    </AppLayout>
  );
}
