<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FotoLaporan extends Model
{
    protected $table = 'foto_laporan';
    protected $primaryKey = 'id_foto';
    const CREATED_AT = 'waktu_unggah';
    const UPDATED_AT = null;
    protected $fillable = ['id_laporan', 'alamat_berkas', 'jenis_foto'];
    protected $casts = ['waktu_unggah' => 'datetime'];

    public function laporan(): BelongsTo
    {
        return $this->belongsTo(Laporan::class, 'id_laporan', 'id_laporan');
    }

    public function getUrlAttribute(): string
    {
        // Foto contoh data demo dibawa di repositori; foto unggahan di folder uploads.
        return str_starts_with($this->alamat_berkas, 'contoh/')
            ? asset('img/' . $this->alamat_berkas)
            : asset('uploads/' . $this->alamat_berkas);
    }
}
