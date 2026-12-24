# ERD & Kamus Data — BarberGo

Dihasilkan dari skema database yang benar-benar berjalan (`php artisan migrate`).

## Diagram Relasi

```mermaid
erDiagram
    BARBERSHOPS ||--o{ USERS : dimiliki
    BARBERSHOPS ||--o{ OPERATING_HOURS : punya
    BARBERSHOPS ||--o{ HOLIDAYS : menutup
    BARBERSHOPS ||--o{ SERVICES : menawarkan
    BARBERSHOPS ||--o{ BARBERS : mempekerjakan
    BARBERSHOPS ||--o{ BOOKINGS : menerima
    BARBERSHOPS ||--o{ TRANSACTIONS : mencatat
    BARBERSHOPS ||--o{ REVIEWS : menerima
    USERS ||--o{ BOOKINGS : membuat
    USERS ||--o{ REVIEWS : menulis
    SERVICES ||--o{ BOOKINGS : dipesan
    BARBERS ||--o{ BOOKINGS : melayani
    BOOKINGS ||--o| TRANSACTIONS : menghasilkan
    BOOKINGS ||--o| REVIEWS : diulas
```

## Kamus Data

### `barbershops`

Profil mitra barbershop (tenant). Kolom lat/lng jadi bahan perhitungan Haversine.

| Kolom | Tipe | Null | Kunci | Default |
|---|---|---|---|---|
| `id` | bigint unsigned | tidak | PK | — |
| `slug` | varchar(255) | tidak | Unique | — |
| `nama` | varchar(255) | tidak |  | — |
| `alamat` | text | tidak |  | — |
| `lat` | decimal(10,7) | tidak | FK/Index | — |
| `lng` | decimal(11,7) | tidak |  | — |
| `telp` | varchar(25) | ya |  | — |
| `buka` | time | ya |  | — |
| `tutup` | time | ya |  | — |
| `kuota_slot` | tinyint unsigned | ya |  | — |
| `logo` | varchar(255) | ya |  | — |
| `foto` | varchar(255) | ya |  | — |
| `deskripsi` | text | ya |  | — |
| `status` | enum('menunggu','aktif','ditolak','nonaktif') | tidak | Index | menunggu |
| `catatan_admin` | varchar(255) | ya |  | — |
| `diverifikasi_pada` | timestamp | ya |  | — |
| `created_at` | timestamp | ya |  | — |
| `updated_at` | timestamp | ya |  | — |

### `operating_hours`

Jam buka-tutup tiap gerai per hari. Baris dengan tutup=1 berarti gerai libur.

| Kolom | Tipe | Null | Kunci | Default |
|---|---|---|---|---|
| `id` | bigint unsigned | tidak | PK | — |
| `barbershop_id` | bigint unsigned | tidak | FK/Index | — |
| `hari` | enum('Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu') | tidak |  | — |
| `jam_buka` | time | ya |  | — |
| `jam_tutup` | time | ya |  | — |
| `tutup` | tinyint(1) | tidak |  | 0 |
| `created_at` | timestamp | ya |  | — |
| `updated_at` | timestamp | ya |  | — |

### `holidays`

Tanggal libur khusus tiap gerai, di luar hari tutup rutin yang diatur
`operating_hours`. Pada rentang ini tidak ada slot yang bisa dipesan.

| Kolom | Tipe | Null | Kunci | Default |
|---|---|---|---|---|
| `id` | bigint unsigned | tidak | PK | — |
| `barbershop_id` | bigint unsigned | tidak | FK/Index | — |
| `mulai` | date | tidak |  | — |
| `selesai` | date | tidak |  | — |
| `keterangan` | varchar(255) | tidak |  | — |
| `created_at` | timestamp | ya |  | — |
| `updated_at` | timestamp | ya |  | — |

Libur satu hari disimpan dengan `mulai` dan `selesai` bernilai sama — menyimpan
satu baris per tanggal akan membuat cuti seminggu jadi tujuh baris yang harus
dihapus satu per satu.

### `services`

Katalog layanan & tarif milik masing-masing gerai.

| Kolom | Tipe | Null | Kunci | Default |
|---|---|---|---|---|
| `id` | bigint unsigned | tidak | PK | — |
| `barbershop_id` | bigint unsigned | tidak | FK/Index | — |
| `slug` | varchar(255) | tidak |  | — |
| `nama` | varchar(255) | tidak |  | — |
| `deskripsi` | text | ya |  | — |
| `harga` | int unsigned | tidak |  | — |
| `durasi_menit` | smallint unsigned | tidak |  | 30 |
| `foto` | varchar(255) | ya |  | — |
| `aktif` | tinyint(1) | tidak |  | 1 |
| `created_at` | timestamp | ya |  | — |
| `updated_at` | timestamp | ya |  | — |

### `barbers`

Daftar kapster tiap gerai.

| Kolom | Tipe | Null | Kunci | Default |
|---|---|---|---|---|
| `id` | bigint unsigned | tidak | PK | — |
| `barbershop_id` | bigint unsigned | tidak | FK/Index | — |
| `nama` | varchar(255) | tidak |  | — |
| `spesialisasi` | varchar(255) | ya |  | — |
| `telp` | varchar(25) | ya |  | — |
| `foto` | varchar(255) | ya |  | — |
| `aktif` | tinyint(1) | tidak |  | 1 |
| `hari_kerja` | json | ya |  | — |
| `created_at` | timestamp | ya |  | — |
| `updated_at` | timestamp | ya |  | — |

`hari_kerja` menyimpan daftar hari kapster itu masuk, mis. `["Senin","Selasa"]`.
Kolomnya boleh kosong, dan kosong berarti kapster mengikuti jam gerai.

### `users`

Akun seluruh peran. Kolom role memisahkan superadmin / developer / owner / customer; barbershop_id hanya terisi untuk owner.

| Kolom | Tipe | Null | Kunci | Default |
|---|---|---|---|---|
| `id` | bigint unsigned | tidak | PK | — |
| `name` | varchar(255) | tidak |  | — |
| `email` | varchar(255) | tidak | Unique | — |
| `role` | enum('superadmin','developer','owner','customer') | tidak | FK/Index | customer |
| `telp` | varchar(25) | ya |  | — |
| `barbershop_id` | bigint unsigned | ya | FK/Index | — |
| `avatar` | varchar(255) | ya |  | — |
| `email_verified_at` | timestamp | ya |  | — |
| `password` | varchar(255) | tidak |  | — |
| `remember_token` | varchar(100) | ya |  | — |
| `created_at` | timestamp | ya |  | — |
| `updated_at` | timestamp | ya |  | — |

### `bookings`

Reservasi pelanggan. kode_tiket ditunjukkan di gerai untuk divalidasi.

| Kolom | Tipe | Null | Kunci | Default |
|---|---|---|---|---|
| `id` | bigint unsigned | tidak | PK | — |
| `kode_tiket` | varchar(16) | tidak | Unique | — |
| `user_id` | bigint unsigned | tidak | FK/Index | — |
| `barbershop_id` | bigint unsigned | tidak | FK/Index | — |
| `service_id` | bigint unsigned | tidak | FK/Index | — |
| `barber_id` | bigint unsigned | ya | FK/Index | — |
| `kapster_terpakai` | bigint unsigned | ya | Index, kolom virtual | `barber_id` saat status menunggu/selesai, selain itu NULL |
| `tanggal` | date | tidak |  | — |
| `jam` | time | tidak |  | — |
| `harga` | int unsigned | tidak |  | — |
| `status` | enum('menunggu','selesai','batal','hangus') | tidak |  | menunggu |
| `catatan` | text | ya |  | — |
| `dikonfirmasi_pada` | timestamp | ya |  | — |
| `created_at` | timestamp | ya |  | — |
| `updated_at` | timestamp | ya |  | — |

### `transactions`

Arus kas tiap gerai. booking_id terisi bila transaksi dibuat otomatis dari booking selesai.

| Kolom | Tipe | Null | Kunci | Default |
|---|---|---|---|---|
| `id` | bigint unsigned | tidak | PK | — |
| `barbershop_id` | bigint unsigned | tidak | FK/Index | — |
| `jenis` | enum('pemasukan','pengeluaran') | tidak |  | — |
| `kategori` | varchar(60) | tidak |  | — |
| `deskripsi` | varchar(255) | tidak |  | — |
| `nominal` | int unsigned | tidak |  | — |
| `tanggal` | date | tidak |  | — |
| `booking_id` | bigint unsigned | ya | FK/Index | — |
| `otomatis` | tinyint(1) | tidak |  | 0 |
| `created_at` | timestamp | ya |  | — |
| `updated_at` | timestamp | ya |  | — |

### `reviews`

Ulasan pelanggan setelah layanan selesai.

| Kolom | Tipe | Null | Kunci | Default |
|---|---|---|---|---|
| `id` | bigint unsigned | tidak | PK | — |
| `booking_id` | bigint unsigned | tidak | Unique | — |
| `user_id` | bigint unsigned | tidak | FK/Index | — |
| `barbershop_id` | bigint unsigned | tidak | FK/Index | — |
| `rating` | tinyint unsigned | tidak |  | — |
| `komentar` | text | ya |  | — |
| `tanggal` | date | tidak |  | — |
| `created_at` | timestamp | ya |  | — |
| `updated_at` | timestamp | ya |  | — |

## Catatan Desain

- **Isolasi multi-tenant** dijaga oleh kolom `barbershop_id` di setiap tabel operasional,
  ditambah global scope `BelongsToTenant` yang otomatis menyaring query saat yang login owner.
- **`bookings.harga`** menyalin tarif saat pemesanan, bukan mengambil dari `services`,
  supaya riwayat dan laporan keuangan tidak ikut berubah ketika tarif dinaikkan.
- **`bookings_slot_unique`** (`kapster_terpakai`, `tanggal`, `jam`) mencegah satu kapster
  dipesan dua kali pada jam yang sama di level database, bukan hanya di validasi aplikasi.
- **`transactions.booking_id` + `otomatis`** menandai pemasukan yang dibuat sistem dari
  booking selesai, sehingga bisa dibedakan dari transaksi yang diketik manual oleh admin.
- **Index `(lat, lng)`** pada `barbershops` dipakai untuk penyaringan bounding-box
  sebelum perhitungan Haversine presisi, agar pencarian tetap cepat saat mitra bertambah.
