<?php

namespace App\Http\Controllers\Pembayaran;

use App\Http\Controllers\Controller;
use App\Models\Module\Pasien\Pasien;
use App\Models\Module\Pemdaftaran\Pendaftaran;
use App\Models\Pembayaran\Deposit;
use App\Models\Pembayaran\Piutang;
use App\Models\Pembayaran\Tagihan;
use App\Models\Pembayaran\VirtualAccount;
use App\Services\Pembayaran\LayananDeposit;
use App\Services\Pembayaran\LayananPiutang;
use App\Services\Pembayaran\LayananTagihan;
use App\Services\Pembayaran\LayananVirtualAccount;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Dana kasir: piutang + angsuran, deposit setor/tarik/bayar tagihan, dan
 * virtual account.
 *
 * Aturan tiap domain dipikul di service Layanan*; kontroler hanya
 * menerjemahkan permintaan HTTP dan hak akses.
 */
class Dana_Controller extends Controller
{
    public function __construct(
        private readonly LayananPiutang $piutang,
        private readonly LayananDeposit $deposit,
        private readonly LayananVirtualAccount $va,
        private readonly LayananTagihan $tagihan,
    ) {}

    public function index()
    {
        Gate::authorize('kasir.view');

        return Inertia::render('module/kasir/dana/index', [
            'piutangs' => Piutang::query()
                ->with('pasien:id,nama,no_rm')
                ->latest('id')
                ->paginate(15, ['*'], 'halaman_piutang')
                ->withQueryString(),
            'deposits' => Deposit::query()
                ->with('pasien:id,nama,no_rm')
                ->latest('id')
                ->paginate(15, ['*'], 'halaman_deposit')
                ->withQueryString(),
            'va' => VirtualAccount::query()
                ->with('tagihan:id,nomor')
                ->latest('id')
                ->paginate(15, ['*'], 'halaman_va')
                ->withQueryString(),
            'pasiens' => Pasien::query()
                ->latest('id')
                ->limit(50)
                ->get(['id', 'nama', 'no_rm']),
            'pendaftarans' => Pendaftaran::query()
                ->with('pasien:id,nama,no_rm')
                ->where('final_hasil', true)
                ->latest('id')
                ->limit(50)
                ->get(['id', 'pasien_id', 'nomor_register']),
            'tagihansTerkunci' => Tagihan::query()
                ->where('terkunci', true)
                ->latest('id')
                ->limit(100)
                ->get(['id', 'nomor', 'total']),
        ]);
    }

    // --- Piutang ---

    public function piutangStore(Request $request)
    {
        Gate::authorize('kasir.piutang_create');

        $data = $request->validate([
            'pasien_id' => ['required', 'integer', 'exists:pasiens,id'],
            'pembayaran_tagihan_id' => ['nullable', 'integer', 'exists:pembayaran_tagihans,id'],
            'total' => ['required', 'numeric', 'gt:0'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ]);

        $pasien = Pasien::findOrFail($data['pasien_id']);
        $tagihan = isset($data['pembayaran_tagihan_id']) ? $this->tagihanJelas($data['pembayaran_tagihan_id']) : null;

        $piutang = $this->piutang->buat($pasien, $tagihan, (float) $data['total'], $data['keterangan'] ?? null, (int) $request->user()->id);

        return redirect()->back()->with('success', "Piutang {$piutang->nomor} dibuat.");
    }

    public function piutangAngsur(Request $request, Piutang $piutang)
    {
        Gate::authorize('kasir.piutang_lunasi');

        $data = $request->validate([
            'nominal' => ['required', 'numeric', 'gt:0'],
        ]);

        $this->piutang->angsur($piutang, (float) $data['nominal'], (int) $request->user()->id);

        return redirect()->back()->with('success', 'Angsuran dicatat.');
    }

    public function piutangBatal(Request $request, Piutang $piutang)
    {
        Gate::authorize('kasir.piutang_lunasi');

        $this->piutang->batalkan($piutang);

        return redirect()->back()->with('success', "Piutang {$piutang->nomor} dibatalkan.");
    }

    // --- Deposit ---

    public function depositSetor(Request $request)
    {
        Gate::authorize('kasir.deposit');

        $data = $request->validate([
            'pasien_id' => ['required', 'integer', 'exists:pasiens,id'],
            'nominal' => ['required', 'numeric', 'gt:0'],
            'referensi' => ['nullable', 'string', 'max:190'],
        ]);

        $pasien = Pasien::findOrFail($data['pasien_id']);

        $this->deposit->setor($pasien, (float) $data['nominal'], $data['referensi'] ?? null, (int) $request->user()->id);

        return redirect()->back()->with('success', 'Deposit dicatat.');
    }

    public function depositTarik(Request $request)
    {
        Gate::authorize('kasir.deposit');

        $data = $request->validate([
            'pasien_id' => ['required', 'integer', 'exists:pasiens,id'],
            'nominal' => ['required', 'numeric', 'gt:0'],
            'referensi' => ['nullable', 'string', 'max:190'],
        ]);

        $pasien = Pasien::findOrFail($data['pasien_id']);

        $this->deposit->tarik($pasien, (float) $data['nominal'], $data['referensi'] ?? null, (int) $request->user()->id);

        return redirect()->back()->with('success', 'Penarikan deposit dicatat.');
    }

    // --- Virtual account ---

    public function vaTerbit(Request $request)
    {
        Gate::authorize('kasir.virtual_account');

        $data = $request->validate([
            'pembayaran_tagihan_id' => ['required', 'integer', 'exists:pembayaran_tagihans,id'],
            'akun' => ['required', 'string', 'max:30'],
            'sub_akun' => ['nullable', 'string', 'max:10'],
            'bank' => ['nullable', 'string', 'max:40'],
            'berakhir_pada' => ['nullable', 'date'],
        ]);

        $tagihan = $this->tagihanJelas((int) $data['pembayaran_tagihan_id']);

        $va = $this->va->terbit(
            $tagihan,
            $data['akun'],
            $data['sub_akun'] ?? null,
            $data['bank'] ?? null,
            isset($data['berakhir_pada']) ? Carbon::parse($data['berakhir_pada']) : null,
        );

        return redirect()->back()->with('success', "VA {$va->nomor} diterbitkan untuk tagihan {$tagihan->nomor}.");
    }

    public function vaTerbayar(Request $request, VirtualAccount $virtual_account)
    {
        Gate::authorize('kasir.virtual_account');

        $data = $request->validate([
            'nominal' => ['nullable', 'numeric', 'gt:0'],
        ]);

        $this->va->tandaiTerbayar($virtual_account, isset($data['nominal']) ? (float) $data['nominal'] : null);

        return redirect()->back()->with('success', "VA {$virtual_account->nomor} ditandai terbayar.");
    }

    public function vaKedaluwarsakan(Request $request, VirtualAccount $virtual_account)
    {
        Gate::authorize('kasir.virtual_account');

        $this->va->kadaluwarsakan($virtual_account);

        return redirect()->back()->with('success', "VA {$virtual_account->nomor} kedaluwarsa.");
    }

    public function vaBatal(Request $request, VirtualAccount $virtual_account)
    {
        Gate::authorize('kasir.virtual_account');

        $this->va->batalkan($virtual_account);

        return redirect()->back()->with('success', "VA {$virtual_account->nomor} dibatalkan.");
    }

    private function tagihanJelas(int $id): Tagihan
    {
        return Tagihan::findOrFail($id);
    }
}
