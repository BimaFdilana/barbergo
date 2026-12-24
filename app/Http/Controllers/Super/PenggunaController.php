<?php

namespace App\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Daftar seluruh pengguna platform: super admin, pemilik gerai, pelanggan.
 *
 * Hanya bisa dibaca. Menghapus atau mengganti peran orang lewat panel ini
 * belum dibuka karena satu salah klik bisa mengunci pemilik dari gerainya
 * sendiri, dan belum ada jejak audit yang mencatat siapa mengubah apa.
 */
class PenggunaController extends Controller
{
    public function index(Request $request): View
    {
        $saringan = $request->validate([
            'peran' => ['nullable', Rule::in(array_keys(User::ROLE_META))],
            'cari'  => ['nullable', 'string', 'max:80'],
        ]);

        $cari  = trim($saringan['cari'] ?? '');
        $peran = $saringan['peran'] ?? null;

        $pengguna = User::query()
            ->with('barbershop:id,nama,slug,status')
            ->withCount('bookings')
            ->when($peran, fn ($q) => $q->where('role', $peran))
            ->when($cari !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', '%'.$cari.'%')
                ->orWhere('email', 'like', '%'.$cari.'%')))
            ->orderByRaw("FIELD(role, 'superadmin', 'developer', 'owner', 'customer')")
            ->orderBy('name')
            ->paginate(20)->withQueryString();

        return view('super.pengguna', [
            'pengguna' => $pengguna,
            'cari'     => $cari,
            'peran'    => $peran,
            'jumlah'   => User::selectRaw('role, COUNT(*) AS n')->groupBy('role')->pluck('n', 'role'),
            'semua'    => User::count(),
        ]);
    }
}
