# Panduan Penggunaan BarberGo

Panduan ini ditulis untuk tiga pemakai sistem: **pelanggan**, **mitra**
(pemilik barbershop), dan **super admin**. Tiap bagian bisa dibaca sendiri —
tidak perlu membaca bagian lain lebih dulu.

Untuk sidang dan demo, lihat [bagian 4: Akun demo](#4-akun-demo).

---

## 1. Panduan Pelanggan

### 1.1 Membuat akun

1. Buka halaman depan, tekan **Daftar Gratis** di kanan atas.
2. Isi nama, email, dan kata sandi (minimal 8 karakter).
3. Tekan **Daftar**. Sistem langsung membuatkan sesi — tidak perlu
   mengonfirmasi email.

Sudah punya akun? Tekan **Masuk**. Kalau salah kata sandi lima kali berturut-
turut, sistem menahan percobaan berikutnya selama satu menit.

### 1.2 Mencari barbershop terdekat

1. Tekan **Cari Barbershop Terdekat** di halaman depan.
2. Peramban akan meminta izin lokasi. Tekan **Izinkan**.
3. Daftar gerai muncul terurut dari yang paling dekat, lengkap dengan jaraknya
   dalam kilometer. Peta di sebelahnya (di ponsel: di atasnya) menandai posisi
   kamu, lingkaran radius, dan foto tiap gerai. Tanda **+4** pada sebuah foto
   berarti ada empat gerai lain berdekatan; tekan untuk memperbesar.

Setelah masuk, menu utama ada di bawah layar: **Beranda**, **Cari**, dan
**Order**.

**Kalau izin lokasi ditolak,** daftar tetap tampil — hanya tanpa kolom jarak dan
tanpa urutan terdekat. Ketuk peta di posisi kamu lalu tekan **Cari dari titik
ini**, atau ketik nama gerai di kolom pencarian.

**Menyaring hasil:**

| Kontrol | Fungsi |
|---|---|
| **Radius** | Batasi jangkauan: 1, 3, 5, 10 km, atau semua. Awalnya 10 km |
| **Urutkan** | Terdekat, rating tertinggi, atau harga termurah |
| **Kata kunci** | Cari nama gerai atau alamat |

### 1.3 Memesan jadwal

1. Tekan nama gerai untuk membuka detailnya — tarif, durasi, kapster, jam buka,
   dan ulasan pelanggan lain.
2. Tekan **Pesan Jadwal**. Pemesanan dibagi jadi empat langkah; langkah yang
   sudah lewat bisa ditekan untuk mengubah pilihannya.
3. Langkah 1, pilih **layanan** (tarif dan durasi ikut tampil). Langkah 2, pilih
   **kapster**, atau "Siapa saja".
4. Langkah 3, pilih **tanggal** dari deretan tanggal di atas, lalu pilih **jam** dari slot
   yang tersedia.
   - Jam yang sudah dipesan orang lain, atau sudah lewat, tidak bisa ditekan.
   - Kalau satu hari tidak punya slot sama sekali, berarti gerai tutup atau
     kapster itu sudah penuh — coba tanggal atau kapster lain.
   - Satu hari hanya bisa satu booking, di gerai mana pun. Tanggal bertanda
     **dipesan** sudah ada bookingnya; batalkan dulu kalau mau pindah gerai.
5. Langkah 4, periksa ringkasan pesanan, lalu tekan **Pesan Sekarang**.

Sistem menerbitkan **kode tiket** berbentuk `BRG-XXXXXX` beserta QR code.

> **Simpan atau potret tiketnya.** Kode itu yang ditunjukkan ke kasir saat
> datang. Tiket juga selalu bisa dibuka lagi dari menu **Order**.

### 1.4 Datang ke gerai

Datang sesuai jadwal, tunjukkan kode tiket atau QR ke petugas. Petugas
memasukkan kodenya, pesanan ditandai selesai, dan kamu langsung dilayani.

### 1.5 Membatalkan pesanan

1. Buka menu **Order**. Yang terbuka adalah tab **Menunggu**, dengan jadwal
   terdekat paling atas; tab lain memuat pesanan selesai, dibatalkan, dan hangus.
2. Tekan **Batalkan** pada pesanan yang dimaksud.

**Batas waktunya 1 jam sebelum jadwal.** Lewat dari itu tombol batal tidak
berfungsi — kapster sudah menyisihkan jamnya untuk kamu. Pesanan yang sudah
selesai atau sudah hangus juga tidak bisa dibatalkan.

### 1.6 Memberi ulasan

Setelah pesanan berstatus **selesai**, tombol **Beri Ulasan** muncul di
menu Order. Pilih rating 1–5 bintang dan tulis komentar. Satu pesanan hanya
bisa diulas satu kali.

---

## 2. Panduan Mitra (Pemilik Barbershop)

### 2.1 Mendaftarkan barbershop

Pendaftaran dibagi **tiga langkah**. Penunjuk langkah di atas form menandai
posisi kamu sekarang; langkah yang sudah selesai diberi tanda centang dan bisa
ditekan untuk dibuka lagi.

**Langkah 1 — Profil gerai.** Isi nama, alamat lengkap, nomor WhatsApp gerai,
serta jam buka dan tutup. Tekan **Lanjut**.

**Langkah 2 — Titik lokasi.** Tandai posisi gerai di peta. Ada dua cara, pilih
salah satu:

- **Klik titik di peta** — kolom koordinat terisi sendiri.
- **Ketik koordinatnya** di kolom Lintang dan Bujur. Koma desimal diterima
  (`1,4742` sama saja dengan `1.4742`), dan penanda di peta ikut berpindah.

Keterangan di bawah peta berubah jadi **✓ Lokasi sudah ditandai**. Tekan
**Lanjut**.

**Langkah 3 — Akun pemilik.** Isi nama, email, dan kata sandi (minimal 8
karakter). Tekan **Daftarkan Gerai**.

> **Tombol Lanjut tidak berfungsi kalau masih ada kolom wajib yang kosong** di
> langkah itu — kolomnya langsung ditandai, jadi kesalahan ketahuan di langkah
> yang sedang dibuka, bukan setelah semuanya terlanjur diisi.
>
> Kalau pendaftaran ditolak server, form terbuka otomatis di langkah yang
> memuat kolom bermasalah.

> **Titiknya harus tepat di gerai, bukan di jalan terdekat.** Seluruh
> perhitungan jarak yang dilihat pelanggan berangkat dari titik ini.

### 2.2 Menunggu verifikasi

Setelah mendaftar, kamu langsung masuk ke panel mitra, tapi gerai berstatus
**menunggu verifikasi** — belum muncul di pencarian pelanggan. Spanduk
pemberitahuan tampil di atas panel selama masa ini.

**Manfaatkan waktu tunggu** untuk mengisi layanan, kapster, dan jam operasional.
Begitu super admin menyetujui, gerai langsung siap menerima pesanan.

Kalau ditolak, alasannya ditampilkan di panel. Perbaiki yang disebut, lalu
daftarkan lagi.

### 2.3 Mengisi layanan

Menu **Layanan** → **Tambah Layanan**.

| Kolom | Catatan |
|---|---|
| Nama | Mis. "Regular Hair Cut" |
| Harga | Boleh diketik dengan titik: `35.000` |
| Durasi | Dalam menit — **ini yang menentukan panjang slot** |
| Foto | Opsional, maksimal 2 MB, JPG atau PNG |
| Aktif | Matikan untuk menyembunyikan tanpa menghapus |

> **Durasi menentukan slot.** Layanan 30 menit di gerai yang buka 10.00–22.00
> menghasilkan 24 slot; layanan 60 menit menghasilkan 12. Mengisi durasi asal-
> asalan akan membuat jadwal kapster berantakan.

### 2.4 Mengisi kapster

Menu **Kapster** → **Tambah Kapster**. Isi nama dan foto (opsional).

Tiap kapster punya jadwal sendiri — dua pelanggan bisa dilayani pada jam yang
sama kalau kapsternya berbeda. Kapster yang sedang cuti sebaiknya
**dinonaktifkan**, bukan dihapus, supaya pesanan lamanya tetap tercatat benar.

### 2.5 Mengatur jam & hari libur

Menu **Jadwal**.

- **Jam per hari** — atur jam buka dan tutup untuk tiap hari dalam seminggu.
  Centang **Tutup** untuk hari yang gerainya tidak buka.
- **Hari libur** — tambahkan tanggal tertentu (Lebaran, acara keluarga). Pada
  tanggal itu tidak ada slot yang bisa dipesan.

### 2.6 Memvalidasi tiket pelanggan

Menu **Validasi Tiket**.

1. Minta kode tiket pelanggan, atau pindai QR-nya.
2. Ketik kodenya di kolom, tekan **Validasi**.
3. Kalau sah, data pesanan tampil dan pesanan ditandai **selesai**.

**Yang terjadi otomatis:** pemasukan sebesar tarif layanan langsung tercatat di
buku kas. Tidak perlu dicatat ulang.

**Kalau kode ditolak**, penyebabnya salah satu dari:
- kode salah ketik,
- tiket sudah pernah divalidasi,
- tiket milik gerai lain,
- pesanan sudah dibatalkan.

### 2.7 Membaca dashboard

Menu **Dashboard**. Semua angka bisa disaring periodenya: 7 / 30 / 90 hari atau
rentang sendiri.

| Kartu | Arti |
|---|---|
| Pendapatan hari ini | Total pemasukan hari berjalan, dibanding kemarin |
| Booking hari ini | Jumlah pesanan hari ini dan berapa yang menunggu dilayani |
| Pelanggan unik | Jumlah orang berbeda yang memesan pada periode itu |
| Rata-rata transaksi | Pendapatan dibagi jumlah pesanan selesai |
| Tingkat kehadiran | Persentase pesanan yang benar-benar datang (selesai ÷ selesai + hangus + batal) |
| Saldo kas | Pemasukan dikurangi pengeluaran, sejak awal |

**Tingkat kehadiran yang turun** biasanya berarti pelanggan memesan lalu tidak
datang. Grafik tren dan komposisi layanan di bawahnya membantu melihat jam dan
layanan mana yang paling laku.

**Daftar reservasi** ada di menu **Booking**. Halamannya terbuka pada yang masih
menunggu, diurutkan dari jadwal terdekat, dan bisa dicari per kode, nama
pelanggan, tanggal, atau kapster.

| Tombol | Kapan muncul | Akibatnya |
|---|---|---|
| Selesai | Mulai hari jadwalnya | Harga tercatat sebagai pemasukan |
| Batalkan | Sebelum jamnya lewat | Slot dibuka lagi untuk pelanggan lain |
| Tidak datang | Setelah jamnya lewat | Status menjadi Hangus, tanpa pemasukan |

### 2.8 Buku kas & laporan

Menu **Keuangan**.

- **Transaksi otomatis** dari booking sudah masuk sendiri, ditandai lencana
  "otomatis", dan **tidak bisa diubah atau dihapus** — supaya buku kas selalu
  cocok dengan riwayat pesanan.
- **Transaksi manual** untuk yang di luar booking: sewa tempat, gaji kapster,
  pembelian pomade, dan sebagainya. Tekan **Catat Transaksi**, pilih jenis
  (pemasukan / pengeluaran), kategori, nominal, dan tanggal.
- **Laporan laba rugi** ada di submenu Laporan, bisa diunduh sebagai **PDF**
  (untuk dicetak) atau **Excel** (untuk diolah lagi).

---

## 3. Panduan Super Admin

### 3.1 Memverifikasi pendaftaran mitra

Menu **Mitra**. Gerai yang menunggu ditandai lencana kuning dan muncul paling
atas.

1. Tekan nama gerai untuk membuka detailnya.
2. Periksa: nama dan alamat masuk akal, titik peta benar-benar di Bengkalis,
   nomor telepon terisi, dan belum ada gerai lain dengan nama sama.
3. Tekan **Setujui** — gerai langsung tayang di pencarian; atau
   **Tolak** — wajib menulis alasan, supaya pendaftar tahu apa yang diperbaiki.

### 3.2 Membekukan gerai

Dari halaman detail gerai, tekan **Bekukan** dan tulis alasannya. Gerai hilang
dari pencarian, tapi **datanya utuh** — pesanan, keuangan, dan ulasan lama tidak
hilang. Tekan **Aktifkan** untuk mengembalikannya.

Pembekuan dipakai untuk gerai yang banyak dikeluhkan, bukan untuk menghapus.

### 3.3 Statistik platform & peta

Menu **Dashboard** menampilkan jumlah gerai, pengguna, booking, dan omzet lintas
gerai, beserta peringkat gerai teramai. Menu **Peta** menampilkan sebaran
seluruh mitra, diberi warna menurut statusnya.

### 3.4 Daftar pengguna

Menu **Pengguna** menampilkan seluruh akun beserta perannya. Akun **tidak bisa
dihapus** dari sini — menghapus pengguna akan memutus pesanan dan ulasan yang
sudah ada. Untuk menangani penyalahgunaan, bekukan gerainya.

### 3.5 Panel developer

Masuk dengan akun developer untuk membuka rincian Haversine. Menu
**Perhitungan** menerima titik asal dan radius apa pun (isi angkanya, ketuk
peta, atau geser titik biru), lalu menampilkan hasil saringan, nilai semua
gerai, langkah lengkap per gerai, dan kueri SQL-nya. Menu **Validasi**
membandingkan hasil sistem dengan hitungan manual.

---

## 4. Akun demo

Kata sandi seluruh akun demo: **`password`**

| Peran | Email | Untuk mendemokan |
|---|---|---|
| **Super Admin** | `admin@barbergo.test` | Verifikasi mitra, statistik platform, peta sebaran |
| **Developer** | `developer@barbergo.test` | Rincian lengkap perhitungan Haversine, validasi hitungan manual |
| **Mitra — gerai teramai** | `owner.razor@barbergo.test` | Dashboard penuh data, validasi tiket, keuangan |
| Mitra — gerai lain | `owner.disini@barbergo.test` | Isolasi data antar gerai |
| **Mitra — menunggu verifikasi** | `owner.guntingemas@barbergo.test` | Tampilan panel saat gerai belum disetujui |
| **Pelanggan** | `ahmad01@mail.test` | Pencarian, pemesanan, tiket, ulasan |

### Urutan demo yang disarankan (±8 menit)

| Menit | Langkah | Akun |
|---|---|---|
| 0–1 | Halaman depan → **Cari Barbershop Terdekat**, izinkan lokasi, tunjukkan jarak & urutan | tamu |
| 1–2 | Ubah radius ke 1 km — tunjukkan hasil ikut menyusut | tamu |
| 2–4 | Masuk, buka gerai, pesan slot, tunjukkan kode tiket & QR | `ahmad01@mail.test` |
| 4–5 | Panel mitra → **Validasi Tiket**, masukkan kode tadi, tunjukkan pemasukan tercatat sendiri di Keuangan | `owner.razor@barbergo.test` |
| 5–6 | Dashboard mitra — KPI, grafik tren, komposisi layanan | `owner.razor@barbergo.test` |
| 6–7 | Coba buka data gerai lain lewat URL — tunjukkan ditolak | `owner.razor@barbergo.test` |
| 7–8 | Panel platform → setujui pendaftar yang menunggu, tunjukkan gerainya langsung tayang di pencarian | `admin@barbergo.test` |

> **Dua pendaftar sudah disiapkan menunggu verifikasi** di data demo, jadi alur
> persetujuan bisa ditunjukkan tanpa harus mendaftar dulu saat sidang.

### Menyiapkan ulang data demo

Kalau data sudah terlanjur berantakan saat latihan, kembalikan seperti semula:

```bash
php artisan migrate:fresh --seed
```

Perintah itu menghapus seluruh isi database dan mengisinya ulang dengan data
demo yang sama persis. **Jangan dijalankan di server produksi.**
