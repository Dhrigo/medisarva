<?php

namespace App\Http\Controllers\Laporan;

use App\Http\Controllers\Controller;
use App\Models\Sirs\SirsIndikator;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Dasbor BOR 30 hari terakhir dari indikator hunian SIRS.
 */
class Bor_Controller extends Controller
{
    public function index(): Response
    {
        Gate::authorize('laporan.view');

        $indikator = SirsIndikator::query()
            ->orderBy('tanggal', 'desc')
            ->limit(30)
            ->get()
            ->sortBy('tanggal')
            ->values();

        $rata = fn (string $kolom): float => $indikator->isNotEmpty()
            ? round((float) $indikator->avg($kolom), 2)
            : 0;

        return Inertia::render('module/laporan/bor/index', [
            'indikator' => $indikator,
            'ringkasan' => [
                'bor' => $rata('bor'),
                'alos' => $rata('alos'),
                'toi' => $rata('toi'),
                'bto' => $rata('bto'),
            ],
        ]);
    }
}
