<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Aset extends Model
{
    protected $table = 'aset';
    protected $primaryKey = 'id_aset';
    protected $fillable = ['id_ruangan', 'nama_aset', 'kategori', 'kode_inventaris', 'tahun_perolehan', 'kondisi'];

    public function ruangan(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class, 'id_ruangan', 'id_ruangan');
    }

    public function laporan(): HasMany
    {
        return $this->hasMany(Laporan::class, 'id_aset', 'id_aset');
    }

    public function riwayatPerbaikan(): HasMany
    {
        return $this->hasMany(RiwayatPerbaikan::class, 'id_aset', 'id_aset');
    }

    public function jadwalPreventif(): HasMany
    {
        return $this->hasMany(JadwalPreventif::class, 'id_aset', 'id_aset');
    }
}
