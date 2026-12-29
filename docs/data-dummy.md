# Data Dummy — BarberGo

Dibuat oleh `tools/gen_dummy.py` (seed tetap → hasil selalu sama).
Periode data: **26 Juni 2026 – 30 Desember 2026** (180 hari ke belakang + 7 hari jadwal mendatang).

> Seluruh nama orang, nomor telepon, email, dan transaksi bersifat **fiktif**.
> Nama gerai, alamat, dan koordinat diambil dari data lapangan pada proposal skripsi.

## File

| File | Isi |
|---|---|
| `data/dummy.json` | Seluruh data terstruktur (4 MB) — untuk seeder Laravel / preview |
| `data/seed.sql` | `INSERT` siap jalan di MySQL (1,5 MB) |
| `tools/gen_dummy.py` | Generator — ubah parameter di sini lalu jalankan ulang |

Regenerate: `python3 tools/gen_dummy.py`

## Isi Data

| Tabel | Jumlah |
|---|---|
| `barbershops` | 7 — 5 aktif, 2 menunggu verifikasi |
| `operating_hours` | 49 (7 hari × 7 gerai) |
| `services` | 32 |
| `barbers` (kapster) | 11 |
| `users` | 49 — 2 superadmin, 7 owner, 40 pelanggan |
| `bookings` | 8.567 |
| `transactions` | 7.153 |
| `reviews` | 120 |
| `holidays` | 2 — contoh tutup sementara di dua gerai |

## Profil Tiap Gerai

| Gerai | Booking/hari | Pemasukan/bln | Pengeluaran/bln | Laba/bln |
|---|---|---|---|---|
| Razor Barbershop Bengkalis | 11,8 | Rp 14.949.000 | Rp 5.388.000 | **Rp 9.561.000** |
| MR.CUT Barbershop | 10,6 | Rp 11.515.000 | Rp 5.150.000 | **Rp 6.365.000** |
| Disini Barber Bengkalis | 9,9 | Rp 8.722.000 | Rp 3.927.000 | **Rp 4.795.000** |
| XBarbershop | 7,7 | Rp 6.979.000 | Rp 4.145.000 | **Rp 2.834.000** |
| Hai Barbershop Bengkalis | 6,5 | Rp 5.323.000 | Rp 3.325.000 | **Rp 1.998.000** |

Sengaja dibuat **tidak seragam** supaya grafik perbandingan di dashboard punya cerita:
Razor paling ramai, Hai paling sepi, XBarbershop & Hai tutup hari Minggu.

## Karakter Data (biar demo terlihat hidup)

- **Jam sibuk**: 17.00–19.00 paling padat, pagi sepi → heatmap jam ramai jadi berisi
- **Akhir pekan** (Jumat–Sabtu) ±55% lebih ramai dari hari biasa
- **Status booking**: selesai 7.066 · batal 679 · hangus 573 · menunggu 356
- **45 booking hari ini** dan **318 booking 7 hari ke depan** → jadwal & notifikasi tidak kosong
- **Rating**: ★5 = 60% · ★4 = 30% · ★3 = 7% · ★2 = 3%
- **Layanan terlaris**: Regular Hair Cut (2.708) → Premium Hair Cut (2.071) → Cukur Jenggot (1.059)
- **Pemasukan otomatis**: setiap booking berstatus `selesai` ikut tercatat di `transactions`
  dengan `otomatis = true` dan `booking_id` terisi
- **Pengeluaran**: sewa & gaji tiap tanggal 1, biaya insidental acak (alat, listrik, pomade,
  kebersihan, promosi), nominalnya diskalakan sesuai ukuran gerai

## Akun Demo

Password semua akun: `password`

| Peran | Email | Akses |
|---|---|---|
| Super Admin | `admin@barbergo.test` | Seluruh platform, termasuk rincian perhitungan Haversine |
| Super Admin (akun developer) | `developer@barbergo.test` | Sama dengan super admin |
| Owner — Razor (gerai terramai) | `owner.razor@barbergo.test` | Dashboard mitra |
| Owner — Disini Barber | `owner.disini@barbergo.test` | Dashboard mitra |
| Owner — XBarbershop | `owner.x@barbergo.test` | Dashboard mitra |
| Owner — MR.CUT | `owner.mrcut@barbergo.test` | Dashboard mitra |
| Owner — Hai Barbershop | `owner.hai@barbergo.test` | Dashboard mitra |
| Owner — Gunting Emas (menunggu verifikasi) | `owner.guntingemas@barbergo.test` | Dashboard mitra, gerai belum tayang |
| Owner — Barberhouse Senggoro (menunggu verifikasi) | `owner.barberhouse@barbergo.test` | Dashboard mitra, gerai belum tayang |
| Pelanggan | `ahmad01@mail.test` … `okta40@mail.test` | Booking |

> Untuk demo ke dosen/penguji, pakai **`owner.razor@barbergo.test`** —
> datanya paling padat jadi semua grafik terisi penuh. Alur verifikasi mitra
> didemokan lewat **`admin@barbergo.test`**, yang antrean verifikasinya sudah
> berisi dua pendaftar.

## Koordinat (bahan uji Haversine)

Titik acuan: **Politeknik Negeri Bengkalis** `1.458821, 102.150890`

| Gerai | Latitude | Longitude | Jarak (acuan manual skripsi) |
|---|---|---|---|
| Razor Barbershop Bengkalis | 1.469864 | 102.114166 | 4,262 km |
| MR.CUT Barbershop | 1.471068 | 102.112609 | 4,464 km |
| Disini Barber Bengkalis | 1.479281 | 102.112745 | 4,808 km |
| XBarbershop | 1.476143 | 102.106441 | 5,269 km |
| Hai Barbershop Bengkalis | 1.471681 | 102.104399 | 5,307 km |

Angka kolom terakhir dipakai sebagai **expected value** di unit test Haversine.

## Mengubah Volume Data

Edit di `tools/gen_dummy.py`:

| Variabel | Efek |
|---|---|
| `base = 9 / 14 / 11` | Rata-rata booking per hari (biasa / Jumat-Sabtu / Minggu) |
| `SHOP_TRAFFIC` | Pengali keramaian tiap gerai |
| `PRICE_FACTOR` | Pengali harga tiap gerai |
| `SVC_WEIGHT` | Bobot layanan mana yang sering dipesan |
| `STATUS_W` | Komposisi status booking |
| `KAT_OUT` | Kategori & rentang nominal pengeluaran |
| `START` | Panjang periode data |
