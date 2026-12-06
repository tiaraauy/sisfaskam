<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Gedung;
use App\Models\Ruangan;
use App\Support\Ref;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RuanganController extends Controller
{
    public function create(Request $request)
    {
        return view('admin.fasilitas.ruangan-form', [
            'ruangan' => new Ruangan(['id_gedung' => $request->integer('gedung') ?: null, 'lantai' => 1, 'jenis_ruangan' => 'kelas']),
            'gedung'  => Gedung::orderBy('nama_gedung')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $ruangan = Ruangan::create($this->validasi($request));

        return redirect()->route('admin.ruangan.show', $ruangan)->with('sukses', 'Ruangan berhasil ditambahkan.');
    }

    public function show(Ruangan $ruangan)
    {
        $ruangan->load(['gedung', 'aset' => fn ($q) => $q->orderBy('nama_aset')]);
        $laporanAktif = $ruangan->laporan()->aktif()->with('aset')->latest('waktu_lapor')->get();

        return view('admin.fasilitas.ruangan-show', compact('ruangan', 'laporanAktif'));
    }

    public function edit(Ruangan $ruangan)
    {
        return view('admin.fasilitas.ruangan-form', ['ruangan' => $ruangan, 'gedung' => Gedung::orderBy('nama_gedung')->get()]);
    }

    public function update(Request $request, Ruangan $ruangan)
    {
        $ruangan->update($this->validasi($request, $ruangan));

        return redirect()->route('admin.ruangan.show', $ruangan)->with('sukses', 'Data ruangan diperbarui.');
    }

    public function destroy(Ruangan $ruangan)
    {
        if ($ruangan->aset()->exists() || $ruangan->laporan()->exists()) {
            return back()->with('error', 'Ruangan masih memiliki aset atau riwayat laporan sehingga tidak dapat dihapus.');
        }
        $gedung = $ruangan->id_gedung;
        $ruangan->delete();

        return redirect()->route('admin.fasilitas.index', ['gedung' => $gedung])->with('sukses', 'Ruangan dihapus.');
    }

    private function validasi(Request $request, ?Ruangan $ruangan = null): array
    {
        $data = $request->validate([
            'id_gedung'     => ['required', 'exists:gedung,id_gedung'],
            'nama_ruangan'  => ['required', 'string', 'max:100'],
            'kode_ruangan'  => ['required', 'string', 'max:30', Rule::unique('ruangan', 'kode_ruangan')->ignore($ruangan?->id_ruangan, 'id_ruangan')],
            'lantai'        => ['required', 'integer', 'min:1'],
            'jenis_ruangan' => ['required', Rule::in(array_keys(Ref::JENIS_RUANGAN))],
        ], [], ['id_gedung' => 'gedung', 'nama_ruangan' => 'nama ruangan', 'kode_ruangan' => 'kode ruangan', 'jenis_ruangan' => 'jenis ruangan']);

        $maks = Gedung::find($data['id_gedung'])->jumlah_lantai;
        if ($data['lantai'] > $maks) {
            throw \Illuminate\Validation\ValidationException::withMessages(['lantai' => "Gedung ini hanya memiliki {$maks} lantai."]);
        }

        return $data;
    }
}
