<?php

namespace App\Http\Controllers;

use App\Models\Barbershop;
use App\Models\Booking;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function beranda(): View
    {
        $langganan = Booking::withoutGlobalScope('tenant')
            ->where('user_id', auth()->id())
            ->where('status', 'selesai')
            ->selectRaw('barbershop_id, COUNT(*) AS jumlah')
            ->groupBy('barbershop_id')
            ->orderByDesc('jumlah')
            ->first();

        return view('pelanggan.beranda', [
            'mendatang' => Booking::with(['barbershop', 'service', 'barber'])
                ->where('user_id', auth()->id())
                ->mendatang()
                ->orderBy('tanggal')->orderBy('jam')
                ->take(3)->get(),

            // rekomendasi dihitung dari rating, bukan dari lokasi: koordinat
            // pengguna tidak pernah disimpan, jadi tidak tersedia di sini.
            // Tombol "cari dari lokasi saya" di halaman ini yang mengambilnya
            // saat itu juga lalu meneruskannya ke halaman pencarian.
            'rekomendasi' => Barbershop::aktif()->denganRingkasan()
                ->having('reviews_count', '>=', 5)
                ->orderByDesc('rata_rating')
                ->take(3)->get(),

            'langganan' => $langganan
                ? Barbershop::aktif()->denganRingkasan()->find($langganan->barbershop_id)
                : null,
            'jumlahKunjungan' => $langganan->jumlah ?? 0,

            'selesai'    => Booking::withoutGlobalScope('tenant')
                ->where('user_id', auth()->id())->where('status', 'selesai')->count(),
            'belumDiulas'=> Booking::withoutGlobalScope('tenant')
                ->where('user_id', auth()->id())->where('status', 'selesai')
                ->whereDoesntHave('review')->count(),
            'totalGerai' => Barbershop::aktif()->count(),
        ]);
    }

    public function booking(): View
    {
        return view('pelanggan.booking', [
            'daftar' => Booking::with(['barbershop', 'service', 'barber'])
                ->where('user_id', auth()->id())
                ->with('review')
                ->orderByDesc('tanggal')->orderByDesc('jam')
                ->paginate(10),
        ]);
    }
}
