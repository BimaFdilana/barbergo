@php
    // [rute tujuan, label, ikon, pola rute yang menandai menu ini aktif]
    $menu = [
        ['super.dashboard', 'Dashboard', 'M3.5 10.5 12 3.5l8.5 7M5.5 9.5V20h13V9.5', 'super.dashboard'],
        ['super.mitra',     'Mitra',     'M3 21V8l6-4 6 4v13M9 21v-5h3v5M15 11h6v10h-6', 'super.mitra*'],
        ['super.peta',      'Peta',      'M9 4 3 6.5v13L9 17l6 2.5 6-2.5v-13L15 7M9 4v13M15 7v12.5', 'super.peta'],
        ['super.pengguna',  'Pengguna',  'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM4.5 20a7.5 7.5 0 0 1 15 0', 'super.pengguna'],
        ['super.haversine', 'Haversine', 'M4 4h16v16H4zM8 8h8M8 12.5h.01M12 12.5h.01M16 12.5h.01M8 16.5h.01M12 16.5h.01M16 16.5h.01', 'super.haversine'],
        ['super.validasi',  'Validasi jarak', 'M9 11.5l2.2 2.2L15.5 9M12 3.5l7.5 2.8v5.4c0 4.4-3.1 7.6-7.5 8.8-4.4-1.2-7.5-4.4-7.5-8.8V6.3z', 'super.validasi'],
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
