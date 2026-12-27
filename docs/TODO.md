# TODO — Platform Booking Barbershop Multi-Tenant

**Produk:** BarberGo / Barbershop Bengkalis
**Stack:** Laravel 13 · MySQL · Blade + Tailwind · Alpine.js
**Basis:** Proposal skripsi "Implementasi Algoritma Haversine untuk Pencarian Barbershop Terdekat pada Sistem Booking Online Berbasis Web"

Legenda: `[ ]` belum · `[~]` sedang dikerjakan · `[x]` selesai

---

## FASE 0 — Brand & Aset Visual  ✅ SELESAI

- [x] Struktur folder proyek
- [x] Palet warna chart tervalidasi (light + dark, lolos 6 check aksesibilitas)
- [x] Design token (`assets/brand/tokens.css`)
- [x] Logo platform — mark, lockup horizontal, versi mono, favicon
- [x] Logo 5 mitra barbershop (dummy)
- [x] Ilustrasi 8 layanan
- [x] Hero image halaman depan
- [x] Avatar pelanggan (8 buah)
- [x] Pola barber-pole untuk background section

---

## FASE 1 — Fondasi Laravel  ✅ SELESAI

- [x] `composer create-project laravel/laravel .`
- [x] Konfigurasi `.env` + koneksi MySQL
- [x] Install Tailwind CSS + Alpine.js via Vite
- [ ] Layout dasar: `layouts/public`, `layouts/customer`, `layouts/admin`
- [ ] Komponen Blade: button, card, badge, modal, table, stat-tile, toast
- [ ] Helper `format_rupiah()` + `Carbon` locale ID

---

## FASE 2 — Database & Data Dummy  ✅ SELESAI

- [x] Migration: `users` (role: customer/owner/superadmin)
- [x] Migration: `barbershops` (nama, slug, alamat, lat, lng, logo, jam buka/tutup, status)
- [x] Migration: `services` (barbershop_id, nama, deskripsi, harga, durasi, foto)
- [x] Migration: `bookings` (user_id, barbershop_id, service_id, kode_tiket, tanggal, jam, status)
- [x] Migration: `transactions` (barbershop_id, jenis, kategori, deskripsi, nominal, tanggal, booking_id)
- [x] Migration: `barbers` / kapster (barbershop_id, nama, foto, spesialisasi)
- [x] Migration: `reviews` (booking_id, rating, komentar)
- [x] Migration: `operating_hours` (barbershop_id, hari, jam_buka, jam_tutup, is_closed)
- [x] Model + relasi Eloquent
- [x] Global scope multi-tenant (`BelongsToTenant`)
- [x] **Seeder data dummy**: 5 barbershop, 8 layanan/gerai, 12 kapster, 40 pelanggan, 350+ booking (6 bulan ke belakang), 500+ transaksi keuangan, 120 review
- [x] ERD (`docs/erd.md` + diagram)

---

## FASE 3 — Autentikasi & Multi-Tenant ✅ SELESAI

- [x] Registrasi + login pelanggan
- [x] Registrasi mitra (profil barbershop + koordinat via map picker Leaflet)
- [x] Login admin mitra
- [x] Middleware `role:customer` / `role:owner` (alias `role` di `bootstrap/app.php`)
- [x] Isolasi data antar tenant (test: owner A tidak bisa akses data owner B)
- [x] Logout + session handling
- [x] Throttle login 5x/menit per IP+email
- [x] Landing page publik + halaman Tentang (penjelasan rumus Haversine)
- [x] Routing lengkap — 17 rute, semua `route()` di layout sudah ada tujuannya

**Diuji di browser:** daftar mitra (gerai + owner + 7 baris jam operasional dalam satu
transaksi) → auto-login → panel admin; logout; login owner lama; login pelanggan;
pelanggan membuka `/admin` ditolak dan dialihkan ke beranda. Dashboard mitra baru
menampilkan angka nol sementara Razor menampilkan datanya sendiri — bukti isolasi
tenant bekerja di tampilan, bukan hanya di test.

---

## FASE 4 — Modul Haversine (inti skripsi) ✅ SELESAI

- [x] `App\Services\HaversineService` — versi PHP (untuk hitung di luar query)
      `jarak()`, `rincian()`, `dalamRadius()`, `kotakPembatas()`, `format()`
- [x] Scope Eloquent `nearest($lat, $lng)` — hitung di SQL untuk performa
- [x] Halaman "Cari Barbershop Terdekat" + permintaan izin Geolocation API
- [x] Fallback bila izin lokasi ditolak (klik peta untuk menandai titik sendiri)
- [x] Peta interaktif Leaflet + OpenStreetMap, marker bernomor tiap mitra,
      titik pengguna, dan lingkaran radius
- [x] Daftar hasil terurut jarak + filter radius (1/3/5/10 km)
- [x] Urutkan: terdekat / rating tertinggi / tarif termurah + pencarian nama & alamat
- [x] Rincian langkah perhitungan Haversine per gerai (φ₁, φ₂, Δφ, Δλ, a, c, d)
      — tabel bukti yang bisa dibandingkan langsung dengan hitungan manual
- [x] Halaman profil gerai (layanan, kapster, jam operasional, ulasan)
      _pemesanan slot menyusul di Fase 5_
- [x] Unit test: bandingkan hasil kode vs tabel perhitungan manual skripsi
      (Razor 4,262 km · MR.CUT 4,464 km · Disini Barber 4,808 km · X 5,269 km · Hai 5,307 km)
- [x] Test: hasil SQL dan PHP identik sampai 6 desimal (selisih < 1 mm)
- [x] Test: halaman hasil hanya butuh 1 query, bukan 1 query per kartu

**Diuji di browser** dari titik acuan skripsi (Politeknik Negeri Bengkalis
1.458821, 102.150890): Razor 4,26 km · MR.CUT 4,47 km · Disini 4,81 km — urut
dan sesuai tabel manual. Radius 5 km menyisakan 3 gerai, radius 1 km nol gerai
dengan keadaan kosong. Fallback peta manual menghasilkan titik 1.471234,
102.108994 → gerai terdekat MR.CUT 402 m.

---

## FASE 5 — Modul Pelanggan ✅ SELESAI

- [x] Landing page publik (hero, cara kerja, daftar mitra, CTA) — dikerjakan di Fase 3
- [x] Dashboard pelanggan (jadwal berikutnya, langganan, rekomendasi, cari dari lokasi)
- [x] Halaman detail barbershop (profil, layanan, kapster, review, jam buka) — dikerjakan di Fase 4
- [x] Pemilihan layanan + kapster + tanggal + **slot jam**
- [x] Validasi slot bentrok & slot penuh
- [x] Proses booking + generate kode tiket unik (format `BRG-XXXXXX`)
- [x] Halaman tiket (QR code + detail, siap dicetak)
- [x] Riwayat booking + status (menunggu / selesai / batal / hangus)
- [x] Batalkan booking (maks H-1 jam)
- [x] Beri rating & review setelah layanan selesai

**Catatan rancangan**

- Slot berdurasi 1 jam, mengikuti data yang ada dan batas unik
  `(barber_id, tanggal, jam)` di tabel `bookings`.
- Pilihan layanan/kapster/tanggal dikirim lewat GET, slot dihitung ulang di
  server. Formulir tetap bisa dipakai walau JavaScript mati.
- Ketersediaan diperiksa dua kali: saat validasi, lalu sekali lagi oleh batas
  unik database — dua pemesan yang menekan tombol bersamaan tidak bisa
  menembus satu slot yang sama.
- Harga disalin ke baris booking saat memesan, jadi gerai yang menaikkan tarif
  tidak mengubah nilai pesanan yang sudah jadi.
- Kapster "siapa saja" ditentukan di dalam transaksi, memakai keadaan terbaru.
- Kode QR dibuat server (`endroid/qr-code`) dan ditanam sebagai SVG, selalu di
  atas putih supaya tetap terbaca di mode gelap maupun saat dicetak.

**Diuji di browser:** pesan Cukur Jenggot 23 Des 14.00 → tiket `BRG-LN3KAS`
terbit dengan kapster terpilih otomatis (Dimas Aryo) → memilih Dimas pada
formulir berikutnya membuat slot 14.00 berubah jadi "penuh" → pembatalan
berhasil → ulasan 5 bintang tersimpan dan menggeser rating gerai. Seluruh
jejak uji coba dihapus lagi setelahnya.

---

## FASE 6 — Dashboard Admin Mitra  ✅ SELESAI

Target: dashboard setara produk SaaS komersial, bukan sekadar 2 kartu angka.

**Baris 1 — KPI Cards (6 kartu, dengan perbandingan periode)**
- [x] Pendapatan hari ini (+ % vs kemarin, sparkline 14 hari)
- [x] Booking hari ini (+ jumlah menunggu konfirmasi)
- [x] Total pelanggan (+ pelanggan baru bulan ini)
- [x] Rata-rata transaksi (ARPU, + % vs bulan lalu)
- [x] Tingkat kehadiran (selesai vs hangus/batal, + % vs bulan lalu)
- [x] Saldo kas berjalan (+ arah kas bulan ini)

**Baris 2 — Grafik Utama**
- [x] Grafik pendapatan vs pengeluaran (garis, satu sumbu, crosshair + tooltip)
- [x] Filter rentang waktu: 7 / 30 / 90 hari / rentang sendiri
- [x] Donut komposisi pendapatan per layanan (5 teratas + "Lainnya")

**Baris 3 — Analitik Operasional**
- [x] Heatmap jam ramai (hari × jam) — bantu atur jadwal kapster
- [x] Performa per kapster (jumlah booking, pendapatan, rata-rata rating)
- [x] Bar chart horizontal: 5 layanan terlaris
- [x] Funnel: dibuat → tidak batal → selesai → diulas
- [x] Panel kepuasan pelanggan (rata-rata + sebaran bintang + 2 ulasan terbaru)

**Baris 4 — Tabel & Aksi**
- [x] Tabel booking terbaru (10 baris, badge status, klik baris → panel detail)
- [x] Panel validasi tiket cepat (kode → detail → tandai selesai + catat kas)
- [x] Daftar jadwal hari ini per jam (timeline, penanda jam berjalan)
- [x] Notifikasi: tiket belum divalidasi, slot penuh, kas minus

**Kualitas visual**
- [x] Semua chart punya tooltip hover + table view (aksesibilitas)
- [x] Dark mode dengan palet yang divalidasi terpisah (bukan flip otomatis)
- [ ] ~~Skeleton loading~~ — tidak dipakai: halaman dirender penuh di server
      (±165 ms), tidak ada bagian yang dimuat belakangan untuk diberi skeleton
- [x] Empty state yang actionable di setiap widget
- [x] Responsive 375px → 1280px

**Catatan rancangan**

- Semua angka dihitung satu tempat di `app/Services/DashboardService.php`;
  controller hanya merangkai hasilnya. Agregasi dikerjakan database, tidak ada
  koleksi besar yang dijumlahkan di PHP.
- Chart digambar sebagai SVG di server, tanpa pustaka chart. JavaScript hanya
  menambahkan crosshair dan tooltip — tanpa JS grafiknya tetap tampil dan
  tabel padanannya tetap terbuka.
- Tiap chart punya padanan tabel (`Lihat sebagai tabel`): pembaca layar tidak
  bisa membaca bentuk SVG, dan angkanya jadi bisa disalin ke laporan.
- Perubahan ditandai warna **dan** ikon panah, tidak pernah warna saja.
- Jam heatmap dan timeline diambil dari jam operasional gerai, bukan rentang
  tetap — gerai yang buka sampai 22.00 akan kehilangan booking 21.00 kalau
  dipatok 09–20.
- Validasi tiket memakai `Booking::tandaiSelesai()`, jadi pemasukan tercatat
  otomatis dan tidak bisa terhitung dua kali.
- Isolasi tenant dipakai eksplisit (`where barbershop_id`), bukan mengandalkan
  global scope, supaya superadmin pun tidak bisa tercampur.

**Diuji di browser:** validasi tiket `BRG-C5405A` (Rp 72.000) → status berubah
jadi selesai, pemasukan otomatis tercatat, kode muncul di "Validasi terakhir";
kode asing `BRG-ZZZZZZ` memunculkan pesan gagal beserta sarannya; filter 7/30/90
dan rentang sendiri mengubah seluruh grafik; tujuh tombol "Lihat sebagai tabel"
menampilkan angka yang sama; mode gelap dan lebar 375 px tidak meluber. Jejak
uji coba dikembalikan lagi setelahnya.

---

## FASE 7 — Modul Layanan & Kapster (Admin)  ✅ SELESAI

- [x] CRUD layanan (nama, deskripsi, harga, durasi, foto)
- [x] Upload & crop foto layanan
- [x] CRUD kapster + jadwal kerja
- [x] Pengaturan jam operasional per hari
- [x] Hari libur / tutup sementara
- [x] Pengaturan kuota slot per jam

**Catatan rancangan**

- Pemotongan foto dikerjakan di browser: gambar digeser dan diperbesar di atas
  kotak pratinjau, lalu kanvas menghasilkan JPG persegi 600 px yang
  menggantikan isi input berkas sebelum dikirim. Server tidak perlu memproses
  gambar, dan tanpa JavaScript berkas aslinya tetap terkirim.
- Foto unggahan disimpan di `storage/app/public/{layanan,kapster}` dan dipanggil
  lewat jalur `storage/…`. Aset bawaan (`assets/…`) tidak pernah dihapus saat
  foto diganti — berkas itu dipakai bersama gerai lain.
- Layanan dan kapster yang punya riwayat booking **tidak bisa dihapus**, hanya
  dinonaktifkan. Menghapusnya akan memutus laporan keuangan dan performa kapster
  yang sudah terlanjur dibuat.
- `hari_kerja` kosong berarti kapster ikut seluruh hari buka gerai — itulah
  keadaan kapster lama yang belum pernah diatur jadwalnya, jadi tidak ada data
  yang perlu dipindahkan.
- Kuota slot hanya **memperketat**: jumlah tamu per jam tetap dibatasi kapster
  yang bekerja hari itu. Kuota kosong berarti mengikuti jumlah kapster aktif.
- Hari libur disimpan sebagai rentang tanggal, jadi libur seminggu cukup satu
  baris. Libur menang atas jadwal mingguan, dan alasannya ikut tampil di
  halaman pemesanan pelanggan.
- Menyimpan libur di tanggal yang sudah ada bookingnya tidak membatalkan booking
  itu; pemilik diberi tahu berapa banyak yang terdampak supaya bisa menghubungi
  pelanggannya.

**Diuji di browser:** menambah kapster lewat formulir dengan foto 1200×600 yang
digeser ke sisi kanan → tersimpan sebagai JPG 600×600 berisi bagian yang dipilih;
menghapus kapster itu ikut menghapus berkas fotonya; menghapus kapster dengan
1.096 riwayat booking ditolak beserta saran menonaktifkan; menutup hari Minggu
dan mengisi kuota 1 tersimpan; menambah libur 28–30 Des memunculkan peringatan
"29 booking sudah masuk"; halaman pemesanan pelanggan menampilkan tanggal itu
sebagai tutup dengan alasannya. Jejak uji coba dihapus lagi setelahnya.

---

## FASE 8 — Modul Keuangan (Admin)  ✅ SELESAI

- [x] 3 kartu ringkasan: pemasukan, pengeluaran, saldo akhir
- [x] CRUD transaksi manual (pemasukan & pengeluaran)
- [x] Kategori pengeluaran (sewa, gaji, alat, listrik, lain-lain)
- [x] **Otomatis**: booking selesai → tercatat sebagai pemasukan
- [x] Filter periode + pencarian
- [x] Grafik arus kas bulanan
- [x] Laporan laba rugi sederhana
- [x] Export PDF & Excel

**Catatan rancangan**

- Layar, PDF, dan Excel memakai satu sumber angka (`LaporanKeuangan`), jadi
  tidak mungkin ada tiga versi laporan yang berbeda untuk periode yang sama.
- Transaksi bertanda `otomatis` (dari booking yang ditandai selesai) **tidak
  bisa diubah atau dihapus**: memperbaikinya di dua tempat hanya akan membuat
  buku kas tidak cocok dengan riwayat pesanan. Pesan penolakannya menyebut
  kode tiketnya supaya pemilik tahu harus membatalkan booking yang mana.
- Kartu ringkasan membandingkan periode terpilih dengan periode sepanjang itu
  yang berakhir tepat sebelumnya, bukan dengan "bulan lalu" yang panjangnya
  bisa berbeda. Pengeluaran yang naik ditandai merah, bukan hijau.
- "Saldo kas" dihitung dari seluruh riwayat dan sengaja tidak ikut periode —
  itu uang yang benar-benar ada, bukan hasil satu rentang tanggal.
- Grafik arus kas memakai satuan bulan, bukan hari: pemilik memakainya untuk
  melihat tren musiman, dan garis harian terlalu berisik untuk itu.
- Penyaring tabel (jenis, kategori, sumber, kata kunci) tidak mengubah angka
  laba rugi. Laba rugi adalah laporan periode, bukan ringkasan dari saringan.
- Di Excel, nominal ditulis sebagai angka dan tanggal sebagai nilai tanggal
  asli — bukan teks "Rp 45.000" — supaya pemilik bisa langsung menjumlah,
  mengurutkan, atau membuat pivot sendiri. Kolom nominal memakai tanda minus
  untuk pengeluaran sehingga satu kolom bisa di-SUM.
- PDF memakai DejaVu Sans bawaan dompdf, bukan font merek: dompdf tidak memuat
  font dari internet, dan laporan harus tetap terbaca di komputer mana pun.

**Diuji di browser:** mencatat pengeluaran "1.250.000" tersimpan sebagai
Rp 1.250.000; mengubah lalu menghapusnya berhasil; membuka transaksi otomatis
milik sendiri ditolak 403, menghapusnya ditolak dengan pesan yang menyebut tiket
BRG-C4C0F5; transaksi gerai lain 404 untuk ubah maupun hapus; PDF terunduh 9
halaman dengan kepala tabel berulang di tiap halaman; Excel terbuka dengan dua
lembar, rumus `=SUM(F5:F238)`, dan autofilter. Jejak uji coba dihapus lagi
setelahnya (transaksi kembali 7.153).

**Diperbaiki saat uji 375 px:** paginator menampilkan 10 nomor halaman dan
melebarkan halaman — di layar sempit nomornya diganti penunjuk "Halaman 3 dari
10"; `span.sr-only` di kepala tabel (posisinya `absolute`) berpatokan ke
viewport dan lolos dari kotak gulir, diperbaiki dengan `relative` pada
pembungkusnya; label tombol topbar dipendekkan.

---

## FASE 9 — Super Admin  ✅ SELESAI

- [x] Verifikasi & aktivasi mitra baru
- [x] Daftar seluruh mitra + statistik platform
- [x] Peta sebaran seluruh mitra
- [x] Nonaktifkan mitra bermasalah

**Catatan rancangan**

- Kolom boolean `aktif` pada gerai diganti `status` bernilai empat keadaan:
  `menunggu`, `aktif`, `ditolak`, `nonaktif`. Satu boolean tidak bisa
  membedakan "belum diperiksa" dari "sudah ditolak", padahal keduanya sama-sama
  tidak tayang dan perlakuannya ke pemilik jauh berbeda.
- Mitra yang mendaftar sendiri masuk sebagai `menunggu`, bukan langsung tayang.
  Panelnya tetap bisa dibuka supaya ia menyiapkan layanan, kapster, dan jam
  buka sambil menunggu — begitu disetujui, gerainya langsung siap menerima
  pesanan, bukan baru mulai dari nol.
- Panel mitra menampilkan pemberitahuan sesuai status gerainya. Tanpa itu
  pemilik yang belum diverifikasi hanya melihat dashboard serba nol dan tidak
  tahu kenapa tidak ada pesanan masuk.
- Menolak dan membekukan **wajib disertai alasan**; menyetujui tidak. Alasannya
  tersimpan di `catatan_admin` dan ditampilkan ke pemiliknya — keputusan yang
  merugikan harus bisa dijelaskan.
- Membekukan gerai hanya menghilangkannya dari pencarian; booking yang sudah
  masuk **tidak ikut dibatalkan**. Membatalkan pesanan orang lain secara diam-diam
  bukan wewenang sistem, jadi pesan suksesnya meminta pengelola mengabari pemilik.
- `diverifikasi_pada` diisi sekali, saat gerai pertama kali disetujui, dan tidak
  tertimpa kalau gerai dibekukan lalu diaktifkan lagi — itu tanggal gerai lolos
  verifikasi, bukan tanggal perubahan status terakhir.
- Rute `/admin` dipersempit ke peran `owner` saja. Setiap halaman di sana
  bertumpu pada `auth()->user()->barbershop`, yang tidak dimiliki super admin;
  membiarkannya masuk hanya menghasilkan error. Super admin diarahkan ke `/super`.
- Seluruh query `StatistikPlatform` memakai `withoutGlobalScope('tenant')`
  secara eksplisit, supaya angka platform tetap lintas gerai tidak peduli siapa
  yang sedang login.
- Grafik pertumbuhan hanya memuat jumlah booking. Jumlah gerai berskala satuan
  dan menaruhnya di sumbu yang sama hanya menghasilkan garis datar yang
  menyesatkan; angkanya tetap terbaca di kartu ringkasan dan tabel performa.
- Kerangka panel dipakai bersama (`layouts/panel`) oleh pemilik dan super admin.
  Yang berbeda hanya menu, identitas, dan beranda — bukan dua tata letak kembar
  yang harus diperbaiki dua kali.
- Peta sebaran mewarnai penanda per status **dan** menuliskan huruf awal nama
  gerai, jadi statusnya tetap terbaca tanpa bergantung pada warna saja.
- Halaman pengguna sengaja hanya bisa dibaca. Mengubah peran atau menghapus akun
  dari sini akan memutus pemilik dari gerainya dan menghapus riwayat pesanan
  pelanggan — risikonya jauh lebih besar daripada manfaatnya untuk tugas akhir.

**Diuji di browser:** masuk sebagai `admin@barbergo.test` diarahkan ke `/super`;
antrean verifikasi menampilkan 2 pendaftar terurut dari yang paling lama
menunggu; menolak tanpa alasan ditahan validasi; menyetujui Gunting Emas membuat
halaman publiknya 200 sementara pendaftar lain tetap 404; membekukannya
mengembalikan 404 dan menyimpan catatan keputusan; peta memuat 7 penanda
berwarna status tanpa galat konsol; panel pemilik yang belum diverifikasi
menampilkan pemberitahuan "menunggu verifikasi". Terang & gelap bersih, dan di
375px tidak ada halaman yang meluber (daftar pengguna berubah jadi kartu).

---

## FASE 10 — Polish & Pengujian  ✅ SELESAI

- [x] Responsive audit seluruh halaman (375 / 768 / 1280)
- [x] Aksesibilitas: label form, focus ring, kontras, keyboard nav
- [x] Validasi form sisi klien + server
- [x] Error page 404 / 403 / 419 / 429 / 500 / 503 custom
- [x] Seeder akun demo (pelanggan + 7 owner + super admin)
- [x] **Black Box Testing** — tabel hasil siap tempel di laporan
- [x] Unit test Haversine vs perhitungan manual *(sudah sejak Fase 4)*
- [x] Optimasi query (eager loading, index pada lat/lng)

**Yang ditemukan dan diperbaiki**

- **Kontainer halaman tidak pernah berlaku.** `layouts/app` menulis atributnya
  tanpa tanda kutip — `<div class=mx-auto max-w-7xl px-4 …>` — sehingga peramban
  membaca `class="mx-auto"` saja dan sisanya jadi atribut kosong. Akibatnya
  setiap halaman publik kehilangan lebar maksimum dan jarak tepinya tanpa
  memunculkan error apa pun. Ada sejak Fase 1.
- **Koordinat gerai mustahil diisi tanpa tetikus.** `lat` dan `lng` dulunya
  `<input type="hidden">` yang hanya terisi dengan mengklik peta, jadi
  pendaftaran mitra tidak bisa diselesaikan lewat papan ketik saja (WCAG 2.1.1).
  Sekarang keduanya kolom berlabel yang dua arah dengan peta: mengetik
  memindahkan penanda, mengklik peta mengisi kolomnya. Koma desimal diterima.
- **Super admin diarahkan ke `/admin` setelah masuk**, lalu dipantulkan ke
  `/super` oleh middleware peran. Hasil akhirnya benar, tapi berarti tujuan yang
  betul bergantung pada pantulan itu. `LoginController::tujuan()` sekarang
  menyebut ketiga peran secara eksplisit.
- **Bilah navigasi meluber di 375px untuk tamu.** `hidden sm:inline-flex` kalah
  dari `inline-flex` bawaan komponen tombol (dua-duanya selektor satu kelas,
  yang menang ditentukan urutan di CSS). Diperbaiki dengan pembungkus
  `sm:contents`, dan kata "Gratis" pada tombol daftar baru muncul mulai 640px.
- **Kartu "Jadwal kamu berikutnya" memaksa halaman melebar** di 375px karena
  kode tiket dan tombolnya tidak muat sebaris. Sekarang kolom tiket turun ke
  baris sendiri.
- **Deretan tanggal di form pemesanan melebarkan halaman**: peramban memberi
  `fieldset` lebar minimum sebesar isinya, jadi `min-w-0` wajib ada supaya
  gulirannya terjadi di dalam kotaknya sendiri.
- **Tombol menu akun tanpa nama yang terbaca** — namanya disembunyikan di layar
  kecil, jadi pembaca layar tidak menemukan apa pun. Diberi `aria-label`.
- **Dua `<h1>` di tiap halaman auth** (tagline panel kiri + judul formulir);
  taglinenya diturunkan jadi `<p>`.
- **Lompatan tingkat heading** `h1 → h3` di panel mitra dan `h2 → h4` di kartu
  validasi tiket; judul kartu dinaikkan ke `h2`/`h3`.
- **Target sentuh di bawah 24px** (WCAG 2.5.8) pada tautan kaki, remah, judul di
  tabel super admin, dan dua checkbox. Tautan yang berada di dalam kalimat
  sengaja dibiarkan — pengecualian "inline" memang berlaku untuk itu.
- **Enam query identik di dashboard mitra.** `DashboardService` menghitung
  pemasukan dan jumlah booking selesai berkali-kali untuk KPI yang berbeda;
  hasilnya kini diingat selama satu permintaan. 56 → 51 query.

**Catatan rancangan**

- Halaman **500 dan 503 berdiri sendiri**: tanpa layout, tanpa Vite, tanpa satu
  query pun. `SESSION_DRIVER` dan `CACHE_STORE` dua-duanya `database`, jadi kalau
  penyebab galatnya memang database, halaman galat yang memakai layout biasa
  (yang memanggil `auth()->check()`) ikut gagal dan pengguna hanya melihat layar
  putih. Halaman 403/404/419/429 tetap memakai layout supaya navigasinya utuh.
- **`docs/black-box-testing.md` dihasilkan oleh test**, bukan diketik. Kolom
  "Hasil pengujian" berisi hasil yang benar-benar terjadi saat
  `tests/Feature/BlackBoxTest.php` dijalankan, jadi tabel di laporan tidak bisa
  diam-diam berbeda dari perilaku sistem.
- Indeks gabungan `(lat, lng)` pada `barbershops` sudah ada sejak Fase 1 dan
  dipakai kotak pembatas sebelum Haversine dihitung; tidak ada N+1 yang tersisa
  di seluruh halaman (dihitung lewat query log per halaman).

**Diuji di browser:** seluruh halaman publik, pelanggan, mitra, dan super admin
diperiksa di 375 / 768 / 1280px sebagai tamu dan tiap peran — tidak ada yang
meluber. Audit aksesibilitas otomatis (label, alt, nama kontrol, urutan heading,
ukuran target) bersih di semua halaman; sisanya hanya tautan atribusi Leaflet
yang memang milik pustaka peta. Fokus terlihat 2px, menu akun bisa ditutup
Escape dan fokusnya kembali ke tombol. Halaman 500 diuji dengan database
sungguhan dimatikan: tetap tampil utuh dan tidak membocorkan pesan galat saat
`APP_DEBUG=false`.

---

## FASE 11 — Dokumentasi & Serah Terima  ✅ SELESAI

- [x] `README.md` — cara install lokal
- [x] `docs/erd.md` — ERD + kamus data
- [x] `docs/use-case.md` — use case diagram + deskripsi
- [x] `docs/activity-diagram.md` — 8 activity diagram
- [x] `docs/black-box-testing.md` — tabel pengujian *(sudah sejak Fase 10)*
- [x] `docs/haversine.md` — penjelasan rumus + validasi manual
- [x] Panduan penggunaan — `docs/panduan-penggunaan.md`
- [x] Naskah video demo 2 menit — `docs/video-demo.md`
- [x] Panduan deploy + domain + SSL — `docs/deploy.md`
- [x] Akun demo untuk dosen/penguji — di panduan penggunaan §4

**Dua butir yang hanya bisa sampai tahap naskah/panduan**

- **Video demo** — rekamannya tidak bisa dibuat dari sini. Yang disiapkan
  naskah siap rekam: daftar persiapan, tujuh adegan dengan menit, apa yang
  diklik, dan kalimat narasinya, plus urutan mana yang tidak boleh dipotong
  kalau waktunya mepet.
- **Deploy ke hosting** — butuh akun hosting dan domain yang belum ada. Yang
  disiapkan panduan lengkap cPanel + VPS: penempatan folder, `.env` produksi,
  migrasi, symlink penyimpanan, cache, pemasangan SSL, daftar periksa 10 butir,
  dan tabel gejala-penyebab untuk masalah yang biasa muncul.

**Yang ditemukan dan diperbaiki**

- **Tiga hal belum tercatat di `docs/erd.md`**, ketahuan saat kamus data
  dicocokkan dengan `SHOW COLUMNS` yang sebenarnya: tabel **`holidays`** tidak
  ada sama sekali, `barbershops.kuota_slot` dan `barbers.hari_kerja` terlewat.
  Kamus data yang tidak cocok dengan database justru lebih menyesatkan daripada
  tidak ada kamus sama sekali.

**Catatan rancangan**

- **Diagram digambar sebagai SVG lewat `tools/gen_diagrams.py`**, bukan
  digambar manual di aplikasi diagram. Alasannya sama dengan tabel black box:
  kalau alurnya berubah, satu baris skrip cukup untuk memperbarui semua, dan
  diagramnya tidak pelan-pelan jadi beda dari sistemnya. SVG juga bisa
  diperbesar tanpa pecah saat disisipkan ke Word atau LaTeX.
- **Hitam-putih dengan satu warna aksen.** Laporan skripsi biasanya dicetak
  hitam-putih atau difotokopi; diagram yang mengandalkan warna untuk membedakan
  sesuatu akan hilang maknanya. Aksen emas hanya menandai langkah inti, dan
  informasinya tidak pernah bergantung pada warna itu saja.
- **Pembuktian Haversine dihitung ulang, bukan disalin.** Nilai tiap langkah di
  `docs/haversine.md` diambil dari data gerai yang benar-benar ada, lalu
  dicocokkan tiga arah: query SQL aplikasi, kelas PHP, dan skrip Python
  terpisah. Ketiganya sama sampai 10⁻¹³ km — itu batas ketelitian pecahan
  64-bit, bukan perbedaan algoritma.
- **Panduan penggunaan ditulis per peran, bukan per menu.** Pelanggan tidak
  perlu membaca bagian mitra untuk bisa memesan, dan tiap bagian berdiri
  sendiri.

---

## REVISI UI — 24 Des 2026  ✅ SELESAI

- [x] Label kecil di atas judul beranda dihapus
- [x] Halaman Cari: daftar di kiri, peta penuh di kanan, penanda berfoto (logo bila belum ada foto), lingkaran radius
- [x] Halaman Tentang dirancang ulang
- [x] Navigasi bawah pelanggan: Beranda, Cari, Order
- [x] Rincian Haversine dicabut dari halaman Cari, dipindah ke panel super admin
- [x] Kotak pembatas memakai jari-jari bumi yang sama dengan rumus jarak

---

## REVISI — 25 Des 2026  ✅ SELESAI

- [x] Halaman Booking di panel mitra. Sebelumnya masih halaman sementara,
      padahal Fase 6 sudah ditandai selesai
- [x] Avatar bawaan dari UI Avatars (hanya inisial yang dikirim)
- [x] Slot yang batal atau hangus bisa dipesan lagi
- [x] Data demo: tanggal mengikuti waktu pemasangan, sandi wajib diganti di server
- [x] Panduan dan berkas deploy VPS — `docs/deploy-vps.md`

## Catatan Penting

1. **Nama platform fleksibel** — `APP_NAME` di `.env`, logo tersedia 2 varian wordmark
   ("BarberGo" & "Barbershop Bengkalis") agar mudah disesuaikan judul skripsi.
2. **Slot jam booking** ditambahkan (proposal belum punya) — tanpa ini sistem hanya
   jadi antrean tiket, bukan reservasi berjadwal.
3. **Kapster** ditambahkan — disebut di analisis sistem usulan proposal tapi belum
   ada di use case/UI.
4. **Pemasukan otomatis dari booking** — proposal menjanjikan "otomatisasi laporan
   keuangan" tapi rancangannya masih input manual.
5. **Super Admin** belum ada di proposal; dibuat opsional agar tidak keluar dari
   ruang lingkup skripsi, tapi jadi nilai tambah saat sidang.
