<?php

namespace App\Http\Controllers;

use App\Models\Aset;
use App\Models\Gedung;
use App\Models\JadwalPreventif;
use App\Models\Laporan;
use App\Models\Pengguna;
use App\Services\PemeliharaanHarian;
use App\Support\Ref;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** F-08 Penjadwalan Pemeliharaan Preventif. */
class JadwalController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $tanggal = $request->filled('tanggal') ? Carbon::parse($request->query('tanggal')) : today();
        $awal = $tanggal->copy()->startOfWeek(Carbon::MONDAY);
        $akhir = $awal->copy()->endOfWeek(Carbon::SUNDAY);

        $jadwalQuery = JadwalPreventif::with(['aset.ruangan.gedung', 'teknisi'])->where('aktif', true)
            ->when($user->isTeknisi(), fn ($q) => $q->where('id_teknisi', $user->id_pengguna));

        // Kegiatan dalam seminggu: tugas yang sudah dibangkitkan + proyeksi jadwal mendatang.
        $kegiatan = collect();

        Laporan::with(['jadwal', 'penugasanAktif.teknisi', 'ruangan.gedung'])
            ->where('sumber', 'preventif')
            ->whereBetween('waktu_lapor', [$awal, $akhir->copy()->endOfDay()])
            ->when($user->isTeknisi(), fn ($q) => $q->whereHas('penugasanAktif', fn ($p) => $p->where('id_teknisi', $user->id_pengguna)))
            ->get()
            ->each(function (Laporan $l) use ($kegiatan) {
                $kegiatan->push([
                    'tanggal' => $l->waktu_lapor->toDateString(),
                    'jam'     => $l->jadwal?->jam_singkat ?? $l->waktu_lapor->format('H:i'),
                    'judul'   => $l->judul,
                    'sub'     => ($l->jadwal?->label_periode ?? 'Preventif') . ' · ' . ($l->penugasanAktif?->teknisi?->nama ?? 'Belum ditugaskan'),
                    'selesai' => in_array($l->status, Ref::STATUS_TUNTAS, true),
                    'status'  => $l->status,
                    'url'     => $this->urlLaporan($l),
                    'tgl_selesai' => $l->diperbarui_pada,
                    'teknisi' => $l->penugasanAktif?->teknisi?->nama,
                ]);
            });

        foreach ($jadwalQuery->get() as $j) {
            foreach ($j->kemunculanDalam($awal, $akhir) as $t) {
                $kegiatan->push([
                    'tanggal' => $t->toDateString(),
                    'jam'     => $j->jam_singkat,
                    'judul'   => $j->judul,
                    'sub'     => $j->label_periode . ' · ' . ($j->teknisi?->nama ?? 'Belum ada teknisi'),
                    'selesai' => false,
                    'status'  => 'terjadwal',
                    'url'     => $user->isAdmin() ? route('jadwal.edit', $j) : null,
                    'tgl_selesai' => null,
                    'teknisi' => $j->teknisi?->nama,
                ]);
            }
        }

        $kegiatan = $kegiatan->sortBy([['selesai', 'asc'], ['jam', 'asc']]);
        $hari = collect(range(0, 6))->map(fn ($i) => $awal->copy()->addDays($i));
        $adaKegiatan = $kegiatan->groupBy('tanggal')->map->count();

        return view('jadwal.index', [
            'tanggal'  => $tanggal,
            'hari'     => $hari,
            'kegiatan' => $kegiatan->where('tanggal', $tanggal->toDateString())->values(),
            'adaKegiatan' => $adaKegiatan,
            'semuaJadwal' => $user->isAdmin() ? $jadwalQuery->orderBy('tanggal_berikutnya')->get() : collect(),
            'mingguLalu' => $awal->copy()->subWeek()->toDateString(),
            'mingguDepan' => $awal->copy()->addWeek()->toDateString(),
        ]);
    }

    public function create(Request $request)
    {
        return view('jadwal.form', $this->dataForm(new JadwalPreventif([
            'tanggal_berikutnya' => $request->query('tanggal', today()->toDateString()),
            'jam' => '08:00', 'periode' => 'bulanan', 'id_aset' => $request->integer('aset') ?: null,
        ])));
    }

    public function store(Request $request, PemeliharaanHarian $harian)
    {
        $data = $this->validasi($request);
        $data['dibuat_oleh'] = $request->user()->id_pengguna;
        $jadwal = JadwalPreventif::create($data);

        // Bila dijadwalkan hari ini/terlewat, tugas langsung dibangkitkan (UJI-14).
        $jumlah = $harian->bangkitkanTugasPreventif();

        return redirect()->route('jadwal.index', ['tanggal' => $request->input('tanggal_berikutnya')])
            ->with('sukses', 'Jadwal pemeliharaan disimpan.' . ($jumlah ? " {$jumlah} tugas pemeliharaan dibuat untuk hari ini." : ''));
    }

    public function edit(JadwalPreventif $jadwal)
    {
        return view('jadwal.form', $this->dataForm($jadwal));
    }

    public function update(Request $request, JadwalPreventif $jadwal, PemeliharaanHarian $harian)
    {
        $jadwal->update($this->validasi($request));
        $harian->bangkitkanTugasPreventif();

        return redirect()->route('jadwal.index', ['tanggal' => $jadwal->tanggal_berikutnya->toDateString()])->with('sukses', 'Jadwal diperbarui.');
    }

    public function destroy(JadwalPreventif $jadwal)
    {
        // Riwayat tugas yang sudah dibangkitkan tetap disimpan; jadwal dinonaktifkan.
        $jadwal->update(['aktif' => false]);

        return redirect()->route('jadwal.index')->with('sukses', 'Jadwal dihentikan. Riwayat pelaksanaan sebelumnya tetap tersimpan.');
    }

    private function dataForm(JadwalPreventif $jadwal): array
    {
        return [
            'jadwal'  => $jadwal,
            'gedung'  => Gedung::with(['ruangan.aset' => fn ($q) => $q->orderBy('nama_aset')])->orderBy('nama_gedung')->get(),
            'teknisi' => Pengguna::whereHas('peran', fn ($q) => $q->where('nama_peran', 'teknisi'))->where('status_aktif', true)->orderBy('nama')->get(),
        ];
    }

    private function validasi(Request $request): array
    {
        $data = $request->validate([
            'id_aset'            => ['required', 'exists:aset,id_aset'],
            'id_teknisi'         => ['required', Rule::exists('pengguna', 'id_pengguna')],
            'judul'              => ['required', 'string', 'max:120'],
            'periode'            => ['required', Rule::in(array_keys(Ref::PERIODE))],
            'tanggal_berikutnya' => ['required', 'date'],
            'jam'                => ['required', 'date_format:H:i'],
            'keterangan'         => ['nullable', 'string', 'max:500'],
        ], [], ['id_aset' => 'aset', 'id_teknisi' => 'teknisi', 'tanggal_berikutnya' => 'tanggal pelaksanaan']);
        $data['aktif'] = true;

        abort_unless(Pengguna::find($data['id_teknisi'])?->isTeknisi(), 422, 'Pengguna bukan teknisi.');

        return $data;
    }

    private function urlLaporan(Laporan $l): string
    {
        $u = auth()->user();

        return match (true) {
            $u->isAdmin()   => route('admin.antrian.show', $l),
            $u->isTeknisi() => route('tugas.show', $l),
            default         => route('laporan.show', $l),
        };
    }
}
