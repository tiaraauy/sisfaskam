<?php

namespace App\Http\Controllers;

use App\Models\Aset;
use App\Models\Gedung;
use Illuminate\Http\Request;

/** F-06 Riwayat Perbaikan Fasilitas per aset. */
class RiwayatController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $urut = $request->query('urut', 'sering');

        $aset = Aset::with('ruangan.gedung')
            ->withCount('riwayatPerbaikan')
            ->withMax('riwayatPerbaikan', 'waktu_selesai')
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('nama_aset', 'like', "%$q%")->orWhere('kode_inventaris', 'like', "%$q%")
                ->orWhereHas('ruangan', fn ($r) => $r->where('nama_ruangan', 'like', "%$q%"))))
            ->when($request->integer('gedung'), fn ($w, $g) => $w->whereHas('ruangan', fn ($r) => $r->where('id_gedung', $g)))
            ->when($urut === 'sering', fn ($w) => $w->orderByDesc('riwayat_perbaikan_count'))
            ->when($urut === 'terbaru', fn ($w) => $w->orderByDesc('riwayat_perbaikan_max_waktu_selesai'))
            ->orderBy('nama_aset')
            ->paginate(12)->withQueryString();

        return view('riwayat.index', ['aset' => $aset, 'q' => $q, 'urut' => $urut, 'gedung' => Gedung::orderBy('nama_gedung')->get()]);
    }

    public function show(Aset $aset)
    {
        $aset->load('ruangan.gedung');
        $riwayat = $aset->riwayatPerbaikan()->with(['teknisi', 'laporan.penilaian', 'laporan.foto'])->orderByDesc('waktu_selesai')->get();
        $laporanAktif = $aset->laporan()->aktif()->latest('waktu_lapor')->get();
        $jadwal = $aset->jadwalPreventif()->where('aktif', true)->with('teknisi')->get();

        $nilai = $riwayat->pluck('laporan.penilaian.nilai')->filter();
        $umur = $aset->tahun_perolehan ? now()->year - $aset->tahun_perolehan : null;

        // Indikator sederhana untuk pertimbangan penggantian aset.
        $setahun = $riwayat->filter(fn ($r) => $r->waktu_selesai && $r->waktu_selesai->gt(now()->subYear()))->count();
        $rekomendasi = match (true) {
            $setahun >= 4 || ($umur !== null && $umur >= 8 && $setahun >= 2) => ['level' => 'tinggi', 'teks' => "Aset diperbaiki {$setahun}× dalam 12 bulan terakhir" . ($umur ? " dan berusia {$umur} tahun" : '') . '. Pertimbangkan penggantian aset.'],
            $setahun >= 2 => ['level' => 'sedang', 'teks' => "Aset diperbaiki {$setahun}× dalam 12 bulan terakhir. Pantau kondisi dan pastikan jadwal preventif berjalan."],
            default => ['level' => 'rendah', 'teks' => 'Riwayat menjadi acuan saat menilai perlu tidaknya penggantian aset.'],
        };

        return view('riwayat.show', compact('aset', 'riwayat', 'laporanAktif', 'jadwal', 'nilai', 'umur', 'rekomendasi'));
    }
}
