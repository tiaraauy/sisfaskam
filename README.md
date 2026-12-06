# SiFasKam Unhas — Sistem Pelaporan & Pemeliharaan Fasilitas Kampus

Implementasi dari *Proposal Perancangan Sistem* (Kelompok 6A, Universitas Hasanuddin).
Dibangun dengan **Laravel 12 + Blade**, MySQL/MariaDB (XAMPP), tanpa build step front-end.

## Menjalankan

1. Nyalakan **MySQL** dari XAMPP Control Panel.
2. Buat basis data (sekali saja): `pengaduan_fasilitas` (utf8mb4).
3. Di folder proyek:
   ```bash
   composer install            # bila folder vendor belum ada
   php artisan migrate:fresh --seed
   php artisan serve
   ```
4. Buka http://127.0.0.1:8000

Ekstensi PHP yang dibutuhkan (sudah diaktifkan di `C:\xampp\php\php.ini`): `zip`, `gd`, `intl`.

### Akun demo (kata sandi semua: `password`)

| Peran | NIM/NIP | Nama |
|---|---|---|
| Pelapor (mahasiswa) | `D121241073` | Chelsea Elysia |
| Admin fasilitas | `198705122015041001` | Hasan Basri |
| Teknisi | `199001012019031002` | Pak Rudi (AC) |
| Pimpinan sarpras | `197501011999031001` | Prof. Syamsul Bahri |

Teknisi lain: Pak Yusuf `199105052019031003`, Bu Nina `198812122018032001`, Pak Anton `198907072018031004`, Pak Fajar `199303032021031005`.

## Pemetaan fitur

| Kode | Fitur | Halaman / berkas utama |
|---|---|---|
| F-01 | Pelaporan kerusakan (lokasi berjenjang, ≤3 foto terkompresi, saran prioritas) | `/laporan/buat` |
| F-02 | Verifikasi, tolak, tandai duplikat (deteksi otomatis), penugasan teknisi | `/admin/antrian` |
| F-03 | Pelacakan status + garis waktu tahapan, pembaruan berkala | `/laporan/{id}`, `/tugas` |
| F-04 | Notifikasi in-app setiap perubahan status + pengingat | `/notifikasi` |
| F-05 | Dashboard: response/resolution time, completion rate, backlog, kepuasan | `/dashboard` |
| F-06 | Riwayat perbaikan per aset + rekomendasi penggantian | `/riwayat` |
| F-07 | Data master gedung → ruangan → aset | `/admin/fasilitas` |
| F-08 | Jadwal preventif, tugas dibangkitkan otomatis | `/jadwal` |
| F-09 | Rating & ulasan | `/laporan/{id}/nilai` |
| F-10 | Ekspor PDF / Excel sesuai filter | `/ekspor` |
| F-11 | Masuk akun kampus (simulasi SSO) | `/masuk` |

Logika inti:
- Alur status (Tabel 3.9) dan jejak audit: `app/Services/LaporanWorkflow.php`
- Indikator kinerja: `app/Services/StatistikService.php`
- Tugas preventif & pengingat: `app/Services/PemeliharaanHarian.php`, dijalankan otomatis tiap jam saat aplikasi diakses, atau lewat `php artisan fasilitas:harian`
- Hak akses (Tabel 3.11): middleware `peran:` di `routes/web.php` + `Laporan::scopeTerlihatOleh`

## Pengujian

Skenario UJI-01 s.d. UJI-19 (Tabel 4.1 & 4.2) ada di `tests/Feature/SkenarioUjiTest.php`.
Perlu basis data `pengaduan_fasilitas_test`, lalu jalankan:

```bash
php artisan test
```

## Catatan

- `public/img/logo-unhas.png` masih hasil potongan dari gambar referensi (resolusi rendah). Ganti dengan logo resmi beresolusi tinggi.
- Foto pada data demo berupa gambar contoh yang dibuat oleh seeder (`public/uploads/contoh`).
