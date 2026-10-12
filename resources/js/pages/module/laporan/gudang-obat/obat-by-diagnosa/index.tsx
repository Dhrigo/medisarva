import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, router, usePage } from '@inertiajs/react';
import { useEffect, useMemo, useState } from 'react';
import { Search } from 'lucide-react';

interface IcdRow {
  kode_icd10: string;
  nama_icd10: string;
  visits: number;
  patients: number;
}

interface MedRow {
  nama_obat: string;
  usage_count: number;
  total_qty: number;
  satuan?: string;
}

interface PageProps {
  title: string;
  icdObatData: {
    data: IcdRow[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
  };
  filters?: {
    search?: string;
    per_page?: number;
    date_start?: string;
    date_end?: string;
  };
}

const breadcrumbs: BreadcrumbItem[] = [
  { title: 'Laporan', href: '' },
  { title: 'Obat by Diagnosa', href: '' },
];

export default function LaporanObatByDiagnosa() {
  const { title, icdObatData, filters } = usePage().props as unknown as PageProps;
  const [search, setSearch] = useState(filters?.search || '');
  const [perPage, setPerPage] = useState<number>(filters?.per_page || 50);
  const [dateStart, setDateStart] = useState<string>(filters?.date_start || '');
  const [dateEnd, setDateEnd] = useState<string>(filters?.date_end || '');
  const [frekuensi, setFrekuensi] = useState<string>('harian');  // harian, bulanan
  const [tanggal, setTanggal] = useState<string>('');
  const [bulan, setBulan] = useState<string>('');
  const [tahun, setTahun] = useState<string>('');
  const [selectedIcd, setSelectedIcd] = useState<{ kode: string; nama: string } | null>(null);
  const [modalOpen, setModalOpen] = useState(false);
  const [medSearch, setMedSearch] = useState('');
  const [medPerPage, setMedPerPage] = useState<number>(10);
  const [medPage, setMedPage] = useState<number>(1);
  const [medRows, setMedRows] = useState<MedRow[]>([]);
  const [medTotal, setMedTotal] = useState<number>(0);
  const [medLastPage, setMedLastPage] = useState<number>(1);
  const [medLoading, setMedLoading] = useState<boolean>(false);
  const [exportAll, setExportAll] = useState<boolean>(false);

  const currentPage = icdObatData?.current_page || 1;
  const lastPage = icdObatData?.last_page || 1;
  const rows = useMemo(() => (icdObatData?.data || []) as IcdRow[], [icdObatData]);

  const gotoPage = (page: number) => {
    const params: Record<string, string | number> = { page, per_page: perPage, load: 1 };
    if (search) params.search = search;
    if (dateStart) params.date_start = dateStart;
    if (dateEnd) params.date_end = dateEnd;
    router.get(route('laporan.gudang-obat.obat-by-diagnosa'), params, {
      preserveState: true,
      preserveScroll: false,
    });
  };

  const applyFilters = () => {
    let ds = '';
    let de = '';
    
    // Hitung tanggal berdasarkan frekuensi
    if (frekuensi === 'harian' && tanggal) {
      ds = tanggal;
      de = tanggal;
    } else if (frekuensi === 'bulanan' && bulan && tahun) {
      const m = String(bulan).padStart(2, '0');
      ds = `${tahun}-${m}-01`;
      const lastDay = new Date(Number(tahun), Number(bulan), 0).getDate();
      de = `${tahun}-${m}-${String(lastDay).padStart(2, '0')}`;
    }
    
    const params: Record<string, string | number> = { per_page: perPage, page: 1, load: 1 };
    if (search) params.search = search;
    if (ds) params.date_start = ds;
    if (de) params.date_end = de;
    router.get(route('laporan.gudang-obat.obat-by-diagnosa'), params, {
      preserveState: true,
      preserveScroll: true,
      only: ['icdObatData', 'filters']
    });
  };

  const openMedModal = (row: IcdRow) => {
    setSelectedIcd({ kode: row.kode_icd10, nama: row.nama_icd10 });
    setMedSearch('');
    setMedPerPage(10);
    setMedPage(1);
    setModalOpen(true);
  };

  const fetchMedications = async (page = 1) => {
    if (!selectedIcd) return;
    setMedLoading(true);
    try {
      const params: Record<string, string | number> = {
        kode_icd10: selectedIcd.kode,
        page,
        per_page: medPerPage,
      };
      if (medSearch) params.search = medSearch;
      if (dateStart) params.date_start = dateStart;
      if (dateEnd) params.date_end = dateEnd;
      const url = route('laporan.gudang-obat.obat-by-diagnosa.medications', params);
      const res = await fetch(url, { headers: { Accept: 'application/json' } });
      const data = await res.json();
      setMedRows((data?.data || []) as MedRow[]);
      setMedPage(data?.current_page || 1);
      setMedLastPage(data?.last_page || 1);
      setMedTotal(data?.total || 0);
    } finally {
      setMedLoading(false);
    }
  };

  useEffect(() => {
    if (modalOpen && selectedIcd) {
      fetchMedications(1);
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [modalOpen, selectedIcd, medPerPage, dateStart, dateEnd]);

  return (
    <AppLayout breadcrumbs={breadcrumbs}>
      <Head title={title || 'Obat by Diagnosa'} />
      <div className="space-y-6 p-6">
        <Card>
          <CardHeader>
            <div className="flex flex-wrap items-end gap-3">
              <div className="flex flex-col">
                <Label>Cari Diagnosa</Label>
                <Input placeholder="ICD (kode/nama)" value={search} onChange={(e) => setSearch(e.target.value)} className="w-80" />
              </div>
              
              {/* Frekuensi Filter */}
              <div className="flex flex-col">
                <Label>Frekuensi</Label>
                <Select value={frekuensi} onValueChange={(v) => setFrekuensi(v)}>
                  <SelectTrigger className="w-36">
                    <SelectValue />
                  </SelectTrigger>
                  <SelectContent>
                    <SelectItem value="harian">Harian</SelectItem>
                    <SelectItem value="bulanan">Bulanan</SelectItem>
                  </SelectContent>
                </Select>
              </div>
              
              {/* Conditional Date Inputs based on Frekuensi */}
              {frekuensi === 'harian' && (
                <div className="flex flex-col">
                  <Label>Pilih Tanggal</Label>
                  <Input 
                    type="date" 
                    value={tanggal} 
                    onChange={(e) => setTanggal(e.target.value)}
                    className="dark:[&::-webkit-calendar-picker-indicator]:invert"
                  />
                </div>
              )}
              
              {frekuensi === 'bulanan' && (
                <>
                  <div className="flex flex-col">
                    <Label>Pilih Bulan</Label>
                    <Select value={bulan} onValueChange={(v) => setBulan(v)}>
                      <SelectTrigger className="w-36">
                        <SelectValue placeholder="Pilih Bulan" />
                      </SelectTrigger>
                      <SelectContent>
                        <SelectItem value="01">Januari</SelectItem>
                        <SelectItem value="02">Februari</SelectItem>
                        <SelectItem value="03">Maret</SelectItem>
                        <SelectItem value="04">April</SelectItem>
                        <SelectItem value="05">Mei</SelectItem>
                        <SelectItem value="06">Juni</SelectItem>
                        <SelectItem value="07">Juli</SelectItem>
                        <SelectItem value="08">Agustus</SelectItem>
                        <SelectItem value="09">September</SelectItem>
                        <SelectItem value="10">Oktober</SelectItem>
                        <SelectItem value="11">November</SelectItem>
                        <SelectItem value="12">Desember</SelectItem>
                      </SelectContent>
                    </Select>
                  </div>
                  <div className="flex flex-col">
                    <Label>Pilih Tahun</Label>
                    <Input 
                      placeholder="cth: 2025" 
                      value={tahun} 
                      onChange={(e) => setTahun(e.target.value)} 
                      className="w-28" 
                    />
                  </div>
                </>
              )}
              <div className="flex flex-col">
                <Label>Tampilkan</Label>
                <Select value={String(perPage)} onValueChange={(v) => setPerPage(Number(v))}>
                  <SelectTrigger className="w-28"><SelectValue /></SelectTrigger>
                  <SelectContent>
                    <SelectItem value="10">10</SelectItem>
                    <SelectItem value="25">25</SelectItem>
                    <SelectItem value="50">50</SelectItem>
                    <SelectItem value="100">100</SelectItem>
                  </SelectContent>
                </Select>
              </div>
              <div className="ms-auto" />
              <Button onClick={applyFilters} className="bg-green-600 hover:bg-green-700 text-white">
                <Search className="mr-2 h-4 w-4" /> Terapkan
              </Button>
            </div>
          </CardHeader>
          <CardContent>
            <div className="overflow-x-auto">
              <table className="w-full border-collapse">
                <thead>
                  <tr className="border-b bg-muted/40">
                    <th className="p-2 text-left text-sm font-semibold">Kode ICD</th>
                    <th className="p-2 text-left text-sm font-semibold">Nama ICD</th>
                    <th className="p-2 text-right text-sm font-semibold">Kunjungan</th>
                    <th className="p-2 text-right text-sm font-semibold">Jumlah Pasien</th>
                    <th className="p-2 text-center text-sm font-semibold">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  {rows.length > 0 ? rows.map((r, idx) => (
                    <tr key={idx} className="border-b hover:bg-muted/40">
                      <td className="p-2 font-mono">{r.kode_icd10}</td>
                      <td className="p-2">{r.nama_icd10}</td>
                      <td className="p-2 text-right">{r.visits}</td>
                      <td className="p-2 text-right">{r.patients}</td>
                      <td className="p-2 text-center">
                        <Button size="sm" variant="outline" onClick={() => openMedModal(r)}>Lihat Obat</Button>
                      </td>
                    </tr>
                  )) : (
                    <tr>
                      <td className="p-8 text-center text-muted-foreground" colSpan={5}>Tidak ada data</td>
                    </tr>
                  )}
                </tbody>
              </table>
            </div>
            {rows.length > 0 && (
              <div className="mt-4 flex items-center justify-between">
                <div className="text-sm text-gray-600">Halaman {currentPage} dari {lastPage}</div>
                <div className="flex items-center gap-2">
                  <Button variant="outline" size="sm" disabled={currentPage <= 1} onClick={() => gotoPage(currentPage - 1)}>Sebelumnya</Button>
                  <Button variant="outline" size="sm" disabled={currentPage >= lastPage} onClick={() => gotoPage(currentPage + 1)}>Selanjutnya</Button>
                </div>
              </div>
            )}
          </CardContent>
        </Card>

        <Dialog open={modalOpen} onOpenChange={setModalOpen}>
          <DialogContent className="!max-w-3xl">
            <DialogHeader>
              <DialogTitle>Obat untuk Diagnosa: {selectedIcd?.kode} - {selectedIcd?.nama}</DialogTitle>
            </DialogHeader>
            <div className="space-y-4">
              <div className="flex flex-wrap items-end gap-3">
                <div className="flex flex-col">
                  <Label>Cari Obat</Label>
                  <Input placeholder="Nama obat" value={medSearch} onChange={(e) => setMedSearch(e.target.value)} className="w-64" />
                </div>
                <div className="flex flex-col">
                  <Label>Tampilkan</Label>
                  <Select value={String(medPerPage)} onValueChange={(v) => setMedPerPage(Number(v))}>
                    <SelectTrigger className="w-28"><SelectValue /></SelectTrigger>
                    <SelectContent>
                      <SelectItem value="10">10</SelectItem>
                      <SelectItem value="25">25</SelectItem>
                      <SelectItem value="50">50</SelectItem>
                    </SelectContent>
                  </Select>
                </div>
                <div className="ms-auto flex items-end gap-2" />
                <div className="flex items-end gap-2">
                  <div className="flex flex-col">
                    <Label>Mode Export</Label>
                    <Select value={exportAll ? 'all' : 'current'} onValueChange={(v) => setExportAll(v === 'all')}>
                      <SelectTrigger className="w-40"><SelectValue /></SelectTrigger>
                      <SelectContent>
                        <SelectItem value="current">Yang ditampilkan</SelectItem>
                        <SelectItem value="all">Semua obat</SelectItem>
                      </SelectContent>
                    </Select>
                  </div>
                </div>
                <Button onClick={() => fetchMedications(1)} className="bg-green-600 hover:bg-green-700 text-white">
                  <Search className="mr-2 h-4 w-4" /> Terapkan
                </Button>
                <Button onClick={() => {
                  const form = document.createElement('form');
                  form.method = 'POST';
                  form.action = route('laporan.gudang-obat.obat-by-diagnosa.export');
                  const csrf = document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement | null;
                  if (csrf?.content) {
                    const csrfInput = document.createElement('input');
                    csrfInput.type = 'hidden';
                    csrfInput.name = '_token';
                    csrfInput.value = csrf.content;
                    form.appendChild(csrfInput);
                  }
                  const dataInput = document.createElement('input');
                  dataInput.type = 'hidden';
                  dataInput.name = 'data';
                  dataInput.value = JSON.stringify(medRows);
                  form.appendChild(dataInput);
                  const monthInput = document.createElement('input');
                  monthInput.type = 'hidden';
                  monthInput.name = 'month';
                  monthInput.value = bulan || '';
                  form.appendChild(monthInput);
                  const yearInput = document.createElement('input');
                  yearInput.type = 'hidden';
                  yearInput.name = 'year';
                  yearInput.value = tahun || '';
                  form.appendChild(yearInput);
                  const diagnosaInput = document.createElement('input');
                  diagnosaInput.type = 'hidden';
                  diagnosaInput.name = 'diagnosa';
                  diagnosaInput.value = selectedIcd ? `${selectedIcd.kode} - ${selectedIcd.nama}` : '';
                  form.appendChild(diagnosaInput);
                  const exportAllInput = document.createElement('input');
                  exportAllInput.type = 'hidden';
                  exportAllInput.name = 'export_all';
                  exportAllInput.value = exportAll ? '1' : '0';
                  form.appendChild(exportAllInput);
                  const kodeIcdInput = document.createElement('input');
                  kodeIcdInput.type = 'hidden';
                  kodeIcdInput.name = 'kode_icd10';
                  kodeIcdInput.value = selectedIcd?.kode || '';
                  form.appendChild(kodeIcdInput);
                  const medSearchInput = document.createElement('input');
                  medSearchInput.type = 'hidden';
                  medSearchInput.name = 'med_search';
                  medSearchInput.value = medSearch || '';
                  form.appendChild(medSearchInput);
                  const dsInput = document.createElement('input');
                  dsInput.type = 'hidden';
                  dsInput.name = 'date_start';
                  dsInput.value = dateStart || '';
                  form.appendChild(dsInput);
                  const deInput = document.createElement('input');
                  deInput.type = 'hidden';
                  deInput.name = 'date_end';
                  deInput.value = dateEnd || '';
                  form.appendChild(deInput);
                  document.body.appendChild(form);
                  form.submit();
                  document.body.removeChild(form);
                }}>Export Excel</Button>
              </div>

              <div className="overflow-x-auto">
                <table className="w-full border-collapse">
                  <thead>
                    <tr className="border-b bg-muted/40">
                      <th className="p-2 text-left text-sm font-semibold">Nama Obat</th>
                      <th className="p-2 text-left text-sm font-semibold">Satuan</th>
                      <th className="p-2 text-right text-sm font-semibold">Jumlah</th>
                    </tr>
                  </thead>
                  <tbody>
                    {medLoading ? (
                      <tr><td className="p-6 text-center text-muted-foreground" colSpan={3}>Memuat...</td></tr>
                    ) : medRows.length > 0 ? (
                      medRows.map((m, i) => (
                        <tr key={i} className="border-b hover:bg-muted/40">
                          <td className="p-2">{m.nama_obat}</td>
                          <td className="p-2">{m.satuan || '-'}</td>
                          <td className="p-2 text-right">{m.total_qty ?? m.usage_count}</td>
                        </tr>
                      ))
                    ) : (
                      <tr><td className="p-6 text-center text-muted-foreground" colSpan={3}>Tidak ada data</td></tr>
                    )}
                  </tbody>
                </table>
              </div>

              {medRows.length > 0 && (
                <div className="mt-2 flex items-center justify-between">
                  <div className="text-sm text-gray-600">Halaman {medPage} dari {medLastPage} • Total {medTotal}</div>
                  <div className="flex items-center gap-2">
                    <Button variant="outline" size="sm" disabled={medPage <= 1} onClick={() => fetchMedications(medPage - 1)}>Sebelumnya</Button>
                    <Button variant="outline" size="sm" disabled={medPage >= medLastPage} onClick={() => fetchMedications(medPage + 1)}>Selanjutnya</Button>
                  </div>
                </div>
              )}
            </div>
          </DialogContent>
        </Dialog>
      </div>
    </AppLayout>
  );
}

