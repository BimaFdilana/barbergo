@include('errors.partial', [
    'kode'  => 404,
    'judul' => 'Halaman ini tidak ada',
    'pesan' => 'Mungkin tautannya sudah berubah, atau gerai yang dituju sedang '
        .'tidak tayang. Coba cari barbershop terdekat dari halaman pencarian.',
    'aksi'  => [
        ['Cari barbershop', route('cari'), 'primary'],
        ['Ke beranda', url('/'), 'secondary'],
    ],
])
