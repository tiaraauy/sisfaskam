<?php

namespace App\Console\Commands;

use App\Models\Pengguna;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

/**
 * Mengisi data awal (akun, fasilitas, laporan contoh) HANYA bila basis data
 * masih kosong, sehingga aman dijalankan pada setiap deploy.
 */
class DataAwal extends Command
{
    protected $signature = 'app:data-awal';

    protected $description = 'Isi data awal sekali saja bila tabel pengguna masih kosong';

    public function handle(): int
    {
        if (! Schema::hasTable('pengguna')) {
            $this->error('Tabel belum ada. Jalankan php artisan migrate terlebih dahulu.');

            return self::FAILURE;
        }

        if (Pengguna::exists()) {
            $this->info('Data awal sudah ada, dilewati.');

            return self::SUCCESS;
        }

        $this->call('db:seed', ['--force' => true]);
        $this->info('Data awal berhasil diisi.');

        return self::SUCCESS;
    }
}
