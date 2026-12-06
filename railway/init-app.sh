#!/bin/sh
# Pre-deploy Railway: dijalankan sebelum versi baru aplikasi aktif.
set -e

php artisan migrate --force
php artisan app:data-awal
php artisan optimize:clear
php artisan config:cache
php artisan event:cache
php artisan route:cache
php artisan view:cache
