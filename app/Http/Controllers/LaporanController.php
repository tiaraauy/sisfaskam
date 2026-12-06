<?php

namespace App\Http\Controllers;

use App\Models\Aset;
use App\Models\FotoLaporan;
use App\Models\Gedung;
use App\Models\Laporan;
use App\Models\Ruangan;
use App\Services\LaporanWorkflow;
use App\Support\Ref;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class LaporanController extends Controller
{
    /** Daftar laporan milik pengguna (F-03, Gambar 4.2 bagian atas). */
    public function index(Request $request)
    {
        $filter = $request->only(['status', 'gedung', 'q']);

        $laporan = Laporan::with(['ruangan.gedung', 'penugasanAktif.teknisi'])
            ->where('id_pengguna', $request->user()->id_pengguna)
            ->filter($filter)
            ->latest('waktu_lapor')
            ->paginate(10)->withQueryString();

        return view('laporan.index', [
            'laporan' => $laporan,
            'filter'  => $filter,
            'gedung'  => Gedung::orderBy('nama_gedung')->get(),
        ]);
    }

    /** Formulir pelaporan kerusakan (F-01, Gambar 4.1). */
    public function create(Request $request)
    {
        return view('laporan.create', [
            'gedung'   => Gedung::orderBy('nama_gedung')->get(),
            'kategori' => $request->query('kategori'),
        ]);
    }

    public function store(Request $request, LaporanWorkflow $workflow)
    {
        $data = $request->validate([
            'jenis_kerusakan' => ['required', Rule::in(array_keys(Ref::KATEGORI))],
            'id_gedung'       => ['required', 'exists:gedung,id_gedung'],
            'id_ruangan'      => ['required', Rule::exists('ruangan', 'id_ruangan')->where('id_gedung', $request->input('id_gedung'))],
            'id_aset'         => ['nullable', Rule::exists('aset', 'id_aset')->where('id_ruangan', $request->input('id_ruangan'))],
            'judul'           => ['required', 'string', 'max:120'],
            'deskripsi'       => ['required', 'string', 'max:2000'],
            'foto'            => ['required', 'array', 'min:1', 'max:3'],
            'foto.*'          => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'id_gedung.required'  => 'Gedung wajib dipilih.',
            'id_ruangan.required' => 'Ruangan wajib dipilih.',
            'foto.required'       => 'Unggah minimal satu foto kerusakan.',
            'foto.max'            => 'Maksimal 3 foto per laporan.',
            'foto.*.max'          => 'Ukuran setiap foto maksimal 5 MB.',
        ], [
            'jenis_kerusakan' => 'kategori', 'judul' => 'judul kerusakan', 'deskripsi' => 'detail kerusakan',
        ]);

        $user = $request->user();

        $laporan = DB::transaction(function () use ($data, $request, $user, $workflow) {
            $laporan = Laporan::create([
                'id_pengguna'     => $user->id_pengguna,
                'id_ruangan'      => $data['id_ruangan'],
                'id_aset'         => $data['id_aset'] ?? null,
                'jenis_kerusakan' => $data['jenis_kerusakan'],
                'judul'           => $data['judul'],
                'deskripsi'       => $data['deskripsi'],
                'status'          => 'baru',
                // Prioritas awal disarankan sistem dari kategori, dapat diubah admin (Bab 4.1.1).
                'prioritas'       => Ref::KATEGORI[$data['jenis_kerusakan']]['prioritas'],
                'sumber'          => 'pelaporan',
            ]);

            foreach ($request->file('foto', []) as $berkas) {
                $path = $berkas->store('laporan/' . now()->format('Y/m'), 'uploads');
                FotoLaporan::create(['id_laporan' => $laporan->id_laporan, 'alamat_berkas' => $path, 'jenis_foto' => 'kerusakan']);
            }

            $laporan->load('ruangan');
            $workflow->catatLaporanBaru($laporan, $user);

            return $laporan;
        });

        return redirect()->route('laporan.show', $laporan)
            ->with('sukses', "Laporan terkirim dengan nomor tiket #{$laporan->nomor_tiket}.");
    }

    /** Detail & garis waktu status (F-03, Gambar 4.2 bagian bawah). */
    public function show(Request $request, Laporan $laporan)
    {
        $user = $request->user();

        if (! Laporan::whereKey($laporan->id_laporan)->terlihatOleh($user)->exists()) {
            // UJI-16 / UJI-17: akses ditolak, kembalikan ke daftar milik sendiri.
            return redirect()->route($user->isTeknisi() ? 'tugas.index' : 'laporan.index')
                ->with('error', 'Akses ditolak: Anda hanya dapat melihat laporan milik Anda sendiri.');
        }

        $laporan->load(['ruangan.gedung', 'aset', 'foto', 'pelapor', 'penugasanAktif.teknisi', 'riwayatStatus.pengguna', 'penilaian', 'laporanInduk']);

        $notifTerakhir = $laporan->notifikasi()->where('id_pengguna', $user->id_pengguna)->latest('waktu_kirim')->first();

        return view('laporan.show', compact('laporan', 'notifTerakhir'));
    }

    /** Endpoint ringan untuk pemantauan status real-time (polling). */
    public function status(Request $request, Laporan $laporan)
    {
        abort_unless(Laporan::whereKey($laporan->id_laporan)->terlihatOleh($request->user())->exists(), 403);

        return ['status' => $laporan->status, 'label' => $laporan->label_status, 'diperbarui' => optional($laporan->diperbarui_pada)->timestamp];
    }
}
