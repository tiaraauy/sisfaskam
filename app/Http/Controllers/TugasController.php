<?php

namespace App\Http\Controllers;

use App\Models\FotoLaporan;
use App\Models\Laporan;
use App\Services\LaporanWorkflow;
use App\Support\Ref;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Halaman penugasan teknisi (Gambar 4.4): daftar tugas & pembaruan progres. */
class TugasController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $tab = $request->query('tab', 'aktif');

        $dasar = Laporan::with(['ruangan.gedung', 'aset', 'penugasanAktif'])
            ->whereHas('penugasanAktif', fn ($q) => $q->where('id_teknisi', $user->id_pengguna));

        $tugas = (clone $dasar)
            ->when($tab === 'aktif', fn ($q) => $q->whereIn('status', ['ditugaskan', 'dikerjakan', 'tertunda']))
            ->when($tab === 'selesai', fn ($q) => $q->whereIn('status', Ref::STATUS_TUNTAS))
            // Diurutkan menurut tingkat prioritas, lalu target waktu terdekat.
            ->orderByRaw("FIELD(prioritas, 'darurat', 'tinggi', 'sedang', 'rendah')")
            ->orderBy('waktu_lapor')
            ->get()
            ->sortBy(fn ($l) => [Ref::PRIORITAS[$l->prioritas]['urut'] ?? 9, optional($l->penugasanAktif?->target_selesai)->timestamp ?? PHP_INT_MAX]);

        $hitung = [
            'aktif'      => (clone $dasar)->whereIn('status', ['ditugaskan', 'dikerjakan', 'tertunda'])->count(),
            'dikerjakan' => (clone $dasar)->where('status', 'dikerjakan')->count(),
            'terlambat'  => (clone $dasar)->whereIn('status', ['ditugaskan', 'dikerjakan', 'tertunda'])
                ->whereHas('penugasanAktif', fn ($q) => $q->where('target_selesai', '<', now()))->count(),
            'selesai'    => (clone $dasar)->whereIn('status', Ref::STATUS_TUNTAS)->count(),
        ];

        return view('tugas.index', compact('tugas', 'tab', 'hitung'));
    }

    public function show(Request $request, Laporan $laporan)
    {
        if (! $this->milik($request, $laporan)) {
            return redirect()->route('tugas.index')->with('error', 'Akses ditolak: laporan tersebut tidak ditugaskan kepada Anda.');
        }

        $laporan->load(['ruangan.gedung', 'aset', 'foto', 'pelapor', 'penugasanAktif.admin', 'riwayatStatus.pengguna', 'penilaian']);
        $riwayatAset = $laporan->aset
            ? $laporan->aset->riwayatPerbaikan()->with('teknisi')->latest('waktu_selesai')->limit(3)->get()
            : collect();

        return view('tugas.show', compact('laporan', 'riwayatAset'));
    }

    public function progres(Request $request, Laporan $laporan, LaporanWorkflow $workflow)
    {
        if (! $this->milik($request, $laporan)) {
            return redirect()->route('tugas.index')->with('error', 'Akses ditolak: laporan tersebut tidak ditugaskan kepada Anda.');
        }

        $sudahAdaFoto = $laporan->foto()->where('jenis_foto', 'penyelesaian')->exists();

        $data = $request->validate([
            'status'   => ['required', Rule::in(['dikerjakan', 'tertunda', 'selesai'])],
            'tindakan' => ['nullable', 'string', 'max:1000', 'required_if:status,selesai'],
            'kendala'  => ['nullable', 'string', 'max:500', 'required_if:status,tertunda'],
            'foto'     => [$request->input('status') === 'selesai' && ! $sudahAdaFoto ? 'required' : 'nullable', 'array', 'max:3'],
            'foto.*'   => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'tindakan.required_if' => 'Uraikan tindakan perbaikan yang dilakukan.',
            'kendala.required_if'  => 'Catat kendala penyebab pekerjaan tertunda.',
            'foto.required'        => 'Unggah foto bukti penyelesaian terlebih dahulu.',
            'foto.max'             => 'Maksimal 3 foto bukti.',
        ]);

        DB::transaction(function () use ($request, $laporan, $data, $workflow) {
            foreach ($request->file('foto', []) as $berkas) {
                $path = $berkas->store('penyelesaian/' . now()->format('Y/m'), 'uploads');
                FotoLaporan::create(['id_laporan' => $laporan->id_laporan, 'alamat_berkas' => $path, 'jenis_foto' => 'penyelesaian']);
            }
            $workflow->perbaruiProgres($laporan, $request->user(), $data['status'], $data['tindakan'] ?? null, $data['kendala'] ?? null);
        });

        $pesan = match ($data['status']) {
            'dikerjakan' => 'Status diperbarui: sedang dikerjakan. Pelapor telah diberi tahu.',
            'tertunda'   => 'Pekerjaan ditandai tertunda beserta kendalanya.',
            'selesai'    => 'Pekerjaan selesai! Riwayat perbaikan aset telah tercatat.',
        };

        return redirect()->route($data['status'] === 'selesai' ? 'tugas.index' : 'tugas.show', $data['status'] === 'selesai' ? [] : $laporan)
            ->with('sukses', $pesan);
    }

    private function milik(Request $request, Laporan $laporan): bool
    {
        return (int) $laporan->penugasanAktif?->id_teknisi === (int) $request->user()->id_pengguna;
    }
}
