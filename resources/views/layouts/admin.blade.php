@php
    // [rute tujuan, label, ikon, pola rute yang menandai menu ini aktif]
    $menu = [
        ['admin.dashboard',     'Dashboard', 'M3.5 10.5 12 3.5l8.5 7M5.5 9.5V20h13V9.5', 'admin.dashboard'],
        ['admin.booking',       'Booking',   'M7 3v3M17 3v3M3.5 9h17M4.5 6h15v14h-15z', 'admin.booking*'],
        ['admin.layanan.index', 'Layanan',   'M4 7h16M4 12h16M4 17h10', 'admin.layanan.*'],
        ['admin.kapster.index', 'Kapster',   'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM4.5 20a7.5 7.5 0 0 1 15 0', 'admin.kapster.*'],
        ['admin.jadwal',        'Jadwal',    'M7 3v3M17 3v3M3.5 9h17M4.5 6h15v14h-15zM8 13h3M8 16.5h8', 'admin.jadwal*'],
        ['admin.keuangan',      'Keuangan',  'M3 7h18v12H3zM3 11h18M7 15h3', 'admin.keuangan*'],
    ];

    $beranda = 'admin.dashboard';
    $peran   = 'Pemilik';
    $gerai   = auth()->user()->barbershop;

    $identitas = $gerai ? [
        'gambar' => $gerai->logo,
        'judul'  => $gerai->nama,
        'sub'    => $gerai->tayang()
            ? 'Buka '.jam_format($gerai->buka).'–'.jam_format($gerai->tutup)
            : $gerai->statusLabel(),
    ] : null;

    // gerai yang belum tayang: tanpa penjelasan, pemiliknya hanya melihat
    // panel serba nol dan tidak tahu kenapa tidak ada pesanan masuk
    $pemberitahuan = match (true) {
        ! $gerai                => null,
        $gerai->status === 'menunggu' => [
            'variant' => 'warning',
            'judul'   => 'Gerai kamu sedang menunggu verifikasi.',
            'pesan'   => 'Belum tayang di pencarian, jadi angka di bawah masih kosong. '
                .'Sambil menunggu, lengkapi layanan, kapster, dan jam buka — '
                .'begitu disetujui, gerai langsung bisa menerima pesanan.',
        ],
        $gerai->status === 'ditolak' => [
            'variant' => 'critical',
            'judul'   => 'Pendaftaran gerai kamu ditolak.',
            'pesan'   => $gerai->catatan_admin ?: 'Hubungi pengelola platform untuk keterangan lebih lanjut.',
        ],
        $gerai->status === 'nonaktif' => [
            'variant' => 'critical',
            'judul'   => 'Gerai kamu sedang dibekukan.',
            'pesan'   => ($gerai->catatan_admin ?: 'Gerai tidak tayang di pencarian.')
                .' Booking yang sudah masuk tidak ikut batal.',
        ],
        default => null,
    };
@endphp

@include('layouts.panel')
