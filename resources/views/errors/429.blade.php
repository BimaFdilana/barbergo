@include('errors.partial', [
    'kode'  => 429,
    'judul' => 'Terlalu banyak percobaan',
    'pesan' => 'Permintaan dari perangkat ini sedang dibatasi sebentar. '
        .'Tunggu kira-kira satu menit, lalu coba lagi.',
    'aksi'  => [
        ['Coba lagi', url()->previous(), 'primary'],
        ['Ke beranda', url('/'), 'secondary'],
    ],
])
