<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Module\Gudang\Permintaan_Barang;
use App\Models\Module\Gudang\Permintaan_Barang_Konfirmasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Gudang_Klinik_Controller extends Controller
{
    public function konfirmasi_permintaan(Request $request)
    {
        try {
            // Verify API key from Gudang Utama
            $incomingKey = trim((string) $request->header('X-Gudang-API-Key'));
            $expectedKey = trim((string) env('GUDANG_API_KEY', 'tes'));

            if (empty($expectedKey) || $incomingKey !== $expectedKey) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized',
                ], 401);
            }

            // Accept both 'tanggal_input' and legacy 'detail_tanggal'
            $validated = $request->validate([
                'kode_request' => 'required|string',
                'tanggal_input' => 'nullable|string',
                'detail_tanggal' => 'nullable|string',
                'kode_klinik' => 'nullable|string',
                'nama_klinik' => 'nullable|string',
            ]);

            $tanggalInput = $validated['tanggal_input'] ?? $validated['detail_tanggal'] ?? null;


            // Cari primarily by kode_request (toleran terhadap perbedaan format tanggal)
            $permintaan = Permintaan_Barang::where('kode_request', $validated['kode_request'])->first();

            // Jika belum ketemu dan ada tanggal, coba samakan by date
            if (! $permintaan && ! empty($tanggalInput)) {
                $permintaan = Permintaan_Barang::where('kode_request', $validated['kode_request'])
                    ->whereDate('tanggal_input', substr($tanggalInput, 0, 10))
                    ->first();
            }

            // Jika masih belum ketemu dan ada kode_klinik, coba tambah filter kode_klinik
            if (! $permintaan && ! empty($validated['kode_klinik'])) {
                $permintaan = Permintaan_Barang::where('kode_request', $validated['kode_request'])
                    ->where('kode_klinik', $validated['kode_klinik'])
                    ->first();
            }

            if ($permintaan) {
                // Set status menjadi 1 (sudah dikonfirmasi)
                $permintaan->update(['status' => 1]);
            } else {
                // Upsert minimal record jika belum ada di DB klinik
                $permintaan = Permintaan_Barang::create([
                    'kode_request' => $validated['kode_request'],
                    'kode_klinik' => $validated['kode_klinik'] ?? null,
                    'nama_klinik' => $validated['nama_klinik'] ?? null,
                    'status' => 1,
                    'tanggal_input' => $tanggalInput ?? now(),
                ]);
            }


            return response()->json([
                'success' => true,
                'message' => 'Status permintaan di klinik dikonfirmasi',
                'data' => [
                    'kode_request' => $permintaan->kode_request,
                    'kode_klinik' => $permintaan->kode_klinik,
                    'status' => $permintaan->status,
                    'tanggal_input' => $permintaan->tanggal_input,
                ],
            ]);
        } catch (\Throwable $e) {
            Log::error('Klinik: konfirmasi_permintaan error: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Gagal mengkonfirmasi permintaan di klinik',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function proses_permintaan_klinik(Request $request)
    {
        try {
            $items = $request->input('items');
            $kodeRequest = $request->input('kode_request');
            $tanggalRequest = $request->input('tanggal_request');
            $namaKlinik = $request->input('nama_klinik');

            if (empty($items) || ! is_array($items)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data item tidak valid atau kosong!',
                ], 400);
            }

            $found = Permintaan_Barang::where('kode_request', $kodeRequest)->first();

            if (! $found) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data tidak valid atau tidak ditemukan!',
                ], 404);
            }

            // Use database transaction to ensure data consistency
            return DB::transaction(function () use ($items, $kodeRequest, $tanggalRequest, $namaKlinik, $found) {

                // Update status menjadi sedang diproses
                $found->update([
                    'status' => 2,
                ]);

                // Store confirmation records from data sent by Master Gudang
                foreach ($items as $item) {
                    $kodeObat = $item['kode_obat'];
                    $jumlahDibutuhkan = intval($item['jumlah']);
                    $jenisBarang = $item['jenis_barang'] ?? 'obat';
                    $namaBarang = $item['nama_obat_alkes'] ?? $item['nama_obat'];

                    $hargaDasarRaw = $item['harga_dasar'];
                    $hargaDasar = intval(str_replace(['Rp', '.', ' '], '', $hargaDasarRaw));

                    if ($jumlahDibutuhkan <= 0) {
                        continue;
                    }

                    // Get tanggal_terima_obat and expired from sent data, or use current timestamp
                    $tanggalTerima = $item['tanggal_terima_obat'] ?? now();
                    $expired = $item['expired'] ?? null;

                    // Create confirmation record with data from Master Gudang
                    Permintaan_Barang_Konfirmasi::create([
                        'kode_request' => $kodeRequest,
                        'nama_klinik' => $namaKlinik,
                        'tanggal_request' => $tanggalRequest,
                        'kode_obat_alkes' => $kodeObat,
                        'nama_obat_alkes' => $namaBarang,
                        'harga_dasar' => $hargaDasar,
                        'qty' => $jumlahDibutuhkan,
                        'jenis_barang' => $jenisBarang,
                        'tanggal_terima_obat' => $tanggalTerima,
                        'expired' => $expired,
                    ]);
                }

                return response()->json([
                    'success' => true,
                    'message' => 'Permintaan berhasil diproses oleh klinik!',
                    'data' => $kodeRequest,
                ], 201);
            });
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat memproses permintaan!',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
