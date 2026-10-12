import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, router, usePage } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import { Search, TrendingUp, BarChart3 } from 'lucide-react';
import { BarChart, Bar, XAxis, YAxis, CartesianGrid, Tooltip, Legend, ResponsiveContainer, Cell } from 'recharts';

interface Top10Row {
  no: number;
  nama_obat: string;
  satuan: string;
  jumlah: number;
}

interface PageProps {
  title: string;
  top10Data: {
    data: Top10Row[];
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
  { title: 'Top 10 Obat Keluar', href: '' },
];

export default function LaporanTop10Obat() {
  const { title, top10Data, filters } = usePage().props as unknown as PageProps;
  const [bulan, setBulan] = useState(filters?.bulan || '');
  const [tahun, setTahun] = useState(filters?.tahun || '');
  const [perPage, setPerPage] = useState<number>(filters?.per_page || 50);

  const currentPage = top10Data?.current_page || 1;
  const lastPage = top10Data?.last_page || 1;
  const rows = useMemo(() => (top10Data?.data || []) as Top10Row[], [top10Data]);

  // Prepare chart data (top 10 only)
  const chartData = useMemo(() => {
    return rows.slice(0, 10).map((row) => ({
      nama: row.nama_obat.length > 30 ? row.nama_obat.substring(0, 30) + '...' : row.nama_obat,
      jumlah: row.jumlah,
      fullName: row.nama_obat,
    }));
  }, [rows]);

  // Colors for bars
  const COLORS = [
    '#3b82f6', '#8b5cf6', '#ec4899', '#f59e0b', '#10b981',
    '#06b6d4', '#6366f1', '#f97316', '#14b8a6', '#a855f7'
  ];

  const gotoPage = (page: number) => {
    const params: Record<string, string | number> = { page, per_page: perPage, load: 1 };
    if (bulan) params.bulan = bulan;
    if (tahun) params.tahun = tahun;
    router.get(route('laporan.gudang-obat.top-10'), params, {
      preserveState: true,
      preserveScroll: false,
    });
  };

  const applyFilters = () => {
    const params: Record<string, string | number> = { per_page: perPage, page: 1, load: 1 };
    if (bulan) params.bulan = bulan;
    if (tahun) params.tahun = tahun;
    router.get(route('laporan.gudang-obat.top-10'), params, {
      preserveState: true,
      preserveScroll: true,
      only: ['top10Data', 'filters']
    });
  };

  const handleExport = () => {
    if (!bulan || !tahun) {
      alert('Pilih bulan dan tahun terlebih dahulu');
      return;
    }
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = route('laporan.gudang-obat.top-10.export');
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

  return (
    <AppLayout breadcrumbs={breadcrumbs}>
      <Head title={title || 'Top 10 Obat Keluar'} />
      <div className="space-y-6 p-6">
        {/* Filter Card */}
        <Card>
          <CardHeader>
            <div className="flex items-center gap-3 mb-4">
              <TrendingUp className="h-6 w-6 text-blue-600" />
              <h2 className="text-xl font-bold">TOP 10 OBAT KELUAR</h2>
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
        </Card>

        {/* Chart Card */}
        {chartData.length > 0 && (
          <Card>
            <CardHeader>
              <div className="flex items-center gap-3">
                <BarChart3 className="h-6 w-6 text-purple-600" />
                <h3 className="text-lg font-bold">Grafik Top 10 Obat Keluar</h3>
              </div>
            </CardHeader>
            <CardContent>
              <ResponsiveContainer width="100%" height={400}>
                <BarChart
                  data={chartData}
                  margin={{ top: 20, right: 30, left: 20, bottom: 100 }}
                >
                  <CartesianGrid strokeDasharray="3 3" />
                  <XAxis
                    dataKey="nama"
                    angle={-45}
                    textAnchor="end"
                    height={120}
                    interval={0}
                    tick={{ fontSize: 12 }}
                  />
                  <YAxis
                    label={{ value: 'Jumlah', angle: -90, position: 'insideLeft' }}
                  />
                  <Tooltip
                    content={({ active, payload }: { active?: boolean; payload?: readonly any[] }) => {
                      if (active && payload && payload.length) {
                        return (
                          <div className="bg-white p-3 border border-gray-300 rounded shadow-lg">
                            <p className="font-semibold text-sm">{payload[0].payload.fullName}</p>
                            <p className="text-blue-600 font-bold">Jumlah: {payload[0].value}</p>
                          </div>
                        );
                      }
                      return null;
                    }}
                  />
                  <Legend />
                  <Bar dataKey="jumlah" name="Jumlah Obat Keluar" radius={[8, 8, 0, 0]}>
                    {chartData.map((entry, index) => (
                      <Cell key={`cell-${index}`} fill={COLORS[index % COLORS.length]} />
                    ))}
                  </Bar>
                </BarChart>
              </ResponsiveContainer>
            </CardContent>
          </Card>
        )}

        {/* Table Card */}
        <Card>
          <CardHeader>
            <div className="flex items-center gap-3">
              <TrendingUp className="h-5 w-5 text-blue-600" />
              <h3 className="text-lg font-bold">Data Tabel</h3>
            </div>
          </CardHeader>
          <CardContent>
            <div className="overflow-x-auto">
              <table className="w-full border-collapse border">
                <thead>
                  <tr className="border-b bg-muted/40">
                    <th className="p-2 text-center text-sm font-semibold border w-16">No</th>
                    <th className="p-2 text-center text-sm font-semibold border">Nama Obat</th>
                    <th className="p-2 text-center text-sm font-semibold border w-32">Satuan</th>
                    <th className="p-2 text-center text-sm font-semibold border w-32">Jumlah</th>
                  </tr>
                </thead>
                <tbody>
                  {rows.length > 0 ? rows.map((r, idx) => (
                    <tr key={idx} className="border-b hover:bg-muted/40">
                      <td className="p-2 text-center border">{r.no}</td>
                      <td className="p-2 border">{r.nama_obat}</td>
                      <td className="p-2 text-center border">{r.satuan}</td>
                      <td className="p-2 text-right border font-semibold text-blue-700">{r.jumlah}</td>
                    </tr>
                  )) : (
                    <tr>
                      <td className="p-8 text-center text-muted-foreground border" colSpan={4}>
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
                  Menampilkan {rows.length} obat (Halaman {currentPage} dari {lastPage})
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
