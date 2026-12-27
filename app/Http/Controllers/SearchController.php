<?php

namespace App\Http\Controllers;

use App\Http\Requests\CariBarbershopRequest;
use App\Models\Barbershop;
use Illuminate\View\View;

/**
 * Pencarian barbershop terdekat — inti dari penerapan Algoritma Haversine.
 *
 * Jarak dihitung di SQL lewat `Barbershop::nearest()` supaya pengurutan dan
 * pembatasan radius dikerjakan database. Rincian langkah perhitungannya tidak
 * ditampilkan di sini; itu bagian panel super admin.
 */
class SearchController extends Controller
{
    public function __invoke(CariBarbershopRequest $request): View
    {
        $titik  = $request->titik();
        $radius = $titik ? $request->radius() : null;
        $urut   = $request->urutan();
        $kunci  = $request->kataKunci();

        $query = Barbershop::aktif()->denganRingkasan();

        if ($titik) {
            $query->nearest($titik['lat'], $titik['lng'], $radius);
        }

        if ($kunci) {
            $query->where(function ($w) use ($kunci) {
                $w->where('nama', 'like', "%{$kunci}%")
                  ->orWhere('alamat', 'like', "%{$kunci}%");
            });
        }

        // `nearest()` sudah mengurutkan dari terdekat; urutan lain menggantinya
        match (true) {
            $urut === 'rating' => $query->reorder()->orderByDesc('rata_rating')->orderBy('nama'),
            $urut === 'harga'  => $query->reorder()->orderBy('harga_termurah')->orderBy('nama'),
            $titik === null    => $query->reorder()->orderBy('nama'),
            default            => $query,
        };

        $hasil = $query->get();

        return view('pelanggan.cari', [
            'hasil'        => $hasil,
            'titik'        => $titik,
            'radius'       => $radius,
            'urut'         => $urut,
            'kunci'        => $kunci,
            'pusatPeta'    => $titik ?? $this->titikTengah($hasil),
            'terdekat'     => $titik && $hasil->isEmpty() ? $this->terdekat($titik) : null,
            'pilihanRadius'=> CariBarbershopRequest::RADIUS,
            'pilihanUrut'  => CariBarbershopRequest::URUTAN,
        ]);
    }

    /**
     * Gerai terdekat tanpa batas radius, untuk mengisi keadaan kosong: lebih
     * berguna tahu "yang terdekat 4,26 km" daripada sekadar "tidak ada".
     */
    private function terdekat(array $titik): ?Barbershop
    {
        return Barbershop::aktif()->nearest($titik['lat'], $titik['lng'])->first();
    }

    /** Pusat peta saat pengguna belum memberi lokasi: rata-rata titik gerai. */
    private function titikTengah($hasil): array
    {
        if ($hasil->isEmpty()) {
            return ['lat' => 1.4750, 'lng' => 102.1100];   // Bengkalis
        }

        return [
            'lat' => round($hasil->avg('lat'), 6),
            'lng' => round($hasil->avg('lng'), 6),
        ];
    }
}
