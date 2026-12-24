@include('errors.partial', [
    'kode'  => 419,
    'judul' => 'Halaman terlalu lama dibuka',
    'pesan' => 'Demi keamanan, formulir yang dibiarkan terbuka terlalu lama perlu '
        .'dimuat ulang sebelum dikirim. Isianmu tidak terkirim — buka lagi halamannya '
        .'dan isi sekali lagi.',
    'aksi'  => [
        ['Muat ulang halaman', url()->previous(), 'primary'],
        ['Ke beranda', url('/'), 'secondary'],
    ],
])
