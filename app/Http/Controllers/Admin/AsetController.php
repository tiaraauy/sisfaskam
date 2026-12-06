<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Aset;
use App\Models\Gedung;
use App\Models\Ruangan;
use App\Support\Ref;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AsetController extends Controller
{
    public function create(Request $request)
    {
        $ruangan = Ruangan::with('gedung')->find($request->integer('ruangan'));

        return view('admin.fasilitas.aset-form', [
            'aset'   => new Aset(['id_ruangan' => $ruangan?->id_ruangan, 'kondisi' => 'baik', 'kategori' => 'ac_listrik', 'tahun_perolehan' => now()->year]),
            'gedung' => Gedung::with(['ruangan' => fn ($q) => $q->orderBy('lantai')->orderBy('nama_ruangan')])->orderBy('nama_gedung')->get(),
            'kodeSaran' => $this->kodeBerikutnya(),
        ]);
    }

    public function store(Request $request)
    {
        $aset = Aset::create($this->validasi($request));

        return redirect()->route('admin.ruangan.show', $aset->id_ruangan)->with('sukses', "Aset {$aset->nama_aset} berhasil ditambahkan.");
    }

    public function edit(Aset $aset)
    {
        return view('admin.fasilitas.aset-form', [
            'aset'   => $aset,
            'gedung' => Gedung::with(['ruangan' => fn ($q) => $q->orderBy('lantai')->orderBy('nama_ruangan')])->orderBy('nama_gedung')->get(),
            'kodeSaran' => $aset->kode_inventaris,
        ]);
    }

    public function update(Request $request, Aset $aset)
    {
        $aset->update($this->validasi($request, $aset));

        return redirect()->route('admin.ruangan.show', $aset->id_ruangan)->with('sukses', 'Data aset diperbarui.');
    }

    public function destroy(Aset $aset)
    {
        if ($aset->laporan()->exists() || $aset->riwayatPerbaikan()->exists()) {
            return back()->with('error', 'Aset memiliki riwayat laporan/perbaikan sehingga tidak dapat dihapus (riwayat harus tetap terjaga).');
        }
        $ruangan = $aset->id_ruangan;
        $aset->jadwalPreventif()->delete();
        $aset->delete();

        return redirect()->route('admin.ruangan.show', $ruangan)->with('sukses', 'Aset dihapus.');
    }

    private function validasi(Request $request, ?Aset $aset = null): array
    {
        return $request->validate([
            'id_ruangan'      => ['required', 'exists:ruangan,id_ruangan'],
            'nama_aset'       => ['required', 'string', 'max:100'],
            'kategori'        => ['required', Rule::in(array_keys(Ref::KATEGORI))],
            'kode_inventaris' => ['required', 'string', 'max:30', Rule::unique('aset', 'kode_inventaris')->ignore($aset?->id_aset, 'id_aset')],
            'tahun_perolehan' => ['nullable', 'integer', 'between:1980,' . (now()->year + 1)],
            'kondisi'         => ['required', Rule::in(array_keys(Ref::KONDISI))],
        ], [], ['id_ruangan' => 'ruangan', 'nama_aset' => 'nama aset', 'kode_inventaris' => 'kode inventaris', 'tahun_perolehan' => 'tahun perolehan']);
    }

    private function kodeBerikutnya(): string
    {
        $maks = Aset::where('kode_inventaris', 'like', 'AST-%')->get()
            ->map(fn ($a) => (int) substr($a->kode_inventaris, 4))->max() ?? 0;

        return 'AST-' . str_pad((string) ($maks + 1), 4, '0', STR_PAD_LEFT);
    }
}
