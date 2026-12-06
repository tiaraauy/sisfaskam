<?php

use App\Http\Controllers\Admin\AntrianController;
use App\Http\Controllers\Admin\AsetController;
use App\Http\Controllers\Admin\FasilitasController;
use App\Http\Controllers\Admin\GedungController;
use App\Http\Controllers\Admin\RuanganController;
use App\Http\Controllers\Auth\DaftarController;
use App\Http\Controllers\Auth\SsoController;
use App\Http\Controllers\BerandaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EksporController;
use App\Http\Controllers\JadwalController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\LokasiController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\PenilaianController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\RiwayatController;
use App\Http\Controllers\TugasController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(auth()->check() ? 'beranda' : 'login'));

// F-11 Integrasi Akun Kampus (simulasi SSO)
Route::middleware('guest')->group(function () {
    Route::get('/masuk', [SsoController::class, 'form'])->name('login');
    Route::post('/masuk', [SsoController::class, 'masuk'])->middleware('throttle:10,1')->name('login.proses');

    // Pendaftaran mandiri akun pelapor
    Route::get('/daftar', [DaftarController::class, 'form'])->name('daftar');
    Route::post('/daftar', [DaftarController::class, 'simpan'])->middleware('throttle:5,1')->name('daftar.proses');
});

Route::middleware(['auth', 'harian'])->group(function () {
    Route::post('/keluar', [SsoController::class, 'keluar'])->name('logout');
    Route::get('/beranda', [BerandaController::class, 'index'])->name('beranda');
    Route::get('/profil', [ProfilController::class, 'show'])->name('profil');

    // Sinkronisasi antar peran: versi data + jumlah badge (dipanggil berkala oleh halaman)
    Route::get('/sinkron', \App\Http\Controllers\SinkronController::class)->name('sinkron');

    // Pimpinan: daftar seluruh laporan (hanya baca, Bab 3.11)
    Route::get('/monitoring/laporan', [AntrianController::class, 'index'])->middleware('peran:pimpinan')->name('monitoring.laporan');

    // F-01 Pelaporan (semua peran) & F-03 Pelacakan
    Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
    Route::get('/laporan/buat', [LaporanController::class, 'create'])->name('laporan.create');
    Route::post('/laporan', [LaporanController::class, 'store'])->name('laporan.store');
    Route::get('/laporan/{laporan}', [LaporanController::class, 'show'])->name('laporan.show');
    Route::get('/laporan/{laporan}/status', [LaporanController::class, 'status'])->name('laporan.status');

    // F-09 Rating & Ulasan (pelapor pemilik laporan)
    Route::get('/laporan/{laporan}/nilai', [PenilaianController::class, 'create'])->name('penilaian.create');
    Route::post('/laporan/{laporan}/nilai', [PenilaianController::class, 'store'])->name('penilaian.store');

    // F-04 Notifikasi
    Route::get('/notifikasi', [NotifikasiController::class, 'index'])->name('notifikasi.index');
    Route::get('/notifikasi/jumlah', [NotifikasiController::class, 'jumlah'])->name('notifikasi.jumlah');
    Route::post('/notifikasi/baca-semua', [NotifikasiController::class, 'bacaSemua'])->name('notifikasi.bacaSemua');
    Route::get('/notifikasi/{notifikasi}', [NotifikasiController::class, 'buka'])->name('notifikasi.buka');

    // Referensi lokasi berjenjang untuk formulir
    Route::get('/api/lokasi/ruangan', [LokasiController::class, 'ruangan'])->name('lokasi.ruangan');
    Route::get('/api/lokasi/aset', [LokasiController::class, 'aset'])->name('lokasi.aset');

    // F-02 Verifikasi & Penugasan, F-07 Data Fasilitas (admin)
    Route::middleware('peran:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/antrian', [AntrianController::class, 'index'])->name('antrian.index');
        Route::get('/antrian/{laporan}', [AntrianController::class, 'show'])->name('antrian.show');
        Route::post('/antrian/{laporan}/verifikasi', [AntrianController::class, 'verifikasi'])->name('antrian.verifikasi');
        Route::post('/antrian/{laporan}/tugaskan', [AntrianController::class, 'tugaskan'])->name('antrian.tugaskan');
        Route::post('/antrian/{laporan}/alihkan', [AntrianController::class, 'alihkan'])->name('antrian.alihkan');

        Route::get('/fasilitas', [FasilitasController::class, 'index'])->name('fasilitas.index');
        Route::resource('gedung', GedungController::class)->except(['index', 'show'])->parameters(['gedung' => 'gedung']);
        Route::resource('ruangan', RuanganController::class)->except(['index'])->parameters(['ruangan' => 'ruangan']);
        Route::resource('aset', AsetController::class)->except(['index', 'show'])->parameters(['aset' => 'aset']);
    });

    // F-08 Penjadwalan Preventif (admin kelola, teknisi lihat)
    Route::middleware('peran:admin,teknisi')->group(function () {
        Route::get('/jadwal', [JadwalController::class, 'index'])->name('jadwal.index');
    });
    Route::middleware('peran:admin')->group(function () {
        Route::get('/jadwal/buat', [JadwalController::class, 'create'])->name('jadwal.create');
        Route::post('/jadwal', [JadwalController::class, 'store'])->name('jadwal.store');
        Route::get('/jadwal/{jadwal}/ubah', [JadwalController::class, 'edit'])->name('jadwal.edit');
        Route::put('/jadwal/{jadwal}', [JadwalController::class, 'update'])->name('jadwal.update');
        Route::delete('/jadwal/{jadwal}', [JadwalController::class, 'destroy'])->name('jadwal.destroy');
    });

    // Halaman teknisi: daftar penugasan & pembaruan progres
    Route::middleware('peran:teknisi')->group(function () {
        Route::get('/tugas', [TugasController::class, 'index'])->name('tugas.index');
        Route::get('/tugas/{laporan}', [TugasController::class, 'show'])->name('tugas.show');
        Route::post('/tugas/{laporan}/progres', [TugasController::class, 'progres'])->name('tugas.progres');
    });

    // F-06 Riwayat Perbaikan
    Route::middleware('peran:admin,teknisi,pimpinan')->group(function () {
        Route::get('/riwayat', [RiwayatController::class, 'index'])->name('riwayat.index');
        Route::get('/riwayat/aset/{aset}', [RiwayatController::class, 'show'])->name('riwayat.show');
    });

    // F-05 Dashboard & F-10 Ekspor
    Route::middleware('peran:admin,pimpinan')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/ekspor', [EksporController::class, 'index'])->name('ekspor.index');
        Route::get('/ekspor/hitung', [EksporController::class, 'hitung'])->name('ekspor.hitung');
        Route::get('/ekspor/unduh', [EksporController::class, 'unduh'])->name('ekspor.unduh');
    });
});
