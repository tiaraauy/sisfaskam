<?php

namespace App\Models;

use App\Support\Ref;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ruangan extends Model
{
    protected $table = 'ruangan';
    protected $primaryKey = 'id_ruangan';
    protected $fillable = ['id_gedung', 'nama_ruangan', 'kode_ruangan', 'lantai', 'jenis_ruangan'];

    public function gedung(): BelongsTo
    {
        return $this->belongsTo(Gedung::class, 'id_gedung', 'id_gedung');
    }

    public function aset(): HasMany
    {
        return $this->hasMany(Aset::class, 'id_ruangan', 'id_ruangan');
    }

    public function laporan(): HasMany
    {
        return $this->hasMany(Laporan::class, 'id_ruangan', 'id_ruangan');
    }

    /** Kondisi ruangan diturunkan dari kondisi terburuk aset di dalamnya. */
    public function getKondisiAttribute(): string
    {
        $kondisi = $this->relationLoaded('aset') ? $this->aset->pluck('kondisi') : $this->aset()->pluck('kondisi');

        return $kondisi->contains('rusak') ? 'rusak' : ($kondisi->contains('diperiksa') ? 'diperiksa' : 'baik');
    }

    public function getLokasiLengkapAttribute(): string
    {
        return "{$this->nama_ruangan} · {$this->gedung?->nama_gedung}, Lt. {$this->lantai}";
    }

    public function getJenisLabelAttribute(): string
    {
        return Ref::JENIS_RUANGAN[$this->jenis_ruangan] ?? $this->jenis_ruangan;
    }
}
