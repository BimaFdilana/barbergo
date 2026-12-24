<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\JadwalRequest;
use App\Http\Requests\Admin\LiburRequest;
use App\Models\Booking;
use App\Models\Holiday;
use App\Models\OperatingHour;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Jam operasional mingguan, kuota tamu per jam, dan hari libur.
 */
class JadwalController extends Controller
{
    public function index(Request $request): View
    {
        $gerai = $request->user()->barbershop;

        $jadwal = $gerai->operatingHours()->withoutGlobalScope('tenant')->get()->keyBy('hari');

        return view('admin.jadwal', [
            'gerai'  => $gerai,
            'hari'   => OperatingHour::HARI,
            'jadwal' => $jadwal,
            'libur'  => Holiday::belumLewat()->orderBy('mulai')->get(),
            'kapsterAktif' => $gerai->barbers()->withoutGlobalScope('tenant')->where('aktif', true)->count(),
        ]);
    }

    public function update(JadwalRequest $request): RedirectResponse
    {
        $gerai = $request->user()->barbershop;

        DB::transaction(function () use ($request, $gerai) {
            foreach ($request->jadwal() as $hari => $nilai) {
                $gerai->operatingHours()->withoutGlobalScope('tenant')
                    ->updateOrCreate(['hari' => $hari], $nilai);
            }

            // jam buka/tutup di profil gerai dipakai sebagai ringkasan umum,
            // misalnya di kartu hasil pencarian — ikut disesuaikan
            $buka = collect($request->jadwal())->reject->tutup;

            $gerai->update([
                'kuota_slot' => $request->input('kuota_slot') ?: null,
                'buka'       => $buka->min('jam_buka'),
                'tutup'      => $buka->max('jam_tutup'),
            ]);
        });

        return back()->with('sukses', 'Jam operasional diperbarui.');
    }

    public function simpanLibur(LiburRequest $request): RedirectResponse
    {
        $libur = Holiday::create($request->validated());

        $terdampak = Booking::whereBetween('tanggal', [$libur->mulai, $libur->selesai])
            ->where('status', 'menunggu')->count();

        $pesan = "Libur \"{$libur->keterangan}\" ({$libur->rentang_format}) disimpan.";

        // pemilik perlu tahu kalau sudah ada tamu yang memesan di tanggal itu
        if ($terdampak > 0) {
            $pesan .= " Ada {$terdampak} booking yang sudah masuk di tanggal tersebut — "
                .'hubungi pelanggannya, karena booking itu tidak ikut batal otomatis.';
        }

        return back()->with($terdampak > 0 ? 'peringatan' : 'sukses', $pesan);
    }

    public function hapusLibur(Holiday $libur): RedirectResponse
    {
        $libur->delete();

        return back()->with('sukses', "Libur \"{$libur->keterangan}\" dihapus.");
    }
}
