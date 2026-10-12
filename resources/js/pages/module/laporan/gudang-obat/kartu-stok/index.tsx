import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, router, usePage } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import { Search, Package } from 'lucide-react';

interface StokRow {
  tanggal: string;
  nama_obat: string;
  kode_batch: string;
  expired_date: string;
  jenis: string;
  stok_masuk: number;
  stok_keluar: number;
  sisa_stok: number;
  referensi: string;
}

interface PageProps {
  title: string;
  kartuStokData: {
    data: StokRow[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
  };
  obatList: string[];
  currentStock: Record<string, number>;
  filters?: {
    frekuensi?: string;
    tanggal?: string;
    bulan?: string;
    tahun?: string;
    nama_obat?: string;
    per_page?: number;
  };
}

const breadcrumbs: BreadcrumbItem[] = [
  { title: 'Laporan', href: '' },
  { title: 'Kartu Stok', href: '' },
];

export default function LaporanKartuStok() {
  const { title, kartuStokData, obatList, currentStock, filters } = usePage().props as unknown as PageProps;
  const [frekuensi, setFrekuensi] = useState(filters?.frekuensi || 'harian');
  const [tanggal, setTanggal] = useState(filters?.tanggal || '');
  const [bulan, setBulan] = useState(filters?.bulan || '');
  const [tahun, setTahun] = useState(filters?.tahun || '');
  const [namaObat, setNamaObat] = useState(filters?.nama_obat || '');
  const [perPage, setPerPage] = useState<number>(filters?.per_page || 50);

  const currentPage = kartuStokData?.current_page || 1;
  const lastPage = kartuStokData?.last_page || 1;
  const rows = useMemo(() => (kartuStokData?.data || []) as StokRow[], [kartuStokData]);
  const stokSaatIni = namaObat && currentStock ? currentStock[namaObat] : null;

  const gotoPage = (page: number) => {
    const params: Record<string, string | number> = { page, per_page: perPage, load: 1, frekuensi };
    if (namaObat) params.nama_obat = namaObat;
    if (frekuensi === 'harian' && tanggal) params.tanggal = tanggal;
    if (frekuensi === 'bulanan') {
      if (bulan) params.bulan = bulan;
      if (tahun) params.tahun = tahun;
    }
    router.get(route('laporan.gudang-obat.kartu-stok'), params, {
      preserveState: true,
      preserveScroll: false,
    });
  };

  const applyFilters = () => {
    const params: Record<string, string | number> = { per_page: perPage, page: 1, load: 1, frekuensi };
    if (namaObat) params.nama_obat = namaObat;
    if (frekuensi === 'harian' && tanggal) params.tanggal = tanggal;
    if (frekuensi === 'bulanan') {
      if (bulan) params.bulan = bulan;
      if (tahun) params.tahun = tahun;
    }
    router.get(route('laporan.gudang-obat.kartu-stok'), params, {
      preserveState: true,
      preserveScroll: true,
      only: ['kartuStokData', 'filters']
    });
  };

  const handleExport = () => {
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = route('laporan.gudang-obat.kartu-stok.export');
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
    dataInput.value = JSON.stringify(rows);
    form.appendChild(dataInput);
    const frekuensiInput = document.createElement('input');
    frekuensiInput.type = 'hidden';
    frekuensiInput.name = 'frekuensi';
    frekuensiInput.value = frekuensi;
    form.appendChild(frekuensiInput);
    const tanggalInput = document.createElement('input');
    tanggalInput.type = 'hidden';
    tanggalInput.name = 'tanggal';
    tanggalInput.value = tanggal || '';
    form.appendChild(tanggalInput);
    const bulanInput = document.createElement('input');
    bulanInput.type = 'hidden';
    bulanInput.name = 'bulan';
    bulanInput.value = bulan || '';
    form.appendChild(bulanInput);
    const tahunInput = document.createElement('input');
    tahunInput.type = 'hidden';
    tahunInput.name = 'tahun';
    tahunInput.value = tahun || '';
    form.appendChild(tahunInput);
    const namaObatInput = document.createElement('input');
    namaObatInput.type = 'hidden';
    namaObatInput.name = 'nama_obat';
    namaObatInput.value = namaObat || '';
    form.appendChild(namaObatInput);
    document.body.appendChild(form);
    form.submit();
    document.body.removeChild(form);
  };

  return (
    <AppLayout breadcrumbs={breadcrumbs}>
      <Head title={title || 'Laporan Kartu Stok'} />
      <div className="space-y-6 p-6">
        <Card>
          <CardHeader>
            {stokSaatIni !== null && (
              <div className="mb-4 p-4 bg-blue-50 border border-blue-200 rounded-lg flex items-center gap-3">
                <Package className="h-6 w-6 text-blue-600" />
                <div>
                  <p className="text-sm text-gray-600">Stok Saat Ini: <span className="font-bold">{namaObat}</span></p>
                  <p className="text-2xl font-bold text-blue-600">{stokSaatIni} unit</p>
                </div>
              </div>
            )}
            <div className="space-y-4">
              <div>
                <div className="flex flex-wrap items-end gap-3 mt-2">
                  <div className="flex flex-col gap-2">
                    <Label>Frekuensi</Label>
                    <Select value={frekuensi} onValueChange={(v) => setFrekuensi(v)}>
                      <SelectTrigger className="w-36"><SelectValue /></SelectTrigger>
                      <SelectContent>
                        <SelectItem value="harian">Harian</SelectItem>
                        <SelectItem value="bulanan">Bulanan</SelectItem>
                      </SelectContent>
                    </Select>
                  </div>

                  {frekuensi === 'harian' && (
                    <div className="flex flex-col gap-2">
                      <Label>Pilih Tanggal</Label>
                      <Input type="date" value={tanggal} onChange={(e) => setTanggal(e.target.value)} className="dark:[&::-webkit-calendar-picker-indicator]:invert"/>
                    </div>
                  )}

                  {frekuensi === 'bulanan' && (
                    <>
                      <div className="flex flex-col gap-2">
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
                      <div className="flex flex-col gap-2">
                        <Label>Pilih Tahun</Label>
                        <Input placeholder="cth: 2025" value={tahun} onChange={(e) => setTahun(e.target.value)} className="w-28" />
                      </div>
                    </>
                  )}

                  <div className="flex flex-col gap-2">
                    <Label>Cari Nama Obat</Label>
                    <Select value={namaObat || '__all__'} onValueChange={(v) => setNamaObat(v === '__all__' ? '' : v)}>
                      <SelectTrigger className="w-80"><SelectValue placeholder="Pilih Obat" /></SelectTrigger>
                      <SelectContent>
                        <SelectItem value="__all__">Semua Obat</SelectItem>
                        {obatList.map((obat) => (
                          <SelectItem key={obat} value={obat}>{obat}</SelectItem>
                        ))}
                      </SelectContent>
                    </Select>
                  </div>

                  <div className="flex flex-col gap-2">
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
                  <Button onClick={handleExport} variant="outline" disabled={rows.length === 0}>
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
                    <th className="p-2 text-center text-sm font-semibold border">Tanggal</th>
                    <th className="p-2 text-center text-sm font-semibold border">Nama Obat</th>
                    <th className="p-2 text-center text-sm font-semibold border">Jenis Transaksi</th>
                    <th className="p-2 text-center text-sm font-semibold border">Batch</th>
                    <th className="p-2 text-center text-sm font-semibold border">Expired</th>
                    <th className="p-2 text-center text-sm font-semibold border">Stok Masuk</th>
                    <th className="p-2 text-center text-sm font-semibold border">Stok Keluar</th>
                    <th className="p-2 text-center text-sm font-semibold border">Sisa Stok</th>
                    <th className="p-2 text-center text-sm font-semibold border">Referensi</th>
                  </tr>
                </thead>
                <tbody>
                  {rows.length > 0 ? rows.map((r, idx) => (
                    <tr key={idx} className="border-b hover:bg-muted/40">
                      <td className="p-2 text-center border text-sm">{r.tanggal}</td>
                      <td className="p-2 border text-sm">{r.nama_obat}</td>
                      <td className="p-2 border text-sm">{r.jenis}</td>
                      <td className="p-2 text-center border text-sm">{r.kode_batch}</td>
                      <td className="p-2 text-center border text-sm">{r.expired_date}</td>
                      <td className="p-2 text-right border font-semibold text-green-700">
                        {r.stok_masuk > 0 ? r.stok_masuk : '-'}
                      </td>
                      <td className="p-2 text-right border font-semibold text-red-700">
                        {r.stok_keluar > 0 ? r.stok_keluar : '-'}
                      </td>
                      <td className="p-2 text-right border font-bold text-blue-700">{r.sisa_stok}</td>
                      <td className="p-2 text-center border text-sm text-gray-600">{r.referensi}</td>
                    </tr>
                  )) : (
                    <tr>
                      <td className="p-8 text-center text-muted-foreground border" colSpan={9}>
                        {namaObat ? 'Tidak ada transaksi untuk obat yang dipilih' : 'Pilih obat untuk melihat kartu stok'}
                      </td>
                    </tr>
                  )}
                </tbody>
              </table>
            </div>
            {rows.length > 0 && (
              <div className="mt-4 flex items-center justify-between">
                <div className="text-sm text-gray-600">
                  Menampilkan {rows.length} transaksi (Halaman {currentPage} dari {lastPage})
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
