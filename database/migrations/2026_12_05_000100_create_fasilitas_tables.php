<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Data master fasilitas berjenjang: gedung -> ruangan -> aset (F-07, D2).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gedung', function (Blueprint $table) {
            $table->id('id_gedung');
            $table->string('nama_gedung', 100);
            $table->string('kode_gedung', 20)->unique();
            $table->unsignedTinyInteger('jumlah_lantai')->default(1);
            $table->timestamps();
        });

        Schema::create('ruangan', function (Blueprint $table) {
            $table->id('id_ruangan');
            $table->foreignId('id_gedung')->constrained('gedung', 'id_gedung')->restrictOnDelete();
            $table->string('nama_ruangan', 100);
            $table->string('kode_ruangan', 30)->unique();
            $table->unsignedTinyInteger('lantai')->default(1);
            $table->string('jenis_ruangan', 30); // kelas, laboratorium, toilet, kantor, perpustakaan, umum
            $table->timestamps();
        });

        Schema::create('aset', function (Blueprint $table) {
            $table->id('id_aset');
            $table->foreignId('id_ruangan')->constrained('ruangan', 'id_ruangan')->restrictOnDelete();
            $table->string('nama_aset', 100);
            $table->string('kategori', 30); // ac_listrik, sanitasi, furnitur, lainnya
            $table->string('kode_inventaris', 30)->unique();
            $table->unsignedSmallInteger('tahun_perolehan')->nullable();
            $table->string('kondisi', 20)->default('baik'); // baik, diperiksa, rusak
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aset');
        Schema::dropIfExists('ruangan');
        Schema::dropIfExists('gedung');
    }
};
