"use client";

import { Fragment, useEffect, useState } from "react";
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
import { ChevronLeft, ChevronRight, FolderPlus, Plus, Trash2 } from "lucide-react";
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

interface GroupLabItem {
  id: number;
  urutan: number | null;
  parameter: { id: number; nama: string } | null;
}

interface GroupLab {
  id: number;
  nama: string;
  items: GroupLabItem[];
}

interface LabParameter {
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
  daftar: PaginatedData<GroupLab>;
  parameters: LabParameter[];
  flash?: {
    success?: string;
    error?: string;
  };
}

const breadcrumbs: BreadcrumbItem[] = [
  { title: "Data Master", href: "" },
  { title: "Medis", href: "" },
  { title: "Group Lab", href: "" },
];

export default function Index() {
  const { daftar, parameters, flash, errors } = usePage().props as unknown as PageProps & {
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

  // State form group
  const [groupNama, setGroupNama] = useState("");
  const [groupSaving, setGroupSaving] = useState(false);

  // State form item per group
  const [itemGroupId, setItemGroupId] = useState<number | null>(null);
  const [itemParameterId, setItemParameterId] = useState("");
  const [itemUrutan, setItemUrutan] = useState("");
  const [itemSaving, setItemSaving] = useState(false);

  // State simpan urutan item
  const [urutanSavingKey, setUrutanSavingKey] = useState<string | null>(null);

  // Modal Hapus Item
  const [deleteOpen, setDeleteOpen] = useState(false);
  const [deleteGroup, setDeleteGroup] = useState<GroupLab | null>(null);
  const [deleteItem, setDeleteItem] = useState<GroupLabItem | null>(null);
  const [deleteSaving, setDeleteSaving] = useState(false);

  const handleGroupSubmit = (e: React.FormEvent) => {
    e.preventDefault();

    router.post(
      route("datamaster.medis.group-lab.store"),
      { nama: groupNama },
      {
        preserveScroll: true,
        onStart: () => setGroupSaving(true),
        onSuccess: () => setGroupNama(""),
        onError: () => {
          // form tetap terisi
        },
        onFinish: () => setGroupSaving(false),
      },
    );
  };

  const bukaFormItem = (group: GroupLab) => {
    setItemGroupId(group.id);
    setItemParameterId("");
    setItemUrutan("");
  };

  const batalFormItem = () => {
    setItemGroupId(null);
    setItemParameterId("");
    setItemUrutan("");
  };

  const handleItemSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    if (!itemGroupId) return;

    router.post(
      route("datamaster.medis.group-lab.item.store", itemGroupId),
      {
        parameter_id: Number(itemParameterId),
        urutan: itemUrutan === "" ? null : Number(itemUrutan),
      },
      {
        preserveScroll: true,
        onStart: () => setItemSaving(true),
        onSuccess: () => {
          setItemParameterId("");
          setItemUrutan("");
        },
        onError: () => {
          // form tetap terisi
        },
        onFinish: () => setItemSaving(false),
      },
    );
  };

  const simpanUrutan = (group: GroupLab, item: GroupLabItem, nilai: string) => {
    if (!item.parameter) return;
    const key = `urutan-${item.id}`;

    router.post(
      route("datamaster.medis.group-lab.item.store", group.id),
      {
        parameter_id: item.parameter.id,
        urutan: nilai === "" ? null : Number(nilai),
      },
      {
        preserveScroll: true,
        onStart: () => setUrutanSavingKey(key),
        onFinish: () => setUrutanSavingKey(null),
      },
    );
  };

  const handleOpenDelete = (group: GroupLab, item: GroupLabItem) => {
    setDeleteGroup(group);
    setDeleteItem(item);
    setDeleteOpen(true);
  };

  const handleDelete = () => {
    if (!deleteGroup || !deleteItem) return;
    router.delete(
      route("datamaster.medis.group-lab.item.destroy", {
        group: deleteGroup.id,
        item: deleteItem.id,
      }),
      {
        preserveScroll: true,
        onStart: () => setDeleteSaving(true),
        onFinish: () => {
          setDeleteSaving(false);
          setDeleteOpen(false);
          setDeleteGroup(null);
          setDeleteItem(null);
        },
      },
    );
  };

  const gantiHalaman = (page: number) => {
    router.get(
      route("datamaster.medis.group-lab.index"),
      { page },
      { preserveState: true, preserveScroll: true },
    );
  };

  return (
    <AppLayout breadcrumbs={breadcrumbs}>
      <Head title="Group Tindakan Lab" />
      <div className="p-6 space-y-6">
        <Card>
          <CardHeader>
            <CardTitle>Group Tindakan Lab</CardTitle>
          </CardHeader>
          <CardContent>
            <form onSubmit={handleGroupSubmit} className="flex items-center gap-2 mb-4">
              <Input
                placeholder="Nama group (contoh: Kimia Darah)"
                value={groupNama}
                onChange={(e) => setGroupNama(e.target.value)}
                required
                className="max-w-xs"
              />
              <Button type="submit" disabled={groupSaving}>
                <FolderPlus className="w-4 h-4 mr-2" />{" "}
                {groupSaving ? "Menyimpan..." : "Tambah Group"}
              </Button>
            </form>

            <Table>
              <TableHeader>
                <TableRow>
                  <TableHead className="w-16">#</TableHead>
                  <TableHead>Group / Parameter (urutan)</TableHead>
                  <TableHead className="w-40 text-right">Aksi</TableHead>
                </TableRow>
              </TableHeader>
              <TableBody>
                {daftar.data.length > 0 ? (
                  daftar.data.map((group, index) => {
                    const items = [...group.items].sort(
                      (a, b) => (a.urutan ?? 0) - (b.urutan ?? 0),
                    );

                    return (
                      <Fragment key={group.id}>
                        <TableRow className="bg-muted/50">
                          <TableCell>{daftar.from + index}</TableCell>
                          <TableCell className="font-medium">{group.nama}</TableCell>
                          <TableCell className="text-right">
                            {itemGroupId === group.id ? (
                            <Button
                              size="sm"
                              variant="outline"
                              onClick={() => {
                                batalFormItem();
                              }}
                            >
                              Tutup
                            </Button>
                          ) : (
                            <Button
                              size="sm"
                              variant="outline"
                              onClick={() => bukaFormItem(group)}
                            >
                              <Plus className="w-4 h-4" />
                            </Button>
                          )}
                          </TableCell>
                        </TableRow>

                        {items.length === 0 && itemGroupId !== group.id && (
                          <TableRow>
                            <TableCell className="pl-12 text-muted-foreground" colSpan={3}>
                              Belum ada parameter.
                            </TableCell>
                          </TableRow>
                        )}

                        {items.map((item) => (
                          <TableRow key={item.id}>
                            <TableCell className="pl-12">
                              <Input
                                key={`urutan-${item.id}`}
                                type="number"
                                className="h-8 w-20"
                                defaultValue={item.urutan ?? 0}
                                disabled={!item.parameter || urutanSavingKey === `urutan-${item.id}`}
                                onBlur={(e) => simpanUrutan(group, item, e.target.value)}
                              />
                            </TableCell>
                            <TableCell>
                              {item.parameter?.nama ?? "-"}
                              <span className="text-sm text-muted-foreground">
                                {" "}
                                (urutan {item.urutan ?? 0})
                              </span>
                            </TableCell>
                            <TableCell className="text-right">
                              <Button
                                size="sm"
                                variant="destructive"
                                onClick={() => handleOpenDelete(group, item)}
                              >
                                <Trash2 className="w-4 h-4" />
                              </Button>
                            </TableCell>
                          </TableRow>
                        ))}

                        {itemGroupId === group.id && (
                          <TableRow>
                            <TableCell colSpan={3} className="bg-muted/30">
                              <form
                                onSubmit={handleItemSubmit}
                                className="flex flex-wrap items-center gap-2 pl-12"
                              >
                                <Select value={itemParameterId} onValueChange={setItemParameterId} required>
                                  <SelectTrigger className="w-72">
                                    <SelectValue placeholder="Pilih parameter" />
                                  </SelectTrigger>
                                  <SelectContent>
                                    {parameters.map((parameter) => (
                                      <SelectItem key={parameter.id} value={String(parameter.id)}>
                                        {parameter.nama}
                                      </SelectItem>
                                    ))}
                                  </SelectContent>
                                </Select>
                                <Input
                                  type="number"
                                  placeholder="Urutan"
                                  value={itemUrutan}
                                  onChange={(e) => setItemUrutan(e.target.value)}
                                  className="w-24"
                                />
                                <Button
                                  type="submit"
                                  size="sm"
                                  disabled={itemSaving || itemParameterId === ""}
                                >
                                  {itemSaving ? "Menyimpan..." : "Tambah Parameter"}
                                </Button>
                              </form>
                            </TableCell>
                          </TableRow>
                        )}
                      </Fragment>
                    );
                  })
                ) : (
                  <TableRow>
                    <TableCell colSpan={3} className="text-center">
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

      {/* Modal Konfirmasi Hapus Item */}
      <Dialog open={deleteOpen} onOpenChange={setDeleteOpen}>
        <DialogContent>
          <DialogHeader>
            <DialogTitle>Konfirmasi Hapus</DialogTitle>
          </DialogHeader>
          <p>
            Apakah Anda yakin ingin menghapus parameter{" "}
            <span className="font-semibold">{deleteItem?.parameter?.nama ?? ""}</span> dari group{" "}
            <span className="font-semibold">{deleteGroup?.nama ?? ""}</span>?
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
