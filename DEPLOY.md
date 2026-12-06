# Deploy SiFasKam ke Railway

Panduan menayangkan aplikasi agar bisa diakses lewat internet (HP/laptop teman).
Railway membangun aplikasi otomatis dari GitHub (Railpack mendeteksi Laravel,
memasang Composer, dan menyajikan folder `public/` dengan HTTPS).

## 0. Yang perlu disiapkan

- Akun **GitHub** dan akun **Railway** (masuk ke railway.com memakai GitHub).
- Proyek ini sudah di-push ke repository GitHub (boleh **private**).

## 1. Buat proyek & database

1. Railway → **New Project** → **Deploy from GitHub repo** → pilih repository ini.
2. Di proyek yang sama: **+ Create** → **Database** → **MySQL**.
   Biarkan namanya `MySQL` (dipakai pada variabel di bawah).

## 2. Variabel lingkungan (service aplikasi → tab **Variables** → **Raw Editor**)

Tempel lalu lengkapi bagian bertanda `<...>`:

```
APP_NAME="SiFasKam Unhas"
APP_ENV=production
APP_DEBUG=false
APP_KEY=<hasil perintah: php artisan key:generate --show>
APP_URL=https://${{RAILWAY_PUBLIC_DOMAIN}}
APP_LOCALE=id
APP_FALLBACK_LOCALE=id
APP_TIMEZONE=Asia/Makassar

DEMO_LOGIN=false
SEED_PASSWORD_STAF=<kata sandi kuat untuk admin, teknisi, pimpinan (min. 12 karakter)>
SEED_PASSWORD_PELAPOR=<kata sandi kuat untuk akun pelapor contoh (min. 12 karakter)>

DB_CONNECTION=mysql
DB_URL=${{MySQL.MYSQL_URL}}

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=sync
LOG_CHANNEL=stderr
LOG_LEVEL=warning

RAILPACK_PHP_EXTENSIONS=gd,zip,intl,bcmath
RAILPACK_SKIP_MIGRATIONS=true
```

Catatan:
- `APP_KEY` dibuat di laptop dengan `php artisan key:generate --show`, salin hasilnya
  (diawali `base64:`). **Jangan** dibagikan atau dimasukkan ke GitHub.
- Simpan kedua kata sandi di tempat aman. Kata sandi **staf** hanya diberikan ke
  orang yang perlu mencoba peran admin/teknisi/pimpinan. Teman lain cukup
  **daftar sendiri** sebagai pelapor dari halaman masuk.
- Kata sandi hanya dipakai saat data awal dibuat (deploy pertama). Mengubahnya
  setelah itu tidak mengganti kata sandi akun yang sudah ada.

## 3. Pengaturan service aplikasi (tab **Settings**)

- **Deploy → Pre-Deploy Command**: `sh railway/init-app.sh`
  (menjalankan migrasi, mengisi data awal **sekali saja**, lalu cache konfigurasi).
- **Networking → Generate Domain**: membuat alamat publik `https://....up.railway.app`.

## 4. Penyimpanan foto permanen (Volume)

Tanpa volume, foto laporan yang diunggah akan **hilang setiap deploy ulang**.

- Klik kanan service aplikasi (atau **+ Create → Volume**) → hubungkan ke service aplikasi.
- **Mount path**: `/app/public/uploads`

Jika unggah foto gagal karena izin folder, tambahkan variabel `RAILWAY_RUN_UID=0`.

## 5. Deploy & cek

1. Klik **Deploy** (atau push ke GitHub; Railway deploy otomatis).
2. Buka alamat dari langkah 3. Halaman masuk tampil **tanpa** tombol akun demo.
3. Coba masuk sebagai admin: NIP `198705122015041001` + `SEED_PASSWORD_STAF`.
4. Coba **Daftar sebagai pelapor**, buat laporan dengan foto, lalu cek di akun admin.
5. Bila gagal: service aplikasi → **Deployments → View Logs** (log build & pre-deploy).

## Pembaruan berikutnya

Cukup `git push`. Railway membangun ulang otomatis; migrasi baru dijalankan oleh
pre-deploy, data & foto lama tetap ada.

## Biaya

Uji coba 30 hari dengan kredit US$5. Setelah itu pilih paket Free atau Hobby di
railway.com/pricing. Pantau pemakaian di **Usage** pada dashboard Railway.
Halaman yang terbuka memeriksa pembaruan setiap 10 detik; tutup tab yang tidak
dipakai agar pemakaian hemat.

## Pengembangan lokal

Salin `.env.example` menjadi `.env`, isi koneksi MySQL lokal, lalu
`php artisan key:generate` dan `php artisan migrate --seed`.
`DEMO_LOGIN=true` menampilkan tombol akun demo (kata sandi `password`) **hanya** di lokal.
