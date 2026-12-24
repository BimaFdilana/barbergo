<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PeriodeRequest;
use App\Services\DashboardService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(PeriodeRequest $request): View
    {
        $gerai   = $request->user()->barbershop;
        $rentang = $request->rentang();

        $data = DashboardService::untuk($gerai, $rentang['dari'], $rentang['sampai']);

        return view('admin.dashboard', [
            'gerai'       => $gerai,
            'rentang'     => $rentang,
            'pilihan'     => PeriodeRequest::PILIHAN,
            'kpi'         => $data->kpi(),
            'arusKas'     => $data->arusKas(),
            'komposisi'   => $data->komposisiLayanan(),
            'heatmap'     => $data->heatmapJam(),
            'jamOperasi'  => $data->jamOperasi(),
            'kapster'     => $data->performaKapster(),
            'layanan'     => $data->layananTerlaris(),
            'funnel'      => $data->funnel(),
            'kepuasan'    => $data->kepuasan(),
            'jadwal'      => $data->jadwalHariIni(),
            'terbaru'     => $data->bookingTerbaru(),
            'notifikasi'  => $data->notifikasi(),
        ]);
    }
}
