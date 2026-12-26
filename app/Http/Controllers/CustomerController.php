<?php

namespace App\Http\Controllers;

use App\Models\Barbershop;
use App\Models\Booking;
use Illuminate\Http\Request;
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

    /** Daftar pesanan per status; yang dibuka lebih dulu adalah yang akan datang. */
    public function booking(Request $request): View
    {
        $status = $request->query('status');
        $status = in_array($status, [...Booking::STATUS, 'semua'], true) ? $status : 'menunggu';

        $milikku = Booking::where('user_id', auth()->id());

        return view('pelanggan.booking', [
            'status' => $status,
            'jumlah' => (clone $milikku)->selectRaw('status, COUNT(*) AS n')->groupBy('status')->pluck('n', 'status'),
            'daftar' => $milikku
                ->with(['barbershop', 'service', 'barber', 'review'])
                ->when($status !== 'semua', fn ($q) => $q->where('status', $status))
                // yang akan datang di atas, mulai dari yang paling dekat; jadwal
                // lewat yang belum ditandai gerai menyusul di bawahnya
                ->when($status === 'menunggu', fn ($q) => $q
                    ->orderByRaw('TIMESTAMP(tanggal, jam) < ?', [now()])
                    ->orderByRaw('ABS(TIMESTAMPDIFF(MINUTE, ?, TIMESTAMP(tanggal, jam)))', [now()]))
                ->orderByDesc('tanggal')->orderByDesc('jam')->orderByDesc('id')
                ->paginate(10)->withQueryString(),
        ]);
    }
}
