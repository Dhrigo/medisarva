<?php

namespace App\Http\Controllers\Module\Integrasi;

use App\Http\Controllers\Controller;
use App\Models\Bridging\BridgingLog;
use App\Services\Bridging\PemantauKesehatan;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Halaman jejak bridging (audit N-58).
 *
 * SEMUA panggilan keluar (BPJS, Satu Sehat, Kemenkes, iDRG, LIS) tercatat
 * pada tabel bridging_logs oleh PencatatLog. Halaman ini membuat jejak itu
 * bisa dibaca petugas: filter per sistem/status pancarian endpoint.
 */
final class Jejak_Bridging_Controller extends Controller
{
    public function index(Request $request, PemantauKesehatan $pemantau): Response
    {
        $this->authorizeTampil();

        $daftar = BridgingLog::query()
            ->when($request->filled('sistem'), fn (Builder $q) => $q->where('sistem', $request->string('sistem')))
            ->when($request->filled('status'), function (Builder $q) use ($request): void {
                $status = (string) $request->input('status');
                match ($status) {
                    'sukses' => $q->whereBetween('kode_http', [200, 299]),
                    'gelat' => $q->where(function (Builder $sub) {
                        $sub->whereNull('kode_http')->orWhere('kode_http', '<', 200)->orWhere('kode_http', '>=', 300);
                    }),
                    default => $q,
                };
            })
            ->when($request->filled('cari'), fn (Builder $q) => $q->where('endpoint', 'like', '%'.trim((string) $request->input('cari')).'%'))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('module/integrasi/jejak/index', [
            'kesehatan' => $pemantau->statusTerakhir(),
            'daftar' => $daftar->through(fn (BridgingLog $log) => [
                'id' => $log->id,
                'sistem' => $log->sistem,
                'endpoint' => $log->endpoint,
                'metode' => $log->metode,
                'kode_http' => $log->kode_http,
                'durasi_ms' => $log->durasi_ms,
                'ip_asal' => $log->ip_asal,
                'created_at' => $log->created_at?->format('d-m-Y H:i'),
                'request' => $log->request,
                'response' => $log->response,
            ]),
            'filter' => [
                'sistem' => $request->string('sistem', '')->toString(),
                'status' => $request->string('status', '')->toString(),
                'cari' => $request->string('cari', '')->toString(),
            ],
        ]);
    }

    /**
     * Izin melihat jejak: milik petugas bridging, bukan semua staf.
     */
    private function authorizeTampil(): void
    {
        abort_if(! auth()->user()?->hasIzin('bridging_satusehat.view'), 403, 'Tanpa izin bridging_satusehat.view.');
    }
}
