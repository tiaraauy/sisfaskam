<?php

namespace App\Services;

use App\Models\Laporan;
use App\Models\Notifikasi;
use App\Models\Pengguna;

/**
 * Sidik jari (versi) data yang terlihat oleh seorang pengguna.
 * Bila laporan/notifikasi yang relevan berubah — dari peran mana pun —
 * versinya berubah, sehingga halaman pengguna lain ikut diperbarui.
 */
class SinkronService
{
    public function status(Pengguna $user): array
    {
        $laporan = Laporan::query()->terlihatOleh($user);
        $agg = (clone $laporan)->selectRaw('COUNT(*) as n, MAX(diperbarui_pada) as t, MAX(id_laporan) as m')->first();
        $notif = Notifikasi::where('id_pengguna', $user->id_pengguna);
        $notifMax = (clone $notif)->max('id_notifikasi');
        $belum = (clone $notif)->where('status_baca', false)->count();

        return [
            'versi'   => md5(implode('|', [$agg->n, $agg->t, $agg->m, $notifMax])),
            'notif'   => $belum,
            'antrian' => $user->isAdmin() ? Laporan::where('status', 'baru')->count() : 0,
            'tugas'   => $user->isTeknisi() ? $user->jumlahTugasAktif() : 0,
        ];
    }
}
