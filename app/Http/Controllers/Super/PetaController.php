<?php

namespace App\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use App\Services\StatistikPlatform;
use Illuminate\View\View;

/**
 * Sebaran seluruh mitra di peta, termasuk yang belum diverifikasi.
 */
class PetaController extends Controller
{
    public function __invoke(): View
    {
        $titik = StatistikPlatform::untuk(today(), today())->titikPeta();

        return view('super.peta', [
            'titik'  => $titik,
            'jumlah' => $titik->countBy('status'),
        ]);
    }
}
