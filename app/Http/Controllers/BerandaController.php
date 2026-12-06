<?php

namespace App\Http\Controllers;

use App\Models\Laporan;
use App\Support\Ref;
use Illuminate\Http\Request;

class BerandaController extends Controller
{
    /** Setiap peran langsung diarahkan ke halaman utamanya (Bab 3.12). */
    public function index(Request $request)
    {
        $user = $request->user();

        $tujuan = match ($user->nama_peran) {
            'admin'    => 'admin.antrian.index',
            'teknisi'  => 'tugas.index',
            'pimpinan' => 'dashboard',
            default    => null,
        };
        if ($tujuan) {
            return redirect()->route($tujuan)->with($request->session()->only(['error', 'sukses']));
        }

        $semua = Laporan::where('id_pengguna', $user->id_pengguna);
        $total = (clone $semua)->count();
        $tuntas = (clone $semua)->whereIn('status', Ref::STATUS_TUNTAS)->count();
        $aktif = (clone $semua)->aktif()->count();

        $laporanAktif = (clone $semua)->aktif()
            ->with(['ruangan.gedung', 'penugasanAktif.teknisi'])
            ->latest('waktu_lapor')->first();

        $perluDinilai = (clone $semua)->where('status', 'selesai')->latest('diperbarui_pada')->first();

        $semester = now()->month >= 8 || now()->month <= 1 ? 'Ganjil' : 'Genap';
        $tahunAjaran = now()->month >= 8 ? now()->year : now()->year - 1;

        return view('pelapor.beranda', [
            'total' => $total, 'tuntas' => $tuntas, 'aktif' => $aktif,
            'persen' => $total ? (int) round($tuntas / $total * 100) : 0,
            'laporanAktif' => $laporanAktif, 'perluDinilai' => $perluDinilai,
            'semester' => "Semester {$semester} {$tahunAjaran}/" . ($tahunAjaran + 1),
            'pengumuman' => $this->pengumuman(),
        ]);
    }

    /** Pengumuman kampus diambil dari jadwal pemeliharaan preventif terdekat. */
    private function pengumuman(): ?string
    {
        $j = \App\Models\JadwalPreventif::with('aset.ruangan.gedung')->where('aktif', true)
            ->whereDate('tanggal_berikutnya', '>=', today())->orderBy('tanggal_berikutnya')->first();

        return $j ? "{$j->judul} — {$j->tanggal_berikutnya->translatedFormat('d M')}, {$j->jam_singkat}" : null;
    }
}
