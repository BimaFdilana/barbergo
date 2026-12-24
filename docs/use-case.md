# Use Case Diagram

![Use case diagram BarberGo](diagrams/use-case.svg)

> Berkas: [`docs/diagrams/use-case.svg`](diagrams/use-case.svg) — format vektor,
> bisa diperbesar tanpa pecah dan langsung disisipkan ke Word atau LaTeX.
> Dihasilkan ulang dengan `python3 tools/gen_diagrams.py`.

---

## Aktor

| Aktor | Siapa | Cara masuk |
|---|---|---|
| **Pelanggan** | Siapa saja yang ingin potong rambut | Daftar sendiri lewat halaman Daftar |
| **Calon Mitra** | Pemilik barbershop yang belum terdaftar | Daftar lewat halaman Daftar Jadi Mitra |
| **Mitra** | Pemilik barbershop yang sudah diverifikasi | Akunnya dibuat saat mendaftar, aktif setelah disetujui |
| **Super Admin** | Pengelola platform | Akun dibuat lewat seeder, tidak ada pendaftaran publik |
| **Developer** | Pengembang / penguji algoritma | Akun dibuat lewat seeder, tidak ada pendaftaran publik |

**Calon Mitra dan Mitra adalah orang yang sama pada waktu yang berbeda.**
Dipisah di diagram karena hak aksesnya berbeda: sebelum diverifikasi ia hanya
bisa mengisi profil gerai, sesudahnya ia bisa menerima pesanan. Gerai yang masih
menunggu tidak muncul di pencarian pelanggan.

---

## Deskripsi use case

### Pelanggan

| Use case | Deskripsi | Prasyarat |
|---|---|---|
| Mendaftar akun | Membuat akun dengan nama, email, dan kata sandi | — |
| Masuk ke sistem | Autentikasi dengan email & kata sandi | Punya akun |
| **Mencari barbershop terdekat** | Sistem menghitung jarak dengan Haversine dari koordinat pengguna, lalu mengurutkan dari yang terdekat | Izin lokasi (opsional — tanpa izin, daftar tetap tampil tanpa jarak) |
| Melihat detail gerai & layanan | Melihat profil, daftar layanan beserta tarif & durasi, kapster, jam buka, dan ulasan | — |
| Memesan jadwal potong | Memilih layanan, kapster, tanggal, dan jam yang tersedia; sistem menerbitkan kode tiket | Sudah masuk |
| Melihat & membatalkan pesanan | Melihat riwayat pesanan; membatalkan paling lambat 2 jam sebelum jadwal | Sudah masuk, pesanan miliknya |
| Menunjukkan kode tiket | Memperlihatkan kode atau QR ke mitra saat datang | Punya pesanan aktif |
| Memberi ulasan & rating | Menilai 1–5 bintang dan menulis komentar | Pesanan berstatus selesai |

### Mitra

| Use case | Deskripsi |
|---|---|
| Mengelola layanan | Menambah, mengubah, menonaktifkan layanan beserta tarif, durasi, dan foto |
| Mengelola kapster | Menambah, mengubah, menonaktifkan kapster beserta foto |
| Mengatur jam & hari libur | Jam buka–tutup per hari, menandai hari tutup, dan tanggal libur khusus |
| Melihat dashboard gerai | Pendapatan, jumlah booking, pelanggan unik, tingkat kehadiran, grafik tren, komposisi layanan |
| **Memvalidasi kode tiket** | Memasukkan kode tiket pelanggan; sistem menandai pesanan selesai dan mencatat pemasukan otomatis |
| Mengelola buku kas | Mencatat pemasukan & pengeluaran manual di luar booking |
| Mengunduh laporan keuangan | Laba rugi dan buku kas dalam format PDF atau Excel |

### Super Admin

| Use case | Deskripsi |
|---|---|
| **Memverifikasi pendaftaran mitra** | Memeriksa gerai yang mendaftar, lalu menyetujui atau menolak dengan alasan |
| Membekukan / mengaktifkan gerai | Menghentikan sementara gerai bermasalah tanpa menghapus datanya |
| Mengelola pengguna | Melihat daftar seluruh pengguna dan perannya |
| Melihat statistik platform | Jumlah gerai, pengguna, booking, dan omzet lintas gerai; peta sebaran mitra |

### Developer

| Use case | Deskripsi |
|---|---|
| **Memeriksa perhitungan Haversine** | Menentukan titik asal dan radius, lalu melihat tiap langkah rumus, hasil saringan, dan kueri SQL-nya |
| Memvalidasi hasil sistem | Membandingkan jarak sistem dengan hitungan manual di proposal |

Aktor ini belum digambar di diagram; rincian perhitungan sengaja hanya terbuka
untuk akun ini, tidak untuk pelanggan maupun mitra.

---

## Relasi

**`Memesan jadwal potong` «include» `Masuk ke sistem`.**
Pemesanan tidak bisa dilakukan tanpa akun — sistem harus tahu siapa pemilik
tiket supaya bisa menampilkannya di riwayat dan mengizinkan pembatalan. Kalau
pengguna menekan Pesan sambil belum masuk, ia diarahkan ke halaman masuk lalu
dikembalikan ke halaman pemesanan yang sama.

**`Memberi ulasan & rating` «extend» `Melihat & membatalkan pesanan`.**
Ulasan bukan langkah wajib — ia hanya *bisa* terjadi, dan hanya untuk pesanan
yang statusnya sudah selesai. Pesanan yang dibatalkan atau hangus tidak bisa
diulas. Karena itu relasinya extend, bukan include.

---

## Yang sengaja tidak ada

- **Pembayaran online.** Pembayaran terjadi di gerai, seperti kebiasaan
  barbershop di Bengkalis. Sistem hanya mencatat nominalnya sebagai pemasukan
  setelah tiket divalidasi.
- **Pendaftaran Super Admin.** Tidak ada halaman daftar super admin — akunnya
  hanya dibuat lewat seeder. Membiarkan peran tertinggi bisa didaftarkan dari
  internet berarti menyerahkan platform ke siapa pun yang menemukan halamannya.
- **Hapus akun pengguna oleh Super Admin.** Pengguna bisa dilihat, tidak bisa
  dihapus. Menghapus pengguna akan memutus pesanan dan ulasan yang sudah ada;
  pembekuan gerai sudah cukup untuk menangani penyalahgunaan.
