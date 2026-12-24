<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\KapsterRequest;
use App\Models\Barber;
use App\Models\OperatingHour;
use App\Services\PenyimpanFoto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Pengelolaan kapster beserta jadwal kerja mingguannya.
 */
class KapsterController extends Controller
{
    public function __construct(private PenyimpanFoto $foto) {}

    public function index(Request $request): View
    {
        $status = $request->query('status');

        $kapster = Barber::query()
            ->withCount([
                'bookings as booking_count' => fn ($q) => $q->withoutGlobalScope('tenant')
                    ->where('status', 'selesai'),
                'bookings as menunggu_count' => fn ($q) => $q->withoutGlobalScope('tenant')
                    ->where('status', 'menunggu')->whereDate('tanggal', '>=', today()),
            ])
            ->when($status === 'aktif', fn ($q) => $q->where('aktif', true))
            ->when($status === 'nonaktif', fn ($q) => $q->where('aktif', false))
            ->orderByDesc('aktif')->orderBy('nama')
            ->get();

        return view('admin.kapster.index', [
            'kapster' => $kapster,
            'status'  => $status,
            'hari'    => OperatingHour::HARI,
            'jumlah'  => [
                'semua'    => Barber::count(),
                'aktif'    => Barber::where('aktif', true)->count(),
                'nonaktif' => Barber::where('aktif', false)->count(),
            ],
        ]);
    }

    public function create(): View
    {
        return view('admin.kapster.form', [
            'kapster' => new Barber(['aktif' => true, 'hari_kerja' => OperatingHour::HARI]),
            'hari'    => OperatingHour::HARI,
        ]);
    }

    public function store(KapsterRequest $request): RedirectResponse
    {
        $data = $request->kapster();

        if ($request->hasFile('foto')) {
            $data['foto'] = $this->foto->simpan($request->file('foto'), 'kapster');
        }

        $kapster = Barber::create($data);

        return redirect()->route('admin.kapster.index')
            ->with('sukses', "Kapster {$kapster->nama} ditambahkan.");
    }

    public function edit(Barber $kapster): View
    {
        return view('admin.kapster.form', ['kapster' => $kapster, 'hari' => OperatingHour::HARI]);
    }

    public function update(KapsterRequest $request, Barber $kapster): RedirectResponse
    {
        $data = $request->kapster();

        if ($request->hasFile('foto')) {
            $data['foto'] = $this->foto->simpan($request->file('foto'), 'kapster', $kapster->foto);
        }

        $kapster->update($data);

        return redirect()->route('admin.kapster.index')
            ->with('sukses', "Data {$kapster->nama} diperbarui.");
    }

    public function destroy(Barber $kapster): RedirectResponse
    {
        $terpakai = $kapster->bookings()->withoutGlobalScope('tenant')->count();

        // barber_id pada booking bersifat nullOnDelete: menghapus kapster akan
        // mengosongkan riwayat siapa yang melayani, termasuk di laporan performa
        if ($terpakai > 0) {
            return back()->with('gagal', "{$kapster->nama} punya {$terpakai} riwayat booking, "
                .'jadi tidak bisa dihapus. Nonaktifkan saja supaya tidak kebagian jadwal baru.');
        }

        $this->foto->hapus($kapster->foto);
        $kapster->delete();

        return redirect()->route('admin.kapster.index')
            ->with('sukses', "Kapster {$kapster->nama} dihapus.");
    }

    public function aktif(Barber $kapster): RedirectResponse
    {
        $menunggu = $kapster->bookings()->withoutGlobalScope('tenant')
            ->where('status', 'menunggu')->whereDate('tanggal', '>=', today())->count();

        $kapster->update(['aktif' => ! $kapster->aktif]);

        $pesan = "{$kapster->nama} ".($kapster->aktif ? 'diaktifkan kembali.' : 'dinonaktifkan.');

        // booking yang sudah terlanjur dibuat tidak ikut batal; pemilik perlu tahu
        if (! $kapster->aktif && $menunggu > 0) {
            $pesan .= " Masih ada {$menunggu} booking yang menunggu dengan namanya — "
                .'booking itu tidak ikut batal.';
        }

        return back()->with('sukses', $pesan);
    }
}
