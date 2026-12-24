<?php

namespace App\Http\Controllers\Admin;

use App\Exports\BukuKasExcel;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\KeuanganFilterRequest;
use App\Services\LaporanKeuangan;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Laporan laba rugi dan ekspornya.
 *
 * Tiga keluaran memakai satu sumber angka yang sama (LaporanKeuangan), jadi
 * yang tampil di layar, yang tercetak di PDF, dan yang terbuka di Excel tidak
 * mungkin berbeda.
 */
class LaporanController extends Controller
{
    public function index(KeuanganFilterRequest $request): View
    {
        return view('admin.keuangan.laporan', $this->bahan($request) + [
            'pilihan' => KeuanganFilterRequest::PERIODE,
        ]);
    }

    public function pdf(KeuanganFilterRequest $request): Response
    {
        $bahan = $this->bahan($request);

        $pdf = Pdf::loadView('admin.keuangan.cetak', $bahan)
            ->setPaper('a4')
            ->setOption('isRemoteEnabled', false);

        return $pdf->download($this->namaBerkas($bahan, 'pdf'));
    }

    public function excel(KeuanganFilterRequest $request): StreamedResponse
    {
        $bahan = $this->bahan($request);

        return (new BukuKasExcel(
            $bahan['gerai'],
            $bahan['rentang']['label'],
            $bahan['transaksi'],
            $bahan['labaRugi'],
        ))->unduh($this->namaBerkas($bahan, 'xlsx'));
    }

    /** @return array{gerai:mixed, rentang:array, saringan:array, labaRugi:array, transaksi:mixed, ringkasan:array} */
    private function bahan(KeuanganFilterRequest $request): array
    {
        $gerai    = $request->user()->barbershop;
        $rentang  = $request->rentang();
        $saringan = $request->saringan();

        $laporan = LaporanKeuangan::untuk($gerai, $rentang['dari'], $rentang['sampai'], $saringan);

        return [
            'gerai'     => $gerai,
            'rentang'   => $rentang,
            'saringan'  => $saringan,
            'ringkasan' => $laporan->ringkasan(),
            'labaRugi'  => $laporan->labaRugi(),
            'transaksi' => $laporan->semuaTransaksi(),
        ];
    }

    private function namaBerkas(array $bahan, string $ekstensi): string
    {
        return sprintf(
            'laporan-keuangan-%s-%s-sd-%s.%s',
            Str::slug($bahan['gerai']->nama),
            $bahan['rentang']['dari']->format('Y-m-d'),
            $bahan['rentang']['sampai']->format('Y-m-d'),
            $ekstensi,
        );
    }
}
