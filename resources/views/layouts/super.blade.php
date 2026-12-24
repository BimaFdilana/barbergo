@php
    // [rute tujuan, label, ikon, pola rute yang menandai menu ini aktif]
    $menu = [
        ['super.dashboard', 'Dashboard', 'M3.5 10.5 12 3.5l8.5 7M5.5 9.5V20h13V9.5', 'super.dashboard'],
        ['super.mitra',     'Mitra',     'M3 21V8l6-4 6 4v13M9 21v-5h3v5M15 11h6v10h-6', 'super.mitra*'],
        ['super.peta',      'Peta',      'M9 4 3 6.5v13L9 17l6 2.5 6-2.5v-13L15 7M9 4v13M15 7v12.5', 'super.peta'],
        ['super.pengguna',  'Pengguna',  'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM4.5 20a7.5 7.5 0 0 1 15 0', 'super.pengguna'],
    ];

    $beranda = 'super.dashboard';
    $peran   = 'Super Admin';

    $identitas = [
        'gambar' => 'assets/logo/logo-mark.svg',
        'judul'  => 'BarberGo Platform',
        'sub'    => \App\Models\Barbershop::where('status', 'aktif')->count().' gerai aktif',
    ];
@endphp

@include('layouts.panel')
