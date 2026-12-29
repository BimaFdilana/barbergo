<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Validasi tiket di meja kasir: kasir mengetik kode, sistem menampilkan
 * pesanannya, lalu menandainya selesai — sekaligus mencatat pemasukannya.
 */
class ValidasiTiketController extends Controller
{
    public function cari(Request $request): RedirectResponse
    {
        $data = $request->validate(
            ['kode' => ['required', 'string', 'max:16']],
            ['kode.required' => 'Masukkan kode tiketnya dulu.']
        );

        $kode = strtoupper(trim($data['kode']));
        $kode = str_starts_with($kode, 'BRG-') ? $kode : 'BRG-'.$kode;

        $booking = $this->milikGerai($request)->where('kode_tiket', $kode)->first();

        if (! $booking) {
            return back()->with('validasi', [
                'status' => 'gagal',
                'kode'   => $kode,
                'pesan'  => "Tiket {$kode} tidak ditemukan di gerai ini.",
                'saran'  => 'Periksa lagi 6 karakter setelah "BRG-". Huruf O dan angka 0 mudah tertukar.',
            ]);
        }

        return back()->with('validasi', [
            'status'     => 'ketemu',
            'booking_id' => $booking->id,
        ]);
    }

    public function selesai(Request $request, Booking $booking): RedirectResponse
    {
        $booking = $this->milikGerai($request)->findOrFail($booking->id);

        if ($booking->status !== 'menunggu') {
            return back()->with('validasi', [
                'status' => 'gagal',
                'kode'   => $booking->kode_tiket,
                'pesan'  => "Tiket {$booking->kode_tiket} berstatus {$booking->status_label}, bukan menunggu.",
                'saran'  => 'Tiket yang sudah selesai tidak perlu divalidasi lagi.',
            ]);
        }

        // menandai selesai sekaligus mencatat pemasukannya — itulah yang
        // membuat laporan keuangan tidak perlu diketik ulang
        $booking->tandaiSelesai();

        return back()->with('sukses', "Tiket {$booking->kode_tiket} ditandai selesai. "
            .rupiah($booking->harga).' tercatat sebagai pemasukan hari ini.');
    }

    private function milikGerai(Request $request)
    {
        return Booking::withoutGlobalScope('tenant')
            ->with(['user:id,name,avatar', 'service:id,nama,durasi_menit', 'barber:id,nama'])
            ->where('barbershop_id', $request->user()->barbershop_id);
    }
}
