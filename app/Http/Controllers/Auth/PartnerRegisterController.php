<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterPartnerRequest;
use App\Models\Barbershop;
use App\Models\OperatingHour;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PartnerRegisterController extends Controller
{
    public function create(): View
    {
        // peta dipusatkan di Bengkalis bila pengguna menolak izin lokasi
        return view('auth.daftar-mitra', [
            'pusatLat' => 1.4750,
            'pusatLng' => 102.1100,
        ]);
    }

    public function store(RegisterPartnerRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $user = DB::transaction(function () use ($data) {
            $gerai = Barbershop::create([
                'slug'   => $this->slugUnik($data['nama_gerai']),
                'nama'   => $data['nama_gerai'],
                'alamat' => $data['alamat'],
                'lat'    => $data['lat'],
                'lng'    => $data['lng'],
                'telp'   => $data['telp_gerai'],
                'buka'   => $data['buka'],
                'tutup'  => $data['tutup'],
                'logo'   => 'assets/logo/logo-mark.svg',
                'status' => 'menunggu',
            ]);

            // jam operasional awal: sama tiap hari, bisa diubah nanti di panel admin
            foreach (OperatingHour::HARI as $hari) {
                $gerai->operatingHours()->create([
                    'hari'      => $hari,
                    'jam_buka'  => $data['buka'],
                    'jam_tutup' => $data['tutup'],
                    'tutup'     => false,
                ]);
            }

            return User::create([
                'name'          => $data['name'],
                'email'         => $data['email'],
                'password'      => $data['password'],
                'telp'          => $data['telp_gerai'],
                'role'          => User::ROLE_OWNER,
                'barbershop_id' => $gerai->id,
            ]);
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('admin.layanan.index')
            ->with('sukses', 'Gerai kamu terdaftar dan sedang menunggu verifikasi. '
                .'Sambil menunggu, lengkapi dulu daftar layanan, kapster, dan jam bukanya — '
                .'begitu disetujui, gerai langsung tayang dan siap menerima pesanan.');
    }

    private function slugUnik(string $nama): string
    {
        $dasar = Str::slug($nama);
        $slug  = $dasar;
        $n     = 1;

        while (Barbershop::where('slug', $slug)->exists()) {
            $slug = $dasar.'-'.(++$n);
        }

        return $slug;
    }
}
