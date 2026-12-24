# Deploy ke VPS — barbergo.artitechlabs.com

Langkah untuk **Ubuntu 22.04/24.04 + Nginx + PHP 8.4 + MySQL 8**. Untuk shared
hosting cPanel, lihat [deploy.md](deploy.md).

Tidak perlu antrean (queue worker) atau cron: aplikasi ini tidak memakai
keduanya.

| Berkas siap pakai | Gunanya |
|---|---|
| [`deploy/nginx-barbergo.conf`](../deploy/nginx-barbergo.conf) | Konfigurasi situs Nginx |
| [`deploy/env.produksi.contoh`](../deploy/env.produksi.contoh) | Isi awal `.env` di server |
| [`deploy/perbarui.sh`](../deploy/perbarui.sh) | Memasang versi baru setelah situs berjalan |

---

## 1. GitHub

Repositorinya sudah ada dan **private**: <https://github.com/BimaFdilana/barbergo>.
Jangan undang klien sebelum pembayaran lunas: akses ke repositori sama dengan
menyerahkan source code.

`.env`, `vendor/`, `node_modules/`, dan foto unggahan sudah dikecualikan lewat
`.gitignore`.

---

## 2. Arahkan subdomain (Cloudflare)

DNS `artitechlabs.com` dikelola Cloudflare. Pilih **satu** cara.

**Cara A — VPS punya IP publik.** Cloudflare → DNS → Add record:

| Type | Name | Content | Proxy status |
|---|---|---|---|
| A | `barbergo` | IP VPS | **DNS only** (awan abu-abu) |

**Cara B — VPS lewat Cloudflare Tunnel.** Zero Trust → Networks → Tunnels →
pilih tunnel VPS → Public Hostname → tambah `barbergo.artitechlabs.com` dengan
service `http://localhost:80`. Catatan DNS dan HTTPS dibuat otomatis, jadi
langkah 7 dilewati.

Yang terpasang sekarang memakai cara B dengan tunnel di server lain pada jaringan
yang sama, jadi service-nya `http://10.244.0.12:80`. Kalau alamat server tunnel
itu berubah dari `10.244.0.1`, sesuaikan `set_real_ip_from` di konfigurasi Nginx.

---

## 3. Pasang perangkat lunak (sekali saja)

```bash
sudo apt update && sudo apt install -y software-properties-common curl git unzip nginx mysql-server
```

```bash
sudo add-apt-repository -y ppa:ondrej/php && sudo apt update
```

```bash
sudo apt install -y php8.4-{fpm,cli,mysql,mbstring,xml,gd,zip,curl,bcmath}
```

```bash
curl -fsSL https://deb.nodesource.com/setup_22.x | sudo -E bash - && sudo apt install -y nodejs
```

Composer dipasang dengan pemeriksaan tanda tangan resmi:
<https://getcomposer.org/download/>, lalu pindahkan ke `/usr/local/bin/composer`.

Kalau VPS sudah menjalankan situs lain, lewati yang sudah terpasang. PHP 8.4 dari
PPA ini berdampingan dengan versi PHP lain dan tidak menggantikannya.

---

## 4. Database

```bash
openssl rand -hex 24
```

Salin hasilnya sebagai sandi database, lalu buka `sudo mysql`:

```sql
CREATE DATABASE barbergo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'barbergo'@'localhost' IDENTIFIED BY 'SANDI_DARI_LANGKAH_DI_ATAS';
GRANT ALL PRIVILEGES ON barbergo.* TO 'barbergo'@'localhost';
```

Aplikasi terhubung lewat `127.0.0.1`. Kalau muncul "Access denied", buat juga
pengguna `'barbergo'@'127.0.0.1'` dengan perintah yang sama.

---

## 5. Ambil kode dan pasang

VPS butuh izin baca ke repositori private. Buat kunci khusus di VPS:

```bash
ssh-keygen -t ed25519 -f ~/.ssh/barbergo_deploy -N "" && cat ~/.ssh/barbergo_deploy.pub
```

Tempel hasilnya di GitHub → repositori → Settings → **Deploy keys** (jangan
centang *Allow write access*). Lalu:

```bash
sudo mkdir -p /var/www/barbergo && sudo chown $USER:www-data /var/www/barbergo
```

```bash
git clone -c core.sshCommand="ssh -i ~/.ssh/barbergo_deploy" git@github.com:BimaFdilana/barbergo.git /var/www/barbergo
```

```bash
cd /var/www/barbergo && composer install --no-dev --optimize-autoloader && npm ci && npm run build
```

```bash
cp deploy/env.produksi.contoh .env && chmod 640 .env && sudo chgrp www-data .env && nano .env
```

Isi dua baris: `DB_PASSWORD` (langkah 4) dan `SANDI_DEMO` (buat lagi dengan
`openssl rand -hex 12`). Simpan `SANDI_DEMO`: itu sandi semua akun contoh.

```bash
php artisan key:generate --force && php artisan migrate --force && php artisan storage:link
```

Isi data demo. **Hanya sekali, saat pertama kali**, karena perintah ini
mengosongkan semua tabel lebih dulu:

```bash
php artisan db:seed --force
```

Tanggal data demo digeser otomatis ke minggu pemasangan, jadi dashboard dan
jadwal mendatang tetap terisi kapan pun dipasang.

```bash
sudo chgrp -R www-data storage bootstrap/cache && sudo chmod -R ug+rwX storage bootstrap/cache && sudo find storage bootstrap/cache -type d -exec chmod g+s {} +
```

```bash
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

---

## 6. Nginx

```bash
sudo cp deploy/nginx-barbergo.conf /etc/nginx/sites-available/barbergo.artitechlabs.com && sudo ln -s /etc/nginx/sites-available/barbergo.artitechlabs.com /etc/nginx/sites-enabled/
```

```bash
sudo nginx -t && sudo systemctl reload nginx
```

Situs lain di VPS yang sama tidak terpengaruh. Kalau `nginx -t` gagal, jangan
di-reload; perbaiki dulu.

---

## 7. HTTPS (Cara A saja)

```bash
sudo apt install -y certbot python3-certbot-nginx && sudo certbot --nginx -d barbergo.artitechlabs.com --redirect
```

HTTPS wajib: tanpa itu browser menolak memberi lokasi GPS dan pencarian terdekat
tidak jalan.

---

## 8. Periksa

- [ ] `https://barbergo.artitechlabs.com` terbuka dengan gembok
- [ ] `https://barbergo.artitechlabs.com/.env` → 404
- [ ] Alamat ngawur → halaman 404 BarberGo, bukan layar galat Laravel
- [ ] Di HP: Cari → Gunakan lokasi saya → jarak tampil
- [ ] Masuk sebagai owner, customer, developer, dan super admin memakai `SANDI_DEMO`
- [ ] Halaman masuk **tidak** menampilkan kotak "Akun demo"
- [ ] Pesan satu jadwal, lalu tandai selesai dari panel owner
- [ ] Unggah foto kapster dan unduh laporan PDF

---

## 9. Memperbarui

VPS yang sekarang tidak menyimpan akses GitHub: kodenya dikirim langsung dari
laptop lewat remote `vps`. Setelah commit, jalankan di laptop:

```bash
git push origin main && git push vps main
```

Lalu di VPS:

```bash
cd /var/www/barbergo && bash deploy/perbarui.sh
```

Kalau VPS meng-clone dari GitHub (langkah 5), cukup `git push`; skripnya menarik
sendiri kode terbaru.

Sandi akun demo tersimpan di VPS:

```bash
grep SANDI_DEMO /var/www/barbergo/.env
```

Cadangkan database sebelum pembaruan yang membawa migrasi:

```bash
mysqldump --no-tablespaces -u barbergo -p barbergo | gzip > ~/barbergo-$(date +%F).sql.gz
```

---

## VPS kecil atau disk lambat

VPS yang sekarang: RAM 779 MB, disk ±250 ms per tulis permanen. Yang ditambahkan:

- swap 2 GB di `/swapfile`;
- `/etc/mysql/mysql.conf.d/zz-hemat.cnf`: buffer 96 MB, tanpa binlog, dan
  `innodb_flush_log_at_trx_commit = 2`. Halaman jauh lebih cepat, dengan risiko
  kehilangan sekitar satu detik transaksi terakhir kalau VPS mati mendadak.

Migrasi pertama butuh beberapa menit di disk seperti ini; itu wajar.

---

## Kalau ada masalah

| Gejala | Periksa |
|---|---|
| 502 Bad Gateway | `systemctl status php8.4-fpm`; nama soket di konfigurasi Nginx |
| 500 | `tail -50 storage/logs/laravel-*.log`; biasanya izin `storage/` |
| Tampilan polos tanpa CSS | `npm run build` belum berhasil; di VPS 1 GB, tambahkan swap dulu |
| Perubahan `.env` tidak berpengaruh | `php artisan config:cache` |
| Tidak bisa masuk, selalu kembali ke halaman masuk | Situs dibuka lewat `http://`; cookie hanya dikirim lewat HTTPS |
