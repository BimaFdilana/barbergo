#!/usr/bin/env bash
# Memasang versi terbaru dari GitHub. Jalankan di VPS sebagai pemilik folder,
# bukan root:  bash deploy/perbarui.sh
#
# Tidak pernah menjalankan db:seed — perintah itu mengosongkan semua tabel.
set -euo pipefail
cd "$(dirname "$0")/.."

git pull --ff-only
composer install --no-dev --optimize-autoloader --no-interaction
npm ci
npm run build

php artisan down --retry=15
# kalau ada langkah yang gagal, situs tetap dibuka lagi
trap 'php artisan up' EXIT

php artisan migrate --force
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

# PHP-FPM menyimpan kode lama di memori sampai dimuat ulang
sudo systemctl reload php8.4-fpm
