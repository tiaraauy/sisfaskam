<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Aset;
use App\Models\Gedung;
use App\Models\Ruangan;
use Illuminate\Http\Request;

/** F-07 Manajemen Data Fasilitas & Aset (data master D2). */
class FasilitasController extends Controller
{
    public function index(Request $request)
    {
        $gedungList = Gedung::withCount('ruangan')->orderBy('nama_gedung')->get();
        $gedung = $gedungList->firstWhere('id_gedung', $request->integer('gedung')) ?? $gedungList->first();
        $q = trim((string) $request->query('q'));
        $tampil = $request->query('tampil', 'ruangan');

        $ruangan = collect();
        $aset = collect();

        if ($q !== '') {
            // Pencarian lintas gedung.
            $ruangan = Ruangan::with(['gedung', 'aset'])->withCount('aset')
                ->where(fn ($w) => $w->where('nama_ruangan', 'like', "%$q%")->orWhere('kode_ruangan', 'like', "%$q%"))
                ->orWhereHas('gedung', fn ($g) => $g->where('nama_gedung', 'like', "%$q%"))
                ->orderBy('nama_ruangan')->limit(30)->get();
            $aset = Aset::with('ruangan.gedung')
                ->where(fn ($w) => $w->where('nama_aset', 'like', "%$q%")->orWhere('kode_inventaris', 'like', "%$q%"))
                ->orderBy('nama_aset')->limit(30)->get();
        } elseif ($gedung) {
            $ruangan = Ruangan::with(['gedung', 'aset'])->withCount('aset')
                ->where('id_gedung', $gedung->id_gedung)->orderBy('lantai')->orderBy('nama_ruangan')->get();
            $aset = Aset::with('ruangan.gedung')
                ->whereHas('ruangan', fn ($r) => $r->where('id_gedung', $gedung->id_gedung))
                ->orderByRaw("FIELD(kondisi, 'rusak', 'diperiksa', 'baik')")->orderBy('nama_aset')->get();
        }

        return view('admin.fasilitas.index', compact('gedungList', 'gedung', 'ruangan', 'aset', 'q', 'tampil'));
    }
}
