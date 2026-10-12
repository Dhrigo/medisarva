import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, router, usePage } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import { Search, AlertTriangle } from 'lucide-react';

interface ReturRow {
  tanggal_retur: string;
  nama_obat: string;
  satuan: string;
  kode_batch: string;
  jumlah: number;
  keterangan: string;
}

interface PageProps {
  title: string;
  returData: {
    data: ReturRow[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
  };
  filters?: {
    bulan?: string;
    tahun?: string;
    per_page?: number;
  };
}

const breadcrumbs: BreadcrumbItem[] = [
  { title: 'Laporan', href: '' },
  { title: 'Gudang Obat', href: '' },
  { title: 'Retur / Obat Rusak / Obat Kadaluarsa', href: '' },
];

export default function LaporanReturRusak() {
  const { title, returData, filters } = usePage().props as unknown as PageProps;
  const [bulan, setBulan] = useState(filters?.bulan || '');
  const [tahun, setTahun] = useState(filters?.tahun || '');
  const [perPage, setPerPage] = useState<number>(filters?.per_page || 50);

  const currentPage = returData?.current_page || 1;
  const lastPage = returData?.last_page || 1;
  const rows = useMemo(() => (returData?.data || []) as ReturRow[], [returData]);

  const gotoPage = (page: number) => {
    const params: Record<string, string | number> = { page, per_page: perPage, load: 1 };
    if (bulan) params.bulan = bulan;
    if (tahun) params.tahun = tahun;
    router.get(route('laporan.gudang-obat.retur-rusak'), params, {
      preserveState: true,
      preserveScroll: false,
    });
  };

  const applyFilters = () => {
    const params: Record<string, string | number> = { per_page: perPage, page: 1, load: 1 };
    if (bulan) params.bulan = bulan;
    if (tahun) params.tahun = tahun;
    router.get(route('laporan.gudang-obat.retur-rusak'), params, {
      preserveState: true,
      preserveScroll: true,
      only: ['returData', 'filters']
    });
  };

  const handleExport = () => {
    if (!bulan || !tahun) {
      alert('Pilih bulan dan tahun terlebih dahulu');
      return;
    }
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = route('laporan.gudang-obat.retur-rusak.export');
    const csrf = document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement | null;
    if (csrf?.content) {
      const csrfInput = document.createElement('input');
      csrfInput.type = 'hidden';
      csrfInput.name = '_token';
      csrfInput.value = csrf.content;
      form.appendChild(csrfInput);
    }
    const bulanInput = document.createElement('input');
    bulanInput.type = 'hidden';
    bulanInput.name = 'bulan';
    bulanInput.value = bulan;
    form.appendChild(bulanInput);
    const tahunInput = document.createElement('input');
    tahunInput.type = 'hidden';
    tahunInput.name = 'tahun';
    tahunInput.value = tahun;
    form.appendChild(tahunInput);
    document.body.appendChild(form);
    form.submit();
    document.body.removeChild(form);
  };

  const getKeteranganBadge = (keterangan: string) => {
    switch (keterangan) {
      case 'Retur':
        return <span className="px-2 py-1 text-xs font-semibold rounded bg-blue-100 text-blue-800">Retur</span>;
      case 'Rusak':
        return <span className="px-2 py-1 text-xs font-semibold rounded bg-red-100 text-red-800">Rusak</span>;
      case 'Kadaluarsa':
        return <span className="px-2 py-1 text-xs font-semibold rounded bg-orange-100 text-orange-800">Kadaluarsa</span>;
      default:
        return <span className="px-2 py-1 text-xs font-semibold rounded bg-gray-100 text-gray-800">{keterangan}</span>;
    }
  };

  return (
    <AppLayout breadcrumbs={breadcrumbs}>
      <Head title={title || 'Laporan Retur / Obat Rusak / Obat Kadaluarsa'} />
      <div className="space-y-6 p-6">
        <Card>
          <CardHeader>
            <div className="flex items-center gap-3 mb-4">
              <AlertTriangle className="h-6 w-6 text-orange-600" />
              <h2 className="text-xl font-bold">LAPORAN RETUR / OBAT RUSAK / OBAT KADALUARSA</h2>
            </div>
            <div className="space-y-4">
              <div>
                <div className="flex flex-wrap items-end gap-3 mt-2">
                  <div className="flex flex-col">
                    <Label>Pilih Bulan</Label>
                    <Select value={bulan} onValueChange={(v) => setBulan(v)}>
                      <SelectTrigger className="w-36"><SelectValue placeholder="Pilih Bulan" /></SelectTrigger>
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
                  <Button onClick={handleExport} variant="outline" disabled={!bulan || !tahun}>
                    Export Excel
                  </Button>
                </div>
              </div>
            </div>
          </CardHeader>
          <CardContent>
            <div className="overflow-x-auto">
              <table className="w-full border-collapse border">
                <thead>
                  <tr className="border-b bg-muted/40">
                    <th className="p-2 text-center text-sm font-semibold border">Tanggal Retur</th>
                    <th className="p-2 text-center text-sm font-semibold border">Nama Obat</th>
                    <th className="p-2 text-center text-sm font-semibold border">Satuan</th>
                    <th className="p-2 text-center text-sm font-semibold border">Kode Batch</th>
                    <th className="p-2 text-center text-sm font-semibold border">Jumlah</th>
                    <th className="p-2 text-center text-sm font-semibold border">Keterangan</th>
                  </tr>
                </thead>
                <tbody>
                  {rows.length > 0 ? rows.map((r, idx) => (
                    <tr key={idx} className="border-b hover:bg-muted/40">
                      <td className="p-2 text-center border text-sm">{r.tanggal_retur}</td>
                      <td className="p-2 border text-sm">{r.nama_obat}</td>
                      <td className="p-2 text-center border text-sm">{r.satuan}</td>
                      <td className="p-2 text-center border text-sm">{r.kode_batch}</td>
                      <td className="p-2 text-right border font-semibold text-orange-700">{r.jumlah}</td>
                      <td className="p-2 text-center border">{getKeteranganBadge(r.keterangan)}</td>
                    </tr>
                  )) : (
                    <tr>
                      <td className="p-8 text-center text-muted-foreground border" colSpan={6}>
                        {bulan && tahun ? 'Tidak ada data untuk periode yang dipilih' : 'Pilih bulan dan tahun untuk melihat data'}
                      </td>
                    </tr>
                  )}
                </tbody>
              </table>
            </div>
            {rows.length > 0 && (
              <div className="mt-4 flex items-center justify-between">
                <div className="text-sm text-gray-600">
                  Menampilkan {rows.length} retur/rusak/kadaluarsa (Halaman {currentPage} dari {lastPage})
                </div>
                <div className="flex items-center gap-2">
                  <Button variant="outline" size="sm" disabled={currentPage <= 1} onClick={() => gotoPage(currentPage - 1)}>Sebelumnya</Button>
                  <Button variant="outline" size="sm" disabled={currentPage >= lastPage} onClick={() => gotoPage(currentPage + 1)}>Selanjutnya</Button>
                </div>
              </div>
            )}
          </CardContent>
        </Card>
      </div>
    </AppLayout>
  );
}
