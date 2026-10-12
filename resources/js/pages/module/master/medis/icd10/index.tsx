"use client";

import { useState, useEffect, useMemo } from "react";
import { usePage, router, Head } from "@inertiajs/react";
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
import { Plus, Pencil, Trash2, Search, RefreshCcw, ChevronLeft, ChevronRight } from "lucide-react";
import AppLayout from "@/layouts/app-layout";
import {
  Dialog,
  DialogContent,
  DialogHeader,
  DialogTitle,
  DialogFooter,
} from "@/components/ui/dialog";
import { Input } from "@/components/ui/input";
import { Textarea } from "@/components/ui/textarea";
import { toast } from "sonner";
import { type BreadcrumbItem } from "@/types";
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from "@/components/ui/select";
import { Popover, PopoverContent, PopoverTrigger } from "@/components/ui/popover";
import { Command, CommandEmpty, CommandGroup, CommandInput, CommandItem, CommandList } from "@/components/ui/command";
import { Tooltip, TooltipContent, TooltipProvider, TooltipTrigger } from "@/components/ui/tooltip";

interface TaccRule {
  type: string;
  value: string;
}

interface Icd10RuleRelation {
  id: number;
  icd10_id: number;
  rules: TaccRule[];
  created_at: string;
  updated_at: string;
}

interface Icd10 {
  id: number;
  kode: string;
  nama: string;
  perlu_rujuk?: string;
  rules?: Icd10RuleRelation[];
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
  icd10s: PaginatedData<Icd10>;
  filters: { search?: string };
  flash?: {
    success?: string;
    error?: string;
  };
}

const breadcrumbs: BreadcrumbItem[] = [
  { title: "Data Master", href: "" },
  { title: "Medis", href: "" },
  { title: "ICD-10", href: "" },
];

export default function Index() {
  const { icd10s, filters, flash, errors } = usePage().props as unknown as PageProps & { errors?: any };

  useEffect(() => {
    if (flash?.success) toast.success(flash.success);
    if (flash?.error) toast.error(flash.error);
    if (errors?.nama) toast.error(errors.nama);
  }, [flash, errors]);

  // State modal Tambah/Edit/Sync
  const [open, setOpen] = useState(false);
  const [mode, setMode] = useState<"add" | "edit" | "sync">("add");
  const [editId, setEditId] = useState<number | null>(null);
  const [nama, setNama] = useState("");
  const [kode, setKode] = useState("");
  const [perluRujuk, setPerluRujuk] = useState("");

  // State untuk TACC rules (array of rules)
  const [taccRules, setTaccRules] = useState<TaccRule[]>([]);

  // State untuk pencarian ICD-10 di TACC rules
  const [icd10Search, setIcd10Search] = useState("");

  // Optimized ICD-10 search with memoization
  const icd10Options = useMemo(() => {
    const q = icd10Search.trim().toLowerCase();
    return q ? icd10s.data.filter((icd) => icd.nama.toLowerCase().includes(q) || icd.kode.toLowerCase().includes(q)) : icd10s.data;
  }, [icd10s.data, icd10Search]);
  const limitedIcd10 = useMemo(() => icd10Options.slice(0, 4), [icd10Options]);

  // Modal Hapus
  const [deleteOpen, setDeleteOpen] = useState(false);
  const [deleteId, setDeleteId] = useState<number | null>(null);
  const [deleteNama, setDeleteNama] = useState("");

  const [search, setSearch] = useState(filters?.search || "");
  const [debouncedSearch, setDebouncedSearch] = useState(search);

  useEffect(() => {
    const timer = setTimeout(() => setDebouncedSearch(search), 300);
    return () => clearTimeout(timer);
  }, [search]);

  useEffect(() => {
    if (debouncedSearch !== filters?.search) {
      router.get('/datamaster/medis/icd10', { search: debouncedSearch }, { preserveState: true, preserveScroll: true });
    }
  }, [debouncedSearch]);

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();

    if (mode === "sync") {
      router.post(`/datamaster/medis/icd10/sync/${kode}`, {}, {
        preserveScroll: true,
        onSuccess: () => {
          setOpen(false);
          resetForm();
        },
      });
      return;
    }

    const payload = {
      nama,
      kode,
      perlu_rujuk: perluRujuk,
      tacc_rules: perluRujuk === "YA" ? taccRules : [],
    };

    if (mode === "edit" && editId) {
      router.put(`/datamaster/medis/icd10/${editId}`, payload as any, {
        preserveScroll: true,
        onSuccess: () => {
          setOpen(false);
          resetForm();
        },
      });
    } else {
      router.post("/datamaster/medis/icd10", payload as any, {
        preserveScroll: true,
        onSuccess: () => {
          setOpen(false);
          resetForm();
        },
      });
    }
  };

  const handleOpenAdd = () => {
    resetForm();
    setMode("add");
    setOpen(true);
  };

  const handleOpenEdit = (icd10: Icd10) => {
    setEditId(icd10.id);
    setNama(icd10.nama);
    setKode(icd10.kode);
    setPerluRujuk(icd10.perlu_rujuk || "");

    // Extract actual rules array from relationship structure
    const actualRules = icd10.rules && icd10.rules.length > 0 && icd10.rules[0].rules
      ? icd10.rules[0].rules
      : [];
    setTaccRules(actualRules);

    setMode("edit");
    setOpen(true);
  };

  const handleOpenSync = () => {
    resetForm();
    setMode("sync");
    setOpen(true);
  };

  const handleOpenDelete = (icd10: Icd10) => {
    setDeleteId(icd10.id);
    setDeleteNama(icd10.nama);
    setDeleteOpen(true);
  };

  const handleDelete = () => {
    if (!deleteId) return;
    router.delete(`/datamaster/medis/icd10/${deleteId}`, { preserveScroll: true });
    setDeleteOpen(false);
    setDeleteId(null);
  };

  const resetForm = () => {
    setEditId(null);
    setNama("");
    setKode("");
    setPerluRujuk("");
    setTaccRules([]);
  };

  // TACC Rule handlers
  const addTaccRule = () => {
    setTaccRules([...taccRules, { type: "", value: "" }]);
  };

  const removeTaccRule = (index: number) => {
    setTaccRules(taccRules.filter((_, i) => i !== index));
  };

  const updateTaccRule = (index: number, field: "type" | "value", value: string) => {
    const updated = [...taccRules];
    updated[index][field] = value;
    setTaccRules(updated);
  };

  return (
    <AppLayout breadcrumbs={breadcrumbs}>
      <Head title="Data ICD-10" />
      <div className="p-6">
        <Card>
          <CardHeader className="flex flex-row items-center justify-between">
            <CardTitle>ICD-10</CardTitle>
            <div className="flex items-center gap-2">
              <div className="relative">
                <Search className="absolute left-2 top-2.5 w-4 h-4 text-gray-400" />
                <Input
                  placeholder="Cari ICD-10..."
                  value={search}
                  onChange={(e) => setSearch(e.target.value)}
                  className="pl-8 w-48"
                />
              </div>
              <Button onClick={handleOpenAdd}>
                <Plus className="w-4 h-4 mr-2" /> Tambah
              </Button>
              <Button variant="outline" onClick={handleOpenSync}>
                <RefreshCcw className="w-4 h-4 mr-2" /> Sinkron
              </Button>
            </div>
          </CardHeader>

          <CardContent>
            <Table>
              <TableHeader>
                <TableRow>
                  <TableHead className="w-16">#</TableHead>
                  <TableHead>Nama</TableHead>
                  <TableHead>Kode</TableHead>
                  <TableHead>Perlu Rujuk</TableHead>
                  <TableHead>TACC Rules</TableHead>
                  <TableHead className="w-40 text-right">Aksi</TableHead>
                </TableRow>
              </TableHeader>
              <TableBody>
                {icd10s.data.length > 0 ? (
                  icd10s.data.map((item, index) => {
                    const actualRules = item.rules && item.rules.length > 0 && item.rules[0].rules
                      ? item.rules[0].rules
                      : [];

                    const ruleTypeLabels = actualRules.map(rule => {
                      const typeLabels: Record<string, string> = { time: 'Waktu', age: 'Umur', complication: 'Komplikasi', comorbidity: 'Komorbid' };
                      return typeLabels[rule.type] || rule.type;
                    });
                    const displayedRules = ruleTypeLabels.slice(0, 2).join(', ');
                    const remainingCount = ruleTypeLabels.length - 2;
                    const taccRuleTypes = ruleTypeLabels.length === 0 ? '-' : remainingCount > 0 ? `${displayedRules}, +${remainingCount} lainnya` : displayedRules;
                    return (
                      <TableRow key={item.id}>
                        <TableCell>{icd10s.from + index}</TableCell>
                        <TableCell>{item.nama}</TableCell>
                        <TableCell>{item.kode}</TableCell>
                        <TableCell>{item.perlu_rujuk || "-"}</TableCell>
                        <TableCell><span className="text-sm text-muted-foreground">{taccRuleTypes}</span></TableCell>
                        <TableCell className="text-right space-x-2">
                          <Button size="sm" variant="outline" onClick={() => handleOpenEdit(item)}><Pencil className="w-4 h-4" /></Button>
                          <Button size="sm" variant="destructive" onClick={() => handleOpenDelete(item)}><Trash2 className="w-4 h-4" /></Button>
                        </TableCell>
                      </TableRow>
                    );
                  })
                ) : (
                  <TableRow><TableCell colSpan={6} className="text-center">Tidak ada data.</TableCell></TableRow>
                )}
              </TableBody>
            </Table>
            {icd10s.last_page > 1 && (
              <div className="flex items-center justify-between mt-4">
                <div className="text-sm text-muted-foreground">Menampilkan {icd10s.from} sampai {icd10s.to} dari {icd10s.total} data</div>
                <div className="flex items-center gap-2">
                  <Button variant="outline" size="sm" onClick={() => router.get('/datamaster/medis/icd10', { search: debouncedSearch, page: icd10s.current_page - 1 }, { preserveState: true, preserveScroll: true })} disabled={icd10s.current_page === 1}><ChevronLeft className="w-4 h-4" /> Sebelumnya</Button>
                  <div className="text-sm">Halaman {icd10s.current_page} dari {icd10s.last_page}</div>
                  <Button variant="outline" size="sm" onClick={() => router.get('/datamaster/medis/icd10', { search: debouncedSearch, page: icd10s.current_page + 1 }, { preserveState: true, preserveScroll: true })} disabled={icd10s.current_page === icd10s.last_page}>Selanjutnya <ChevronRight className="w-4 h-4" /></Button>
                </div>
              </div>
            )}
          </CardContent>
        </Card>
      </div>

      {/* Modal Tambah/Edit/Sync */}
      <Dialog open={open} onOpenChange={setOpen}>
        <DialogContent className={perluRujuk === "YA" ? "max-w-4xl sm:max-w-4xl" : ""}>
          <DialogHeader>
            <DialogTitle>
              {mode === "add" && "Tambah ICD-10"}
              {mode === "edit" && "Edit ICD-10"}
              {mode === "sync" && "Sinkron ICD-10"}
            </DialogTitle>
          </DialogHeader>

          <form onSubmit={handleSubmit} className="space-y-4">
            {/* Field kode selalu ada */}
            {mode === "sync" ? (
              <Input
                placeholder="Kode ICD-10"
                value={kode}
                onChange={(e) => setKode(e.target.value)}
                required
              />
            ) : (
              <div className={perluRujuk === "YA" ? "grid grid-cols-2 gap-6" : "space-y-4"}>
                {/* Kolom Kiri - Field Utama */}
                <div className="space-y-4">
                  <Input
                    placeholder="Kode ICD-10"
                    value={kode}
                    onChange={(e) => setKode(e.target.value)}
                    required
                  />
                  <Textarea
                    placeholder="Nama ICD-10"
                    value={nama}
                    onChange={(e) => setNama(e.target.value)}
                    required
                    rows={3}
                    className="resize-none w-full break-words"
                  />
                  <Select value={perluRujuk} onValueChange={setPerluRujuk} required>
                    <SelectTrigger className="w-full">
                      <SelectValue placeholder="Pilih Rujukan" />
                    </SelectTrigger>
                    <SelectContent>
                      <SelectItem value="YA">Perlu Rujuk</SelectItem>
                      <SelectItem value="TIDAK">Tidak Perlu Rujuk</SelectItem>
                    </SelectContent>
                  </Select>
                </div>

                {/* Kolom Kanan - TACC Fields (hanya muncul jika Perlu Rujuk) */}
                {perluRujuk === "YA" && (
                  <div className="space-y-4 border-l pl-6">
                    <div className="flex items-center justify-between">
                      <p className="text-sm font-medium">Data TACC Rules</p>
                      <Button type="button" size="sm" variant="outline" onClick={addTaccRule}>
                        <Plus className="w-4 h-4 mr-1" /> Tambah Rule
                      </Button>
                    </div>

                    {taccRules.length === 0 && (
                      <p className="text-sm text-muted-foreground text-center py-4">
                        Belum ada rule TACC. Klik tombol "Tambah Rule" untuk menambahkan.
                      </p>
                    )}

                    {/* Scrollable area untuk rules */}
                    <div className="max-h-[300px] overflow-y-auto space-y-2 pr-2">
                      {taccRules.map((rule, index) => (
                        <div key={index} className={`p-3 bg-muted/50 rounded-lg ${rule.type === "time" ? "space-y-2" : "flex items-center gap-2"}`}>
                          {/* Select Jenis TACC */}
                          <div className={rule.type === "time" ? "flex items-center gap-2" : "flex-1"}>
                            <Select
                              value={rule.type}
                              onValueChange={(value) => updateTaccRule(index, "type", value)}
                            >
                              <SelectTrigger className="w-full">
                                <SelectValue placeholder="Pilih Jenis TACC" />
                              </SelectTrigger>
                              <SelectContent>
                                <SelectItem value="time">Time (Waktu)</SelectItem>
                                <SelectItem value="age">Age (Umur)</SelectItem>
                                <SelectItem value="complication">Komplikasi</SelectItem>
                                <SelectItem value="comorbidity">Komorbid</SelectItem>
                              </SelectContent>
                            </Select>

                            {/* Tombol Hapus - untuk time type di samping dropdown */}
                            {rule.type === "time" && (
                              <Button
                                type="button"
                                size="sm"
                                variant="destructive"
                                onClick={() => removeTaccRule(index)}
                              >
                                <Trash2 className="w-4 h-4" />
                              </Button>
                            )}
                          </div>

                          {/* Input Value - Dynamic based on type */}
                          {rule.type === "time" ? (
                            <Textarea
                              placeholder="Masukkan deskripsi waktu (contoh: > 5 hari, >= 7 hari, dll)"
                              value={rule.value.split("|")[1] || ""}
                              onChange={(e) => {
                                const operator = rule.value.split("|")[0] || "";
                                updateTaccRule(index, "value", `${operator}|${e.target.value}`);
                              }}
                              rows={2}
                              className="resize-none w-full break-words"
                            />
                          ) : (
                            <>
                              <div className="flex-1">
                                {rule.type === "complication" || rule.type === "comorbidity" ? (
                                  <Popover>
                                    <PopoverTrigger asChild>
                                      <Button
                                        variant="outline"
                                        role="combobox"
                                        className="w-full justify-between font-normal"
                                      >
                                        <span className="truncate">
                                          {rule.value ? (() => {
                                            const selected = icd10s.data.find(icd => icd.kode === rule.value);
                                            return selected ? `${selected.kode} - ${selected.nama}` : rule.value;
                                          })() : "Pilih ICD-10"}
                                        </span>
                                        <i className="fas fa-chevron-down ml-2 h-4 w-4 shrink-0 opacity-50"></i>
                                      </Button>
                                    </PopoverTrigger>
                                    <PopoverContent className="w-[250px] p-0">
                                      <TooltipProvider>
                                        <Command>
                                          <CommandInput
                                            placeholder="Cari ICD10..."
                                            value={icd10Search}
                                            onValueChange={setIcd10Search}
                                            className="h-8"
                                          />
                                          <CommandList>
                                            <CommandEmpty>Tidak ada ICD10 ditemukan.</CommandEmpty>
                                            <CommandGroup>
                                              {limitedIcd10.map((icd: any) => (
                                                <Tooltip key={icd.kode}>
                                                  <TooltipTrigger asChild>
                                                    <CommandItem
                                                      value={icd.kode}
                                                      onSelect={() => {
                                                        updateTaccRule(index, "value", icd.kode);
                                                        setIcd10Search('');
                                                      }}
                                                      className={`py-1.5 ${icd.kode === rule.value ? 'bg-accent' : ''}`}
                                                    >
                                                      <div className="flex flex-col gap-0.5 w-full">
                                                        <div className="font-medium text-xs">{icd.kode}</div>
                                                        <div className="text-[10px] text-muted-foreground truncate">{icd.nama}</div>
                                                      </div>
                                                    </CommandItem>
                                                  </TooltipTrigger>
                                                  <TooltipContent side="right" className="max-w-xs">
                                                    <p className="text-xs font-semibold">{icd.kode}</p>
                                                    <p className="text-xs">{icd.nama}</p>
                                                  </TooltipContent>
                                                </Tooltip>
                                              ))}
                                            </CommandGroup>
                                          </CommandList>
                                        </Command>
                                      </TooltipProvider>
                                    </PopoverContent>
                                  </Popover>
                                ) : (
                                  <Input
                                    placeholder="Masukkan umur"
                                    value={rule.value}
                                    onChange={(e) => updateTaccRule(index, "value", e.target.value)}
                                  />
                                )}
                              </div>

                              {/* Tombol Hapus - untuk non-time types */}
                              <Button
                                type="button"
                                size="sm"
                                variant="destructive"
                                onClick={() => removeTaccRule(index)}
                              >
                                <Trash2 className="w-4 h-4" />
                              </Button>
                            </>
                          )}
                        </div>
                      ))}
                    </div>
                  </div>
                )}
              </div>
            )}

            <DialogFooter>
              <Button type="button" variant="outline" onClick={() => setOpen(false)}>
                Batal
              </Button>
              <Button type="submit">
                {mode === "sync" ? "Sinkron" : "Simpan"}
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
            Apakah Anda yakin ingin menghapus ICD-10{" "}
            <span className="font-semibold">{deleteNama}</span>?
          </p>
          <DialogFooter>
            <Button type="button" variant="outline" onClick={() => setDeleteOpen(false)}>
              Batal
            </Button>
            <Button type="button" variant="destructive" onClick={handleDelete}>
              Hapus
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>
    </AppLayout>
  );
}
