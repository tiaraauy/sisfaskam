<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Penilaian extends Model
{
    protected $table = 'penilaian';
    protected $primaryKey = 'id_penilaian';
    const CREATED_AT = 'waktu_penilaian';
    const UPDATED_AT = null;
    protected $fillable = ['id_laporan', 'nilai', 'tag', 'ulasan', 'waktu_penilaian'];
    protected $casts = ['tag' => 'array', 'waktu_penilaian' => 'datetime'];

    public function laporan(): BelongsTo
    {
        return $this->belongsTo(Laporan::class, 'id_laporan', 'id_laporan');
    }
}
