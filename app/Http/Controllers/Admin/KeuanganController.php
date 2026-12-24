<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\KeuanganFilterRequest;
use App\Http\Requests\Admin\TransaksiRequest;
use App\Models\Transaction;
use App\Services\LaporanKeuangan;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Buku kas gerai: ringkasan, arus kas, dan pencatatan transaksi manual.
 *
 * Transaksi bertanda `otomatis` berasal dari booking yang ditandai selesai.
 * Baris itu tidak boleh diubah atau dihapus di sini — kalau nilainya salah,
 * yang keliru adalah bookingnya, dan memperbaikinya di dua tempat hanya akan
 * membuat laporan tidak cocok dengan riwayat pesanan.
 */
class KeuanganController extends Controller
{
    public function index(KeuanganFilterRequest $request): View
    {
        $gerai   = $request->user()->barbershop;
        $rentang = $request->rentang();
        $saringan = $request->saringan();

        $laporan = LaporanKeuangan::untuk($gerai, $rentang['dari'], $rentang['sampai'], $saringan);

        return view('admin.keuangan.index', [
            'gerai'     => $gerai,
            'rentang'   => $rentang,
            'saringan'  => $saringan,
            'pilihan'   => KeuanganFilterRequest::PERIODE,
            'kategori'  => $request->kategoriTersedia(),
            'ringkasan' => $laporan->ringkasan(),
            'arusKas'   => $laporan->arusKasBulanan(),
            'transaksi' => $laporan->transaksi(),
            'total'     => $laporan->totalSaringan(),
        ]);
    }

    public function create(): View
    {
        return view('admin.keuangan.form', [
            'transaksi' => new Transaction([
                'jenis'   => 'pengeluaran',
                'tanggal' => today(),
            ]),
        ]);
    }

    public function store(TransaksiRequest $request): RedirectResponse
    {
        $transaksi = Transaction::create($request->transaksi());

        return redirect()->route('admin.keuangan')
            ->with('sukses', ucfirst($transaksi->jenis).' '.rupiah($transaksi->nominal)
                .' dicatat: '.$transaksi->deskripsi.'.');
    }

    public function edit(Transaction $transaksi): View
    {
        abort_if($transaksi->otomatis, 403, 'Transaksi otomatis dari booking tidak bisa diubah.');

        return view('admin.keuangan.form', compact('transaksi'));
    }

    public function update(TransaksiRequest $request, Transaction $transaksi): RedirectResponse
    {
        abort_if($transaksi->otomatis, 403, 'Transaksi otomatis dari booking tidak bisa diubah.');

        $transaksi->update($request->transaksi());

        return redirect()->route('admin.keuangan')
            ->with('sukses', 'Transaksi "'.$transaksi->deskripsi.'" diperbarui.');
    }

    public function destroy(Transaction $transaksi): RedirectResponse
    {
        if ($transaksi->otomatis) {
            return back()->with('gagal', 'Transaksi ini tercatat otomatis dari booking '
                .($transaksi->booking?->kode_tiket ?? 'yang sudah selesai')
                .'. Batalkan bookingnya kalau memang keliru, jangan hapus catatan kasnya saja.');
        }

        $transaksi->delete();

        return back()->with('sukses', 'Transaksi "'.$transaksi->deskripsi.'" dihapus.');
    }
}
