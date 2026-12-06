<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiwayatPerbaikan extends Model
{
    protected $table = 'riwayat_perbaikan';
    protected $primaryKey = 'id_perbaikan';
    public $timestamps = false;
    protected $fillable = ['id_laporan', 'id_aset', 'id_teknisi', 'tindakan', 'waktu_mulai', 'waktu_selesai'];
    protected $casts = ['waktu_mulai' => 'datetime', 'waktu_selesai' => 'datetime'];

    public function laporan(): BelongsTo
    {
        return $this->belongsTo(Laporan::class, 'id_laporan', 'id_laporan');
    }

    public function aset(): BelongsTo
    {
        return $this->belongsTo(Aset::class, 'id_aset', 'id_aset');
    }

    public function teknisi(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_teknisi', 'id_pengguna');
    }
}
