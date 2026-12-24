<?php

namespace App\Http\Controllers;

use App\Models\Barbershop;
use App\Models\OperatingHour;
use App\Services\HaversineService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BarbershopController extends Controller
{
    public function __construct(private readonly HaversineService $haversine) {}

    public function show(Request $request, Barbershop $gerai): View
    {
        abort_unless($gerai->tayang(), 404);

        $lepasTenant = fn ($q) => $q->withoutGlobalScope('tenant');

        $gerai->loadCount(['reviews' => $lepasTenant])
              ->loadAvg(['reviews as rata_rating' => $lepasTenant], 'rating');

        // jarak hanya ditampilkan bila pengguna datang dari hasil pencarian
        $jarak = null;
        if ($request->filled(['lat', 'lng'])) {
            $jarak = $this->haversine->format($this->haversine->jarak(
                (float) $request->query('lat'),
                (float) $request->query('lng'),
                $gerai->lat,
                $gerai->lng,
            ));
        }

        return view('pelanggan.gerai', [
            'gerai'    => $gerai,
            'jarak'    => $jarak,
            'layanan'  => $gerai->services()->withoutGlobalScope('tenant')
                                ->where('aktif', true)->orderBy('harga')->get(),
            'kapster'  => $gerai->barbers()->withoutGlobalScope('tenant')
                                ->where('aktif', true)->orderBy('nama')->get(),
            'jamBuka'  => $gerai->operatingHours()->withoutGlobalScope('tenant')->get()
                                ->sortBy(fn ($j) => array_search($j->hari, OperatingHour::HARI)),
            'ulasan'   => $gerai->reviews()->withoutGlobalScope('tenant')
                                ->with('user:id,name,avatar')
                                ->latest('tanggal')->take(5)->get(),
        ]);
    }
}
