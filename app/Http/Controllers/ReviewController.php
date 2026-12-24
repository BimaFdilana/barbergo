<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReviewRequest;
use App\Models\Booking;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function create(Booking $booking): View
    {
        $booking = $this->milikSendiri($booking);

        if ($booking->review) {
            abort(409, 'Pesanan ini sudah pernah diulas.');
        }

        return view('pelanggan.ulasan', ['booking' => $booking]);
    }

    public function store(StoreReviewRequest $request, Booking $booking): RedirectResponse
    {
        $booking = $this->milikSendiri($booking);

        if ($booking->review) {
            return redirect()->route('booking.index')
                ->with('peringatan', 'Pesanan itu sudah pernah kamu ulas.');
        }

        Review::create([
            'booking_id'    => $booking->id,
            'user_id'       => $booking->user_id,
            'barbershop_id' => $booking->barbershop_id,
            'rating'        => $request->validated()['rating'],
            'komentar'      => $request->validated()['komentar'] ?? null,
            'tanggal'       => today(),
        ]);

        return redirect()->route('booking.index')
            ->with('sukses', 'Terima kasih, ulasan kamu sudah tersimpan.');
    }

    /**
     * Ulasan hanya boleh ditulis oleh pemesannya sendiri, dan hanya setelah
     * layanannya benar-benar selesai — bukan dari pesanan yang masih menunggu
     * atau sudah dibatalkan.
     */
    private function milikSendiri(Booking $booking): Booking
    {
        $booking = Booking::withoutGlobalScope('tenant')
            ->with(['barbershop', 'service', 'barber', 'review'])
            ->findOrFail($booking->id);

        abort_unless($booking->user_id === auth()->id(), 403);
        abort_unless($booking->status === 'selesai', 403, 'Ulasan baru bisa ditulis setelah layanan selesai.');

        return $booking;
    }
}
