<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Lab\LabParameter;
use App\Models\Master\GroupLab\GroupLab;
use App\Models\Master\GroupLab\Item;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Pengelolaan group tindakan laboratorium.
 *
 * Group adalah daftar parameter yang dicatat bersama pada satu pemeriksaan.
 * Tidak ada penghapusan di level group; hanya keanggotaan item yang dapat
 * dihapus agar group tetap menjadi referensi siapa pun yang pernah memakainya.
 */
class GroupLab_Controller extends Controller
{
    public function index()
    {
        Gate::authorize('master_data.view');

        return Inertia::render('module/master/medis/group-lab/index', [
            'daftar' => GroupLab::with('items.parameter')
                ->orderBy('nama')
                ->paginate(25),
            'parameters' => LabParameter::orderBy('nama')->limit(500)->get(['id', 'nama']),
            'groups' => GroupLab::orderBy('nama')->get(['id', 'nama']),
        ]);
    }

    public function store(Request $request)
    {
        Gate::authorize('master_data.view');

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
        ]);

        GroupLab::updateOrCreate(['nama' => $data['nama']]);

        return redirect()->back()->with('success', 'Group tindakan lab berhasil disimpan');
    }

    public function tambahItem(Request $request, GroupLab $group)
    {
        Gate::authorize('master_data.view');

        $data = $request->validate([
            'parameter_id' => ['required', 'exists:lab_parameters,id'],
            'urutan' => ['nullable', 'integer'],
        ]);

        Item::updateOrCreate(
            [
                'group_id' => $group->id,
                'parameter_id' => $data['parameter_id'],
            ],
            ['urutan' => $data['urutan'] ?? 0]
        );

        return redirect()->back()->with('success', 'Parameter berhasil ditambahkan ke group');
    }

    /**
     * Alias hapus item. Dipanggil dengan dua parameter route
     * (group, item); keanggotaan diverifikasi di destroyItem.
     */
    public function hapusItem(Request $request, GroupLab $group, Item $item)
    {
        return $this->destroyItem($request, $group, $item);
    }

    /**
     * Hapus keanggotaan parameter dalam group.
     *
     * Route memakai dua parameter (group, item). Item hanya boleh dihapus
     * bila memang milik group yang dirujuk; jika tidak, tanggap 404.
     */
    public function destroyItem(Request $request, GroupLab $group, Item $item)
    {
        Gate::authorize('master_data.view');

        if ($item->group_id !== $group->id) {
            abort(404);
        }

        $item->delete();

        return redirect()->back()->with('success', 'Parameter berhasil dihapus dari group');
    }
}
