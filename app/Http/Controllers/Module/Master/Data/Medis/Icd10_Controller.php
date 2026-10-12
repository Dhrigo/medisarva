<?php

namespace App\Http\Controllers\Module\Master\Data\Medis;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Module\Integrasi\BPJS\Pcare_Controller;
use App\Models\Module\Master\Data\Medis\Icd10;
use App\Models\Module\Master\Data\Medis\icd10_rule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class Icd10_Controller extends Controller
{
    public function index(Request $request)
    {
        $query = Icd10::query();

        // Search functionality
        if ($request->has('search') && $request->search != '') {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'LIKE', "%{$search}%")
                    ->orWhere('kode', 'LIKE', "%{$search}%");
            });
        }

        // Get paginated results
        $icd10s = $query->paginate(10);

        // Load rules for all items in the current page
        $icd10s->load('rules');

        // Transform the data to include rules array
        $icd10s->getCollection()->transform(function ($icd10) {
            // Extract rules array from the first rule record
            $rulesData = [];
            if ($icd10->rules && $icd10->rules->isNotEmpty()) {
                $firstRule = $icd10->rules->first();
                $rulesData = $firstRule->rules ?? [];
            }

            // Return the transformed data
            $icd10->rules = $rulesData;

            return $icd10;
        });

        return Inertia::render('module/master/medis/icd10/index', [
            'icd10s' => $icd10s,
            'filters' => $request->only(['search']),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'kode' => 'required|string|max:255',
            'nama' => 'required|string|max:255',
            'perlu_rujuk' => 'required',
            'tacc_rules' => 'nullable|array',
            'tacc_rules.*.type' => 'required_with:tacc_rules|string|in:time,age,complication,comorbidity',
            'tacc_rules.*.value' => 'required_with:tacc_rules|string|max:255',
        ]);

        DB::transaction(function () use ($request) {
            // Buat ICD10
            $icd10 = Icd10::create([
                'kode' => strtoupper($request->kode),
                'nama' => ucfirst(strtolower($request->nama)),
                'perlu_rujuk' => $request->perlu_rujuk,
            ]);

            // Jika perlu rujuk dan ada rules, simpan dalam format JSON
            if ($request->perlu_rujuk === 'YA' && ! empty($request->tacc_rules)) {
                \Log::info('Saving TACC rules', [
                    'icd10_id' => $icd10->id,
                    'rules' => $request->tacc_rules,
                ]);

                $rule = icd10_rule::create([
                    'icd10_id' => $icd10->id,
                    'rules' => $request->tacc_rules,
                ]);

                \Log::info('TACC rules saved', [
                    'rule_id' => $rule->id,
                    'saved_rules' => $rule->rules,
                ]);
            }
        });

        return redirect()->back()->with('success', 'ICD-10 berhasil ditambahkan');
    }

    public function update(Request $request, Icd10 $icd10)
    {
        $request->validate([
            'kode' => 'required|string|max:255',
            'nama' => 'required|string|max:255',
            'perlu_rujuk' => 'required',
            'tacc_rules' => 'nullable|array',
            'tacc_rules.*.type' => 'required_with:tacc_rules|string|in:time,age,complication,comorbidity',
            'tacc_rules.*.value' => 'required_with:tacc_rules|string|max:255',
        ]);

        DB::transaction(function () use ($request, $icd10) {
            // Update ICD10
            $icd10->update([
                'kode' => strtoupper($request->kode),
                'nama' => ucfirst(strtolower($request->nama)),
                'perlu_rujuk' => $request->perlu_rujuk,
            ]);

            // Hapus rules lama
            $icd10->rules()->delete();

            // Jika perlu rujuk dan ada rules, simpan rules baru
            if ($request->perlu_rujuk === 'YA' && ! empty($request->tacc_rules)) {
                \Log::info('Updating TACC rules', [
                    'icd10_id' => $icd10->id,
                    'rules' => $request->tacc_rules,
                ]);

                $rule = icd10_rule::create([
                    'icd10_id' => $icd10->id,
                    'rules' => $request->tacc_rules,
                ]);

                \Log::info('TACC rules updated', [
                    'rule_id' => $rule->id,
                    'saved_rules' => $rule->rules,
                ]);
            }
        });

        return redirect()->back()->with('success', 'ICD-10 berhasil diubah');
    }

    public function destroy(Icd10 $icd10)
    {
        $icd10->delete();

        return redirect()->back()->with('success', 'ICD-10 berhasil dihapus');
    }

    public function sync($kode)
    {

        try {
            // Call ke controller PCare untuk ambil data alergi
            $pcareController = new Pcare_Controller;
            $response = $pcareController->get_diagnosa($kode); // harus return JsonResponse

            // Ambil data JSON langsung
            $data = json_decode($response->getContent(), true); // decode ke array

            if (empty($data['data'])) {
                return redirect()->back()->withErrors(['msg' => 'Data alergi kosong dari PCare']);
            }

            // Loop melalui data PCare dan simpan ke DB
            foreach ($data['data'] as $item) {
                $icd10 = Icd10::updateOrCreate(
                    ['nama' => $item['nama']],
                    [
                        'kode' => $item['kode'] ?? null,
                        'perlu_rujuk' => $item['status_rujuk'],
                    ]
                );

                // Jika ada data TACC dari PCare, simpan ke rules
                if (isset($item['tacc_rules']) && ! empty($item['tacc_rules'])) {
                    // Hapus rules lama dan buat baru
                    $icd10->rules()->delete();
                    icd10_rule::create([
                        'icd10_id' => $icd10->id,
                        'rules' => $item['tacc_rules'],
                    ]);
                }
            }

            return redirect()->back()->with('success', 'Sinkronisasi ICD-10 berhasil');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Sinkronisasi ICD-10 gagal: '.$e->getMessage());
        }
    }

    public function getRules($kode)
    {
        try {
            $icd10 = Icd10::where('kode', strtoupper($kode))->first();

            if (! $icd10) {
                \Log::warning("ICD10 not found for kode: {$kode}");

                return response()->json([
                    'success' => false,
                    'message' => 'ICD-10 tidak ditemukan',
                    'rules' => [],
                ], 404);
            }

            \Log::info('ICD10 found', ['id' => $icd10->id, 'kode' => $icd10->kode]);

            // Load rules relation
            $rulesCollection = $icd10->rules()->get();

            \Log::info('Rules query result', [
                'collection_class' => get_class($rulesCollection),
                'count' => $rulesCollection->count(),
                'is_empty' => $rulesCollection->isEmpty(),
                'data' => $rulesCollection->toArray(),
            ]);

            // Get rules array from first rule record
            $rulesData = null;
            if ($rulesCollection->isNotEmpty()) {
                $firstRule = $rulesCollection->first();
                \Log::info('First rule record', [
                    'id' => $firstRule->id,
                    'icd10_id' => $firstRule->icd10_id,
                    'rules_raw' => $firstRule->getRawOriginal('rules'),
                    'rules_cast' => $firstRule->rules,
                ]);
                $rulesData = $firstRule->rules; // Already cast to array
                \Log::info('Rules data extracted', ['rules' => $rulesData]);
            } else {
                \Log::warning('No rules found for ICD10', [
                    'icd10_id' => $icd10->id,
                    'query' => $icd10->rules()->toSql(),
                    'bindings' => $icd10->rules()->getBindings(),
                ]);
            }

            return response()->json([
                'success' => true,
                'rules' => $rulesData,
                'perlu_rujuk' => $icd10->perlu_rujuk,
            ]);
        } catch (\Exception $e) {
            \Log::error('Error in getRules: '.$e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Error: '.$e->getMessage(),
                'rules' => [],
            ], 500);
        }
    }

    public function getList()
    {
        try {
            $icd10s = Icd10::select('id', 'kode', 'nama')
                ->orderBy('kode')
                ->get();

            return response()->json([
                'success' => true,
                'data' => $icd10s,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error: '.$e->getMessage(),
                'data' => [],
            ], 500);
        }
    }
}
