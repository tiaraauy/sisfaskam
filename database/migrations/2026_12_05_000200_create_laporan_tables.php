<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Data laporan, penugasan, riwayat, penilaian, jadwal preventif & notifikasi (D1, D3, D4).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal_preventif', function (Blueprint $table) {
            $table->id('id_jadwal');
            $table->foreignId('id_aset')->constrained('aset', 'id_aset')->restrictOnDelete();
            $table->foreignId('id_teknisi')->nullable()->constrained('pengguna', 'id_pengguna')->nullOnDelete();
            $table->string('judul', 120);
            $table->string('periode', 20); // mingguan, bulanan, triwulan, semesteran, tahunan
            $table->date('tanggal_berikutnya');
            $table->time('jam')->default('08:00');
            $table->text('keterangan')->nullable();
            $table->boolean('aktif')->default(true);
            $table->foreignId('dibuat_oleh')->nullable()->constrained('pengguna', 'id_pengguna')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('laporan', function (Blueprint $table) {
            $table->id('id_laporan');
            $table->string('nomor_tiket', 20)->nullable()->unique();
            $table->foreignId('id_pengguna')->constrained('pengguna', 'id_pengguna');
            $table->foreignId('id_ruangan')->constrained('ruangan', 'id_ruangan');
            $table->foreignId('id_aset')->nullable()->constrained('aset', 'id_aset');
            $table->string('jenis_kerusakan', 30); // kode kategori
            $table->string('judul', 120);
            $table->text('deskripsi');
            $table->string('status', 20)->default('baru')->index();
            $table->string('prioritas', 20)->default('sedang');
            $table->string('sumber', 20)->default('pelaporan'); // pelaporan | preventif
            $table->foreignId('id_jadwal')->nullable()->constrained('jadwal_preventif', 'id_jadwal')->nullOnDelete();
            $table->foreignId('duplikat_dari')->nullable()->constrained('laporan', 'id_laporan')->nullOnDelete();
            $table->timestamp('waktu_lapor')->nullable()->index();
            $table->timestamp('diperbarui_pada')->nullable();
        });

        Schema::create('foto_laporan', function (Blueprint $table) {
            $table->id('id_foto');
            $table->foreignId('id_laporan')->constrained('laporan', 'id_laporan')->cascadeOnDelete();
            $table->string('alamat_berkas');
            $table->string('jenis_foto', 20); // kerusakan | penyelesaian
            $table->timestamp('waktu_unggah')->nullable();
        });

        Schema::create('penugasan', function (Blueprint $table) {
            $table->id('id_penugasan');
            $table->foreignId('id_laporan')->constrained('laporan', 'id_laporan')->cascadeOnDelete();
            $table->foreignId('id_teknisi')->constrained('pengguna', 'id_pengguna');
            $table->foreignId('id_admin')->nullable()->constrained('pengguna', 'id_pengguna');
            $table->timestamp('waktu_tugas')->nullable();
            $table->timestamp('target_selesai')->nullable();
            $table->text('catatan')->nullable();
            $table->boolean('aktif')->default(true);
        });

        Schema::create('riwayat_status', function (Blueprint $table) {
            $table->id('id_riwayat');
            $table->foreignId('id_laporan')->constrained('laporan', 'id_laporan')->cascadeOnDelete();
            $table->string('status_lama', 20)->nullable();
            $table->string('status_baru', 20);
            $table->foreignId('id_pengguna')->nullable()->constrained('pengguna', 'id_pengguna');
            $table->timestamp('waktu_perubahan')->nullable();
            $table->text('catatan')->nullable();
        });

        Schema::create('riwayat_perbaikan', function (Blueprint $table) {
            $table->id('id_perbaikan');
            $table->foreignId('id_laporan')->constrained('laporan', 'id_laporan')->cascadeOnDelete();
            $table->foreignId('id_aset')->nullable()->constrained('aset', 'id_aset');
            $table->foreignId('id_teknisi')->nullable()->constrained('pengguna', 'id_pengguna');
            $table->text('tindakan');
            $table->timestamp('waktu_mulai')->nullable();
            $table->timestamp('waktu_selesai')->nullable();
        });

        Schema::create('penilaian', function (Blueprint $table) {
            $table->id('id_penilaian');
            $table->foreignId('id_laporan')->unique()->constrained('laporan', 'id_laporan')->cascadeOnDelete();
            $table->unsignedTinyInteger('nilai');
            $table->json('tag')->nullable();
            $table->text('ulasan')->nullable();
            $table->timestamp('waktu_penilaian')->nullable();
        });

        Schema::create('notifikasi', function (Blueprint $table) {
            $table->id('id_notifikasi');
            $table->foreignId('id_pengguna')->constrained('pengguna', 'id_pengguna')->cascadeOnDelete();
            $table->foreignId('id_laporan')->nullable()->constrained('laporan', 'id_laporan')->cascadeOnDelete();
            $table->string('tipe', 20)->default('status'); // status | pengingat
            $table->string('ikon', 30)->nullable();
            $table->string('judul', 120);
            $table->text('isi_pesan');
            $table->boolean('status_baca')->default(false);
            $table->timestamp('waktu_kirim')->nullable()->index();
        });
    }

    public function down(): void
    {
        foreach (['notifikasi', 'penilaian', 'riwayat_perbaikan', 'riwayat_status', 'penugasan', 'foto_laporan', 'laporan', 'jadwal_preventif'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
