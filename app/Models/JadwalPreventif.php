<?php

namespace App\Models;

use App\Support\Ref;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JadwalPreventif extends Model
{
    protected $table = 'jadwal_preventif';
    protected $primaryKey = 'id_jadwal';
    protected $fillable = ['id_aset', 'id_teknisi', 'judul', 'periode', 'tanggal_berikutnya', 'jam', 'keterangan', 'aktif', 'dibuat_oleh'];
    protected $casts = ['tanggal_berikutnya' => 'date', 'aktif' => 'boolean'];

    public function aset(): BelongsTo
    {
        return $this->belongsTo(Aset::class, 'id_aset', 'id_aset');
    }

    public function teknisi(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_teknisi', 'id_pengguna');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'dibuat_oleh', 'id_pengguna');
    }

    public function laporan(): HasMany
    {
        return $this->hasMany(Laporan::class, 'id_jadwal', 'id_jadwal');
    }

    /** Tanggal pelaksanaan berikutnya setelah tanggal tertentu, sesuai periode. */
    public function tanggalSetelah(CarbonInterface $tanggal): Carbon
    {
        $p = Ref::PERIODE[$this->periode] ?? Ref::PERIODE['bulanan'];
        $t = Carbon::parse($tanggal);

        return $p['bulan'] ? $t->addMonthsNoOverflow($p['bulan']) : $t->addDays($p['hari']);
    }

    /** Semua tanggal pelaksanaan (yang belum dibangkitkan) dalam rentang. */
    public function kemunculanDalam(CarbonInterface $awal, CarbonInterface $akhir): array
    {
        $hasil = [];
        $t = Carbon::parse($this->tanggal_berikutnya);
        for ($i = 0; $i < 400 && $t->lte($akhir); $i++) {
            if ($t->gte($awal->copy()->startOfDay())) {
                $hasil[] = $t->copy();
            }
            $t = $this->tanggalSetelah($t);
        }

        return $hasil;
    }

    public function getLabelPeriodeAttribute(): string
    {
        return Ref::PERIODE[$this->periode]['label'] ?? $this->periode;
    }

    public function getJamSingkatAttribute(): string
    {
        return substr((string) $this->jam, 0, 5);
    }
}
