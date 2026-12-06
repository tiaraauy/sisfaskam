<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use Illuminate\Http\Request;

/** F-04 Notifikasi & Pengingat. */
class NotifikasiController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->query('tab', 'semua');

        $notifikasi = Notifikasi::where('id_pengguna', $request->user()->id_pengguna)
            ->when($tab === 'belum', fn ($q) => $q->where('status_baca', false))
            ->when($tab === 'laporan', fn ($q) => $q->where('tipe', 'status'))
            ->when($tab === 'pengingat', fn ($q) => $q->where('tipe', 'pengingat'))
            ->latest('waktu_kirim')->latest('id_notifikasi')
            ->paginate(20)->withQueryString();

        return view('notifikasi.index', compact('notifikasi', 'tab'));
    }

    public function buka(Request $request, Notifikasi $notifikasi)
    {
        abort_unless($notifikasi->id_pengguna == $request->user()->id_pengguna, 403);

        $notifikasi->update(['status_baca' => true]);

        if (! $notifikasi->id_laporan) {
            return redirect()->route($notifikasi->judul === 'Jadwal besok' ? 'jadwal.index' : 'beranda');
        }

        $user = $request->user();
        $l = $notifikasi->laporan;

        return match (true) {
            $user->isAdmin() => redirect()->route('admin.antrian.show', $notifikasi->id_laporan),
            $user->isTeknisi() && $l?->penugasanAktif?->id_teknisi == $user->id_pengguna => redirect()->route('tugas.show', $notifikasi->id_laporan),
            $l?->status === 'selesai' && $l->id_pengguna == $user->id_pengguna && $l->sumber === 'pelaporan' => redirect()->route('penilaian.create', $notifikasi->id_laporan),
            default => redirect()->route('laporan.show', $notifikasi->id_laporan),
        };
    }

    public function bacaSemua(Request $request)
    {
        Notifikasi::where('id_pengguna', $request->user()->id_pengguna)->where('status_baca', false)->update(['status_baca' => true]);

        return back()->with('sukses', 'Semua notifikasi ditandai telah dibaca.');
    }

    public function jumlah(Request $request)
    {
        return ['belum_dibaca' => Notifikasi::where('id_pengguna', $request->user()->id_pengguna)->where('status_baca', false)->count()];
    }
}
