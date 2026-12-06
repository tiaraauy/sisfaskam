<?php

namespace App\Http\Controllers;

use App\Models\Aset;
use App\Models\Ruangan;
use Illuminate\Http\Request;

/** Data referensi lokasi berjenjang (gedung -> ruangan -> aset) untuk formulir. */
class LokasiController extends Controller
{
    public function ruangan(Request $request)
    {
        return Ruangan::where('id_gedung', $request->integer('gedung'))
            ->orderBy('lantai')->orderBy('nama_ruangan')
            ->get(['id_ruangan', 'nama_ruangan', 'kode_ruangan', 'lantai', 'jenis_ruangan']);
    }

    public function aset(Request $request)
    {
        return Aset::where('id_ruangan', $request->integer('ruangan'))
            ->when($request->query('kategori'), fn ($q, $k) => $q->orderByRaw('kategori = ? desc', [$k]))
            ->orderBy('nama_aset')
            ->get(['id_aset', 'nama_aset', 'kode_inventaris', 'kategori', 'kondisi']);
    }
}
