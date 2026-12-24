<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LayananRequest;
use App\Models\Service;
use App\Services\PenyimpanFoto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Pengelolaan daftar layanan gerai.
 *
 * Seluruh query lewat global scope tenant, jadi pemilik hanya pernah melihat
 * dan mengubah layanan geraninya sendiri — termasuk lewat route model binding.
 */
class LayananController extends Controller
{
    public function __construct(private PenyimpanFoto $foto) {}

    public function index(Request $request): View
    {
        $cari   = trim((string) $request->query('cari'));
        $status = $request->query('status');

        $layanan = Service::query()
            ->withCount(['bookings as booking_count' => fn ($q) => $q->withoutGlobalScope('tenant')])
            ->when($cari !== '', fn ($q) => $q->where('nama', 'like', "%{$cari}%"))
            ->when($status === 'aktif', fn ($q) => $q->where('aktif', true))
            ->when($status === 'nonaktif', fn ($q) => $q->where('aktif', false))
            ->orderByDesc('aktif')->orderBy('nama')
            ->paginate(12)->withQueryString();

        return view('admin.layanan.index', [
            'layanan' => $layanan,
            'cari'    => $cari,
            'status'  => $status,
            'jumlah'  => [
                'semua'    => Service::count(),
                'aktif'    => Service::where('aktif', true)->count(),
                'nonaktif' => Service::where('aktif', false)->count(),
            ],
        ]);
    }

    public function create(): View
    {
        return view('admin.layanan.form', ['layanan' => new Service(['aktif' => true, 'durasi_menit' => 30])]);
    }

    public function store(LayananRequest $request): RedirectResponse
    {
        $data = $request->layanan();
        $data['slug'] = $this->slugUnik($data['nama']);

        if ($request->hasFile('foto')) {
            $data['foto'] = $this->foto->simpan($request->file('foto'), 'layanan');
        }

        $layanan = Service::create($data);

        return redirect()->route('admin.layanan.index')
            ->with('sukses', "Layanan {$layanan->nama} ditambahkan.");
    }

    public function edit(Service $layanan): View
    {
        return view('admin.layanan.form', compact('layanan'));
    }

    public function update(LayananRequest $request, Service $layanan): RedirectResponse
    {
        $data = $request->layanan();

        if ($data['nama'] !== $layanan->nama) {
            $data['slug'] = $this->slugUnik($data['nama'], $layanan->id);
        }

        if ($request->hasFile('foto')) {
            $data['foto'] = $this->foto->simpan($request->file('foto'), 'layanan', $layanan->foto);
        }

        $layanan->update($data);

        return redirect()->route('admin.layanan.index')
            ->with('sukses', "Layanan {$layanan->nama} diperbarui.");
    }

    public function destroy(Service $layanan): RedirectResponse
    {
        $terpakai = $layanan->bookings()->withoutGlobalScope('tenant')->count();

        // riwayat booking menyimpan service_id; menghapusnya akan memutus
        // laporan keuangan dan dashboard yang sudah terlanjur dibuat
        if ($terpakai > 0) {
            return back()->with('gagal', "Layanan {$layanan->nama} sudah dipakai {$terpakai} booking, "
                .'jadi tidak bisa dihapus. Nonaktifkan saja supaya tidak muncul lagi di halaman pemesanan.');
        }

        $this->foto->hapus($layanan->foto);
        $layanan->delete();

        return redirect()->route('admin.layanan.index')
            ->with('sukses', "Layanan {$layanan->nama} dihapus.");
    }

    /** Hidupkan atau matikan satu layanan tanpa membuka formulir. */
    public function aktif(Service $layanan): RedirectResponse
    {
        $layanan->update(['aktif' => ! $layanan->aktif]);

        return back()->with('sukses', "Layanan {$layanan->nama} "
            .($layanan->aktif ? 'ditampilkan lagi di halaman pemesanan.' : 'disembunyikan dari halaman pemesanan.'));
    }

    /** Slug unik di dalam satu gerai; gerai lain boleh memakai slug yang sama. */
    private function slugUnik(string $nama, ?int $kecuali = null): string
    {
        $dasar = Str::slug($nama) ?: 'layanan';
        $slug  = $dasar;
        $n     = 2;

        while (Service::where('slug', $slug)->when($kecuali, fn ($q) => $q->whereKeyNot($kecuali))->exists()) {
            $slug = $dasar.'-'.$n++;
        }

        return $slug;
    }
}
