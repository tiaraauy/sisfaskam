<?php

namespace App\Http\Controllers;

use App\Models\Laporan;
use App\Models\Penilaian;
use App\Services\LaporanWorkflow;
use App\Support\Ref;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** F-09 Rating & Ulasan Perbaikan — hanya pelapor pemilik laporan berstatus Selesai. */
class PenilaianController extends Controller
{
    private function pastikanBoleh(Request $request, Laporan $laporan)
    {
        if ($laporan->id_pengguna != $request->user()->id_pengguna || $laporan->sumber !== 'pelaporan') {
            return redirect()->route('laporan.index')->with('error', 'Akses ditolak: Anda hanya dapat menilai laporan milik Anda.');
        }
        if ($laporan->status !== 'selesai') {
            return redirect()->route('laporan.show', $laporan)->with('error', 'Penilaian hanya dapat diberikan pada laporan berstatus Selesai.');
        }

        return null;
    }

    public function create(Request $request, Laporan $laporan)
    {
        if ($r = $this->pastikanBoleh($request, $laporan)) {
            return $r;
        }

        $laporan->load('ruangan', 'riwayatStatus');

        return view('penilaian.create', ['laporan' => $laporan, 'tags' => Ref::TAG_PENILAIAN]);
    }

    public function store(Request $request, Laporan $laporan, LaporanWorkflow $workflow)
    {
        if ($r = $this->pastikanBoleh($request, $laporan)) {
            return $r;
        }

        $data = $request->validate([
            'nilai'  => ['required', 'integer', 'between:1,5'],
            'tag'    => ['nullable', 'array'],
            'tag.*'  => ['string', 'in:' . implode(',', Ref::TAG_PENILAIAN)],
            'ulasan' => ['nullable', 'string', 'max:1000'],
        ], ['nilai.required' => 'Pilih jumlah bintang terlebih dahulu.']);

        DB::transaction(function () use ($laporan, $data, $request, $workflow) {
            Penilaian::create([
                'id_laporan' => $laporan->id_laporan,
                'nilai'      => $data['nilai'],
                'tag'        => $data['tag'] ?? [],
                'ulasan'     => $data['ulasan'] ?? null,
            ]);
            $workflow->ubahStatus($laporan, 'dinilai', $request->user(), "Dinilai {$data['nilai']}/5.");
        });

        return redirect()->route('laporan.show', $laporan)->with('sukses', 'Terima kasih! Penilaian Anda telah tersimpan.');
    }
}
