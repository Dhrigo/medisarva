<?php

namespace App\Http\Controllers\Module\Gudang;

use App\Http\Controllers\Controller;
use App\Models\Module\Gudang\Data_Barang_Keluar;
use Illuminate\Http\Request;
use Inertia\Inertia;

class Data_Barang_Keluar_Controller extends Controller
{
    public function index(Request $request)
    {
        $perPage = $request->input('per_page', 10);
        $search = $request->input('search', '');
        $page = $request->input('page', 1);

        $query = Data_Barang_Keluar::orderBy('tanggal_request', 'desc');

        // Apply search filter
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('kode_request', 'like', "%{$search}%")
                    ->orWhere('nama_klinik', 'like', "%{$search}%");
            });
        }

        // Get all data and group by kode_request
        $allData = $query->get();
        $grouped = $allData->groupBy('kode_request')->map(function ($items) {
            return $items->values()->all();
        });

        // Manual pagination on grouped data
        $total = $grouped->count();
        $lastPage = ceil($total / $perPage);
        $currentPage = min(max(1, $page), max(1, $lastPage));
        $offset = ($currentPage - 1) * $perPage;

        $paginatedGroups = $grouped->slice($offset, $perPage);

        // Flatten the paginated groups back to items array
        $items = $paginatedGroups->flatten(1)->values()->all();

        return Inertia::render('module/gudang/data-barang-keluar/index', [
            'title' => 'Data Barang Keluar',
            'dataBarangKeluar' => $items,
            'pagination' => [
                'current_page' => $currentPage,
                'last_page' => $lastPage,
                'per_page' => $perPage,
                'total' => $total,
                'from' => $total > 0 ? $offset + 1 : null,
                'to' => $total > 0 ? min($offset + $perPage, $total) : null,
            ],
            'filters' => [
                'search' => $search,
                'per_page' => $perPage,
            ],
        ]);
    }
}
