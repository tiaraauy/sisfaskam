<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class Pengguna extends Authenticatable
{
    use Notifiable;

    protected $table = 'pengguna';
    protected $primaryKey = 'id_pengguna';

    protected $fillable = [
        'nama', 'identitas_kampus', 'surel', 'password', 'id_peran',
        'jenis_pengguna', 'unit', 'spesialisasi', 'keahlian', 'status_aktif',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'status_aktif' => 'boolean'];
    }

    public function peran(): BelongsTo
    {
        return $this->belongsTo(Peran::class, 'id_peran', 'id_peran');
    }

    public function laporan(): HasMany
    {
        return $this->hasMany(Laporan::class, 'id_pengguna', 'id_pengguna');
    }

    public function penugasan(): HasMany
    {
        return $this->hasMany(Penugasan::class, 'id_teknisi', 'id_pengguna');
    }

    public function notifikasi(): HasMany
    {
        return $this->hasMany(Notifikasi::class, 'id_pengguna', 'id_pengguna');
    }

    public function getNamaPeranAttribute(): string
    {
        return $this->peran?->nama_peran ?? '';
    }

    public function punyaPeran(string ...$peran): bool
    {
        return in_array($this->nama_peran, $peran, true);
    }

    public function isPelapor(): bool  { return $this->nama_peran === 'pelapor'; }
    public function isTeknisi(): bool  { return $this->nama_peran === 'teknisi'; }
    public function isAdmin(): bool    { return $this->nama_peran === 'admin'; }
    public function isPimpinan(): bool { return $this->nama_peran === 'pimpinan'; }

    /** Inisial nama untuk avatar, mis. "Chelsea Elysia" -> "CE", "Pak Rudi" -> "PR". */
    public function getInisialAttribute(): string
    {
        $kata = preg_split('/\s+/', trim($this->nama));
        $inisial = mb_substr($kata[0] ?? '', 0, 1) . mb_substr($kata[1] ?? '', 0, 1);

        return Str::upper($inisial ?: '?');
    }

    public function getNamaDepanAttribute(): string
    {
        return $this->nama;
    }

    /** Label peran untuk ditampilkan. */
    public function getLabelPeranAttribute(): string
    {
        return match ($this->nama_peran) {
            'pelapor'  => ucfirst($this->jenis_pengguna ?? 'Pelapor'),
            'teknisi'  => 'Teknisi',
            'admin'    => 'Admin Fasilitas',
            'pimpinan' => 'Pimpinan Sarpras',
            default    => '-',
        };
    }

    /** Jumlah tugas aktif seorang teknisi (untuk status ketersediaan). */
    public function jumlahTugasAktif(): int
    {
        return Penugasan::where('id_teknisi', $this->id_pengguna)
            ->where('aktif', true)
            ->whereHas('laporan', fn ($q) => $q->whereIn('status', ['ditugaskan', 'dikerjakan', 'tertunda']))
            ->count();
    }
}
