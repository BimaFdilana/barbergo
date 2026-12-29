# BarberGo — Platform Booking Barbershop Multi-Tenant

Platform web yang menyatukan banyak mitra barbershop dalam satu wadah: pelanggan
mencari gerai terdekat lewat GPS, memesan jadwal online, dan mitra mengelola
layanan, booking, serta pembukuan keuangannya sendiri.

Dibangun dari proposal skripsi *"Implementasi Algoritma Haversine untuk Pencarian
Barbershop Terdekat pada Sistem Booking Online Berbasis Web"*.

**Stack:** Laravel 13 · MySQL · Blade + Tailwind · Alpine.js · Leaflet

---

## Status

| Fase | Status |
|---|---|
| 0 — Brand & Aset Visual | ✅ Selesai |
| 1 — Fondasi Laravel | ✅ Selesai |
| 2 — Database & Data Dummy | ✅ Selesai |
| 3 — Autentikasi & Multi-Tenant | ✅ Selesai |
| 4 — Modul Haversine | ✅ Selesai |
| 5 — Modul Pelanggan | ✅ Selesai |
| 6 — Dashboard Admin Mitra | ✅ Selesai |
| 7 — Layanan, Kapster & Jadwal | ✅ Selesai |
| 8 — Modul Keuangan | ✅ Selesai |
| 9 — Super Admin | ✅ Selesai |
| 10 — Polish & Pengujian | ✅ Selesai |
| 11 — Dokumentasi & Serah Terima | ✅ Selesai |

**205 test lulus** (835 assertion) — Haversine (SQL & PHP), pencarian, slot & pemesanan,
pembatalan, ulasan, isolasi tenant, agregasi dashboard, validasi tiket,
CRUD layanan & kapster, jam operasional, hari libur, buku kas, laba rugi,
ekspor PDF & Excel, verifikasi mitra, batas peran super admin, 41 kasus
black box, serta kerangka halaman dan halaman galat.

Rincian lengkap: [docs/TODO.md](docs/TODO.md)

---

## Menjalankan

Prasyarat: PHP 8.3+, Composer, Node 20+, MySQL 8.
Ekspor laporan memakai `barryvdh/laravel-dompdf` (PDF) dan
`phpoffice/phpspreadsheet` (Excel); keduanya ikut terpasang lewat Composer.

```bash
composer install && npm ci
```

```bash
cp .env.example .env && php artisan key:generate
```

Buat database bernama `barber`, lalu:

```bash
php artisan migrate --seed
```

`--seed` mengosongkan tabel lalu mengisinya dengan data contoh, jadi hanya untuk
pemasangan pertama. Untuk menambah akun super admin saja, tanpa menyentuh data lain:

```bash
php artisan db:seed --class=SuperAdminSeeder
```

Foto layanan dan kapster yang diunggah mitra disimpan di `storage/app/public`,
jadi tautannya perlu dibuat sekali:

```bash
php artisan storage:link
```

```bash
npm run build && php artisan serve
```

Buka http://localhost:8000 — login demo `owner.razor@barbergo.test` / `password`.
Seluruh akun demo dan urutan demo untuk sidang ada di
[docs/panduan-penggunaan.md](docs/panduan-penggunaan.md#4-akun-demo).

### Memperbarui dari GitHub

Jalankan satu per satu di folder proyek:

```bash
git pull
composer install
npm ci
npm run build
php artisan migrate
php artisan optimize:clear
```

Untuk memasang ke hosting sungguhan, ikuti [docs/deploy.md](docs/deploy.md) —
`APP_DEBUG=false` dan HTTPS **wajib**, karena peramban tidak memberikan
koordinat GPS ke halaman yang tidak aman.

## Pengujian

```bash
php artisan test
```

Test memakai database terpisah `barber_test` (dibuat otomatis sekali:
`CREATE DATABASE barber_test`). Isinya:

| Berkas | Yang diuji |
|---|---|
| `tests/Feature/HaversineTest.php` | Jarak hasil sistem vs perhitungan manual skripsi, urutan, filter radius |
| `tests/Feature/TenantIsolationTest.php` | Owner tidak bisa melihat data gerai lain, termasuk lewat tebakan ID |
| `tests/Feature/BookingTest.php` | Keunikan kode tiket, bentrok jadwal kapster, pemasukan otomatis |
| `tests/Feature/PencarianTest.php` | Halaman cari: radius, urutan, kata kunci, validasi koordinat |
| `tests/Feature/PemesananTest.php` | Slot, pencegahan bentrok, pembatalan, ulasan |
| `tests/Feature/DashboardTest.php` | Agregasi dashboard, isolasi antar gerai, validasi tiket |
| `tests/Feature/LayananKapsterTest.php` | CRUD layanan & kapster, unggah foto, jam operasional, hari libur, kuota |
| `tests/Feature/KeuanganTest.php` | Ringkasan & arus kas, laba rugi, transaksi manual, kunci transaksi otomatis, ekspor |
| `tests/Feature/SuperAdminTest.php` | Verifikasi & pembekuan mitra, batas peran, statistik lintas gerai |
| `tests/Feature/BlackBoxTest.php` | 41 kasus black box; menulis ulang [docs/black-box-testing.md](docs/black-box-testing.md) |
| `tests/Feature/TampilanTest.php` | Kerangka halaman, halaman galat, penanda aksesibilitas, tujuan setelah masuk |

## Struktur Folder

```
app/Models/     Eloquent + scope Haversine + trait multi-tenant
database/       migration & seeder
storage/app/public/
  layanan/    foto layanan unggahan mitra
  kapster/    foto kapster unggahan mitra
public/assets/
  logo/       logo platform (mark, lockup, mono, favicon)
  partners/   logo 5 mitra barbershop
  gerai/      foto 5 gerai (4:3) + potongan persegi `-kecil`
  landing/    foto latar beranda (1000 & 2000 px)
  services/   8 ilustrasi layanan (480×320)
  avatars/    8 avatar pelanggan
  hero/       ilustrasi halaman depan (1200×680)
data/
  dummy.json  seluruh data demo (4 MB)
  seed.sql    INSERT siap jalan di MySQL (1,5 MB)
resources/css/
  tokens.css  design token (dipakai Tailwind & chart)
docs/
  TODO.md                 rencana kerja 11 fase
  erd.md                  ERD + kamus data
  use-case.md             use case diagram + deskripsi tiap aktor
  activity-diagram.md     8 activity diagram beserta penjelasannya
  haversine.md            rumus, pembuktian manual, alasan rancangan
  panduan-penggunaan.md   panduan pelanggan / mitra / super admin + akun demo
  deploy.md               pasang ke hosting + domain + SSL
  video-demo.md           naskah rekaman demo 2 menit
  data-dummy.md           isi & cara mengubah data dummy
  dashboard-spec.md       spesifikasi dashboard admin
  black-box-testing.md    tabel pengujian — DIHASILKAN test, jangan diedit tangan
  preview-assets.html     contact sheet seluruh aset — buka di browser
  diagrams/               9 diagram SVG (use case + 8 activity)
tools/
  gen_assets.py     generator aset SVG
  gen_dummy.py      generator data dummy
  gen_diagrams.py   generator diagram UML
```

---

## Dokumen Penting

| Dokumen | Isi |
|---|---|
| [docs/TODO.md](docs/TODO.md) | Rencana kerja 11 fase, dari brand sampai serah terima |
| [docs/dashboard-spec.md](docs/dashboard-spec.md) | Spesifikasi dashboard admin — 6 baris widget, aturan chart |
| [docs/data-dummy.md](docs/data-dummy.md) | Isi data dummy, profil tiap gerai, akun demo |
| [docs/erd.md](docs/erd.md) | ERD + kamus data seluruh tabel |
| [docs/use-case.md](docs/use-case.md) | Use case diagram, deskripsi tiap aktor, relasi include/extend |
| [docs/activity-diagram.md](docs/activity-diagram.md) | 8 activity diagram ber-swimlane beserta alasan rancangannya |
| [docs/haversine.md](docs/haversine.md) | Rumus, pembuktian manual langkah demi langkah, SQL vs PHP, batasan |
| [docs/panduan-penggunaan.md](docs/panduan-penggunaan.md) | Panduan pemakaian 3 peran + akun demo + urutan demo sidang |
| [docs/deploy-vps.md](docs/deploy-vps.md) | Pasang ke VPS di barbergo.artitechlabs.com |
| [docs/deploy.md](docs/deploy.md) | Pasang ke hosting cPanel/VPS, domain, SSL, daftar periksa |
| [docs/video-demo.md](docs/video-demo.md) | Naskah rekaman demo 2 menit, adegan per adegan |
| [docs/black-box-testing.md](docs/black-box-testing.md) | Tabel pengujian black box — **dihasilkan** `php artisan test --filter=BlackBoxTest` |

---

## Regenerate Aset & Data

```bash
python3 tools/gen_assets.py
```

```bash
python3 tools/gen_dummy.py
```

Lihat seluruh aset:

```bash
open docs/preview-assets.html
```

---

## Desain

- Palet brand: ink gelap + gold, aksen barber pole merah/biru
- Palet chart **sudah divalidasi** untuk light & dark mode (lightness band, chroma
  floor, keterbacaan buta warna, kontras) — ada di `assets/brand/tokens.css`
- Urutan warna kategorikal `--cat-1 … --cat-6` bersifat tetap, jangan diputar

---

## Catatan

Seluruh nama orang, kontak, dan transaksi di `data/` bersifat **fiktif**.
Nama gerai, alamat, dan titik koordinat diambil dari data lapangan pada proposal.
