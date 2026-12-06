<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Gedung;
use App\Models\Laporan;
use App\Models\Pengguna;
use App\Services\LaporanWorkflow;
use App\Support\Ref;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * F-02 Verifikasi & Penugasan Laporan (Gambar 4.3) — pusat kendali alur kerja admin.
 */
class AntrianController extends Controller
{
    public function index(Request $request)
    {
        $filter = $request->only(['status', 'gedung', 'kategori', 'dari', 'sampai', 'q']);
        $baca = $request->user()->isPimpinan(); // pimpinan: hanya baca
        $filter['status'] ??= $baca ? 'semua' : 'perlu';

        $query = Laporan::with(['ruangan.gedung', 'pelapor', 'penugasanAktif.teknisi', 'aset'])
            ->filter(array_merge($filter, ['status' => null]));
        // Antrean umum diurutkan menurut prioritas; daftar "Semua" pimpinan: terbaru di atas.
        $terbaru = $filter['status'] === 'semua';

        $query = match ($filter['status']) {
            'perlu'     => $query->whereIn('status', ['baru', 'terverifikasi']),
            'proses'    => $query->whereIn('status', ['ditugaskan', 'dikerjakan', 'tertunda']),
            'terlambat' => $query->whereIn('status', ['ditugaskan', 'dikerjakan', 'tertunda'])
                ->whereHas('penugasanAktif', fn ($q) => $q->where('target_selesai', '<', now())),
            'semua'     => $query,
            default     => $query->where('status', $filter['status']),
        };

        // Antrean diurutkan: prioritas tertinggi & paling lama menunggu di atas.
        $laporan = ($terbaru
                ? $query->latest('waktu_lapor')
                : $query->orderByRaw("FIELD(prioritas, 'darurat', 'tinggi', 'sedang', 'rendah')")->orderBy('waktu_lapor'))
            ->paginate(12)->withQueryString();

        // Penanda duplikat untuk laporan yang masih perlu diverifikasi.
        $duplikat = [];
        foreach ($laporan as $l) {
            if (in_array($l->status, ['baru', 'terverifikasi'], true)) {
                $duplikat[$l->id_laporan] = $l->kandidatDuplikat()->count();
            }
        }

        $ringkasan = [
            'baru'       => Laporan::where('status', 'baru')->count(),
            'proses'     => Laporan::whereIn('status', ['ditugaskan', 'dikerjakan', 'tertunda'])->count(),
            'terlambat'  => Laporan::whereIn('status', ['ditugaskan', 'dikerjakan', 'tertunda'])
                ->whereHas('penugasanAktif', fn ($q) => $q->where('target_selesai', '<', now()))->count(),
            'selesai'    => Laporan::whereIn('status', Ref::STATUS_TUNTAS)->whereDate('diperbarui_pada', '>=', now()->startOfMonth())->count(),
        ];
        $perStatus = Laporan::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        return view('admin.antrian.index', [
            'laporan' => $laporan, 'filter' => $filter, 'duplikat' => $duplikat,
            'ringkasan' => $ringkasan, 'perStatus' => $perStatus, 'baca' => $baca,
            'rute' => $baca ? 'monitoring.laporan' : 'admin.antrian.index',
            'gedung' => Gedung::orderBy('nama_gedung')->get(),
        ]);
    }

    public function show(Laporan $laporan)
    {
        $laporan->load(['ruangan.gedung', 'aset', 'foto', 'pelapor', 'penugasanAktif.teknisi', 'riwayatStatus.pengguna', 'penilaian', 'laporanInduk']);

        $duplikat = in_array($laporan->status, Ref::STATUS_AKTIF, true)
            ? $laporan->kandidatDuplikat()->load('ruangan', 'penugasanAktif.teknisi')
            : collect();

        $teknisi = Pengguna::with('peran')->whereHas('peran', fn ($q) => $q->where('nama_peran', 'teknisi'))
            ->where('status_aktif', true)->get()
            ->map(function ($t) use ($laporan) {
                $t->tugas_aktif = $t->jumlahTugasAktif();
                $t->cocok = $t->keahlian === $laporan->jenis_kerusakan;

                return $t;
            })
            ->sortBy([['cocok', 'desc'], ['tugas_aktif', 'asc']])->values();

        return view('admin.antrian.show', compact('laporan', 'duplikat', 'teknisi'));
    }

    /** Verifikasi valid / tolak / tandai duplikat. */
    public function verifikasi(Request $request, Laporan $laporan, LaporanWorkflow $workflow)
    {
        $data = $request->validate([
            'aksi'          => ['required', Rule::in(['terverifikasi', 'ditolak', 'duplikat'])],
            'catatan'       => ['nullable', 'string', 'max:500', 'required_if:aksi,ditolak'],
            'duplikat_dari' => ['nullable', 'required_if:aksi,duplikat', 'exists:laporan,id_laporan'],
            'prioritas'     => ['nullable', Rule::in(array_keys(Ref::PRIORITAS))],
        ], [
            'catatan.required_if' => 'Alasan penolakan wajib diisi.',
            'duplikat_dari.required_if' => 'Pilih laporan pembanding yang menjadi induk duplikat.',
        ]);

        if ($data['aksi'] === 'duplikat') {
            $induk = Laporan::find($data['duplikat_dari']);
            $laporan->update(['duplikat_dari' => $induk->id_laporan]);
            $data['catatan'] = trim("Duplikat dari #{$induk->nomor_tiket}. " . ($data['catatan'] ?? ''));
        }
        if (! empty($data['prioritas'])) {
            $laporan->update(['prioritas' => $data['prioritas']]);
        }

        $workflow->ubahStatus($laporan, $data['aksi'], $request->user(), $data['catatan'] ?? ($data['aksi'] === 'terverifikasi' ? 'Laporan dinyatakan valid.' : null));

        $pesan = match ($data['aksi']) {
            'terverifikasi' => 'Laporan diverifikasi. Lanjutkan dengan menugaskan teknisi.',
            'ditolak'       => 'Laporan ditolak dan pelapor telah diberi tahu.',
            'duplikat'      => 'Laporan ditandai sebagai duplikat.',
        };

        return redirect()->route('admin.antrian.show', $laporan)->with('sukses', $pesan);
    }

    /** Verifikasi + penugasan teknisi dalam satu layar (Modal Konfirmasi Penugasan). */
    public function tugaskan(Request $request, Laporan $laporan, LaporanWorkflow $workflow)
    {
        $data = $this->validasiPenugasan($request);

        $workflow->tugaskan(
            $laporan, $request->user(), Pengguna::findOrFail($data['id_teknisi']),
            $data['prioritas'], $this->target($data), $data['catatan'] ?? null
        );

        return redirect()->route('admin.antrian.index')
            ->with('sukses', "#{$laporan->nomor_tiket} berhasil ditugaskan ke " . Pengguna::find($data['id_teknisi'])->nama . '.');
    }

    public function alihkan(Request $request, Laporan $laporan, LaporanWorkflow $workflow)
    {
        $data = $this->validasiPenugasan($request);
        $laporan->update(['prioritas' => $data['prioritas']]);
        $workflow->alihkan($laporan, $request->user(), Pengguna::findOrFail($data['id_teknisi']), $this->target($data), $data['catatan'] ?? null);

        return redirect()->route('admin.antrian.show', $laporan)->with('sukses', 'Penugasan berhasil dialihkan.');
    }

    private function validasiPenugasan(Request $request): array
    {
        return $request->validate([
            'id_teknisi'     => ['required', 'exists:pengguna,id_pengguna'],
            'prioritas'      => ['required', Rule::in(array_keys(Ref::PRIORITAS))],
            'target_selesai' => ['nullable', 'date', 'after:now'],
            'catatan'        => ['nullable', 'string', 'max:500'],
        ], ['id_teknisi.required' => 'Pilih teknisi yang akan ditugaskan.', 'target_selesai.after' => 'Target selesai harus setelah waktu sekarang.']);
    }

    private function target(array $data): Carbon
    {
        return ! empty($data['target_selesai'])
            ? Carbon::parse($data['target_selesai'])
            : now()->addHours(Ref::PRIORITAS[$data['prioritas']]['jam']);
    }
}
