<?php

use App\Services\PemeliharaanHarian;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('fasilitas:harian', function (PemeliharaanHarian $harian) {
    $hasil = $harian->jalankan();
    $this->info("Tugas preventif dibangkitkan: {$hasil['preventif']}, pengingat dikirim: {$hasil['pengingat']}");
})->purpose('Bangkitkan tugas pemeliharaan preventif yang jatuh tempo & kirim pengingat');

Schedule::command('fasilitas:harian')->hourly();
