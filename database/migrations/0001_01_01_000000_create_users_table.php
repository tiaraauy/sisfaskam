<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Entitas `peran` dan `pengguna` (Tabel 3.10 proposal).
 * Data pengguna diasumsikan berasal dari akun kampus (SSO, F-11).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('peran', function (Blueprint $table) {
            $table->id('id_peran');
            $table->string('nama_peran', 30)->unique(); // pelapor, teknisi, admin, pimpinan
            $table->string('deskripsi')->nullable();
        });

        Schema::create('pengguna', function (Blueprint $table) {
            $table->id('id_pengguna');
            $table->string('nama', 100);
            $table->string('identitas_kampus', 30)->unique(); // NIM / NIP
            $table->string('surel', 100)->unique();
            $table->string('password');
            $table->foreignId('id_peran')->constrained('peran', 'id_peran');
            $table->string('jenis_pengguna', 20)->nullable(); // mahasiswa, dosen, staf
            $table->string('unit', 100)->nullable();          // prodi / unit kerja
            $table->string('spesialisasi', 100)->nullable();  // khusus teknisi
            $table->string('keahlian', 30)->nullable();       // kode kategori kerusakan yang dikuasai teknisi
            $table->boolean('status_aktif')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('pengguna');
        Schema::dropIfExists('peran');
    }
};
