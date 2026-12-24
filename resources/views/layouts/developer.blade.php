@php
    // [rute tujuan, label, ikon, pola rute yang menandai menu ini aktif]
    $menu = [
        ['dev.haversine', 'Perhitungan', 'M4 4h16v16H4zM8 8h8M8 12.5h.01M12 12.5h.01M16 12.5h.01M8 16.5h.01M12 16.5h.01M16 16.5h.01', 'dev.haversine'],
        ['dev.validasi',  'Validasi',    'M9 11.5l2.2 2.2L15.5 9M12 3.5l7.5 2.8v5.4c0 4.4-3.1 7.6-7.5 8.8-4.4-1.2-7.5-4.4-7.5-8.8V6.3z', 'dev.validasi'],
        ['cari',          'Lihat pencarian', 'M10.8 18.1a7.3 7.3 0 1 0 0-14.6 7.3 7.3 0 0 0 0 14.6ZM16.2 16.2l4.6 4.6', 'cari'],
    ];

    $beranda = 'dev.haversine';
    $peran   = 'Developer';

    $identitas = [
        'gambar' => 'assets/logo/logo-mark.svg',
        'judul'  => 'Algoritma Haversine',
        'sub'    => \App\Models\Barbershop::where('status', 'aktif')->count().' gerai aktif dihitung',
    ];
@endphp

@include('layouts.panel')
