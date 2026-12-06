<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Penugasan extends Model
{
    protected $table = 'penugasan';
    protected $primaryKey = 'id_penugasan';
    const CREATED_AT = 'waktu_tugas';
    const UPDATED_AT = null;
    protected $fillable = ['id_laporan', 'id_teknisi', 'id_admin', 'target_selesai', 'catatan', 'aktif'];
    protected $casts = ['waktu_tugas' => 'datetime', 'target_selesai' => 'datetime', 'aktif' => 'boolean'];

    public function laporan(): BelongsTo
    {
        return $this->belongsTo(Laporan::class, 'id_laporan', 'id_laporan');
    }

    public function teknisi(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_teknisi', 'id_pengguna');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_admin', 'id_pengguna');
    }
}
