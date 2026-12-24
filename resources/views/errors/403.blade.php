@include('errors.partial', [
    'kode'  => 403,
    'judul' => 'Halaman ini bukan untuk akunmu',
    // Laravel meneruskan $exception, tapi view ini juga dirender dari test
    'pesan' => ($exception ?? null)?->getMessage()
        ? $exception->getMessage()
        : 'Akun yang sedang masuk tidak punya akses ke halaman ini. '
            .'Kalau seharusnya punya, coba keluar lalu masuk lagi dengan akun yang benar.',
    'aksi'  => [
        ['Ke beranda', url('/'), 'primary'],
        ['Masuk dengan akun lain', route('masuk'), 'secondary'],
    ],
])
