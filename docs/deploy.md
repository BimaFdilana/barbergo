# Panduan Deploy

Cara memasang BarberGo di hosting, lengkap dengan domain dan sertifikat SSL.
Ditulis untuk **shared hosting cPanel** (yang paling umum dan paling murah di
Indonesia), dengan catatan untuk VPS di bagian akhir.

> **Ini panduan, bukan skrip otomatis.** Tiap langkah yang menyentuh akun
> hosting, domain, atau DNS dijalankan sendiri oleh pemilik akun.

---

## 1. Yang perlu disiapkan

| Kebutuhan | Spesifikasi minimum | Catatan |
|---|---|---|
| Hosting | PHP **8.3+**, MySQL **8.0+** (atau MariaDB 10.6+) | Pastikan ekstensi `gd`, `mbstring`, `zip`, `pdo_mysql`, `fileinfo` aktif |
| Ruang disk | ±500 MB | Kode + `vendor` + foto unggahan mitra |
| Domain | `.my.id`, `.biz.id`, `.web.id`, atau `.com` | `.my.id` paling murah untuk skripsi |
| SSL | Let's Encrypt (gratis) | Hampir semua cPanel menyediakannya |
| Akses | File Manager / FTP, phpMyAdmin, Terminal (kalau ada) | Terminal sangat memudahkan — cek dulu ketersediaannya |

**Cek versi PHP lebih dulu.** Di cPanel: *Select PHP Version*. Laravel 13 tidak
jalan di PHP 8.2 ke bawah. Kalau hosting hanya menyediakan sampai 8.2, ganti
hosting — jangan menurunkan versi Laravel.

---

## 2. Menyiapkan berkas

### 2.1 Kalau hosting punya Terminal / SSH

```bash
cd ~
git clone <url-repositori> barbergo
cd barbergo
composer install --no-dev --optimize-autoloader
```

```bash
npm install && npm run build
```

Kalau Node tidak tersedia di server, jalankan `npm run build` di komputer
sendiri lalu unggah folder `public/build` hasilnya.

### 2.2 Kalau hanya ada File Manager

Di komputer sendiri:

```bash
composer install --no-dev --optimize-autoloader && npm install && npm run build
```

Kemas seluruh folder proyek **termasuk `vendor/` dan `public/build/`**, tapi
**tanpa** `node_modules/`, `.git/`, dan `.env`. Unggah ZIP-nya ke hosting, lalu
ekstrak lewat File Manager.

---

## 3. Menempatkan folder (yang paling sering salah)

Laravel menaruh satu-satunya folder yang boleh diakses publik di `public/`.
Sisanya — termasuk `.env` yang berisi sandi database — **tidak boleh** bisa
dibuka dari internet.

**Struktur yang benar di cPanel:**

```
/home/namaakun/
├── barbergo/          ← seluruh kode Laravel (TIDAK bisa diakses publik)
│   ├── app/
│   ├── vendor/
│   ├── .env
│   └── public/        ← isinya dipindah/ditautkan ke public_html
└── public_html/       ← dokumen root domain
    ├── index.php      ← dari barbergo/public/index.php, diubah pathnya
    ├── .htaccess      ← dari barbergo/public/.htaccess
    ├── build/
    └── assets/
```

Salin isi `barbergo/public/` ke `public_html/`, lalu buka `public_html/index.php`
dan perbaiki dua barisnya:

```php
require __DIR__.'/../barbergo/vendor/autoload.php';

$app = require_once __DIR__.'/../barbergo/bootstrap/app.php';
```

> **Jangan mengunggah seluruh proyek ke `public_html`.** Kalau itu dilakukan,
> `https://domainkamu.my.id/.env` bisa dibuka siapa saja — dan di dalamnya ada
> sandi database serta `APP_KEY`.

**Uji setelah selesai:** buka `https://domainkamu.my.id/.env` di peramban.
Hasilnya **harus** 404. Kalau isinya tampil, hentikan dan perbaiki dulu.

---

## 4. Database

1. cPanel → **MySQL Databases**. Buat database, mis. `namaakun_barbergo`.
2. Buat user database dengan **kata sandi acak yang panjang** — bukan kata sandi
   yang kamu pakai di tempat lain.
3. Tambahkan user itu ke database dengan hak **ALL PRIVILEGES**.
4. Catat nama database, nama user, dan sandinya.

---

## 5. Konfigurasi `.env`

Salin `.env.example` jadi `.env`, lalu ubah:

```ini
APP_NAME="BarberGo"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://domainkamu.my.id
APP_TIMEZONE=Asia/Jakarta
APP_LOCALE=id

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=namaakun_barbergo
DB_USERNAME=namaakun_user
DB_PASSWORD=sandi-database-yang-panjang

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database

FILESYSTEM_DISK=public
LOG_LEVEL=error
```

**Tiga baris yang paling penting:**

| Baris | Kenapa |
|---|---|
| `APP_ENV=production` | Mematikan perkakas pengembangan |
| `APP_DEBUG=false` | **Wajib.** Kalau `true`, setiap galat menampilkan isi `.env` — termasuk sandi database — ke siapa pun yang memicunya |
| `APP_URL=https://…` | Dipakai untuk menyusun tautan dan QR code tiket |

Lalu buat kunci enkripsi:

```bash
php artisan key:generate
```

Tanpa Terminal: jalankan perintah itu di komputer sendiri, salin nilai `APP_KEY`
yang dihasilkan ke `.env` di server.

> **`APP_KEY` jangan diganti setelah ada data.** Mengganti kunci membuat seluruh
> sesi dan data terenkripsi yang sudah ada tidak bisa dibaca lagi.

---

## 6. Menyiapkan isi database

```bash
php artisan migrate --force
```

`--force` diperlukan karena `APP_ENV=production` — Laravel sengaja bertanya dulu
sebelum mengubah database produksi.

**Untuk demo skripsi**, isi dengan data contoh:

```bash
php artisan db:seed --force
```

**Untuk dipakai sungguhan oleh barbershop**, jangan dijalankan. Isi datanya
lewat pendaftaran mitra seperti biasa, lalu buat satu akun super admin:

```bash
php artisan tinker --execute="App\Models\User::create(['name'=>'Admin','email'=>'admin@domainkamu.my.id','password'=>'GANTI-SANDI-INI','role'=>'superadmin']);"
```

Ganti email dan sandinya lebih dulu. Hapus perintah itu dari riwayat shell
setelah dijalankan (`history -c`), karena sandinya ikut tercatat di sana.

Tanpa Terminal, jalankan migrasi lewat phpMyAdmin: ekspor struktur dari database
lokal yang sudah dimigrasi, lalu impor SQL-nya.

---

## 7. Tautan penyimpanan foto

Foto layanan dan kapster yang diunggah mitra disimpan di `storage/app/public`
dan diakses lewat `public/storage`:

```bash
php artisan storage:link
```

Kalau hosting melarang symlink, buat folder `public_html/storage` biasa dan ubah
`FILESYSTEM_DISK` menunjuk ke sana — atau pakai hosting lain. Tanpa ini, foto
unggahan mitra tidak akan tampil.

---

## 8. Izin folder

```bash
chmod -R 775 storage bootstrap/cache
```

Dua folder itu yang ditulisi Laravel (log, cache, sesi, berkas sementara). Izin
yang salah memunculkan galat "Permission denied" yang membingungkan karena tidak
menyebut foldernya.

**Jangan `chmod 777`.** Itu memberi izin tulis ke semua pengguna di server yang
sama — di shared hosting, itu berarti tetangga satu server.

---

## 9. Cache produksi

```bash
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

Ketiganya membuat Laravel berhenti membaca ulang konfigurasi, rute, dan template
di tiap permintaan. Bedanya terasa jelas di shared hosting.

> **Ulangi tiap kali `.env` atau rute berubah.** Konfigurasi yang sudah di-cache
> tidak ikut berubah sampai cache-nya dibuat ulang. Untuk membatalkan:
> `php artisan optimize:clear`.

---

## 10. Domain & SSL

### 10.1 Mengarahkan domain

Kalau domain dibeli di tempat yang sama dengan hosting, biasanya sudah otomatis.
Kalau beda penyedia, ubah **nameserver** domain ke nameserver hosting (ada di
email aktivasi hosting, biasanya `ns1.namahosting.com` dan `ns2…`).

Perubahan nameserver butuh **1–24 jam** untuk menyebar. Tidak ada cara
mempercepatnya — tunggu saja.

### 10.2 Memasang SSL

cPanel → **SSL/TLS Status** → pilih domain → **Run AutoSSL**. Sertifikat
Let's Encrypt terpasang gratis dan diperbarui sendiri tiap 90 hari.

Setelah aktif, paksa semua kunjungan lewat HTTPS. Tambahkan di baris paling atas
`public_html/.htaccess`, tepat setelah `RewriteEngine On`:

```apache
RewriteCond %{HTTPS} !=on
RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
```

> **Lokasi pengguna tidak bisa diambil tanpa HTTPS.** Peramban hanya memberikan
> koordinat GPS ke halaman yang aman. Tanpa SSL, fitur utama skripsi ini —
> pencarian barbershop terdekat — tidak akan berfungsi sama sekali di hosting.
> Ini bukan sekadar soal gembok hijau.

---

## 11. Daftar periksa sebelum diserahkan

| | Periksa | Cara |
|---|---|---|
| ☐ | `.env` tidak bisa diakses | Buka `https://domain/.env` → harus 404 |
| ☐ | `APP_DEBUG=false` | Buka alamat ngawur → harus halaman 404 bergaya situs, bukan layar galat Laravel |
| ☐ | HTTPS aktif & dipaksa | Buka `http://domain` → harus pindah sendiri ke `https://` |
| ☐ | Lokasi berfungsi | Halaman Cari → izinkan lokasi → jarak tampil dalam km |
| ☐ | Pendaftaran berfungsi | Daftar akun baru sampai berhasil masuk |
| ☐ | Pemesanan berfungsi | Pesan satu slot, kode tiket dan QR terbit |
| ☐ | Validasi tiket berfungsi | Validasi kode tadi dari panel mitra, pemasukan tercatat |
| ☐ | Foto unggahan tampil | Unggah foto layanan, buka halaman gerai |
| ☐ | Unduh laporan berfungsi | Unduh PDF dan Excel dari menu Keuangan |
| ☐ | Tampilan ponsel benar | Buka di HP sungguhan, bukan hanya simulasi peramban |

---

## 12. Perawatan

**Cadangan database** — minimal seminggu sekali:

```bash
mysqldump -u pengguna -p namaakun_barbergo > cadangan-$(date +%F).sql
```

cPanel juga punya menu *Backup*. Simpan salinannya **di luar server** (Google
Drive, komputer sendiri). Cadangan yang hanya ada di server yang sama tidak
menolong kalau servernya yang bermasalah.

**Folder yang perlu dicadangkan selain database:**
`storage/app/public` — isinya foto unggahan mitra, dan tidak ada di repositori.

**Log galat** ada di `storage/logs/laravel.log`. Kosongkan sesekali kalau sudah
besar; jangan dihapus foldernya.

---

## 13. Catatan untuk VPS

Kalau memakai VPS (bukan shared hosting), tiga hal berbeda:

1. **Document root** diarahkan langsung ke `/var/www/barbergo/public` lewat
   konfigurasi Nginx atau Apache — tidak perlu memindah `index.php`.
2. **Antrean** bisa dijalankan sebagai layanan (`php artisan queue:work` lewat
   Supervisor) supaya pengiriman email dan pekerjaan berat tidak menahan
   permintaan.
3. **Penjadwal** diaktifkan lewat satu baris cron:

   ```
   * * * * * cd /var/www/barbergo && php artisan schedule:run >> /dev/null 2>&1
   ```

Sertifikat SSL dipasang dengan `certbot --nginx -d domainkamu.my.id`.

---

## 14. Kalau ada yang salah

| Gejala | Penyebab tersering |
|---|---|
| Layar putih kosong | `storage/` tidak bisa ditulis, atau `vendor/` belum diunggah |
| "500 Server Error" terus | Lihat `storage/logs/laravel.log` — pesannya ada di sana |
| Halaman depan jalan, halaman lain 404 | `.htaccess` tidak ikut terunggah (berkas diawali titik, sering tersembunyi di File Manager) |
| CSS berantakan, situs tampak polos | `public/build` belum diunggah, atau `npm run build` belum dijalankan |
| Perubahan `.env` tidak berpengaruh | Konfigurasi masih di-cache → `php artisan config:cache` |
| Tombol lokasi tidak muncul | Situs belum HTTPS |
| Foto unggahan tidak tampil | `php artisan storage:link` belum dijalankan |
