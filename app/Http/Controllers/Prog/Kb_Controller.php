<?php

namespace App\Http\Controllers\Prog;

use App\Http\Controllers\Controller;
use App\Models\Prog\KbPeserta;
use App\Services\Prog\LayananKiaKb;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use RuntimeException;

/**
 * Peserta KB beserta jadwal kontrol ulang.
 */
class Kb_Controller extends Controller
{
    public function __construct(
        private readonly LayananKiaKb $layanan,
    ) {}

    /**
     * Daftar peserta KB.
     */
    public function index(Request $request)
    {
        Gate::authorize('kb.view');

        $daftar = KbPeserta::query()
            ->when($request->query('status'), fn ($query, $status) => $query->where('status', $status))
            ->when($request->query('metode'), fn ($query, $metode) => $query->where('metode', $metode))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('module/prog/kb/index', [
            'daftar' => $daftar,
            'filter' => $request->only(['status', 'metode']),
        ]);
    }

    /**
     * Daftarkan peserta KB baru.
     */
    public function store(Request $request)
    {
        Gate::authorize('kb.create');

        $data = $request->validate([
            'pasien_id' => ['required', 'integer'],
            'metode' => ['required', 'in:IUD,implant,suntik,pil,kondom,MOP,MOW'],
            'tanggal_pasang' => ['required', 'date'],
            'kontrol_berikutnya' => ['nullable', 'date'],
            'status' => ['nullable', 'in:aktif,lepas'],
        ]);

        try {
            $this->layanan->daftarKb($data);
        } catch (RuntimeException $galat) {
            return back()->with('error', $galat->getMessage());
        }

        return back()->with('success', 'Peserta KB berhasil didaftarkan.');
    }

    /**
     * Jadwalkan kontrol ulang peserta KB.
     */
    public function kontrol(Request $request, KbPeserta $kb)
    {
        Gate::authorize('kb.create');

        $data = $request->validate([
            'tanggal' => ['required', 'date'],
        ]);

        try {
            $this->layanan->kontrolUlang($kb, $data['tanggal']);
        } catch (RuntimeException $galat) {
            return back()->with('error', $galat->getMessage());
        }

        return back()->with('success', 'Kontrol ulang KB berhasil dijadwalkan.');
    }
}
