<?php

namespace App\Models;

use App\Support\Ref;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Laporan extends Model
{
    protected $table = 'laporan';
    protected $primaryKey = 'id_laporan';

    const CREATED_AT = 'waktu_lapor';
    const UPDATED_AT = 'diperbarui_pada';

    protected $fillable = [
        'nomor_tiket', 'id_pengguna', 'id_ruangan', 'id_aset', 'jenis_kerusakan', 'judul', 'deskripsi',
        'status', 'prioritas', 'sumber', 'id_jadwal', 'duplikat_dari',
    ];

    protected function casts(): array
    {
        return ['waktu_lapor' => 'datetime', 'diperbarui_pada' => 'datetime'];
    }

    protected static function booted(): void
    {
        // Nomor tiket unik berformat TK-0001 dibentuk dari kunci utama.
        static::created(function (Laporan $laporan) {
            if (! $laporan->nomor_tiket) {
                $laporan->nomor_tiket = 'TK-' . str_pad((string) $laporan->id_laporan, 4, '0', STR_PAD_LEFT);
                $laporan->saveQuietly();
            }
        });
    }

    // ---- Relasi -------------------------------------------------------

    public function pelapor(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'id_pengguna', 'id_pengguna');
    }

    public function ruangan(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class, 'id_ruangan', 'id_ruangan');
    }

    public function aset(): BelongsTo
    {
        return $this->belongsTo(Aset::class, 'id_aset', 'id_aset');
    }

    public function jadwal(): BelongsTo
    {
        return $this->belongsTo(JadwalPreventif::class, 'id_jadwal', 'id_jadwal');
    }

    public function laporanInduk(): BelongsTo
    {
        return $this->belongsTo(Laporan::class, 'duplikat_dari', 'id_laporan');
    }

    public function foto(): HasMany
    {
        return $this->hasMany(FotoLaporan::class, 'id_laporan', 'id_laporan');
    }

    public function penugasan(): HasMany
    {
        return $this->hasMany(Penugasan::class, 'id_laporan', 'id_laporan');
    }

    public function penugasanAktif(): HasOne
    {
        return $this->hasOne(Penugasan::class, 'id_laporan', 'id_laporan')->where('aktif', true)->latestOfMany('id_penugasan');
    }

    public function riwayatStatus(): HasMany
    {
        return $this->hasMany(RiwayatStatus::class, 'id_laporan', 'id_laporan')->orderBy('waktu_perubahan')->orderBy('id_riwayat');
    }

    public function riwayatPerbaikan(): HasMany
    {
        return $this->hasMany(RiwayatPerbaikan::class, 'id_laporan', 'id_laporan');
    }

    public function penilaian(): HasOne
    {
        return $this->hasOne(Penilaian::class, 'id_laporan', 'id_laporan');
    }

    public function notifikasi(): HasMany
    {
        return $this->hasMany(Notifikasi::class, 'id_laporan', 'id_laporan');
    }

    // ---- Scope --------------------------------------------------------

    public function scopeAktif(Builder $q): Builder
    {
        return $q->whereIn('status', Ref::STATUS_AKTIF);
    }

    /** Pembatasan akses sesuai Tabel 3.11. */
    public function scopeTerlihatOleh(Builder $q, Pengguna $user): Builder
    {
        return match ($user->nama_peran) {
            'admin', 'pimpinan' => $q,
            'teknisi' => $q->where(fn ($w) => $w
                ->whereHas('penugasanAktif', fn ($p) => $p->where('id_teknisi', $user->id_pengguna))
                ->orWhere('id_pengguna', $user->id_pengguna)),
            default => $q->where('id_pengguna', $user->id_pengguna),
        };
    }

    public function scopeFilter(Builder $q, array $f): Builder
    {
        return $q
            ->when($f['status'] ?? null, fn ($w, $s) => $s === 'aktif' ? $w->aktif() : $w->whereIn('status', (array) $s))
            ->when($f['gedung'] ?? null, fn ($w, $g) => $w->whereHas('ruangan', fn ($r) => $r->where('id_gedung', $g)))
            ->when($f['kategori'] ?? null, fn ($w, $k) => $w->where('jenis_kerusakan', $k))
            ->when($f['dari'] ?? null, fn ($w, $d) => $w->whereDate('waktu_lapor', '>=', $d))
            ->when($f['sampai'] ?? null, fn ($w, $d) => $w->whereDate('waktu_lapor', '<=', $d))
            ->when($f['q'] ?? null, fn ($w, $s) => $w->where(fn ($x) => $x
                ->where('judul', 'like', "%$s%")->orWhere('nomor_tiket', 'like', "%$s%")->orWhere('deskripsi', 'like', "%$s%")));
    }

    // ---- Logika domain --------------------------------------------------

    /**
     * Laporan aktif lain yang terindikasi duplikat: berada pada aset yang sama,
     * atau pada ruangan yang sama dengan kategori kerusakan serupa (Bab 4.1.3).
     */
    public function kandidatDuplikat(): Collection
    {
        return static::query()
            ->aktif()
            ->where('id_laporan', '!=', $this->id_laporan)
            ->where('sumber', 'pelaporan')
            ->where(function ($w) {
                $w->where(fn ($x) => $x->where('id_ruangan', $this->id_ruangan)->where('jenis_kerusakan', $this->jenis_kerusakan));
                if ($this->id_aset) {
                    $w->orWhere('id_aset', $this->id_aset);
                }
            })
            ->orderBy('waktu_lapor')
            ->get();
    }

    public function isTerlambat(): bool
    {
        $target = $this->penugasanAktif?->target_selesai;

        return $target && in_array($this->status, ['ditugaskan', 'dikerjakan', 'tertunda'], true) && $target->isPast();
    }

    public function fotoKerusakan()
    {
        return $this->foto->where('jenis_foto', 'kerusakan');
    }

    public function fotoPenyelesaian()
    {
        return $this->foto->where('jenis_foto', 'penyelesaian');
    }

    public function waktuStatus(string $status)
    {
        return $this->riwayatStatus->firstWhere('status_baru', $status)?->waktu_perubahan;
    }

    public function getLabelStatusAttribute(): string
    {
        return Ref::status($this->status);
    }

    public function getLabelKategoriAttribute(): string
    {
        return Ref::kategori($this->jenis_kerusakan);
    }

    public function getLokasiAttribute(): string
    {
        $r = $this->ruangan;

        return $r ? "{$r->gedung?->nama_gedung}, Lantai {$r->lantai}" : '-';
    }

    /** Persentase kemajuan untuk bilah progres (Diterima → Ditugaskan → Pengerjaan → Selesai). */
    public function getProgresAttribute(): int
    {
        return match ($this->status) {
            'baru' => 10, 'terverifikasi' => 25, 'ditugaskan' => 45, 'dikerjakan' => 70,
            'tertunda' => 60, 'selesai', 'dinilai', 'ditolak', 'duplikat' => 100, default => 0,
        };
    }
}
