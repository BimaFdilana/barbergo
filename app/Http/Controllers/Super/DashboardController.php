<?php

namespace App\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use App\Http\Requests\PeriodeRequest;
use App\Services\StatistikPlatform;
use Illuminate\View\View;

/**
 * Ringkasan seluruh platform untuk super admin.
 */
class DashboardController extends Controller
{
    public function __invoke(PeriodeRequest $request): View
    {
        $rentang = $request->rentang();
        $stat    = StatistikPlatform::untuk($rentang['dari'], $rentang['sampai']);

        return view('super.dashboard', [
            'rentang'     => $rentang,
            'pilihan'     => PeriodeRequest::PILIHAN,
            'kpi'         => $stat->kpi(),
            'pertumbuhan' => $stat->pertumbuhanBulanan(),
            'peringkat'   => $stat->peringkatGerai(),
            'antrean'     => $stat->antreanVerifikasi(),
            'kepuasan'    => $stat->kepuasan(),
        ]);
    }
}
