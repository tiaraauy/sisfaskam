<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notifikasi extends Model
{
    protected $table = 'notifikasi';
    protected $primaryKey = 'id_notifikasi';
    const CREATED_AT = 'waktu_kirim';
    const UPDATED_AT = null;
    protected $fillable = ['id_pengguna', 'id_laporan', 'tipe', 'ikon', 'judul', 'isi_pesan', 'status_baca', 'waktu_kirim'];
    protected $casts = ['status_baca' => 'boolean', 'waktu_kirim' => 'datetime'];

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna', 'id_pengguna');
    }

    public function laporan(): BelongsTo
    {
        return $this->belongsTo(Laporan::class, 'id_laporan', 'id_laporan');
    }

    /** Format waktu seperti referensi: "09:40" untuk hari ini, "Kemarin", atau tanggal. */
    public function getWaktuRelatifAttribute(): string
    {
        $w = $this->waktu_kirim;
        if (! $w) {
            return '';
        }

        return match (true) {
            $w->isToday()     => $w->format('H:i'),
            $w->isYesterday() => 'Kemarin',
            default           => $w->translatedFormat('d M Y'),
        };
    }
}
