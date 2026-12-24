<?php

namespace App\Http\Controllers;

use App\Models\Barbershop;
use App\Models\Booking;
use App\Models\Review;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PageController extends Controller
{
    public function home(): View
    {
        $gerai = Barbershop::aktif()->denganRingkasan()->orderBy('nama')->get();
        $tarif = $this->tarifPerLayanan();

        return view('home', [
            'totalGerai'   => $gerai->count(),
            'rataRating'   => $gerai->avg('rata_rating'),
            'unggulan'     => $tarif->sortByDesc('booking')->take(4)->values(),
            'tarif'        => $tarif->sortBy('nama')->values(),
            'ulasan'       => $this->ulasanPilihan(),
        ]);
    }

    public function tentang(): View
    {
        return view('tentang', [
            'gerai'    => Barbershop::aktif()->count(),
            'dilayani' => Booking::withoutGlobalScope('tenant')->where('status', 'selesai')->count(),
            'ulasan'   => Review::withoutGlobalScope('tenant')->count(),
        ]);
    }

    /**
     * Rentang tarif, durasi, sebaran gerai, dan jumlah booking tiap nama layanan
     * di seluruh gerai aktif. Diambil sekali lalu dipakai dua kali di beranda —
     * kartu layanan unggulan dan penaksir tarif — jadi tidak ada kueri kedua
     * untuk data yang sama.
     *
     * `ikon` memakai slug nama layanan, yang cocok dengan berkas di
     * public/assets/services: "Regular Hair Cut" → regular-hair-cut.svg.
     */
    private function tarifPerLayanan()
    {
        return DB::table('services')
            ->join('barbershops', 'barbershops.id', '=', 'services.barbershop_id')
            ->leftJoin('bookings', 'bookings.service_id', '=', 'services.id')
            ->where('services.aktif', true)
            ->where('barbershops.status', 'aktif')
            ->groupBy('services.nama')
            ->get([
                'services.nama',
                DB::raw('MIN(services.harga) as termurah'),
                DB::raw('MAX(services.harga) as termahal'),
                DB::raw('ROUND(AVG(services.durasi_menit)) as durasi'),
                DB::raw('COUNT(DISTINCT services.barbershop_id) as gerai'),
                DB::raw('COUNT(bookings.id) as booking'),
            ])
            ->map(function (object $r) {
                $r->ikon = Str::slug($r->nama);

                return $r;
            });
    }

    /**
     * Tiga ulasan asli berbintang lima yang komentarnya cukup panjang untuk
     * dibaca sebagai kalimat utuh — bukan "mantap" sebaris.
     */
    private function ulasanPilihan()
    {
        return Review::withoutGlobalScope('tenant')
            ->where('rating', 5)
            ->whereNotNull('komentar')
            ->whereRaw('CHAR_LENGTH(komentar) >= 30')
            ->with(['user:id,name', 'barbershop:id,nama'])
            ->latest('tanggal')
            ->take(3)
            ->get();
    }
}
