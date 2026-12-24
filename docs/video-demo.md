# Naskah Video Demo (2 menit)

Naskah siap rekam untuk video demo sidang. Tiap adegan sudah berisi **apa yang
ditampilkan**, **apa yang diklik**, dan **apa yang diucapkan** — tinggal dibaca
sambil merekam layar.

> **Rekamannya dikerjakan sendiri.** Dokumen ini naskahnya; videonya tidak bisa
> dibuatkan dari sini.

---

## Persiapan sebelum merekam

| | Siapkan |
|---|---|
| ☐ | Jalankan `php artisan migrate:fresh --seed` supaya data persis seperti naskah |
| ☐ | Browser mode **penyamaran** (tanpa ekstensi, tanpa bookmark pribadi, tanpa akun lain) |
| ☐ | Zoom peramban **100%**, jendela **1280×800** (ukuran yang nyaman ditonton di proyektor) |
| ☐ | Tema **terang** — lebih terbaca saat diproyeksikan |
| ☐ | Tutup notifikasi: Do Not Disturb di macOS / Focus Assist di Windows |
| ☐ | Dua tab sudah dibuka: halaman depan, dan satu tab kosong untuk panel mitra |
| ☐ | Izin lokasi sudah **dibersihkan** supaya dialognya muncul saat direkam |
| ☐ | Latih sekali tanpa merekam — supaya tidak ada jeda mencari menu |

**Perekam layar:** QuickTime (macOS), Game Bar `Win+G` (Windows), atau OBS.
Rekam **jendela peramban saja**, bukan seluruh layar.

---

## Naskah

### 00:00–00:12 — Pembuka

**Tampilan:** halaman depan, pelan-pelan gulir sedikit ke bawah lalu kembali.

> "BarberGo adalah sistem booking barbershop online yang menerapkan algoritma
> Haversine untuk mencari barbershop terdekat dari posisi pengguna. Dibangun
> dengan Laravel dan MySQL."

---

### 00:12–00:35 — Pencarian terdekat *(inti skripsi — jangan buru-buru)*

**Klik:** tombol **Cari Barbershop Terdekat** → dialog izin lokasi muncul →
klik **Izinkan**.

> "Begitu pengguna mengizinkan akses lokasi, peramban mengirimkan koordinat
> lintang dan bujur ke sistem."

**Tampilan:** daftar hasil muncul. **Arahkan kursor ke kolom jarak** supaya
penonton memperhatikannya.

> "Sistem menghitung jarak ke setiap barbershop dengan rumus Haversine, lalu
> mengurutkannya dari yang paling dekat. Razor Barbershop satu koma delapan
> kilometer, Hai Barbershop dua koma dua delapan."

**Klik:** ubah radius ke **1 km**.

> "Radius bisa dipersempit — gerai di luar jangkauan langsung hilang dari
> hasil."

**Klik:** kembalikan radius ke **10 km**.

---

### 00:35–00:50 — Detail gerai

**Klik:** nama gerai teratas.

> "Halaman gerai menampilkan tarif, durasi tiap layanan, kapster yang tersedia,
> jam operasional, dan ulasan pelanggan sebelumnya."

**Tampilan:** gulir pelan melewati daftar layanan dan ulasan.

---

### 00:50–01:15 — Pemesanan

**Klik:** **Pesan Sekarang** → masuk sebagai `ahmad01@mail.test` kalau diminta.

**Klik berurutan:** pilih layanan → pilih kapster → pilih tanggal besok.

> "Slot jam dihitung otomatis dari jam operasional gerai dibagi durasi layanan."

**Tampilan:** arahkan kursor ke satu slot yang **tidak bisa diklik**.

> "Jam yang sudah dipesan orang lain otomatis tidak bisa dipilih, jadi tidak ada
> jadwal yang bentrok."

**Klik:** pilih jam yang tersedia → **Konfirmasi Pesanan**.

**Tampilan:** halaman tiket dengan kode dan QR. **Diam 2 detik di sini.**

> "Sistem menerbitkan kode tiket dan QR code yang ditunjukkan pelanggan saat
> datang ke gerai."

---

### 01:15–01:35 — Validasi tiket & keuangan otomatis

**Pindah tab.** Masuk sebagai `owner.razor@barbergo.test` → menu
**Validasi Tiket**.

**Ketik:** kode tiket dari adegan sebelumnya → **Validasi**.

> "Dari sisi pemilik barbershop, kode tiket divalidasi saat pelanggan datang."

**Klik:** menu **Keuangan**.

> "Pemasukannya langsung tercatat sendiri di buku kas — pemilik tidak perlu
> mencatat ulang."

**Tampilan:** tunjuk baris transaksi teratas yang berlencana "otomatis".

---

### 01:35–01:50 — Dashboard mitra

**Klik:** menu **Dashboard**.

> "Dashboard menampilkan pendapatan, jumlah booking, pelanggan unik, tingkat
> kehadiran, serta grafik tren pemasukan dan komposisi layanan terlaris."

**Tampilan:** gulir pelan melewati kartu KPI dan dua grafik. **Jangan diklik
apa-apa** — biarkan penonton membaca.

---

### 01:50–02:00 — Penutup

**Klik:** menu **Peta** di panel super admin (atau kembali ke halaman depan).

> "Sistem ini mendukung banyak barbershop sekaligus, dengan data tiap gerai yang
> terpisah penuh, dan diverifikasi lebih dulu oleh pengelola platform sebelum
> tayang. Terima kasih."

---

## Kalau waktunya kurang

Urutan yang **tidak boleh** dipotong, karena ini pokok skripsinya:

1. Izin lokasi → daftar terurut dengan jarak (00:12–00:35)
2. Pemesanan sampai kode tiket terbit (00:50–01:15)

Yang boleh dipangkas kalau mepet: detail gerai, dashboard, penutup.

---

## Setelah merekam

- **Potong bagian menunggu halaman memuat** — jeda dua detik terasa lama di
  video dua menit.
- **Jangan tambahkan musik.** Narasi harus terdengar jelas di ruang sidang.
- **Ekspor 1080p, MP4.** Perbesar bagian kolom jarak kalau videonya akan
  diproyeksikan di ruangan besar.
- Simpan juga **versi tanpa suara** sebagai cadangan, kalau ternyata harus
  dinarasikan langsung saat sidang.
