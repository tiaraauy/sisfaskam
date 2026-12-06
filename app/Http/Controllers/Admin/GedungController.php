<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Gedung;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GedungController extends Controller
{
    public function create()
    {
        return view('admin.fasilitas.gedung-form', ['gedung' => new Gedung(['jumlah_lantai' => 1])]);
    }

    public function store(Request $request)
    {
        $gedung = Gedung::create($this->validasi($request));

        return redirect()->route('admin.fasilitas.index', ['gedung' => $gedung->id_gedung])->with('sukses', 'Gedung berhasil ditambahkan.');
    }

    public function edit(Gedung $gedung)
    {
        return view('admin.fasilitas.gedung-form', compact('gedung'));
    }

    public function update(Request $request, Gedung $gedung)
    {
        $gedung->update($this->validasi($request, $gedung));

        return redirect()->route('admin.fasilitas.index', ['gedung' => $gedung->id_gedung])->with('sukses', 'Data gedung diperbarui.');
    }

    public function destroy(Gedung $gedung)
    {
        if ($gedung->ruangan()->exists()) {
            return back()->with('error', 'Gedung masih memiliki ruangan. Hapus atau pindahkan ruangannya terlebih dahulu.');
        }
        $gedung->delete();

        return redirect()->route('admin.fasilitas.index')->with('sukses', 'Gedung dihapus.');
    }

    private function validasi(Request $request, ?Gedung $gedung = null): array
    {
        return $request->validate([
            'nama_gedung'   => ['required', 'string', 'max:100'],
            'kode_gedung'   => ['required', 'string', 'max:20', Rule::unique('gedung', 'kode_gedung')->ignore($gedung?->id_gedung, 'id_gedung')],
            'jumlah_lantai' => ['required', 'integer', 'between:1,30'],
        ], [], ['nama_gedung' => 'nama gedung', 'kode_gedung' => 'kode gedung', 'jumlah_lantai' => 'jumlah lantai']);
    }
}
