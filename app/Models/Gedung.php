<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Gedung extends Model
{
    protected $table = 'gedung';
    protected $primaryKey = 'id_gedung';
    protected $fillable = ['nama_gedung', 'kode_gedung', 'jumlah_lantai'];

    public function ruangan(): HasMany
    {
        return $this->hasMany(Ruangan::class, 'id_gedung', 'id_gedung');
    }

    public function aset(): HasManyThrough
    {
        return $this->hasManyThrough(Aset::class, Ruangan::class, 'id_gedung', 'id_ruangan', 'id_gedung', 'id_ruangan');
    }
}
