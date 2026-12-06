<?php

namespace App\Services;

use App\Models\Laporan;
use App\Models\Notifikasi;
use App\Models\Pengguna;
use Illuminate\Support\Collection;

/**
 * Pengiriman notifikasi in-app (F-04).
 */
class NotifikasiService
{
    public function kirim(Pengguna|int $penerima, string $judul, string $pesan, ?Laporan $laporan = null, string $ikon = 'bell', string $tipe = 'status'): Notifikasi
    {
        return Notifikasi::create([
            'id_pengguna' => $penerima instanceof Pengguna ? $penerima->id_pengguna : $penerima,
            'id_laporan'  => $laporan?->id_laporan,
            'tipe'        => $tipe,
            'ikon'        => $ikon,
            'judul'       => $judul,
            'isi_pesan'   => $pesan,
        ]);
    }

    /** @param iterable<Pengguna|int> $penerima */
    public function kirimBanyak(iterable $penerima, string $judul, string $pesan, ?Laporan $laporan = null, string $ikon = 'bell', string $tipe = 'status'): void
    {
        foreach ($penerima as $p) {
            $this->kirim($p, $judul, $pesan, $laporan, $ikon, $tipe);
        }
    }

    public function admin(): Collection
    {
        return Pengguna::whereHas('peran', fn ($q) => $q->where('nama_peran', 'admin'))->where('status_aktif', true)->get();
    }

    /** Pengingat dikirim sekali per hari per laporan/jenis agar tidak membanjiri pengguna. */
    public function pengingatSekaliSehari(Pengguna|int $penerima, string $judul, string $pesan, ?Laporan $laporan = null, string $ikon = 'clock'): void
    {
        $id = $penerima instanceof Pengguna ? $penerima->id_pengguna : $penerima;
        $sudah = Notifikasi::where('id_pengguna', $id)
            ->where('tipe', 'pengingat')
            ->where('judul', $judul)
            ->when($laporan, fn ($q) => $q->where('id_laporan', $laporan->id_laporan))
            ->when(! $laporan && $judul === 'Jadwal besok', fn ($q) => $q->where('isi_pesan', $pesan))
            ->whereDate('waktu_kirim', today())
            ->exists();

        if (! $sudah) {
            $this->kirim($id, $judul, $pesan, $laporan, $ikon, 'pengingat');
        }
    }
}
