<?php

namespace App\Http\Controllers\Module\PelayananPenunjang;

use App\Http\Controllers\Controller;
use Inertia\Inertia;

class Pelayanan_Radiologi_Controller extends Controller
{
    public function index()
    {
        return Inertia::render('Module/PelayananPenunjang/Pelayanan_Radiologi');
    }
}
