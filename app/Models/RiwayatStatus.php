<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Jejak audit perpindahan status laporan (NF-04, NF-07). Hanya boleh ditambah, tidak diubah.
 */
class RiwayatStatus extends Model
{
    protected $table = 'riwayat_status';
    protected $primaryKey = 'id_riwayat';
    const CREATED_AT = 'waktu_perubahan';
    const UPDATED_AT = null;
    protected $fillable = ['id_laporan', 'status_lama', 'status_baru', 'id_pengguna', 'catatan', 'waktu_perubahan'];
    protected $casts = ['waktu_perubahan' => 'datetime'];

    protected static function booted(): void
    {
        static::updating(fn () => false);
        static::deleting(fn () => false);
    }

    public function laporan(): BelongsTo
    {
        return $this->belongsTo(Laporan::class, 'id_laporan', 'id_laporan');
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna', 'id_pengguna');
    }
}
