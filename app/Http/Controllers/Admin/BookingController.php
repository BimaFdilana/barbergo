<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BookingFilterRequest;
use App\Models\Barber;
use App\Models\Booking;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Daftar reservasi gerai beserta perubahan statusnya. Seluruh kueri dibatasi
 * pada gerai pemilik oleh global scope `tenant`.
 */
class BookingController extends Controller
{
    public function index(BookingFilterRequest $request): View
    {
        $s = $request->saringan();

        $dasar = Booking::query()
            ->when($s['tanggal'], fn ($q, $t) => $q->whereDate('tanggal', $t))
            ->when($s['kapster'], fn ($q, $k) => $q->where('barber_id', $k))
            ->when($s['cari'] !== '', function ($q) use ($s) {
                $kata = '%'.addcslashes($s['cari'], '%_\\').'%';

                $q->where(fn ($q) => $q
                    ->where('kode_tiket', 'like', $kata)
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $kata)));
            });

        // dihitung sebelum status disaring, supaya angka di tiap tab tetap benar
        $jumlah = (clone $dasar)->selectRaw('status, COUNT(*) AS n')->groupBy('status')->pluck('n', 'status');

        // antrean dibaca dari yang paling dekat, riwayat dari yang paling baru
        $arah = $s['status'] === 'menunggu' ? 'asc' : 'desc';

        return view('admin.booking.index', [
            'saringan' => $s,
            'jumlah'   => $jumlah,
            'kapster'  => Barber::orderBy('nama')->get(['id', 'nama']),
            'daftar'   => $dasar
                ->with(['user:id,name,avatar', 'service:id,nama,durasi_menit', 'barber:id,nama'])
                ->when($s['status'] !== 'semua', fn ($q) => $q->where('status', $s['status']))
                ->orderBy('tanggal', $arah)->orderBy('jam', $arah)->orderBy('id', $arah)
                ->paginate(15)->withQueryString(),
        ]);
    }

    public function status(Request $request, Booking $booking): RedirectResponse
    {
        $tujuan = $request->validate([
            'status' => ['required', Rule::in(['selesai', 'batal', 'hangus'])],
        ])['status'];

        return DB::transaction(function () use ($booking, $tujuan) {
            // dikunci: pelanggan bisa membatalkan pada detik yang sama
            $booking = Booking::lockForUpdate()->findOrFail($booking->id);

            if ($booking->status !== 'menunggu') {
                return back()->with('gagal', "Tiket {$booking->kode_tiket} sudah berstatus {$booking->status_label}.");
            }

            if ($tujuan === 'selesai' && $booking->tanggal->isAfter(today())) {
                return back()->with('gagal', "Tiket {$booking->kode_tiket} dijadwalkan "
                    .tanggal_id($booking->tanggal).', jadi belum bisa ditandai selesai.');
            }

            if ($tujuan === 'hangus' && ! $booking->jadwalLewat()) {
                return back()->with('gagal', "Jadwal tiket {$booking->kode_tiket} belum lewat.");
            }

            if ($tujuan === 'selesai') {
                $booking->tandaiSelesai();
            } else {
                $booking->update(['status' => $tujuan]);
            }

            return back()->with('sukses', "Tiket {$booking->kode_tiket} ".match ($tujuan) {
                'selesai' => 'ditandai selesai. '.rupiah($booking->harga).' tercatat sebagai pemasukan hari ini.',
                'batal'   => 'dibatalkan. Slotnya bisa dipesan lagi.',
                'hangus'  => 'ditandai tidak datang.',
            });
        });
    }
}
