<?php

namespace App\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use App\Http\Requests\Super\StatusMitraRequest;
use App\Models\Barbershop;
use App\Models\Booking;
use App\Models\Review;
use App\Models\Transaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Daftar seluruh mitra, verifikasi pendaftar baru, dan pembekuan.
 *
 * Super admin tidak pernah menghapus gerai: riwayat booking, keuangan, dan
 * ulasan pelanggan menggantung di sana. Yang bisa dilakukan hanya mengubah
 * statusnya, dan setiap penolakan atau pembekuan wajib berisi alasan.
 */
class MitraController extends Controller
{
    public function index(Request $request): View
    {
        $saringan = $request->validate([
            'status' => ['nullable', Rule::in(array_keys(Barbershop::STATUS_META))],
            'cari'   => ['nullable', 'string', 'max:80'],
        ]);

        $cari   = trim($saringan['cari'] ?? '');
        $status = $saringan['status'] ?? null;

        $mitra = Barbershop::query()
            ->with('owner:id,name,email,barbershop_id')
            ->withCount(['bookings', 'services', 'barbers'])
            ->withAvg('reviews as rating', 'rating')
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($cari !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('nama', 'like', '%'.$cari.'%')
                ->orWhere('alamat', 'like', '%'.$cari.'%')))
            // pendaftar yang menunggu selalu di atas: itu yang butuh keputusan
            ->orderByRaw("FIELD(status, 'menunggu', 'aktif', 'nonaktif', 'ditolak')")
            ->orderBy('nama')
            ->paginate(12)->withQueryString();

        return view('super.mitra.index', [
            'mitra'  => $mitra,
            'cari'   => $cari,
            'status' => $status,
            'jumlah' => Barbershop::selectRaw('status, COUNT(*) AS n')
                ->groupBy('status')->pluck('n', 'status'),
            'semua'  => Barbershop::count(),
        ]);
    }

    public function show(Barbershop $mitra): View
    {
        $mitra->loadCount(['bookings', 'services', 'barbers', 'reviews'])
            ->loadAvg('reviews as rating', 'rating');

        return view('super.mitra.show', [
            'mitra'     => $mitra,
            'pemilik'   => $mitra->owner,
            'jam'       => $mitra->operatingHours()->get()->keyBy('hari'),
            'omzet'     => (int) Transaction::withoutGlobalScope('tenant')
                ->where('barbershop_id', $mitra->id)->where('jenis', 'pemasukan')->sum('nominal'),
            'menunggu'  => Booking::withoutGlobalScope('tenant')
                ->where('barbershop_id', $mitra->id)->where('status', 'menunggu')
                ->where('tanggal', '>=', today())->count(),
            'ulasan'    => Review::withoutGlobalScope('tenant')
                ->where('barbershop_id', $mitra->id)
                ->with('user:id,name,avatar')
                ->latest()->limit(3)->get(),
        ]);
    }

    public function status(StatusMitraRequest $request, Barbershop $mitra): RedirectResponse
    {
        $baru    = $request->input('status');
        $catatan = $request->input('catatan');
        $lama    = $mitra->status;

        if ($baru === $lama) {
            return back()->with('peringatan', 'Status gerai sudah '.$mitra->statusLabel().'.');
        }

        $mitra->update([
            'status'        => $baru,
            'catatan_admin' => $catatan,
            // tanggal verifikasi hanya dicatat sekali, saat pertama disetujui
            'diverifikasi_pada' => $baru === 'aktif'
                ? ($mitra->diverifikasi_pada ?? now())
                : $mitra->diverifikasi_pada,
        ]);

        return redirect()->route('super.mitra.show', $mitra)
            ->with('sukses', $this->pesan($mitra, $lama, $baru));
    }

    private function pesan(Barbershop $mitra, string $lama, string $baru): string
    {
        return match ($baru) {
            'aktif' => $lama === 'menunggu'
                ? $mitra->nama.' disetujui dan sudah tayang di pencarian pelanggan.'
                : $mitra->nama.' diaktifkan lagi dan kembali tayang di pencarian.',
            'ditolak' => 'Pendaftaran '.$mitra->nama.' ditolak. Gerainya tidak tayang, '
                .'tapi datanya tetap tersimpan kalau nanti mereka mendaftar ulang.',
            'nonaktif' => $mitra->nama.' dibekukan. Gerainya hilang dari pencarian, '
                .'tapi booking yang terlanjur masuk tidak ikut batal — kabari pemiliknya.',
            default => 'Status '.$mitra->nama.' dikembalikan ke menunggu verifikasi.',
        };
    }
}
