# Pengujian Black Box

> Dokumen ini **dihasilkan otomatis** oleh `tests/Feature/BlackBoxTest.php`.
> Kolom "Hasil pengujian" berisi hasil yang benar-benar terjadi saat test
> dijalankan, bukan hasil yang diketik tangan. Kalau perilaku sistem berubah,
> testnya gagal lebih dulu sebelum tabel ini sempat ikut salah.
>
> Perbarui dengan: `php artisan test --filter=BlackBoxTest`
>
> Dijalankan terakhir: 26 Desember 2026 — **41 kasus, seluruhnya valid**.

Metode pengujian yang dipakai adalah **black box testing**: sistem diuji dari
sisi masukan dan keluaran saja, tanpa melihat kode di dalamnya. Tiap kasus
dijalankan lewat permintaan HTTP sungguhan ke aplikasi, persis seperti yang
dilakukan peramban pengguna.

### Pencarian

| No | Skenario | Masukan | Hasil yang diharapkan | Hasil pengujian | Kesimpulan |
|---|---|---|---|---|---|
| 1 | Membuka halaman cari tanpa menyalakan lokasi | — | Seluruh gerai aktif tampil tanpa kolom jarak | HTTP 200, gerai aktif tampil | Valid |
| 2 | Mencari dari koordinat pengguna, radius 10 km | lat 1.469864, lng 102.114166, radius 10 km | Gerai terurut dari yang terdekat, jarak tampil dalam km | HTTP 200, jarak tampil dan gerai terurut menaik | Valid |
| 3 | Radius dipersempit dari 10 km ke 1 km | radius 1 km | Gerai di luar 1 km tidak ikut tampil | Hai Barbershop (±6,9 km) hilang dari hasil saat radius 1 km | Valid |
| 4 | Koordinat di luar rentang bumi | lat 95 (batas ±90) | Ditolak validasi, pencarian tidak dijalankan | Validasi menolak kolom lat | Valid |
| 5 | Mencari berdasarkan kata kunci nama gerai | kata kunci "Razor" | Hanya gerai yang namanya cocok | Hanya Razor Barbershop yang tampil | Valid |
| 6 | Membuka gerai yang belum lolos verifikasi | slug gunting-emas | Tidak bisa dibuka publik | HTTP 404 | Valid |

### Autentikasi

| No | Skenario | Masukan | Hasil yang diharapkan | Hasil pengujian | Kesimpulan |
|---|---|---|---|---|---|
| 7 | Pelanggan masuk dengan sandi benar | ahmad01@mail.test + sandi benar | Masuk dan diarahkan ke beranda pelanggan | Diarahkan ke /beranda | Valid |
| 8 | Masuk dengan sandi salah | sandi tidak cocok | Ditolak, pesan galat tampil, tidak masuk | Validasi menolak kolom email, pengguna tetap tamu | Valid |
| 9 | Pemilik gerai masuk | owner.razor@barbergo.test | Diarahkan ke panel mitra | Diarahkan ke /admin | Valid |
| 10 | Super admin masuk | admin@barbergo.test | Diarahkan ke panel platform | Diarahkan ke /super | Valid |
| 11 | Mendaftar dengan email yang sudah terpakai | email ahmad01@mail.test | Ditolak, email harus unik | Validasi menolak kolom email | Valid |
| 12 | Ulangi kata sandi tidak sama | sandi dan ulangi sandi berbeda | Ditolak validasi | Validasi menolak kolom password | Valid |
| 13 | Membuka panel mitra tanpa masuk | tanpa sesi | Dialihkan ke halaman masuk | Dialihkan ke /masuk | Valid |

### Daftar mitra

| No | Skenario | Masukan | Hasil yang diharapkan | Hasil pengujian | Kesimpulan |
|---|---|---|---|---|---|
| 14 | Mendaftarkan barbershop baru | profil gerai + koordinat + akun pemilik | Gerai tersimpan berstatus menunggu verifikasi | Gerai dibuat dengan status "menunggu", pemilik langsung masuk ke panel | Valid |
| 15 | Gerai baru dibuka publik sebelum diverifikasi | slug barber-baru | Belum tayang di pencarian | HTTP 404 | Valid |
| 16 | Koordinat diketik dengan koma desimal | lat "1,4742", lng "102,1089" | Diterima — koma dinormalkan jadi titik | Gerai tersimpan, koordinat tercatat sebagai 1.4742 / 102.1089 | Valid |
| 17 | Mendaftar tanpa menandai lokasi | lat & lng kosong | Ditolak, lokasi wajib diisi | Validasi menolak kolom lat | Valid |

### Pemesanan

| No | Skenario | Masukan | Hasil yang diharapkan | Hasil pengujian | Kesimpulan |
|---|---|---|---|---|---|
| 18 | Membuka halaman pemesanan gerai | gerai razor-barber | Daftar layanan, kapster, tanggal, dan slot jam tampil | HTTP 200, layanan dan slot tampil | Valid |
| 19 | Memesan slot yang masih kosong | 24 Des 2026, 14.00, kapster Dimas Aryo | Pesanan tersimpan dan kode tiket terbit | Tiket terbit: BRG-NXR41I, status "menunggu" | Valid |
| 20 | Dua pelanggan memesan kapster & jam yang sama | slot 24 Des 2026 14.00 yang sudah terisi | Pesanan kedua ditolak, slot tidak dobel | Validasi menolak kolom jam, booking kedua tidak tersimpan | Valid |
| 21 | Memesan untuk tanggal yang sudah lewat | 20 Des 2026 (hari ini 23 Des) | Ditolak validasi | Validasi menolak kolom tanggal | Valid |
| 22 | Membuka tiket dengan kode yang benar | kode BRG-NXR41I | Tiket dan QR code tampil | HTTP 200, tiket tampil | Valid |
| 23 | Membuka tiket dengan kode yang tidak ada | kode BRG-TIDAKADA | Halaman tidak ditemukan | HTTP 404 | Valid |
| 24 | Membatalkan pesanan sendiri | tiket BRG-NXR41I | Status berubah jadi batal, slot kembali kosong | Status "batal", slot bisa dipesan lagi | Valid |

### Panel mitra

| No | Skenario | Masukan | Hasil yang diharapkan | Hasil pengujian | Kesimpulan |
|---|---|---|---|---|---|
| 25 | Pemilik membuka dashboard gerainya | akun owner.razor | Ringkasan pendapatan, booking, dan grafik tampil | HTTP 200, dashboard tampil | Valid |
| 26 | Menambah layanan baru | nama "Hair Coloring", harga "135.000", 60 menit | Layanan tersimpan, harga terbaca sebagai angka | Tersimpan dengan harga Rp 135.000 | Valid |
| 27 | Menyimpan layanan dengan kolom kosong | seluruh kolom dikosongkan | Ditolak validasi, kolom ditandai | Validasi menolak kolom nama, harga, dan durasi_menit | Valid |

### Keuangan

| No | Skenario | Masukan | Hasil yang diharapkan | Hasil pengujian | Kesimpulan |
|---|---|---|---|---|---|
| 28 | Mencatat pengeluaran manual | Sewa Tempat, "1.250.000", 20 Des 2026 | Transaksi tersimpan dan masuk hitungan laba rugi | Tersimpan Rp 1.250.000 | Valid |
| 29 | Mengubah transaksi otomatis dari booking | transaksi bertanda otomatis | Ditolak — buku kas harus cocok dengan riwayat pesanan | HTTP 403 | Valid |
| 30 | Mengunduh laporan laba rugi sebagai PDF | periode bulan berjalan | Berkas PDF terunduh | HTTP 200, content-type application/pdf | Valid |
| 31 | Mengunduh buku kas sebagai Excel | periode bulan berjalan | Berkas .xlsx terunduh | HTTP 200, berkas spreadsheet terkirim | Valid |

### Super admin

| No | Skenario | Masukan | Hasil yang diharapkan | Hasil pengujian | Kesimpulan |
|---|---|---|---|---|---|
| 32 | Membuka dashboard platform | akun admin@barbergo.test | Statistik seluruh gerai dan antrean verifikasi tampil | HTTP 200, statistik lintas gerai tampil | Valid |
| 33 | Menolak pendaftar tanpa menulis alasan | status "ditolak", catatan kosong | Ditolak — alasan wajib diisi | Validasi menolak kolom catatan | Valid |
| 34 | Menyetujui pendaftar baru | status "aktif" | Gerai tayang di pencarian pelanggan | Status jadi "aktif", halaman publiknya terbuka (HTTP 200) | Valid |
| 35 | Membekukan gerai bermasalah | status "nonaktif" + alasan | Gerai hilang dari pencarian, booking lama tidak dibatalkan | Halaman publiknya jadi HTTP 404, data booking tetap utuh | Valid |

### Isolasi data

| No | Skenario | Masukan | Hasil yang diharapkan | Hasil pengujian | Kesimpulan |
|---|---|---|---|---|---|
| 36 | Pemilik membuka layanan milik gerai lain | ID layanan gerai Hai Barbershop | Tidak ditemukan — data antar gerai terpisah | HTTP 404 | Valid |

### Isolasi peran

| No | Skenario | Masukan | Hasil yang diharapkan | Hasil pengujian | Kesimpulan |
|---|---|---|---|---|---|
| 37 | Pemilik gerai membuka panel platform | akun owner.razor ke /super | Ditolak, dikembalikan ke panelnya sendiri | Dialihkan ke /admin | Valid |
| 38 | Pelanggan membuka panel mitra | akun pelanggan ke /admin | Ditolak, dikembalikan ke beranda | Dialihkan ke /beranda | Valid |
| 39 | Super admin membuka panel mitra | akun super admin ke /admin | Dikembalikan ke panel platform | Dialihkan ke /super | Valid |

### Halaman galat

| No | Skenario | Masukan | Hasil yang diharapkan | Hasil pengujian | Kesimpulan |
|---|---|---|---|---|---|
| 40 | Membuka alamat yang tidak terdaftar | /alamat-yang-tidak-ada | Halaman 404 bergaya situs, bukan layar putih | HTTP 404 dengan halaman "Halaman ini tidak ada" | Valid |
| 41 | Galat server saat database tidak bisa dihubungi | koneksi database diputus | Halaman 500 tetap tampil utuh | Halaman 500 dirender tanpa query dan tanpa aset Vite | Valid |


## Catatan

- Pengujian dijalankan di atas database bersih yang dibuat ulang tiap kali
  test berjalan, jadi hasilnya tidak bergantung pada data sisa pengujian lain.
- Waktu sistem dibekukan di **23 Desember 2026, 09.00 WIB** supaya kasus yang
  menyangkut "hari ini", "tanggal lewat", dan "slot yang sudah terlewat"
  selalu memberi hasil yang sama.
- Pengujian unit dan integrasi lain (perhitungan Haversine, agregasi
  dashboard, isolasi multi-tenant) ada di berkas test terpisah; lihat tabel
  di [README.md](../README.md).